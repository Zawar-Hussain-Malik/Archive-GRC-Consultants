<?php

namespace App\Services\Compliance\Tasks;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\EvidenceItem;
use App\Models\PortalNotification;
use App\Models\TaskSchedule;
use App\Services\Compliance\AccessReviews\AccessReviewRunner;
use App\Services\Compliance\Learning\LearningRunner;
use App\Services\Compliance\Metrics\ObjectiveRunner;
use App\Services\Compliance\Suppliers\SupplierRunner;
use Carbon\CarbonImmutable;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Throwable;

class TaskRunner
{
    public function __construct(private TaskCalendar $calendar) {}

    public function runModule(ClientModule $module): bool
    {
        return DB::transaction(function () use ($module) {
            $module = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
            $module->setRelation('client', $module->client()->lockForUpdate()->first());
            if (! $this->enabled($module)) {
                return true;
            }
            $this->evidence($module);
            $success = app(ObjectiveRunner::class)->runModule($module);
            if (! app(SupplierRunner::class)->runModule($module)) {
                $success = false;
            }
            if (! app(AccessReviewRunner::class)->runModule($module)) {
                $success = false;
            }
            if (! app(LearningRunner::class)->runModule($module)) {
                $success = false;
            }
            TaskSchedule::where('client_module_id', $module->id)->where('status', 'active')->orderBy('id')->chunkById(50, function ($schedules) use ($module, &$success) {
                foreach ($schedules as $schedule) {
                    if (! $this->materialise($module, $schedule)) {
                        $success = false;
                    }
                }
            });
            $this->remind($module);

            return $success;
        });
    }

    private function enabled(ClientModule $module): bool
    {
        return $module->module->code === 'iso27001' && $module->access_status === 'granted' && $module->client && ! $module->client->trashed() && $module->client->status !== 'archived';
    }

    /** Caller holds the programme lock; a bad series cannot roll back unrelated work. */
    public function materialise(ClientModule $module, TaskSchedule $schedule): bool
    {
        if (! $this->enabled($module)) {
            return true;
        }
        try {
            DB::transaction(fn () => $this->issue($module, $schedule));

            return true;
        } catch (Throwable $error) {
            if ($error instanceof DeadlockException || DB::transactionLevel() === 0) {
                throw $error;
            }
            report($error);
            $fresh = TaskSchedule::whereKey($schedule->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $message = 'Generation stopped at period '.($fresh->next_index + 1).'. The last batch was rolled back and its cursor preserved. Review this series or pause it and create a replacement; other work continues.';
            if ($fresh->generation_error !== $message) {
                $fresh->update(['generation_error' => $message]);
                $this->log($module, 'task_schedule', $fresh->id, 'generation_blocked', $message, ['next_index' => $fresh->next_index]);
            }

            return false;
        }
    }

    private function issue(ClientModule $module, TaskSchedule $schedule): void
    {
        $schedule = TaskSchedule::whereKey($schedule->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
        if ($schedule->status !== 'active') {
            return;
        }
        $horizon = now($schedule->timezone)->addDays(max(30, $schedule->remind_days_before))->toDateString();
        for ($n = 0; $n < 100; $n++) {
            $index = $schedule->next_index;
            if ($schedule->cadence === 'once' && $index > 0) {
                break;
            }
            $date = $this->calendar->date($schedule->anchor_date->toDateString(), $schedule->cadence, $schedule->interval, $index);
            $year = (int) strstr($date, '-', true);
            if ($index > 0 && ($year > (int) substr($horizon, 0, 4) || $date > $horizon)) {
                break;
            }
            $period = $this->calendar->occurrence($date, $schedule->timezone);
            $origin = ['kind' => 'schedule', 'revision_id' => $schedule->current_revision_id, 'sequence' => $index, 'anchor' => $schedule->anchor_date->toDateString(), 'scheduled_due_date' => $date, 'calendar_adjustment' => $period['adjustment']];
            $task = ComplianceTask::firstOrCreate(['schedule_id' => $schedule->id, 'sequence' => $index], [
                'client_id' => $module->client_id, 'client_module_id' => $module->id, 'schedule_revision_id' => $schedule->current_revision_id,
                'title' => $schedule->title, 'instructions' => $schedule->instructions, 'owner_user_id' => $schedule->owner_user_id, 'owner_name' => $schedule->owner_name,
                'due_date' => $period['date'], 'due_at' => $period['cutoff'], 'timezone' => $schedule->timezone, 'remind_days_before' => $schedule->remind_days_before, 'origin' => $origin,
            ]);
            if ($task->wasRecentlyCreated) {
                $this->log($module, 'task', $task->id, 'issued', 'Issued from the exact schedule revision.', ['origin' => $origin, 'due_date' => $period['date'], 'timezone' => $task->timezone, 'owner_id' => $task->owner_user_id]);
                if ($period['adjustment']) {
                    $this->log($module, 'task', $task->id, 'calendar_adjusted', $period['adjustment'], ['scheduled_due_date' => $date, 'issued_due_date' => $period['date'], 'timezone' => $task->timezone]);
                }
            }
            $schedule->next_index++;
            $schedule->save();
        }
        if ($schedule->generation_error) {
            $schedule->update(['generation_error' => null]);
        }
    }

    private function evidence(ClientModule $module): void
    {
        ComplianceTask::where('client_module_id', $module->id)->whereNotNull('evidence_revision_id')->whereIn('status', ['open', 'in_review', 'blocked'])->with('evidenceItem')->orderBy('id')->chunkById(100, function ($tasks) use ($module) {
            foreach ($tasks as $task) {
                if ($task->evidenceItem?->approved_revision_id !== $task->evidence_revision_id) {
                    $task->update(['status' => 'superseded', 'version' => $task->version + 1]);
                    $this->log($module, 'task', $task->id, 'source_superseded', 'Evidence approval was replaced or withdrawn; this is not a completion claim.', ['revision_id' => $task->evidence_revision_id, 'replacement_id' => $task->evidenceItem?->approved_revision_id]);
                }
            }
        });
        EvidenceItem::where('client_module_id', $module->id)->whereNotNull('approved_revision_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('compliance_tasks')->whereColumn('evidence_revision_id', 'evidence_items.approved_revision_id'))
            ->with('approvedRevision')->orderBy('id')->chunkById(100, function ($items) use ($module) {
                $ids = $items->map(fn ($item) => $item->approvedRevision?->data['owner_user_id'])->filter()->unique();
                $owners = ClientUser::where('client_id', $module->client_id)->whereIn('id', $ids)->get()->keyBy('id');
                foreach ($items as $item) {
                    $revision = $item->approvedRevision;
                    if (! $revision) {
                        continue;
                    }$data = $revision->data;
                    $owner = $owners[$data['owner_user_id']] ?? null;
                    if (! $owner) {
                        continue;
                    }
                    $timezone = config('app.timezone', 'UTC');
                    $issue = null;
                    try {
                        $cutoff = $this->calendar->cutoff($data['review_due'], $timezone);
                    } catch (Throwable) {
                        $cutoff = CarbonImmutable::parse('9999-12-31 23:59:59', 'UTC');
                        $issue = 'The approved evidence review date has no supported end-of-day cutoff. Revise and approve a supported date through the source evidence workflow. This task is blocked, not completed.';
                    }
                    $origin = ['kind' => 'evidence_review', 'item_id' => $item->id, 'revision_id' => $revision->id, 'revision_number' => $revision->number, 'content_hash' => $revision->content_hash, 'calendar_issue' => $issue];
                    $task = ComplianceTask::firstOrCreate(['evidence_revision_id' => $revision->id], [
                        'client_id' => $module->client_id, 'client_module_id' => $module->id, 'evidence_item_id' => $item->id, 'title' => mb_substr('Review evidence: '.$data['title'], 0, 255),
                        'instructions' => 'Review the exact approved release, scope, period and suitability. Use the evidence revision/approval workflow to change its baseline; task completion cannot renew evidence.',
                        'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $data['review_due'], 'due_at' => $cutoff, 'timezone' => $timezone, 'remind_days_before' => 7,
                        'status' => $issue ? 'blocked' : 'open', 'origin' => $origin,
                    ]);
                    if ($task->wasRecentlyCreated) {
                        $this->log($module, 'task', $task->id, $issue ? 'calendar_blocked' : 'issued', $issue ?? 'Review obligation follows the current approved evidence release.', ['origin' => $origin, 'due_date' => $data['review_due'], 'owner_id' => $owner->id]);
                    }
                }
            });
    }

    private function remind(ClientModule $module): void
    {
        ComplianceTask::where('client_module_id', $module->id)->outstanding()->with('owner', 'evidenceItem', 'supplierPeriod.supplier', 'accessPeriod.scope', 'learningPeriod.requirement')->orderBy('id')->chunkById(100, function ($tasks) use ($module) {
            $reviews = [];
            foreach ($tasks as $task) {
                $today = now($task->timezone)->toDateString();
                if ($task->status === 'blocked') {
                    $stage = 'calendar_issue';
                } else {
                    $start = CarbonImmutable::parse($task->due_date->toDateString(), 'UTC')->subDays($task->remind_days_before)->toDateString();
                    if ($task->status !== 'in_review' && $today < $start) {
                        continue;
                    }
                    $stage = $task->isOverdue() ? 'overdue' : ($today === $task->due_date->toDateString() ? 'due' : 'upcoming');
                }
                if ($task->status === 'in_review') {
                    $reviews[] = [$task, $today, 'review_'.$stage];
                } elseif ($task->owner) {
                    $this->notify($module, $task, $task->owner, $today, $stage);
                }
            }
            if (! $reviews) {
                return;
            }
            ClientUser::where('client_id', $module->client_id)->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor'])
                ->where(fn ($q) => $q->where('role', 'account_owner')->orWhereExists(fn ($m) => $m->selectRaw('1')->from('client_module_members')->whereColumn('client_user_id', 'client_users.id')->where('client_module_id', $module->id)->where('role', 'approver')))
                ->orderBy('id')->chunkById(100, function ($approvers) use ($module, $reviews) {
                    foreach ($approvers as $recipient) {
                        foreach ($reviews as [$task,$today,$stage]) {
                            $this->notify($module, $task, $recipient, $today, $stage);
                        }
                    }
                });
        });
    }

    private function notify(ClientModule $module, ComplianceTask $task, ClientUser $recipient, string $today, string $stage): void
    {
        if (! $recipient->is_active || in_array($recipient->role, ['viewer', 'auditor'], true) || $recipient->client_id !== $module->client_id || ($recipient->notification_preferences['portal_updates'] ?? true) === false) {
            return;
        }
        $key = hash('sha256', json_encode([$task->id, $recipient->id, $task->getRawOriginal('due_at'), $today, $stage]));
        if (DB::table('compliance_task_reminders')->where('dedupe_key', $key)->exists()) {
            return;
        }
        $notice = PortalNotification::create(['client_user_id' => $recipient->id, 'client_module_id' => $module->id, 'type' => 'compliance_task', 'title' => mb_substr(($task->status === 'in_review' ? 'Completion review: ' : 'Compliance reminder: ').$task->title, 0, 255), 'body' => str_replace('_', ' ', $stage).' as of '.$today.' ('.$task->timezone.'). Due '.$task->due_date->toDateString().'. Open the record for current owner/status.', 'url' => route('portal.tasks.show', [$module, $task], false), 'data' => ['task_id' => $task->id, 'stage' => $stage, 'notice_date' => $today, 'due_date' => $task->due_date->toDateString()]]);
        DB::table('compliance_task_reminders')->insert(['task_id' => $task->id, 'client_user_id' => $recipient->id, 'dedupe_key' => $key, 'notice_date' => $today, 'stage' => $stage, 'portal_notification_id' => $notice->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function log(ClientModule $module, string $type, int $id, string $action, string $reason, array $metadata): void
    {
        DB::table('isms_events')->insert(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_name' => 'Local compliance scheduler', 'reason' => $reason, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
