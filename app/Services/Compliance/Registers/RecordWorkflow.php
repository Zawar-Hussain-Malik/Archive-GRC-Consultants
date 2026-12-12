<?php

namespace App\Services\Compliance\Registers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\IsmsRecord;
use App\Models\IsmsRevision;
use App\Models\ProgrammeDocument;
use App\Models\RiskMethod;
use App\Models\SoaWorkspace;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Documents\DocumentWorkflow;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RecordWorkflow
{
    public function __construct(public RegisterGuard $guard) {}

    public function method(ClientModule $module, ClientUser $actor, array $input): RiskMethod
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module,$actor] = $this->guard->lock($module, $actor, 'approve');
            $source = $this->guard->sources($module);
            abort_unless($source['company_revision_id'] === (int) $input['company_revision_id'] && $source['activation_id'] === (int) $input['activation_id'], 409);
            $doc = ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', 'risk_methodology')->with('approvedRevision.approval')->first();
            abort_unless($doc?->approvedRevision?->approval && $doc->approved_revision_id === (int) $input['document_revision_id'] && hash_equals($doc->approvedRevision->content_hash, $input['document_hash']) && ! app(DocumentWorkflow::class)->stale($module, $doc->approvedRevision), 409, 'Approve and review the current risk methodology document first.');
            $authority = $this->guard->user($module, (int) $input['acceptance_authority_user_id']);
            $values = ['document_revision_id' => $doc->approved_revision_id, 'document_hash' => $doc->approvedRevision->content_hash, 'low_max' => (int) $input['low_max'], 'medium_max' => (int) $input['medium_max'], 'review_months' => (int) $input['review_months'], 'acceptance_authority_user_id' => $authority->id];
            $hash = $this->guard->hash($values);
            $previous = RiskMethod::where('client_module_id', $module->id)->latest('number')->first();
            abort_unless(($previous?->id ?? 0) === (int) ($input['expected_method_id'] ?? 0), 409, 'Operational criteria changed. Reload the reviewed method before making a new decision.');
            if ($previous && hash_equals($previous->content_hash, $hash)) {
                $this->guard->event($module, $actor, 'method', $previous->id, 'criteria_reviewed', $input['change_reason']);

                return $previous;
            }
            $method = RiskMethod::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'number' => ($previous?->number ?? 0) + 1, ...$values, 'content_hash' => $hash, 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()]);
            $this->guard->event($module, $actor, 'method', $method->id, 'criteria_approved', $input['change_reason']);

            return $method;
        }, 3);
    }

    public function save(ClientModule $module, ClientUser $actor, string $kind, array $input, ?IsmsRecord $record = null): IsmsRecord
    {
        return DB::transaction(function () use ($module, $actor, $kind, $input, $record) {
            [$module,$actor] = $this->guard->lock($module, $actor);
            $input = Validator::make($input, RegisterFields::rules($kind, (bool) $record))->validate();
            $requestHash = $this->guard->hash(Arr::except($input, ['request_key']));
            if (! $record) {
                $existing = IsmsRecord::where('client_module_id', $module->id)->where('kind', $kind)->where('request_key', $input['request_key'])->first();
                if ($existing) {
                    abort_unless(hash_equals($existing->request_hash, $requestHash), 409, 'Upload key already used for another record.');

                    return $existing;
                }
            } else {
                $record = IsmsRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();
                abort_unless($record->client_module_id === $module->id && $record->kind === $kind, 404);
                abort_if($record->version !== (int) $input['version'] || $record->status === 'in_review', 409, 'Record changed or is submitted; reload or return it for changes.');
            }
            $sources = $this->guard->sources($module);
            abort_unless($sources['company_revision_id'] === (int) $input['company_revision_id'] && $sources['activation_id'] === (int) $input['activation_id'], 409, 'Approved sources changed. Reload the form.');
            $owner = $this->guard->user($module, (int) $input['owner_user_id']);
            $fields = Arr::only($input, ['title', 'owner_user_id', ...array_keys(RegisterFields::fields($kind))]);
            $fields['owner_user_id'] = $owner->id;
            $fields['owner_name'] = $owner->name;
            $deps = [];
            $scores = [];
            $method = null;
            if ($kind !== 'assets') {
                $method = $this->guard->method($module);
                abort_unless($method->id === (int) $input['method_id'], 409, 'Risk criteria changed after the form opened.');
            }
            foreach (RegisterFields::ratings($kind) as $prefix) {
                foreach (['likelihood', 'c', 'i', 'a'] as $key) {
                    $fields[$prefix.$key] = (int) $input[$prefix.$key];
                } $key = match ($prefix) {
                    'inherent_' => 'inherent','current_' => 'current','target_' => 'target',default => 'observed'
                };
                $scores[$key] = $this->guard->score($fields, $prefix);
            }
            if ($method) {
                $scores['band'] = $this->guard->band($method, $scores['current'] ?? $scores['target'] ?? $scores['observed']);
            }
            if ($kind === 'risks') {
                $fields['asset_ids'] = array_map('intval', $input['asset_ids']);
                foreach ($fields['asset_ids'] as $id) {
                    $deps[] = $this->guard->dependency($this->guard->expected($module, $id, 'assets', $input['dependency_revisions'] ?? []), 'asset');
                }
            }
            $parent = null;
            $related = null;
            if (in_array($kind, ['treatments', 'observations'], true)) {
                $parent = $this->guard->expected($module, (int) $input['parent_id'], 'risks', $input['dependency_revisions'] ?? []);
                if ($record && $record->parent_id !== $parent->id) {
                    throw ValidationException::withMessages(['parent_id' => 'Create a new record for a different risk; approved evidence cannot be reparented.']);
                }
                $fields['parent_id'] = $parent->id;
                $deps[] = $this->guard->dependency($parent, 'risk');
            }
            if ($kind === 'treatments') {
                $fields['control_keys'] = $input['control_keys'] ?? [];
                $this->controls($module, $fields['control_keys']);
            }
            if ($kind === 'observations') {
                $related = $this->guard->expected($module, (int) $input['related_record_id'], 'treatments', $input['dependency_revisions'] ?? []);
                if ($record && $record->related_record_id !== $related->id) {
                    throw ValidationException::withMessages(['related_record_id' => 'Create a new observation for a different treatment.']);
                }
                abort_unless($related->approvedRevision->data['fields']['parent_id'] === $parent->id, 422, 'Treatment belongs to another risk.');
                $fields['related_record_id'] = $related->id;
                $deps[] = $this->guard->dependency($related, 'treatment');
                $execution = DB::table('treatment_updates')->where('record_id', $related->id)->where('revision_id', $related->approved_revision_id)->latest('id')->first();
                if (! $execution || $execution->execution_state !== 'implemented' || $input['observed_at'] < $execution->observed_at) {
                    throw ValidationException::withMessages(['evidence_reference' => 'Record implemented treatment evidence before a post-treatment observation.']);
                } $fields['execution_update_id'] = $execution->id;
            }
            $data = ['fields' => $fields, 'scores' => $scores, 'sources' => $sources, 'method_id' => $method?->id, 'dependencies' => $deps];
            $hash = $this->guard->hash($data);
            if ($record && hash_equals($record->latestRevision->content_hash, $hash)) {
                throw ValidationException::withMessages(['record' => 'No content or source changed.']);
            }
            $before = $record?->latestRevision?->data;
            if (! $record) {
                $record = IsmsRecord::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'kind' => $kind, 'title' => $fields['title'], 'owner_user_id' => $owner->id, 'data' => $data, 'request_key' => $input['request_key'], 'request_hash' => $requestHash]);
            }
            $rev = $record->revisions()->create(['client_id' => $module->client_id, 'number' => ((int) $record->revisions()->max('number')) + 1, 'data' => $data, 'content_hash' => $hash, 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
            $record->update(['title' => $fields['title'], 'owner_user_id' => $owner->id, 'parent_id' => $parent?->id, 'related_record_id' => $related?->id, 'method_id' => $method?->id, 'data' => $data, 'latest_revision_id' => $rev->id, 'version' => $record->version + 1, 'status' => 'draft']);
            foreach ($deps as $dep) {
                DB::table('isms_record_links')->insert(['revision_id' => $rev->id, 'target_record_id' => $dep['record_id'], 'target_revision_id' => $dep['revision_id'], 'relation' => $dep['relation']]);
            }
            $this->guard->event($module, $actor, 'record', $record->id, 'saved', $input['change_reason'], ['revision_id' => $rev->id, 'before' => $before, 'after' => $data]);

            return $record;
        }, 3);
    }

    public function decide(ClientModule $module, IsmsRecord $record, ClientUser $actor, array $input, string $action): void
    {
        DB::transaction(function () use ($module, $record, $actor, $input, $action): void {
            $mode = $action === 'submit' ? 'edit' : ($record->kind === 'treatments' ? 'decision' : 'approve');
            [$module,$actor] = $this->guard->lock($module, $actor, $mode);
            $record = IsmsRecord::whereKey($record->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $rev = $record->latestRevision;
            $this->exact($record, $input);
            if ($record->kind === 'treatments' && $action !== 'submit') {
                if ($action === 'return') {
                    $dependency = collect($rev->data['dependencies'])->firstWhere('relation', 'risk');
                    $pinned = IsmsRevision::whereKey($dependency['revision_id'] ?? 0)->where('client_id', $module->client_id)->where('record_id', $rev->data['fields']['parent_id'])->first();
                    abort_unless(($pinned?->data['fields']['owner_user_id'] ?? null) === $actor->id || app(ComplianceAccess::class)->canApprove($module, $actor), 403);
                } else {
                    $risk = $this->guard->approved($module, $rev->data['fields']['parent_id'], 'risks');
                    abort_unless($risk->approvedRevision->data['fields']['owner_user_id'] === $actor->id, 403, 'The named risk owner authorises this treatment plan.');
                }
            }
            if ($action === 'return') {
                abort_unless($record->status === 'in_review', 409);
                $record->update(['status' => 'draft', 'version' => $record->version + 1]);
            } else {
                $this->guard->current($module, $rev->data);
                if ($record->kind === 'treatments') {
                    $this->controls($module, $rev->data['fields']['control_keys']);
                }
                if ($action === 'submit') {
                    abort_unless($record->status === 'draft', 409);
                    $record->update(['status' => 'in_review', 'version' => $record->version + 1]);
                } else {
                    abort_unless($record->status === 'in_review', 409);
                    DB::table('isms_decisions')->insert(['revision_id' => $rev->id, 'content_hash' => $rev->content_hash, 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                    $record->update(['status' => 'approved', 'approved_revision_id' => $rev->id, 'version' => $record->version + 1]);
                }
            }
            $this->guard->event($module, $actor, 'record', $record->id, $action, $input['reason'] ?? 'Named client '.$action.' of exact revision.', ['revision_id' => $rev->id, 'hash' => $rev->content_hash]);
        }, 3);
    }

    public function exact(IsmsRecord $record, array $input): void
    {
        abort_unless($record->version === (int) $input['version'] && $record->latest_revision_id === (int) $input['revision_id'] && hash_equals($record->latestRevision->content_hash, $input['content_hash']), 409, 'The record changed. Review its exact current revision.');
    }

    public function controls(ClientModule $module, array $keys): void
    {
        $workspace = SoaWorkspace::where('client_module_id', $module->id)->first();
        foreach ($keys as $key) {
            $entry = $workspace?->entries()->where('control_key', $key)->first();
            if (! $entry || $entry->control_key !== $key || $entry->applicability === 'exclude') {
                throw ValidationException::withMessages(['control_keys' => 'Choose necessary controls from this programme; resolve any proposed exclusion first.']);
            }
        }
    }
}
