<?php

namespace App\Services\Compliance\Learning;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\LearningAcknowledgement;
use App\Models\LearningPeriod;
use App\Models\LearningRequirement;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LearningWorkflow
{
    public function __construct(private RegisterGuard $guard, private LearningAssessment $assessments, private LearningSource $sources, private TaskCalendar $calendar) {}

    public function action(ClientModule $module, ClientUser $actor, LearningRequirement $requirement, LearningPeriod $period, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $requirement, $period, $action, $input) {
            [$module,$actor] = $this->guard->lock($module, $actor, match ($action) {
                'save','submit','acknowledge' => 'decision','reassign' => 'edit',default => 'approve'
            });
            $requirement = LearningRequirement::whereKey($requirement->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $period = LearningPeriod::whereKey($period->id)->where('requirement_id', $requirement->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'submission_id' => ['nullable', 'integer', 'min:1'], 'content_hash' => ['nullable', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $sourceToken = Validator::make($input, ['period_id' => ['required', 'integer', 'min:1'], 'revision_id' => ['required', 'integer', 'min:1'], 'revision_hash' => ['required', 'string', 'size:64'], 'policy_revision_id' => ['nullable', 'integer', 'min:1'], 'policy_hash' => ['nullable', 'string', 'size:64']])->validate();
            abort_unless((int) $sourceToken['period_id'] === $period->id && (int) $sourceToken['revision_id'] === $period->revision_id && hash_equals($sourceToken['revision_hash'], $period->revision_hash) && (int) ($sourceToken['policy_revision_id'] ?? 0) === (int) ($period->revision->document_revision_id ?? 0) && hash_equals($sourceToken['policy_hash'] ?? '', $period->revision->document_hash ?? ''), 409, 'This form belongs to a different assessment or exact policy release. Reload the intended record.');
            $latest = $period->latestSubmission;
            abort_unless($period->version === (int) $meta['version'] && ($period->latest_submission_id ?? 0) === (int) ($meta['submission_id'] ?? 0) && hash_equals($latest?->content_hash ?? '', $meta['content_hash'] ?? ''), 409, 'Learning record changed. Reload exact source, acknowledgement and submission.');
            $task = ComplianceTask::where('learning_period_id', $period->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $current = $requirement->approved_revision_id === $period->revision_id && $period->revision()->currentSource()->exists();
            $revision = $period->revision;
            $profile = $revision->data;
            $before = $this->state($period);
            if ($action !== 'withdraw') {
                abort_unless($current && hash_equals($period->revision_hash, $revision->content_hash), 409, 'Learning requirement or policy source superseded this obligation; no completion is claimed.');
                $this->sources->assertCurrent($module, $revision);
            }
            if (in_array($action, ['save', 'submit'], true)) {
                abort_unless($period->status === 'open', 409);
                abort_unless($period->owner_user_id === $actor->id, 403, 'Only the named assessor may prepare actual learning observations.');
                if ($action === 'save') {
                    $period->draft = $this->assessments->draft($input);
                } else {
                    $data = $this->assessments->complete($module, $profile, $input);
                    $data['assessor_user_id'] = $actor->id;
                    $data['assessor_name'] = $actor->name;
                    $data['assessor_basis'] = $period->assessor_basis ?? $profile['assessor_competence'];
                    LearningAssessment::limit($data);
                    $submission = $period->submissions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'requirement_id' => $requirement->id, 'revision_id' => $revision->id, 'number' => $period->submissions()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'submitted_by' => $actor->id, 'submitted_by_name' => $actor->name]);
                    $period->fill(['status' => 'in_review', 'latest_submission_id' => $submission->id, 'draft' => null]);
                    $task->status = 'in_review';
                }
            } elseif ($action === 'acknowledge') {
                abort_unless(in_array($period->status, ['open', 'in_review'], true) && $profile['acknowledgement_mode'] === 'portal', 409);
                abort_unless($actor->id === $profile['participant_user_id'], 403, 'Only the named participant can acknowledge their exact policy release.');
                abort_if($period->acknowledgement, 409, 'This participant already acknowledged this period and exact release.');
                Validator::make($input, ['confirm_read' => ['accepted'], 'confirm_understanding' => ['accepted']])->validate();
                $ack = ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'period_id' => $period->id, 'revision_id' => $revision->id, 'participant_user_id' => $actor->id, 'participant_name' => $actor->name, 'document_id' => $revision->document_id, 'document_revision_id' => $revision->document_revision_id, 'document_hash' => $revision->document_hash, 'requirement_hash' => $revision->content_hash, 'statement' => 'I confirm that I read this exact policy release and understand the responsibilities it describes. This acknowledgement is separate from demonstrated competence.', 'acknowledged_at' => now()->utc()->toDateTimeString()];
                LearningAcknowledgement::create([...$ack, 'content_hash' => $this->guard->hash($ack)]);
            } elseif ($action === 'approve') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $this->guard->user($module, $period->owner_user_id);
                $authority = app(LearningRequirementWorkflow::class)->authority($module, $profile['authority_user_id']);
                abort_unless($actor->id === $authority->id, 403, 'Only the named learning authority can approve this record.');
                $decision = Validator::make($input, ['confirm_authority' => ['accepted'], 'decision_basis' => ['required', 'string', 'max:5000']])->validate();
                abort_unless(hash_equals($latest->content_hash, $this->guard->hash($latest->data)) && $latest->data['requirement_hash'] === $revision->content_hash, 409, 'Actual learning content changed.');
                abort_unless(($latest->data['assessor_user_id'] ?? null) === $period->owner_user_id && ($latest->data['assessor_basis'] ?? null) === ($period->assessor_basis ?? $profile['assessor_competence']), 409, 'Assessor assignment or qualification basis changed. Return and resubmit the actual record.');
                $this->assessments->complete($module, $profile, $latest->data);
                $ack = null;
                if ($profile['acknowledgement_mode'] === 'portal') {
                    $this->guard->user($module, $profile['participant_user_id']);
                    $ack = $period->acknowledgement;
                    if (! $ack) {
                        throw ValidationException::withMessages(['acknowledgement' => 'The named participant must acknowledge this exact policy release before record approval.']);
                    }
                    $canonicalAck = [];
                    foreach (['client_id', 'client_module_id', 'period_id', 'revision_id', 'participant_user_id', 'participant_name', 'document_id', 'document_revision_id', 'document_hash', 'requirement_hash', 'statement', 'acknowledged_at'] as $key) {
                        $canonicalAck[$key] = $key === 'acknowledged_at' ? $ack->acknowledged_at->utc()->toDateTimeString() : $ack->$key;
                    }
                    abort_unless($ack->client_id === $module->client_id && $ack->client_module_id === $module->id && $ack->period_id === $period->id && $ack->revision_id === $revision->id && $ack->document_id === $revision->document_id && $ack->participant_user_id === $profile['participant_user_id'] && $ack->document_revision_id === $revision->document_revision_id && hash_equals($ack->requirement_hash, $revision->content_hash) && hash_equals($ack->document_hash, $revision->document_hash) && hash_equals($ack->content_hash, $this->guard->hash($canonicalAck)), 409, 'Acknowledgement integrity or exact source changed.');
                }
                if ($latest->data['needs_action']) {
                    $this->issue($module, $actor, $latest, $profile['timezone']);
                }
                $latest->fill(['status' => 'approved', 'decision' => 'recorded', 'decision_basis' => $decision['decision_basis'], 'decision_hash' => $this->guard->hash(['submission_hash' => $latest->content_hash, 'acknowledgement_hash' => $ack?->content_hash, 'decision_basis' => $decision['decision_basis'], 'authority_user_id' => $actor->id]), 'acknowledgement' => $ack?->toArray(), 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                $period->fill(['status' => 'approved', 'approved_submission_id' => $latest->id]);
                $task->fill(['status' => 'completed', 'completed_at' => now()]);
            } elseif ($action === 'return') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $latest->update(['status' => 'returned']);
                $period->fill(['status' => 'open', 'draft' => $latest->data]);
                $task->status = 'open';
            } elseif ($action === 'withdraw') {
                abort_unless($period->status === 'approved' && $period->approved_submission_id === $latest?->id, 409);
                $latest->update(['status' => 'withdrawn']);
                $period->fill(['status' => $current ? 'open' : 'superseded', 'approved_submission_id' => null, 'draft' => $current ? $latest->data : null]);
                $task->fill(['status' => $current ? 'open' : 'superseded', 'completed_at' => null]);
            } elseif ($action === 'reassign') {
                abort_unless($period->status === 'open', 409);
                $assignment = Validator::make($input, ['owner_user_id' => ['required', 'integer', 'min:1'], 'assessor_basis' => ['required', 'string', 'max:5000']])->validate();
                $owner = $this->guard->user($module, (int) $assignment['owner_user_id']);
                $period->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'assessor_basis' => $assignment['assessor_basis']]);
                $task->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
            } elseif ($action === 'cancel') {
                abort_unless($period->status === 'open' && ! $period->submissions()->exists() && ! $period->acknowledgement && ! array_filter($period->draft ?? [], fn ($v) => $v !== null && $v !== ''), 409, 'Only an unperformed obligation without observations or acknowledgement can be cancelled.');
                $period->status = 'cancelled';
                $task->status = 'cancelled';
            } else {
                abort(404);
            }
            $period->version++;
            $period->save();
            $task->version++;
            $task->save();
            $submission = $period->fresh()->latestSubmission;
            $acknowledgement = $period->fresh()->acknowledgement;
            $this->guard->event($module, $actor, 'learning_period', $period->id, $action, $meta['reason'], ['before' => $before, 'after' => $this->state($period), 'submission' => $submission?->only(['id', 'number', 'content_hash', 'status', 'decision_hash']), 'acknowledgement' => $acknowledgement?->only(['id', 'content_hash', 'document_revision_id', 'participant_user_id', 'acknowledged_at'])]);
            $this->guard->event($module, $actor, 'task', $task->id, 'learning_'.$action, $meta['reason'], ['period_id' => $period->id, 'after' => $task->toArray()]);
        });
    }

    private function state(LearningPeriod $p): array
    {
        return [...$p->only(['id', 'requirement_id', 'revision_id', 'revision_hash', 'owner_user_id', 'owner_name', 'status', 'version', 'latest_submission_id', 'approved_submission_id']), 'draft_hash' => $p->draft === null ? null : $this->guard->hash($p->draft)];
    }

    private function issue(ClientModule $module, ClientUser $actor, $submission, string $timezone): void
    {
        $data = $submission->data;
        $owner = $this->guard->user($module, $data['followup_owner_user_id']);
        $task = ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'learning_submission_id' => $submission->id, 'title' => mb_substr('Learning gap follow-up: '.$data['title'].' / '.$data['person_name'], 0, 255), 'instructions' => $data['followup_action'], 'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $data['followup_due_date'], 'due_at' => $this->calendar->cutoff($data['followup_due_date'], $timezone), 'timezone' => $timezone, 'remind_days_before' => 7, 'origin' => ['kind' => 'learning_followup', 'requirement_id' => $submission->requirement_id, 'period_id' => $submission->period_id, 'submission_id' => $submission->id, 'submission_hash' => $submission->content_hash]])->fresh();
        $this->guard->event($module, $actor, 'task', $task->id, 'issued', 'Owned follow-up from an approved actual learning gap; attendance and acknowledgement are not competence.', ['submission_id' => $submission->id, 'after' => $task->toArray()]);
    }
}
