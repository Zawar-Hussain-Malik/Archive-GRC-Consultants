<?php

namespace App\Services\Compliance\Metrics;

use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Models\ObjectivePeriod;
use App\Models\PerformanceObjective;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Throwable;

class ObjectiveRunner
{
    public function __construct(private TaskCalendar $calendar) {}

    public function runModule(ClientModule $module): bool
    {
        $success = true;
        PerformanceObjective::where('client_module_id', $module->id)->where('status', 'active')->orderBy('id')->chunkById(50, function ($objectives) use ($module, &$success) {
            foreach ($objectives as $objective) {
                if (! $this->materialise($module, $objective)) {
                    $success = false;
                }
            }
        });

        return $success;
    }

    public function materialise(ClientModule $module, PerformanceObjective $objective): bool
    {
        if ($module->access_status !== 'granted' || $module->client->status === 'archived' || $objective->status !== 'active') {
            return true;
        }
        try {
            DB::transaction(function () use ($module, $objective) {
                $objective = PerformanceObjective::whereKey($objective->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
                $data = $objective->data;
                if (! hash_equals($objective->content_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)))) {
                    throw new \RuntimeException('Approved definition integrity mismatch.');
                }
                $horizon = now($data['timezone'])->addDays(max(30, $data['remind_days_before']))->toDateString();
                for ($batch = 0; $batch < 100; $batch++) {
                    $index = $objective->next_index;
                    if ($data['cadence'] === 'once' && $index > 0) {
                        break;
                    }
                    $date = $this->calendar->date($data['first_due_date'], $data['cadence'], $data['interval'], $index);
                    if ($index > 0 && $date > $horizon) {
                        break;
                    }
                    $calendar = $this->calendar->occurrence($date, $data['timezone']);
                    $origin = ['scheduled_due_date' => $date, 'calendar_adjustment' => $calendar['adjustment']];
                    $period = ObjectivePeriod::firstOrCreate(['objective_id' => $objective->id, 'sequence' => $index], ['client_id' => $module->client_id, 'client_module_id' => $module->id, 'owner_user_id' => $data['owner_user_id'], 'owner_name' => $data['owner_name'], 'due_date' => $calendar['date'], 'due_at' => $calendar['cutoff'], 'origin' => $origin, 'definition_hash' => $objective->content_hash]);
                    $task = ComplianceTask::firstOrCreate(['objective_period_id' => $period->id], [
                        'client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => mb_substr('Measure: '.$objective->title, 0, 255),
                        'instructions' => 'Record actual measurement coverage, observation, value and evidence through the objective measurement workflow. Task completion cannot substitute for client review.',
                        'owner_user_id' => $period->owner_user_id, 'owner_name' => $period->owner_name, 'due_date' => $period->due_date, 'due_at' => $calendar['cutoff'], 'timezone' => $data['timezone'], 'remind_days_before' => $data['remind_days_before'],
                        'origin' => ['kind' => 'objective_measurement', 'objective_id' => $objective->id, 'period_id' => $period->id, 'definition_hash' => $objective->content_hash, ...$origin],
                    ]);
                    if ($task->wasRecentlyCreated) {
                        $this->event($module, 'task', $task->id, 'issued', 'Measurement obligation issued from approved objective '.$objective->id.'.', ['period_id' => $period->id, 'definition_hash' => $objective->content_hash, ...$origin]);
                    }
                    $objective->next_index++;
                    $objective->save();
                }
                if ($objective->generation_error) {
                    $objective->update(['generation_error' => null]);
                }
            });

            return true;
        } catch (Throwable $error) {
            if ($error instanceof DeadlockException || DB::transactionLevel() === 0) {
                throw $error;
            }
            report($error);
            $fresh = $objective->fresh();
            $message = 'Measurement generation blocked at period '.($fresh->next_index + 1).'. Cursor and prior obligations retained. Review the definition/calendar or pause this series; unrelated reminders continue.';
            if ($fresh->generation_error !== $message) {
                $fresh->update(['generation_error' => $message]);
                $this->event($module, 'objective', $objective->id, 'generation_blocked', $message, ['next_index' => $fresh->next_index]);
            }

            return false;
        }
    }

    private function event(ClientModule $module, string $type, int $id, string $action, string $reason, array $metadata): void
    {
        DB::table('isms_events')->insert(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_id' => null, 'actor_name' => 'Local objective scheduler', 'reason' => $reason, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
