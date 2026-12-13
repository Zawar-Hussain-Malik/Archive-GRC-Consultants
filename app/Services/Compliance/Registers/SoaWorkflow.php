<?php

namespace App\Services\Compliance\Registers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\IsmsRecord;
use App\Models\ProgrammeDocument;
use App\Models\SoaEntry;
use App\Models\SoaRevision;
use App\Models\SoaWorkspace;
use App\Services\Compliance\Documents\DocumentWorkflow;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SoaWorkflow
{
    public function __construct(private RegisterGuard $guard) {}

    public function initialize(ClientModule $module, ClientUser $actor): SoaWorkspace
    {
        return DB::transaction(function () use ($module, $actor) {
            [$module,$actor] = $this->guard->lock($module, $actor);
            $this->guard->sources($module);
            $workspace = SoaWorkspace::firstOrCreate(['client_module_id' => $module->id], ['client_id' => $module->client_id]);
            foreach (AnnexReferenceCatalogue::entries() as $entry) {
                $workspace->entries()->firstOrCreate(['control_key' => $entry['control_key']], [...$entry, 'links' => [], 'content_hash' => $this->guard->hash($entry)]);
            }

            return $workspace;
        }, 3);
    }

    public function custom(SoaWorkspace $workspace, ClientUser $actor, array $input): SoaEntry
    {
        return DB::transaction(function () use ($workspace, $actor, $input) {
            [$module,$actor] = $this->guard->lock(ClientModule::findOrFail($workspace->client_module_id), $actor);
            $workspace = SoaWorkspace::whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            abort_if($workspace->status === 'in_review', 409);
            abort_if($workspace->version !== (int) $input['version'], 409, 'The SoA changed. Reload before adding a control.');
            abort_if($workspace->entries()->where('is_custom', true)->count() >= 200, 422, 'Custom control limit reached.');
            $entry = $workspace->entries()->create(['control_key' => 'C-'.str_pad((string) ($workspace->entries()->where('is_custom', true)->count() + 1), 4, '0', STR_PAD_LEFT), 'theme' => 'Additional necessary control', 'description' => $input['description'], 'is_custom' => true, 'links' => [], 'content_hash' => $this->guard->hash($input)]);
            $workspace->update(['status' => 'draft', 'version' => $workspace->version + 1]);
            $this->guard->event($module, $actor, 'soa_entry', $entry->id, 'custom_control_added', $input['change_reason']);

            return $entry;
        }, 3);
    }

    public static function rules(): array
    {
        return ['company_revision_id' => ['required', 'integer'], 'activation_id' => ['required', 'integer'], 'version' => ['required', 'integer', 'min:0'], 'applicability' => ['required', 'in:undecided,include,exclude'], 'justification' => ['required', 'string', 'max:5000'], 'basis' => ['required', 'string', 'max:5000'], 'scope' => ['required', 'string', 'max:5000'], 'owner_user_id' => ['nullable', 'integer'], 'implementation_state' => ['required', 'in:not_started,planned,in_progress,implemented,needs_reassessment'], 'implementation_description' => ['nullable', 'string', 'max:5000'], 'evidence_requirements' => ['nullable', 'string', 'max:5000'], 'evidence_reference' => ['nullable', 'string', 'max:5000'], 'evidence_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'evidence_review_due' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'], 'dependency_revisions' => ['nullable', 'array', 'max:100'], 'dependency_revisions.*' => ['integer', 'min:1'], 'risk_ids' => ['nullable', 'array', 'max:100'], 'risk_ids.*' => ['integer', 'distinct'], 'document_revision_ids' => ['nullable', 'array', 'max:100'], 'document_revision_ids.*' => ['integer', 'distinct']];
    }

    public function save(SoaWorkspace $workspace, SoaEntry $entry, ClientUser $actor, array $input): void
    {
        DB::transaction(function () use ($workspace, $entry, $actor, $input): void {
            [$module,$actor] = $this->guard->lock(ClientModule::findOrFail($workspace->client_module_id), $actor);
            $workspace = SoaWorkspace::whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $entry = SoaEntry::whereKey($entry->id)->where('workspace_id', $workspace->id)->lockForUpdate()->firstOrFail();
            $input = Validator::make($input, self::rules())->validate();
            abort_if($workspace->status === 'in_review' || $entry->version !== (int) $input['version'], 409, 'The SoA changed or is submitted. Reload or return for changes.');
            $data = Arr::only($input, ['applicability', 'justification', 'basis', 'scope', 'owner_user_id', 'implementation_state', 'implementation_description', 'evidence_requirements', 'evidence_reference', 'evidence_date', 'evidence_review_due']);
            foreach (['owner_user_id', 'implementation_description', 'evidence_requirements', 'evidence_reference', 'evidence_date', 'evidence_review_due'] as $key) {
                $data[$key] ??= null;
            }
            if ($data['applicability'] === 'include') {
                $owner = $this->guard->user($module, (int) $data['owner_user_id']);
                $data['owner_user_id'] = $owner->id;
                Validator::make($data, ['implementation_description' => ['required'], 'evidence_requirements' => ['required']])->validate();
            } elseif ($data['owner_user_id']) {
                $data['owner_user_id'] = $this->guard->user($module, (int) $data['owner_user_id'])->id;
            }
            if ($data['applicability'] === 'exclude') {
                $this->notRequiredByPlan($module, $entry->control_key);
            }
            if ($data['implementation_state'] === 'implemented') {
                Validator::make($data, ['evidence_reference' => ['required'], 'evidence_date' => ['required'], 'evidence_review_due' => ['required']])->validate();
            }
            $sources = $this->guard->sources($module);
            abort_unless($sources['company_revision_id'] === (int) $input['company_revision_id'] && $sources['activation_id'] === (int) $input['activation_id'], 409, 'The reviewed scope sources changed. Reload and review before saving.');
            $links = ['sources' => $sources, 'risks' => [], 'documents' => []];
            foreach ($input['risk_ids'] ?? [] as $id) {
                $links['risks'][] = $this->guard->dependency($this->guard->expected($module, (int) $id, 'risks', $input['dependency_revisions'] ?? []), 'risk');
            }
            foreach ($input['document_revision_ids'] ?? [] as $id) {
                $doc = ProgrammeDocument::where('client_module_id', $module->id)->where('approved_revision_id', $id)->with('approvedRevision.approval')->first();
                if (! $doc?->approvedRevision?->approval || app(DocumentWorkflow::class)->stale($module, $doc->approvedRevision)) {
                    throw ValidationException::withMessages(['document_revision_ids' => 'Choose a current approved document from this programme.']);
                }
                $links['documents'][] = ['document_id' => $doc->id, 'revision_id' => $doc->approved_revision_id, 'hash' => $doc->approvedRevision->content_hash];
            }
            $data['links'] = $links;
            $hash = $this->guard->hash(['control_key' => $entry->control_key, 'description' => $entry->description, ...$data]);
            $before = $entry->only(array_keys($data));
            $entry->update([...$data, 'content_hash' => $hash, 'version' => $entry->version + 1]);
            $workspace->update(['status' => 'draft', 'version' => $workspace->version + 1]);
            $this->guard->event($module, $actor, 'soa_entry', $entry->id, 'applicability_proposed', $data['justification'], ['before' => $before, 'after' => $data, 'entry_version' => $entry->version]);
        }, 3);
    }

    public function confirm(SoaWorkspace $workspace, SoaEntry $entry, ClientUser $actor, int $version, string $hash): void
    {
        DB::transaction(function () use ($workspace, $entry, $actor, $version, $hash): void {
            [$module,$actor] = $this->guard->lock(ClientModule::findOrFail($workspace->client_module_id), $actor, 'approve');
            $workspace = SoaWorkspace::whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $entry = SoaEntry::whereKey($entry->id)->where('workspace_id', $workspace->id)->lockForUpdate()->firstOrFail();
            abort_if($workspace->status === 'in_review' || $entry->version !== $version || ! hash_equals($entry->content_hash, $hash), 409, 'Review the exact current control decision.');
            $this->validEntry($module, $entry);
            if (DB::table('soa_entry_reviews')->where('entry_id', $entry->id)->where('entry_version', $version)->exists()) {
                return;
            }
            DB::table('soa_entry_reviews')->insert(['entry_id' => $entry->id, 'entry_version' => $version, 'content_hash' => $hash, 'decision' => $entry->applicability, 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'created_at' => now(), 'updated_at' => now()]);
            $workspace->update(['status' => 'draft', 'version' => $workspace->version + 1]);
            $this->guard->event($module, $actor, 'soa_entry', $entry->id, 'applicability_confirmed', $entry->justification, ['entry_version' => $version, 'decision' => $entry->applicability]);
        }, 3);
    }

    private function notRequiredByPlan(ClientModule $module, string $key): void
    {
        foreach (IsmsRecord::where('client_module_id', $module->id)->where('kind', 'treatments')->whereNotNull('approved_revision_id')->with('approvedRevision')->get() as $plan) {
            if (in_array(strtoupper($key), array_map('strtoupper', $plan->approvedRevision->data['fields']['control_keys'] ?? []), true)) {
                throw ValidationException::withMessages(['justification' => 'An approved treatment identifies this control as necessary. Reconcile that treatment before exclusion.']);
            }
        }
    }

    public function validEntry(ClientModule $module, SoaEntry $entry): void
    {
        if (! in_array($entry->applicability, ['include', 'exclude'], true) || ! filled($entry->justification) || ! filled($entry->basis) || ! filled($entry->scope)) {
            throw ValidationException::withMessages(['entries' => 'Every control needs an explicit inclusion/exclusion, justification, basis and scope.']);
        }
        if ($entry->applicability === 'include') {
            $this->guard->user($module, (int) $entry->owner_user_id);
            if (! filled($entry->implementation_description) || ! filled($entry->evidence_requirements)) {
                throw ValidationException::withMessages(['entries' => 'Included controls need ownership, implementation arrangements and evidence expectations.']);
            }
        }
        $this->currentDependencies($module, $entry);
    }

    /** Freshness is independent of whether a working decision is ready for SoA approval. */
    public function currentDependencies(ClientModule $module, SoaEntry $entry): void
    {
        if ($entry->version > 0 || ! empty($entry->links)) {
            abort_unless(($entry->links['sources'] ?? []) === $this->guard->sources($module), 409, 'The company or ISO context changed after this control was prepared. Rebase and confirm it again.');
        }
        if ($entry->owner_user_id) {
            $this->guard->user($module, (int) $entry->owner_user_id);
        }
        if ($entry->applicability === 'exclude') {
            $this->notRequiredByPlan($module, $entry->control_key);
        }
        if ($entry->implementation_state === 'implemented' && (! $entry->evidence_reference || ! $entry->evidence_date || ! $entry->evidence_review_due || $entry->evidence_review_due->isBefore(today()))) {
            throw ValidationException::withMessages(['entries' => 'Declared implementation needs dated evidence and a current review date.']);
        }
        foreach ($entry->links['risks'] ?? [] as $dep) {
            $risk = $this->guard->approved($module, $dep['record_id'], 'risks');
            abort_unless($risk->approved_revision_id === $dep['revision_id'] && hash_equals($risk->approvedRevision->content_hash, $dep['hash']), 409, 'Linked risk changed. Update this control decision.');
        }
        foreach ($entry->links['documents'] ?? [] as $dep) {
            $doc = ProgrammeDocument::whereKey($dep['document_id'])->where('client_module_id', $module->id)->with('approvedRevision.approval')->first();
            abort_unless($doc?->approvedRevision?->approval && $doc->approved_revision_id === $dep['revision_id'] && hash_equals($doc->approvedRevision->content_hash, $dep['hash']) && ! app(DocumentWorkflow::class)->stale($module, $doc->approvedRevision), 409, 'Linked document changed. Update this control decision.');
        }
    }

    private function entries(ClientModule $module, SoaWorkspace $workspace): array
    {
        $entries = $workspace->entries()->get();
        $expected = array_column(AnnexReferenceCatalogue::entries(), 'control_key');
        if (array_diff($expected, $entries->pluck('control_key')->all())) {
            throw ValidationException::withMessages(['entries' => 'All 93 reference controls must be present.']);
        }
        $snapshot = [];
        foreach ($entries as $entry) {
            $this->validEntry($module, $entry);
            $review = DB::table('soa_entry_reviews')->where('entry_id', $entry->id)->where('entry_version', $entry->version)->where('content_hash', $entry->content_hash)->first();
            if (! $review) {
                throw ValidationException::withMessages(['entries' => 'Each inclusion and exclusion needs a named client confirmation before SoA submission.']);
            }
            $snapshot[] = [...$entry->only(['id', 'control_key', 'theme', 'description', 'is_custom', 'version', 'applicability', 'justification', 'basis', 'scope', 'owner_user_id', 'implementation_state', 'implementation_description', 'evidence_requirements', 'evidence_reference', 'evidence_date', 'evidence_review_due', 'links', 'content_hash']), 'reviewer' => $review->actor_name, 'reviewed_at' => $review->created_at];
        }

        return $snapshot;
    }

    public function snapshotCurrent(ClientModule $module, array $data): bool
    {
        try {
            if (($data['sources'] ?? []) !== $this->guard->sources($module) || ($data['catalogue_release'] ?? '') !== AnnexReferenceCatalogue::RELEASE) {
                return false;
            }
            foreach ($data['entries'] as $entry) {
                $this->validEntry($module, new SoaEntry($entry));
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function decide(SoaWorkspace $workspace, ClientUser $actor, array $input, string $action): void
    {
        DB::transaction(function () use ($workspace, $actor, $input, $action): void {
            [$module,$actor] = $this->guard->lock(ClientModule::findOrFail($workspace->client_module_id), $actor, $action === 'submit' ? 'edit' : 'approve');
            $workspace = SoaWorkspace::whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            abort_if($workspace->version !== (int) $input['version'], 409, 'The SoA changed. Reload it.');
            if ($action === 'return') {
                abort_unless($workspace->status === 'in_review', 409);
                $workspace->update(['status' => 'draft', 'version' => $workspace->version + 1]);
            } elseif ($action === 'submit') {
                abort_unless($workspace->status === 'draft', 409);
                $sources = $this->guard->sources($module);
                $entries = $this->entries($module, $workspace);
                $data = ['sources' => $sources, 'catalogue_release' => AnnexReferenceCatalogue::RELEASE, 'entries' => $entries];
                $revision = SoaRevision::create(['workspace_id' => $workspace->id, 'number' => ((int) SoaRevision::where('workspace_id', $workspace->id)->max('number')) + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
                $workspace->update(['status' => 'in_review', 'latest_revision_id' => $revision->id, 'version' => $workspace->version + 1]);
            } else {
                abort_unless($workspace->status === 'in_review' && $workspace->latest_revision_id === (int) $input['revision_id'] && hash_equals($workspace->latestRevision->content_hash, $input['content_hash']), 409, 'Review this exact SoA submission.');
                $current = ['sources' => $this->guard->sources($module), 'catalogue_release' => AnnexReferenceCatalogue::RELEASE, 'entries' => $this->entries($module, $workspace)];
                abort_unless(hash_equals($workspace->latestRevision->content_hash, $this->guard->hash($current)), 409, 'The SoA sources or decisions changed after submission.');
                DB::table('soa_approvals')->insert(['revision_id' => $workspace->latest_revision_id, 'content_hash' => $workspace->latestRevision->content_hash, 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'created_at' => now(), 'updated_at' => now()]);
                $workspace->update(['status' => 'approved', 'approved_revision_id' => $workspace->latest_revision_id, 'version' => $workspace->version + 1]);
            }
            $this->guard->event($module, $actor, 'soa', $workspace->id, $action, $input['reason'] ?? 'Named client '.$action.' of SoA.', ['revision_id' => $workspace->latest_revision_id]);
        }, 3);
    }
}
