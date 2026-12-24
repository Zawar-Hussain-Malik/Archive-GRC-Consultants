<?php

namespace App\Services\Compliance\Learning;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\LearningRequirement;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LearningRequirementWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    private function profile(ClientModule $module, array $input): array
    {
        $rules = ['title' => ['required', 'string', 'max:255'], 'person_name' => ['required_unless:acknowledgement_mode,portal', 'nullable', 'string', 'max:255'], 'person_reference' => ['required', 'string', 'max:255'], 'role_name' => ['required', 'string', 'max:255'], 'owner_user_id' => ['required', 'integer'], 'authority_user_id' => ['required', 'integer'], 'participant_user_id' => ['required_if:acknowledgement_mode,portal', 'nullable', 'integer', 'min:1'], 'acknowledgement_mode' => ['required', 'in:not_required,portal,external'], 'policy_document_id' => ['required_unless:acknowledgement_mode,not_required', 'nullable', 'integer', 'min:1']];
        foreach (['responsibilities', 'competence_need', 'assessment_criteria', 'planned_action', 'assessment_method', 'awareness_topics', 'assessor_competence', 'acknowledgement_basis', 'review_basis', 'authority_role', 'authority_basis'] as $field) {
            $rules[$field] = ['required', 'string', 'max:5000'];
        }
        $rules += ['first_review_due' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'], 'cadence' => ['required', 'in:once,days,weeks,months,years'], 'interval' => ['required', 'integer', 'min:1', 'max:365'], 'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())], 'remind_days_before' => ['required', 'integer', 'min:0', 'max:90']];
        $data = Validator::make($input, $rules)->validate();
        if ($data['cadence'] === 'once' && (int) $data['interval'] !== 1) {
            throw ValidationException::withMessages(['interval' => 'Use interval 1 for a one-time review.']);
        }
        $owner = $this->guard->user($module, (int) $data['owner_user_id']);
        $data['owner_user_id'] = $owner->id;
        $data['owner_name'] = $owner->name;
        $authority = $this->authority($module, (int) $data['authority_user_id']);
        $data['authority_user_id'] = $authority->id;
        $data['authority_name'] = $authority->name;
        $data['document'] = $data['acknowledgement_mode'] === 'not_required' ? null : app(LearningSource::class)->policy($module, (int) $data['policy_document_id']);
        unset($data['policy_document_id']);
        if ($data['acknowledgement_mode'] === 'portal') {
            $participant = $this->guard->user($module, (int) $data['participant_user_id']);
            $data['participant_user_id'] = $participant->id;
            $data['person_name'] = $participant->name;
        } else {
            $data['participant_user_id'] = null;
        }
        $data['interval'] = (int) $data['interval'];
        $data['remind_days_before'] = (int) $data['remind_days_before'];
        $this->calendar->cutoff($data['first_review_due'], $data['timezone']);

        return $data;
    }

    public function authority(ClientModule $module, int $id): ClientUser
    {
        $user = $module->client->clientUsers()->whereKey($id)->where('is_active', true)->first();
        if (! $user || ! app(ComplianceAccess::class)->canApprove($module, $user)) {
            throw ValidationException::withMessages(['authority_user_id' => 'Select an active client approver with a recorded business mandate for this scope.']);
        }

        return $user;
    }

    public function create(ClientModule $module, ClientUser $actor, array $input): LearningRequirement
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $data = $this->profile($module, $input);
            $hash = $this->guard->hash($data);
            $existing = LearningRequirement::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Creation key already used for different scope facts.');

                return $existing;
            }
            $requirement = LearningRequirement::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => $data['title'], 'request_key' => $meta['request_key'], 'request_hash' => $hash])->fresh();
            $this->revision($module, $actor, $requirement, $data, $meta['reason']);
            $this->guard->event($module, $actor, 'requirement', $requirement->id, 'created', $meta['reason'], ['after' => $requirement->fresh()->toArray()]);

            return $requirement->fresh();
        });
    }

    private function revision(ClientModule $module, ClientUser $actor, LearningRequirement $requirement, array $data, string $reason): void
    {
        $data['sources'] = $this->guard->sources($module);
        LearningAssessment::limit($data);
        $revision = $requirement->revisions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'company_revision_id' => $data['sources']['company_revision_id'], 'activation_id' => $data['sources']['activation_id'], 'document_id' => $data['document']['id'] ?? null, 'document_revision_id' => $data['document']['revision_id'] ?? null, 'document_hash' => $data['document']['hash'] ?? null, 'number' => $requirement->revisions()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'reason' => $reason, 'created_by' => $actor->id, 'created_by_name' => $actor->name]);
        $requirement->fill(['title' => $data['title'], 'status' => 'draft', 'latest_revision_id' => $revision->id])->save();
    }

    public function action(ClientModule $module, ClientUser $actor, LearningRequirement $requirement, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $requirement, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, in_array($action, ['approve', 'return', 'retire'], true) ? 'approve' : 'edit');
            $requirement = LearningRequirement::whereKey($requirement->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $revision = $requirement->latestRevision;
            abort_unless($requirement->version === (int) $meta['version'] && $requirement->latest_revision_id === (int) $meta['revision_id'] && hash_equals($revision->content_hash, $meta['content_hash']), 409, 'Learning requirement profile changed. Reload the exact revision.');
            abort_if($requirement->lifecycle === 'retired', 409, 'Retired scope records retain history and cannot publish new profile changes.');
            $before = $this->state($requirement);
            if ($action === 'save') {
                abort_if($requirement->status === 'in_review', 409, 'Return the submitted profile before editing.');
                $this->revision($module, $actor, $requirement, $this->profile($module, $input), $meta['reason']);
            } elseif ($action === 'submit' || $action === 'approve') {
                abort_unless($requirement->status === ($action === 'submit' ? 'draft' : 'in_review'), 409);
                abort_unless($revision->data['sources'] === $this->guard->sources($module) && hash_equals($revision->content_hash, $this->guard->hash($revision->data)), 409, 'Company/scope or saved profile changed. Save a new draft against current sources and review it.');
                $this->guard->user($module, $revision->data['owner_user_id']);
                $this->authority($module, $revision->data['authority_user_id']);
                abort_unless($revision->newQuery()->whereKey($revision->id)->currentSource()->exists(), 409, 'Company, scope or exact policy source changed. Save and review a new requirement.');
                if ($revision->document_id) {
                    app(LearningSource::class)->policy($module, $revision->document_id);
                }
                if ($revision->data['acknowledgement_mode'] === 'portal') {
                    $this->guard->user($module, $revision->data['participant_user_id']);
                }
                $requirement->status = $action === 'submit' ? 'in_review' : 'approved';
                if ($action === 'approve') {
                    $revision->fill(['approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                    $requirement->approved_revision_id = $revision->id;
                }
            } elseif ($action === 'return') {
                abort_unless($requirement->status === 'in_review', 409);
                $requirement->status = 'draft';
            } elseif (in_array($action, ['pause', 'resume', 'retire'], true)) {
                abort_unless($requirement->approved_revision_id && in_array($requirement->lifecycle, $action === 'resume' ? ['paused'] : ['active', 'paused'], true), 409);
                $requirement->lifecycle = match ($action) {
                    'pause' => 'paused', 'resume' => 'active', 'retire' => 'retired'
                };
            } else {
                abort(404);
            }
            $requirement->version++;
            $requirement->save();
            if ($action === 'approve' || $action === 'resume') {
                app(LearningRunner::class)->reconcile($module, $requirement, $actor);
                app(LearningRunner::class)->materialise($module, $requirement->fresh());
            }
            $saved = $requirement->fresh();
            $this->guard->event($module, $actor, 'requirement', $requirement->id, $action, $meta['reason'], ['before' => $before, 'after' => $this->state($saved), 'revision' => $saved->latestRevision->only(['id', 'number', 'content_hash', 'company_revision_id', 'activation_id', 'document_id', 'document_revision_id', 'document_hash'])]);
        });
    }

    private function state(LearningRequirement $r): array
    {
        return $r->only(['id', 'title', 'status', 'lifecycle', 'version', 'latest_revision_id', 'approved_revision_id']);
    }
}
