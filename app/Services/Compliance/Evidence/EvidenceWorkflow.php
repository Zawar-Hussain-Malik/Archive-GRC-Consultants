<?php

namespace App\Services\Compliance\Evidence;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\EvidenceArtifact;
use App\Models\EvidenceItem;
use App\Models\EvidenceLink;
use App\Models\EvidenceRevision;
use App\Models\IsmsRecord;
use App\Models\SoaEntry;
use App\Models\SoaWorkspace;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Registers\SoaWorkflow;
use App\Services\PrivateFileScanner;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class EvidenceWorkflow
{
    public function __construct(private RegisterGuard $guard) {}

    public const FIELDS = ['title', 'owner_user_id', 'activity', 'scope', 'source', 'frequency', 'period_start', 'period_end', 'observed_at', 'review_due', 'notes'];

    public function rules(bool $update): array
    {
        $rules = ['company_revision_id' => ['required', 'integer'], 'activation_id' => ['required', 'integer'], 'owner_user_id' => ['required', 'integer'], 'expected_policy_hash' => ['nullable', 'string', 'size:64'], 'consent' => ['accepted'], 'change_reason' => ['required', 'string', 'max:2000'], 'document' => [$update ? 'nullable' : 'required', 'file', 'max:'.min(20480, config('documents.max_upload_kb')), 'extensions:pdf,docx,xlsx,csv,txt,png,jpg,jpeg'], 'record_links' => ['nullable', 'array', 'max:100'], 'record_links.*' => ['array:record_id,revision_id'], 'record_links.*.record_id' => ['required', 'integer', 'distinct'], 'record_links.*.revision_id' => ['required', 'integer'], 'control_links' => ['nullable', 'array', 'max:100'], 'control_links.*' => ['array:entry_id,version,content_hash'], 'control_links.*.entry_id' => ['required', 'integer', 'distinct'], 'control_links.*.version' => ['required', 'integer', 'min:0'], 'control_links.*.content_hash' => ['required', 'string', 'size:64']];
        foreach (['title', 'activity', 'scope', 'source', 'frequency', 'notes'] as $field) {
            $rules[$field] = ['required', 'string', 'max:'.($field === 'title' ? 255 : 5000)];
        }
        $rules['period_start'] = ['required', 'date_format:Y-m-d', 'before_or_equal:period_end'];
        $rules['period_end'] = ['required', 'date_format:Y-m-d', 'before_or_equal:observed_at'];
        $rules['observed_at'] = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
        $rules['review_due'] = ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:9998-12-31'];
        $rules[$update ? 'version' : 'request_key'] = $update ? ['required', 'integer', 'min:0'] : ['required', 'uuid'];

        return $rules;
    }

    public function save(ClientModule $module, ClientUser $actor, array $input, ?EvidenceItem $item = null): EvidenceItem
    {
        $stored = [];
        try {
            return DB::transaction(function () use ($module, $actor, $input, $item, &$stored) {
                [$module,$actor] = $this->guard->lock($module, $actor);
                $input = Validator::make($input, $this->rules((bool) $item))->validate();
                $sources = $this->guard->sources($module);
                abort_unless($sources['company_revision_id'] === (int) $input['company_revision_id'] && $sources['activation_id'] === (int) $input['activation_id'], 409, 'Approved company or activation changed. Reload and review.');
                $this->guard->user($module, (int) $input['owner_user_id']);
                $links = $this->links($module, $input);
                $file = $input['document'] ?? null;
                $data = Arr::only($input, self::FIELDS);
                $data['owner_user_id'] = (int) $data['owner_user_id'];
                $data['sources'] = $sources;
                $data['links'] = $links;
                $requestHash = $this->guard->hash([...$data, 'change_reason' => $input['change_reason'], 'file' => $file ? hash_file('sha256', $file->getPathname()) : null, 'name' => $file?->getClientOriginalName()]);
                if (! $item) {
                    $existing = EvidenceItem::where('client_module_id', $module->id)->where('request_key', $input['request_key'])->first();
                    if ($existing) {
                        abort_unless(hash_equals($existing->request_hash, $requestHash), 409, 'Upload key already used for different evidence. Reload.');

                        return $existing;
                    }
                    $item = EvidenceItem::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => $data['title'], 'request_key' => $input['request_key'], 'request_hash' => $requestHash]);
                } else {
                    $item = EvidenceItem::whereKey($item->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
                    abort_if($item->version !== (int) $input['version'] || $item->status === 'in_review', 409, 'Evidence changed or is under review. Reload or return it first.');
                }
                $artifact = $file ? $this->store($module, $item, $file, $stored, $input['expected_policy_hash'] ?? '') : $item->latestRevision->artifact;
                if (! $file) {
                    $this->available($artifact);
                }
                $data['artifact'] = ['id' => $artifact->id, 'sha256' => $artifact->sha256, 'name' => $artifact->original_name, 'bytes' => $artifact->size_bytes, 'mime' => $artifact->mime_type];
                $hash = $this->guard->hash($data);
                $revision = $item->revisions()->create(['artifact_id' => $artifact->id, 'number' => (int) $item->revisions()->max('number') + 1, 'data' => $data, 'content_hash' => $hash, 'change_reason' => $input['change_reason'], 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
                foreach ($links as $link) {
                    $revision->links()->create($link);
                }
                $item->update(['title' => $data['title'], 'status' => 'draft', 'version' => $item->version + 1, 'latest_revision_id' => $revision->id]);
                $this->guard->event($module, $actor, 'evidence', $item->id, 'saved', $input['change_reason'], ['revision_id' => $revision->id, 'artifact_id' => $artifact->id]);

                return $item;
            }, 1);
        } catch (Throwable $e) {
            foreach ($stored as $path) {
                Storage::disk('local')->delete($path);
            }throw $e;
        }
    }

    private function links(ClientModule $module, array $input): array
    {
        $links = [];
        foreach ($input['record_links'] ?? [] as $selected) {
            $record = IsmsRecord::whereKey($selected['record_id'])->where('client_module_id', $module->id)->whereIn('kind', ['risks', 'treatments'])->first();
            if (! $record) {
                throw ValidationException::withMessages(['links' => 'Choose risks and treatment plans from this programme.']);
            }
            $record = $this->guard->expected($module, $record->id, $record->kind, [$record->id => $selected['revision_id']]);
            $links[] = ['record_id' => $record->id, 'record_revision_id' => $record->approved_revision_id, 'entry_id' => null, 'entry_version' => null, 'target_hash' => $record->approvedRevision->content_hash, 'snapshot' => ['type' => $record->kind, 'title' => $record->approvedRevision->data['fields']['title'], 'number' => $record->approvedRevision->number]];
        }
        $workspaceId = SoaWorkspace::where('client_module_id', $module->id)->value('id');
        foreach ($input['control_links'] ?? [] as $selected) {
            $entry = SoaEntry::whereKey($selected['entry_id'])->where('workspace_id', $workspaceId)->first();
            if (! $entry) {
                throw ValidationException::withMessages(['links' => 'Choose controls from this programme.']);
            }
            abort_unless($entry->version === (int) $selected['version'] && hash_equals($entry->content_hash, $selected['content_hash']), 409, 'A reviewed control decision changed. Reload.');
            app(SoaWorkflow::class)->currentDependencies($module, $entry);
            $links[] = ['record_id' => null, 'record_revision_id' => null, 'entry_id' => $entry->id, 'entry_version' => $entry->version, 'target_hash' => $entry->content_hash, 'snapshot' => ['type' => 'control', 'reference' => $entry->control_key, 'description' => $entry->description, 'applicability' => $entry->applicability]];
        }
        if (! $links) {
            throw ValidationException::withMessages(['links' => 'Link at least one control, approved risk or treatment plan.']);
        }

        return $links;
    }

    private function local(): void
    {
        abort_unless(config('filesystems.disks.local.driver') === 'local', 503, 'Evidence requires private local storage.');
    }

    public function policyHash(?object $policy): string
    {
        return $policy ? $this->guard->hash(['retention_days' => (int) $policy->retention_days, 'reason' => (string) $policy->reason, 'selected_by' => (int) $policy->selected_by, 'updated_at' => (string) $policy->updated_at]) : '';
    }

    private function store(ClientModule $module, EvidenceItem $item, $file, array &$stored, string $expectedPolicy): EvidenceArtifact
    {
        $this->local();
        $policy = DB::table('evidence_policies')->where('client_id', $module->client_id)->first();
        if (! $policy) {
            throw ValidationException::withMessages(['document' => 'Your administrator must select evidence retention before upload.']);
        }
        abort_unless(hash_equals($this->policyHash($policy), $expectedPolicy), 409, 'Evidence retention changed after this form opened. Reload and review the current terms before providing a new file.');
        [$mime,$name] = app(EvidenceFile::class)->inspect($file);
        $path = $file->storeAs(EvidenceStorage::root().'/'.$module->client_id.'/'.$item->id, Str::uuid().'.artifact', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['document' => 'The private evidence file could not be stored.']);
        }
        $stored[] = $path;
        $absolute = Storage::disk('local')->path($path);
        $scan = app(PrivateFileScanner::class)->scan($absolute);

        return EvidenceArtifact::create(['evidence_item_id' => $item->id, 'stored_path' => $path, 'original_name' => $name, 'mime_type' => $mime, 'size_bytes' => $file->getSize(), 'sha256' => hash_file('sha256', $absolute), 'scan_status' => $scan['status'], 'scan_message' => $scan['message'], 'scanned_at' => now(), 'retention_days' => $policy->retention_days, 'retention_reason' => $policy->reason, 'expires_at' => now()->addDays($policy->retention_days)]);
    }

    public function available(EvidenceArtifact $artifact): void
    {
        $this->local();
        abort_if($artifact->disposed_at || $artifact->expires_at->isPast(), 410, 'Evidence artifact expired or was disposed. Historical decisions are retained.');
        $allowed = $artifact->scan_status === 'passed' || ($artifact->scan_status === 'unavailable' && ! config('documents.require_malware_scan') && app()->environment(['local', 'testing']));
        abort_unless($allowed, 423, 'Evidence is quarantined or the required local scan is unavailable.');
        $disk = Storage::disk('local');
        abort_unless($disk->exists($artifact->stored_path) && hash_equals($artifact->sha256, hash_file('sha256', $disk->path($artifact->stored_path))), 423, 'Evidence is missing or its integrity check failed.');
    }

    public function current(ClientModule $module, EvidenceRevision $revision): bool
    {
        try {
            $this->available($revision->artifact);
            abort_unless($revision->data['sources'] === $this->guard->sources($module), 409);
            $this->guard->user($module, $revision->data['owner_user_id']);
            abort_if(now()->toDateString() > $revision->data['review_due'], 409);
            foreach ($revision->links as $link) {
                if ($link->record_id) {
                    $record = $this->guard->approved($module, $link->record_id, $link->snapshot['type']);
                    abort_unless($record->approved_revision_id === $link->record_revision_id && hash_equals($record->approvedRevision->content_hash, $link->target_hash), 409);
                } else {
                    $workspaceId = SoaWorkspace::where('client_module_id', $module->id)->value('id');
                    $entry = SoaEntry::whereKey($link->entry_id)->where('workspace_id', $workspaceId)->first();
                    abort_unless($entry && $entry->version === $link->entry_version && hash_equals($entry->content_hash, $link->target_hash), 409);
                    app(SoaWorkflow::class)->currentDependencies($module, $entry);
                }
            }

            return ! $revision->decisions()->where('decision', 'withdraw')->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public function decide(ClientModule $module, ClientUser $actor, EvidenceItem $item, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $item, $action, $input) {
            [$module,$actor] = $this->guard->lock($module, $actor, $action === 'submit' ? 'edit' : 'approve');
            $item = EvidenceItem::whereKey($item->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $data = Validator::make($input, ['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:5000']])->validate();
            $revision = $action === 'withdraw' ? $item->approvedRevision : $item->latestRevision;
            abort_unless($revision && $item->version === (int) $data['version'] && $revision->id === (int) $data['revision_id'] && hash_equals($revision->content_hash, $data['content_hash']), 409, 'Evidence changed. Review the exact saved revision.');
            if (in_array($action, ['submit', 'approve'], true)) {
                $this->available($revision->artifact);
                abort_unless($this->current($module, $revision), 409, 'Evidence or reviewed sources changed or expired. Rebase and review.');
            }
            $expected = match ($action) {
                'submit' => 'draft','approve','return' => 'in_review','withdraw' => $item->status
            };
            abort_unless($item->status === $expected, 409, 'Evidence is not awaiting this decision.');
            $status = match ($action) {
                'submit' => 'in_review','approve' => 'approved','return' => 'draft','withdraw' => $item->status === 'approved' ? 'withdrawn' : $item->status
            };
            $revision->decisions()->create(['decision' => $action, 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'reason' => $data['reason'], 'content_hash' => $revision->content_hash]);
            $updates = ['status' => $status, 'version' => $item->version + 1];
            if ($action === 'approve') {
                $updates['approved_revision_id'] = $revision->id;
            }
            if ($action === 'withdraw') {
                $updates['approved_revision_id'] = null;
            }
            $item->update($updates);
            $this->guard->event($module, $actor, 'evidence', $item->id, $action, $data['reason'], ['revision_id' => $revision->id]);
        });
    }

    public function linked(ClientModule $module, ?int $recordId = null, ?int $entryId = null)
    {
        return EvidenceLink::whereHas('revision.item', fn ($q) => $q->where('client_module_id', $module->id))->where(fn ($q) => $recordId ? $q->where('record_id', $recordId) : $q->where('entry_id', $entryId))->with('revision.item', 'revision.artifact')->latest('id')->paginate(10, ['*'], 'evidence_page');
    }
}
