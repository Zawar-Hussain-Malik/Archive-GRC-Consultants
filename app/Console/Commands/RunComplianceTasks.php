<?php

namespace App\Console\Commands;

use App\Models\ClientModule;
use App\Services\Compliance\Tasks\TaskRunner;
use Illuminate\Console\Command;

class RunComplianceTasks extends Command
{
    protected $signature = 'compliance:run-tasks';

    protected $description = 'Materialise compliance tasks, reconcile approved evidence reviews and write local in-app reminders.';

    public function handle(TaskRunner $runner): int
    {
        $failed = false;
        $count = 0;
        ClientModule::where('access_status', 'granted')->whereHas('module', fn ($q) => $q->where('code', 'iso27001'))->whereHas('client', fn ($q) => $q->where('status', '!=', 'archived'))->orderBy('id')->chunkById(50, function ($modules) use ($runner, &$failed, &$count) {
            foreach ($modules as $module) {
                try {
                    if (! $runner->runModule($module)) {
                        $failed = true;
                    }
                    $count++;
                } catch (\Throwable $e) {
                    $failed = true;
                    report($e);
                    $this->error('Programme '.$module->id.' task processing failed; its transaction rolled back and will retry.');
                }
            }
        });
        $this->info($count.' programmes processed locally. No email or external delivery.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
