<?php

namespace App\Services\Compliance\Documents;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\CompanyProfile;
use App\Models\ProgrammeDocument;
use App\Models\ProgrammeDocumentApproval;
use App\Models\ProgrammeDocumentRevision;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\ComplianceAudit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentWorkflow
{
    public const MAX_BODY = 200000;

    public function __construct(private readonly ComplianceAccess $access, private readonly ComplianceAudit $audit, private readonly OriginalTemplates $templates) {}

    public function readable(ClientModule $module, ClientUser $actor): void
    {
        abort_unless($this->access->canRead($module, $actor), 404);
    }

    private function writable(ClientModule $module, ClientUser $actor, bool $approval = false): void
    {
        $this->readable($module, $actor);
        abort_unless($approval ? $this->access->canApprove($module, $actor) : $this->access->canEdit($module, $actor), 403);
    }

    public function sources(ClientModule $module): array
    {
        $profile = CompanyProfile::with('currentRevision')->where('client_id', $module->client_id)->lockForUpdate()->first();
        $activation = $module->currentActivation()->first();
        abort_unless($profile?->currentRevision && $activation && $activation->company_profile_revision_id === $profile->current_revision_id && $activation->client_id === $module->client_id, 409, 'Approve current company and matching ISO activation baselines before generating or approving documents.');

        return [$profile->currentRevision, $activation];
    }

    public function stale(ClientModule $module, ProgrammeDocumentRevision $revision): bool
    {
        return CompanyProfile::where('client_id', $module->client_id)->value('current_revision_id') !== $revision->company_revision_id || $module->current_activation_id !== $revision->activation_id || $revision->template_release !== OriginalTemplates::RELEASE;
    }

    public function generate(ClientModule $module, ClientUser $actor, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $input): void {
            $module = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
            $actor = ClientUser::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $this->writable($module, $actor);
            abort_unless($module->module->code === 'iso27001', 422);
            $hash = hash('sha256', json_encode(Arr::except($input, ['request_key']), JSON_THROW_ON_ERROR));
            $run = DB::table('document_generation_runs')->where('client_module_id', $module->id)->where('request_key', $input['request_key'])->first();
            if ($run) {
                abort_unless(hash_equals($run->input_hash, $hash), 409, 'This generation key was already used for different input. Reload the form.');

                return;
            }
            [$company,$activation] = $this->sources($module);
            abort_unless($company->id === (int) $input['company_revision_id'] && $activation->id === (int) $input['activation_id'], 409, 'The approved inputs changed. Reload and review the current baselines.');
            $settings = Arr::only($input, ['owner', 'review_months', 'risk_low_max', 'risk_medium_max', 'risk_acceptance_authority', 'risk_review_months', 'incident_contact', 'backup_schedule', 'backup_retention', 'recovery_objectives', 'access_review_months', 'supplier_review_months']);
            $runId = DB::table('document_generation_runs')->insertGetId(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'request_key' => $input['request_key'], 'input_hash' => $hash, 'company_revision_id' => $company->id, 'activation_id' => $activation->id, 'engine' => 'local-original-templates-v1', 'templates' => json_encode($input['documents'], JSON_THROW_ON_ERROR), 'settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'created_by' => $actor->id, 'created_by_name' => $actor->name, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($input['documents'] as $code) {
                $this->validateSources($code, $company->data, $activation->context);
                $document = ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', $code)->lockForUpdate()->first();
                abort_if(! array_key_exists($code, $input['expected_versions']) || ($document?->version ?? 0) !== (int) $input['expected_versions'][$code], 409, 'A document changed. Reload the library before generating.');
                if ($document) {
                    abort_if($document->status === 'in_review', 409, 'Return the submitted document for changes before regeneration.');
                    if (! ($input['confirm_replace'] ?? false)) {
                        throw ValidationException::withMessages(['confirm_replace' => 'Confirm that regeneration creates a new draft and does not merge your edits. Earlier revisions remain available.']);
                    }
                } else {
                    $document = ProgrammeDocument::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'template_code' => $code, 'title' => OriginalTemplates::TITLES[$code], 'version' => 0]);
                }
                $documentSettings = OriginalTemplates::settings($code, $settings);
                foreach ($documentSettings as $value) {
                    if (is_string($value)) {
                        $this->complete($value, 'settings');
                    }
                }
                $body = $this->normalise($this->templates->render($code, $company->data, $activation->context, $documentSettings));
                if (mb_strlen($body) > self::MAX_BODY) {
                    throw ValidationException::withMessages(['body' => 'The generated document exceeds the supported editor size. Split or shorten the approved source information.']);
                }
                $values = ['body' => $body, 'template_code' => $code, 'template_release' => OriginalTemplates::RELEASE, 'company_revision_id' => $company->id, 'activation_id' => $activation->id, 'settings' => $documentSettings];
                $contentHash = $this->hash($values);
                if ($document->latestRevision?->content_hash === $contentHash) {
                    $this->event($document, $document->latestRevision, $actor, 'generation_unchanged', $input['change_summary']);

                    continue;
                }
                $previous = $document->latestRevision?->body ?? '';
                $revision = $document->revisions()->create(['client_id' => $module->client_id, 'number' => ((int) $document->revisions()->max('number')) + 1, ...$values, 'content_hash' => $contentHash, 'generation_run_id' => $runId, 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
                $document->update(['latest_revision_id' => $revision->id, 'status' => 'draft', 'version' => $document->version + 1]);
                $this->event($document, $revision, $actor, 'generated', $input['change_summary'], $previous);
            }
            $this->audit->record($module->client_id, $module->id, $actor, 'documents_generated', ['run_id' => $runId, 'templates' => $input['documents'], 'company_revision_id' => $company->id, 'activation_id' => $activation->id]);
        }, 3);
    }

    public function save(ProgrammeDocument $document, ClientUser $actor, array $input): void
    {
        DB::transaction(function () use ($document, $actor, $input): void {
            [$document,$module,$actor] = $this->locked($document, $actor, (int) $input['version']);
            abort_if($document->status === 'in_review', 409, 'Return the submitted revision for changes before editing.');
            $previous = $document->latestRevision;
            $body = $this->normalise($input['body']);
            $revisionSettings = $previous->settings;
            if (isset($input['review_months'])) {
                $revisionSettings['review_months'] = (int) $input['review_months'];
            }
            $this->reviewInterval($body, (int) $revisionSettings['review_months']);
            if ($body === $previous->body && $revisionSettings === $previous->settings) {
                throw ValidationException::withMessages(['body' => 'No content changed. Use review without change for an approved release.']);
            }
            $values = Arr::only($previous->getAttributes(), ['template_code', 'template_release', 'company_revision_id', 'activation_id', 'generation_run_id']);
            $values['settings'] = $revisionSettings;
            $values['body'] = $body;
            $revision = $document->revisions()->create(['client_id' => $document->client_id, 'number' => ((int) $document->revisions()->max('number')) + 1, ...$values, 'content_hash' => $this->hash($values), 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
            $document->update(['latest_revision_id' => $revision->id, 'status' => 'draft', 'version' => $document->version + 1]);
            $this->event($document, $revision, $actor, 'edited', $input['change_summary'], $previous->body, ['previous_review_months' => (int) $previous->settings['review_months'], 'review_months' => (int) $revisionSettings['review_months']]);
        }, 3);
    }

    public function decide(ProgrammeDocument $document, ClientUser $actor, array $input, string $action): void
    {
        DB::transaction(function () use ($document, $actor, $input, $action): void {
            [$document,$module,$actor] = $this->locked($document, $actor, (int) $input['version'], in_array($action, ['approved', 'returned', 'reviewed_without_change'], true));
            $revision = $document->latestRevision;
            abort_unless($revision->id === (int) $input['revision_id'] && hash_equals($revision->content_hash, $input['content_hash']), 409, 'This is not the exact revision you reviewed. Reload the document.');
            if ($action === 'returned') {
                abort_unless($document->status === 'in_review', 409);
                $document->update(['status' => 'draft', 'version' => $document->version + 1]);
            } elseif ($action === 'reviewed_without_change') {
                abort_unless($document->status === 'approved' && $document->approved_revision_id === $revision->id, 409, 'Review the approved current release; proposed drafts need their own approval.');
                $this->assertCurrent($module, $revision);
                $document->update(['review_due_at' => now()->addMonthsNoOverflow((int) $revision->settings['review_months']), 'version' => $document->version + 1]);
            } else {
                $this->assertCurrent($module, $revision);
                $this->complete($revision->body, 'body');
                $this->reviewInterval($revision->body, (int) $revision->settings['review_months']);
                if ($action === 'submitted') {
                    abort_unless($document->status === 'draft', 409);
                    $document->update(['status' => 'in_review', 'version' => $document->version + 1]);
                } elseif ($action === 'approved') {
                    abort_unless($document->status === 'in_review', 409);
                    ProgrammeDocumentApproval::create(['client_id' => $document->client_id, 'document_id' => $document->id, 'revision_id' => $revision->id, 'content_hash' => $revision->content_hash, 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()]);
                    $document->update(['status' => 'approved', 'approved_revision_id' => $revision->id, 'review_due_at' => now()->addMonthsNoOverflow((int) $revision->settings['review_months']), 'version' => $document->version + 1]);
                }
            }
            $this->event($document, $revision, $actor, $action, $input['reason'] ?? match ($action) {
                'submitted' => 'Submitted saved revision for client approval.','approved' => 'Authorised client approved this exact revision.','reviewed_without_change' => 'Reviewed without content change.',default => 'Returned for changes.'
            }, null, ['review_due_at' => $document->review_due_at?->toIso8601String(), 'review_months' => (int) $revision->settings['review_months']]);
        }, 3);
    }

    private function locked(ProgrammeDocument $document, ClientUser $actor, int $version, bool $approval = false): array
    {
        $module = ClientModule::whereKey($document->client_module_id)->lockForUpdate()->firstOrFail();
        $actor = ClientUser::whereKey($actor->id)->lockForUpdate()->firstOrFail();
        $this->writable($module, $actor, $approval);
        $document = ProgrammeDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
        abort_if($document->version !== $version, 409, 'The document changed. Reload before continuing.');

        return [$document, $module, $actor];
    }

    private function assertCurrent(ClientModule $module, ProgrammeDocumentRevision $revision): void
    {
        [$company,$activation] = $this->sources($module);
        abort_if($company->id !== $revision->company_revision_id || $activation->id !== $revision->activation_id || $revision->template_release !== OriginalTemplates::RELEASE, 409, 'Source baseline changed. Regenerate and review a draft from the current approved inputs.');
    }

    private function complete(string $text, string $field): void
    {
        $missing = '(?:unknown|not (?:yet )?(?:determined|provided|known)|undetermined|to be (?:confirmed|determined)|pending confirmation)';
        if (trim($text) === '' || preg_match('/\[\[|\{\{|\b(TODO|TBD|TBC)\b|\[insert\b|^'.$missing.'[\s.!]*$/iu', trim($text)) || preg_match('/^\s*[^:\r\n]{1,150}:\s*'.$missing.'[\s.!]*$/imu', $text)) {
            throw ValidationException::withMessages([$field => 'Resolve missing information and placeholder markers before submission or generation.']);
        }
    }

    private function normalise(string $body): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $body));
    }

    private function reviewInterval(string $body, int $months): void
    {
        preg_match_all('/^Review interval:\s*(\d+)\s+months\b/im', $body, $matches);
        foreach ($matches[1] as $declared) {
            if ((int) $declared !== $months) {
                throw ValidationException::withMessages(['review_months' => 'The document review interval must match the authoritative revision interval. Update both before saving.']);
            }
        }
    }

    private function validateSources(string $code, array $company, array $context): void
    {
        $this->complete($company['legal_name'] ?? '', 'sources');
        $extra = match ($code) {
            'scope' => ['internal_issues', 'external_issues', 'information_types', 'dependencies', 'interested_parties', 'obligations', 'climate_relevance', 'climate_rationale'], 'security_policy' => ['objectives', 'interested_parties'], 'supplier_policy' => ['dependencies'], default => []
        };
        foreach (['scope_statement', 'boundaries', 'services', 'sites', 'management_name', 'management_title', 'security_responsibility', ...$extra] as $field) {
            $this->complete($context[$field] ?? '', 'sources');
        }
        foreach ($code === 'scope' ? ['services', 'sites'] : ($code === 'supplier_policy' ? ['suppliers'] : []) as $field) {
            if ($code === 'scope' && empty($company[$field])) {
                $this->complete('', 'sources');
            }
            foreach ($company[$field] ?? [] as $value) {
                $this->complete($value, 'sources');
            }
        }
    }

    private function hash(array $values): string
    {
        $canonical = [];
        foreach (['body', 'template_code', 'template_release', 'company_revision_id', 'activation_id', 'settings'] as $key) {
            $canonical[$key] = $values[$key];
        }

        return hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR));
    }

    private function event(ProgrammeDocument $document, ProgrammeDocumentRevision $revision, ClientUser $actor, string $action, string $reason, ?string $before = null, array $metadata = []): void
    {
        $changes = ['added' => [], 'removed' => [], 'reordered' => false];
        if ($before !== null) {
            $a = $before === '' ? [] : explode("\n", $before);
            $b = explode("\n", $revision->body);
            $newCounts = array_count_values($b);
            $oldCounts = array_count_values($a);
            foreach ($a as $line) {
                if (($newCounts[$line] ?? 0) > 0) {
                    $newCounts[$line]--;
                } else {
                    $changes['removed'][] = $line;
                }
            }
            foreach ($b as $line) {
                if (($oldCounts[$line] ?? 0) > 0) {
                    $oldCounts[$line]--;
                } else {
                    $changes['added'][] = $line;
                }
            }
            $common = [];
            $bCounts = array_count_values($b);
            foreach (array_count_values($a) as $line => $amount) {
                $common[$line] = min($amount, $bCounts[$line] ?? 0);
            }
            $first = [];
            $remaining = $common;
            foreach ($a as $line) {
                if (($remaining[$line] ?? 0) > 0) {
                    $first[] = $line;
                    $remaining[$line]--;
                }
            }
            $second = [];
            $remaining = $common;
            foreach ($b as $line) {
                if (($remaining[$line] ?? 0) > 0) {
                    $second[] = $line;
                    $remaining[$line]--;
                }
            }
            $changes['reordered'] = $first !== $second;
        }
        $changes = [...$changes, ...$metadata];
        DB::table('programme_document_events')->insert(['client_id' => $document->client_id, 'document_id' => $document->id, 'revision_id' => $revision->id, 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'action' => $action, 'reason' => $reason, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit->record($document->client_id, $document->client_module_id, $actor, 'document_'.$action, ['document_id' => $document->id, 'revision_id' => $revision->id, 'content_hash' => $revision->content_hash]);
    }
}
