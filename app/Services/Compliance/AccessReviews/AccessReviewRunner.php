<?php

namespace App\Services\Compliance\AccessReviews;

use App\Models\AccessReviewPeriod;
use App\Models\AccessReviewScope;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Throwable;

class AccessReviewRunner
{
    public function __construct(private TaskCalendar $calendar) {}

    public function runModule(ClientModule $module): bool
    {
        $this->reconcile($module);
        $success = true;
        AccessReviewScope::where('client_module_id', $module->id)->where('lifecycle', 'active')->whereNotNull('approved_revision_id')->with('approvedRevision')->orderBy('id')->chunkById(50, function ($scopes) use ($module, &$success) {
            foreach ($scopes as $scope) {
                if (! $this->materialise($module, $scope)) {
                    $success = false;
                }
            }
        });

        return $success;
    }

    public function reconcile(ClientModule $module, ?AccessReviewScope $scope = null, ?ClientUser $actor = null): void
    {
        $periods = AccessReviewPeriod::where('client_module_id', $module->id)->whereIn('status', ['open', 'in_review'])->when($scope, fn ($q) => $q->where('scope_id', $scope->id))->whereDoesntHave('scope', fn ($q) => $q->whereColumn('approved_revision_id', 'access_review_periods.revision_id'))->with('task', 'latestSubmission')->orderBy('id')->limit(100)->get();
        foreach ($periods as $period) {
            $period->fill(['status' => 'superseded', 'version' => $period->version + 1])->save();
            if ($period->latestSubmission?->status === 'in_review') {
                $period->latestSubmission->update(['status' => 'superseded']);
            }
            if ($period->task && in_array($period->task->status, ['open', 'in_review', 'blocked'], true)) {
                $period->task->update(['status' => 'superseded', 'version' => $period->task->version + 1]);
                $this->event($module, 'task', $period->task->id, 'scope_source_superseded', 'A new approved scope profile superseded this source review; this is not completion.', ['period_id' => $period->id, 'revision_id' => $period->revision_id], $actor);
            }
            $this->event($module, 'access_review_period', $period->id, 'source_superseded', 'Review the newly approved scope profile through its own obligation.', ['revision_id' => $period->revision_id], $actor);
        }
    }

    public function materialise(ClientModule $module, AccessReviewScope $scope): bool
    {
        if ($module->access_status !== 'granted' || $module->client->status === 'archived' || $scope->lifecycle !== 'active' || ! $scope->approved_revision_id) {
            return true;
        }
        try {
            DB::transaction(function () use ($module, $scope) {
                $revision = $scope->approvedRevision()->lockForUpdate()->firstOrFail();
                $data = $revision->data;
                if (! $revision->approved_at || ! hash_equals($revision->content_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)))) {
                    throw new \RuntimeException('Access scope profile integrity mismatch.');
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
                    $period = AccessReviewPeriod::firstOrCreate(['revision_id' => $revision->id, 'sequence' => $index], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'scope_id' => $scope->id, 'revision_hash' => $revision->content_hash, 'owner_user_id' => $data['owner_user_id'], 'owner_name' => $data['owner_name'], 'due_date' => $calendar['date'], 'due_at' => $calendar['cutoff'], 'origin' => $origin]);
                    $task = ComplianceTask::firstOrCreate(['access_review_period_id' => $period->id], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => mb_substr('Review scope: '.$data['resource_name'], 0, 255), 'instructions' => 'Perform and record an actual scope assessment against the approved profile and requirements. Profile approval and ordinary task completion do not substitute for the source review.', 'owner_user_id' => $period->owner_user_id, 'owner_name' => $period->owner_name, 'due_date' => $period->due_date, 'due_at' => $calendar['cutoff'], 'timezone' => $data['timezone'], 'remind_days_before' => $data['remind_days_before'], 'origin' => ['kind' => 'scope_review', 'scope_id' => $scope->id, 'period_id' => $period->id, 'revision_id' => $revision->id, 'revision_hash' => $revision->content_hash, ...$origin]]);
                    if ($task->wasRecentlyCreated) {
                        $this->event($module, 'task', $task->id, 'issued', 'Access scope review obligation follows an approved profile; no actual review is claimed.', ['period_id' => $period->id, 'revision_id' => $revision->id, ...$origin]);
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
            $revision = $scope->approvedRevision()->firstOrFail();
            $message = 'Access scope review generation blocked at period '.($revision->next_index + 1).'. Cursor and prior obligations retained. Review the profile/calendar or pause the scope; unrelated reminders continue.';
            if ($revision->generation_error !== $message) {
                $revision->update(['generation_error' => $message]);
                $this->event($module, 'scope', $scope->id, 'generation_blocked', $message, ['revision_id' => $revision->id, 'next_index' => $revision->next_index]);
            }

            return false;
        }
    }

    private function event(ClientModule $module, string $type, int $id, string $action, string $reason, array $metadata, ?ClientUser $actor = null): void
    {
        DB::table('isms_events')->insert(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_id' => $actor?->id, 'actor_name' => $actor?->name ?? 'Local scope review scheduler', 'reason' => $reason, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
