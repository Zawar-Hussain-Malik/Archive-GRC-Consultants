<?php

namespace App\Services\Compliance\Learning;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\LearningPeriod;
use App\Models\LearningRequirement;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Throwable;

class LearningRunner
{
    public function __construct(private TaskCalendar $calendar) {}

    public function runModule(ClientModule $module): bool
    {
        $this->reconcile($module);
        $success = true;
        LearningRequirement::where('client_module_id', $module->id)->where('lifecycle', 'active')->whereNotNull('approved_revision_id')->with('approvedRevision')->orderBy('id')->chunkById(50, function ($requirements) use ($module, &$success) {
            foreach ($requirements as $requirement) {
                if (! $this->materialise($module, $requirement)) {
                    $success = false;
                }
            }
        });

        return $success;
    }

    public function reconcile(ClientModule $module, ?LearningRequirement $requirement = null, ?ClientUser $actor = null): void
    {
        $periods = LearningPeriod::where('client_module_id', $module->id)->whereIn('status', ['open', 'in_review'])->when($requirement, fn ($q) => $q->where('requirement_id', $requirement->id))->whereNotIn('id', LearningPeriod::where('client_module_id', $module->id)->currentSource()->select('id'))->with('task', 'latestSubmission')->orderBy('id')->limit(100)->get();
        foreach ($periods as $period) {
            $period->fill(['status' => 'superseded', 'version' => $period->version + 1])->save();
            if ($period->latestSubmission?->status === 'in_review') {
                $period->latestSubmission->update(['status' => 'superseded']);
            }
            if ($period->task && in_array($period->task->status, ['open', 'in_review', 'blocked'], true)) {
                $period->task->update(['status' => 'superseded', 'version' => $period->task->version + 1]);
                $this->event($module, 'task', $period->task->id, 'learning_source_superseded', 'A requirement, company/scope or exact policy source changed; pending learning work is superseded without completion.', ['period_id' => $period->id, 'revision_id' => $period->revision_id], $actor);
            }
            $this->event($module, 'learning_period', $period->id, 'source_superseded', 'Review current requirement and exact policy sources through their own obligation.', ['revision_id' => $period->revision_id], $actor);
        }
    }

    public function materialise(ClientModule $module, LearningRequirement $requirement): bool
    {
        if ($module->access_status !== 'granted' || $module->client->status === 'archived' || $requirement->lifecycle !== 'active' || ! $requirement->approved_revision_id) {
            return true;
        }
        try {
            DB::transaction(function () use ($module, $requirement) {
                $revision = $requirement->approvedRevision()->lockForUpdate()->firstOrFail();
                $data = $revision->data;
                app(LearningSource::class)->assertCurrent($module, $revision);
                app(RegisterGuard::class)->user($module, $data['owner_user_id']);
                app(LearningRequirementWorkflow::class)->authority($module, $data['authority_user_id']);
                if ($data['acknowledgement_mode'] === 'portal') {
                    app(RegisterGuard::class)->user($module, $data['participant_user_id']);
                }
                if (! $revision->approved_at || ! hash_equals($revision->content_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)))) {
                    throw new \RuntimeException('Learning requirement profile integrity mismatch.');
                }
                $horizon = now($data['timezone'])->addDays(max(30, $data['remind_days_before']))->toDateString();
                for ($n = 0; $n < 100; $n++) {
                    $index = $revision->next_index;
                    if ($data['cadence'] === 'once' && $index > 0) {
                        break;
                    }
                    $date = $this->calendar->date($data['first_review_due'], $data['cadence'], $data['interval'], $index);
                    if ($index > 0 && $date > $horizon) {
                        break;
                    }
                    $calendar = $this->calendar->occurrence($date, $data['timezone']);
                    $origin = ['scheduled_due_date' => $date, 'calendar_adjustment' => $calendar['adjustment']];
                    $period = LearningPeriod::firstOrCreate(['revision_id' => $revision->id, 'sequence' => $index], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'requirement_id' => $requirement->id, 'revision_hash' => $revision->content_hash, 'owner_user_id' => $data['owner_user_id'], 'owner_name' => $data['owner_name'], 'assessor_basis' => $data['assessor_competence'], 'due_date' => $calendar['date'], 'due_at' => $calendar['cutoff'], 'origin' => $origin]);
                    $task = ComplianceTask::firstOrCreate(['learning_period_id' => $period->id], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => mb_substr('Assess learning: '.$data['title'], 0, 255), 'instructions' => 'Record actual participation, competence and awareness observations against the approved requirement, with any exact-policy acknowledgement. Planning, attendance and ordinary task completion cannot replace assessment.', 'owner_user_id' => $period->owner_user_id, 'owner_name' => $period->owner_name, 'due_date' => $period->due_date, 'due_at' => $calendar['cutoff'], 'timezone' => $data['timezone'], 'remind_days_before' => $data['remind_days_before'], 'origin' => ['kind' => 'learning_review', 'requirement_id' => $requirement->id, 'period_id' => $period->id, 'revision_id' => $revision->id, 'revision_hash' => $revision->content_hash, ...$origin]]);
                    if ($task->wasRecentlyCreated) {
                        $this->event($module, 'task', $task->id, 'issued', 'Learning requirement review obligation follows an approved profile; no actual review is claimed.', ['period_id' => $period->id, 'revision_id' => $revision->id, ...$origin]);
                    }
                    $revision->next_index++;
                    $revision->save();
                }
                if ($revision->generation_error) {
                    $revision->update(['generation_error' => null]);
                }
            });

            return true;
        } catch (Throwable $error) {
            if ($error instanceof DeadlockException || DB::transactionLevel() === 0) {
                throw $error;
            }
            report($error);
            $revision = $requirement->approvedRevision()->firstOrFail();
            $message = 'Learning requirement review generation blocked at period '.($revision->next_index + 1).'. Cursor and prior obligations retained. Review the profile/calendar or pause the scope; unrelated reminders continue.';
            if ($revision->generation_error !== $message) {
                $revision->update(['generation_error' => $message]);
                $this->event($module, 'requirement', $requirement->id, 'generation_blocked', $message, ['revision_id' => $revision->id, 'next_index' => $revision->next_index]);
            }

            return false;
        }
    }

    private function event(ClientModule $module, string $type, int $id, string $action, string $reason, array $metadata, ?ClientUser $actor = null): void
    {
        DB::table('isms_events')->insert(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_id' => $actor?->id, 'actor_name' => $actor?->name ?? 'Local learning scheduler', 'reason' => $reason, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
