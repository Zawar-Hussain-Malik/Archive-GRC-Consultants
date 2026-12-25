<?php

namespace App\Console\Commands;

use App\Services\Operations\PreflightReport;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class ApplicationPreflight extends Command
{
    protected $signature = 'app:preflight {--profile=local : local or production configuration checks} {--json : Emit only the redacted JSON report}';

    protected $description = 'Inspect configuration without changing records or services; manual release evidence remains unverified.';

    public function handle(PreflightReport $reports): int
    {
        $profile = $this->option('profile');
        if (! in_array($profile, ['local', 'production'], true)) {
            if ($this->option('json')) {
                $this->json(['format_version' => 1, 'error' => 'invalid_profile']);
            } else {
                $this->error('Profile must be local or production. No checks were run.');
            }

            return self::INVALID;
        }
        $report = $reports->build($profile);
        if ($this->option('json')) {
            $this->json($report);
        } else {
            $this->line('Profile: '.$profile.' | scope: configuration_only');
            $this->line('Verdict: '.$report['verdict']);
            foreach ([...$report['checks'], ...$report['manual_gates']] as $row) {
                $this->line($row['status'].' '.$row['id'].': '.$row['message']);
                if (array_key_exists('pending_count', $row)) {
                    $this->line('  Pending migrations: '.($row['pending_count'] ?? 'not verified'));
                }
                $this->line('  Next: '.$row['next_action']);
            }
            $this->line('Checks passed: '.$report['totals']['passed'].'; failed: '.$report['totals']['failed'].'; manual evidence not verified: '.$report['totals']['manual'].'.');
            $this->line('Exit status covers automated configuration checks only; not production approval.');
        }

        return $report['totals']['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function json(array $report): void
    {
        $this->output->writeln(json_encode($report, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
    }
}
