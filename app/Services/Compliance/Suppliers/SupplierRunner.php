<?php

namespace App\Services\Compliance\Suppliers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\SupplierRecord;
use App\Models\SupplierReviewPeriod;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Throwable;

class SupplierRunner
{
    public function __construct(private TaskCalendar $calendar) {}

    public function runModule(ClientModule $module): bool
    {
        $this->reconcile($module);
        $success = true;
        SupplierRecord::where('client_module_id', $module->id)->where('lifecycle', 'active')->whereNotNull('approved_revision_id')->with('approvedRevision')->orderBy('id')->chunkById(50, function ($suppliers) use ($module, &$success) {
            foreach ($suppliers as $supplier) {
                if (! $this->materialise($module, $supplier)) {
                    $success = false;
                }
            }
        });

        return $success;
    }

    public function reconcile(ClientModule $module, ?SupplierRecord $supplier = null, ?ClientUser $actor = null): void
    {
        $periods = SupplierReviewPeriod::where('client_module_id', $module->id)->whereIn('status', ['open', 'in_review'])->when($supplier, fn ($q) => $q->where('supplier_id', $supplier->id))->whereDoesntHave('supplier', fn ($q) => $q->whereColumn('approved_revision_id', 'supplier_review_periods.revision_id'))->with('task', 'latestSubmission')->orderBy('id')->limit(100)->get();
        foreach ($periods as $period) {
            $period->fill(['status' => 'superseded', 'version' => $period->version + 1])->save();
            if ($period->latestSubmission?->status === 'in_review') {
                $period->latestSubmission->update(['status' => 'superseded']);
            }
            if ($period->task && in_array($period->task->status, ['open', 'in_review', 'blocked'], true)) {
                $period->task->update(['status' => 'superseded', 'version' => $period->task->version + 1]);
                $this->event($module, 'task', $period->task->id, 'supplier_source_superseded', 'A new approved supplier profile superseded this source review; this is not completion.', ['period_id' => $period->id, 'revision_id' => $period->revision_id], $actor);
            }
            $this->event($module, 'supplier_review_period', $period->id, 'source_superseded', 'Review the newly approved supplier profile through its own obligation.', ['revision_id' => $period->revision_id], $actor);
        }
    }

    public function materialise(ClientModule $module, SupplierRecord $supplier): bool
    {
        if ($module->access_status !== 'granted' || $module->client->status === 'archived' || $supplier->lifecycle !== 'active' || ! $supplier->approved_revision_id) {
            return true;
        }
        try {
            DB::transaction(function () use ($module, $supplier) {
                $revision = $supplier->approvedRevision()->lockForUpdate()->firstOrFail();
                $data = $revision->data;
                if (! $revision->approved_at || ! hash_equals($revision->content_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)))) {
                    throw new \RuntimeException('Supplier profile integrity mismatch.');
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
                    $period = SupplierReviewPeriod::firstOrCreate(['revision_id' => $revision->id, 'sequence' => $index], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'supplier_id' => $supplier->id, 'revision_hash' => $revision->content_hash, 'owner_user_id' => $data['owner_user_id'], 'owner_name' => $data['owner_name'], 'due_date' => $calendar['date'], 'due_at' => $calendar['cutoff'], 'origin' => $origin]);
                    $task = ComplianceTask::firstOrCreate(['supplier_review_period_id' => $period->id], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => mb_substr('Review supplier: '.$data['supplier_name'], 0, 255), 'instructions' => 'Perform and record an actual supplier assessment against the approved profile and requirements. Profile approval and ordinary task completion do not substitute for the source review.', 'owner_user_id' => $period->owner_user_id, 'owner_name' => $period->owner_name, 'due_date' => $period->due_date, 'due_at' => $calendar['cutoff'], 'timezone' => $data['timezone'], 'remind_days_before' => $data['remind_days_before'], 'origin' => ['kind' => 'supplier_review', 'supplier_id' => $supplier->id, 'period_id' => $period->id, 'revision_id' => $revision->id, 'revision_hash' => $revision->content_hash, ...$origin]]);
                    if ($task->wasRecentlyCreated) {
                        $this->event($module, 'task', $task->id, 'issued', 'Supplier review obligation follows an approved profile; no actual review is claimed.', ['period_id' => $period->id, 'revision_id' => $revision->id, ...$origin]);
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
            $revision = $supplier->approvedRevision()->firstOrFail();
            $message = 'Supplier review generation blocked at period '.($revision->next_index + 1).'. Cursor and prior obligations retained. Review the profile/calendar or pause the supplier; unrelated reminders continue.';
            if ($revision->generation_error !== $message) {
                $revision->update(['generation_error' => $message]);
                $this->event($module, 'supplier', $supplier->id, 'generation_blocked', $message, ['revision_id' => $revision->id, 'next_index' => $revision->next_index]);
            }

            return false;
        }
    }

    private function event(ClientModule $module, string $type, int $id, string $action, string $reason, array $metadata, ?ClientUser $actor = null): void
    {
        DB::table('isms_events')->insert(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_id' => $actor?->id, 'actor_name' => $actor?->name ?? 'Local supplier review scheduler', 'reason' => $reason, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
