<?php

namespace App\Services\Compliance\Tasks;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class TaskCalendar
{
    public function date(string $anchor, string $cadence, int $interval, int $index): string
    {
        $date = CarbonImmutable::parse($anchor, 'UTC');
        $amount = $interval * $index;

        return (match ($cadence) {
            'once' => $date,'days' => $date->addDays($amount),'weeks' => $date->addWeeks($amount),'months' => $date->addMonthsNoOverflow($amount),'years' => $date->addYearsNoOverflow($amount),default => throw new \InvalidArgumentException('Invalid cadence')
        })->toDateString();
    }

    public function cutoff(string $date, string $timezone): CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || $date < '1000-01-01' || $date >= '9999-12-31') {
            throw ValidationException::withMessages(['due_date' => 'The end-of-day deadline is outside the supported database calendar.']);
        }
        $local = CarbonImmutable::parse($date, $timezone)->startOfDay();
        if ($local->toDateString() !== $date) {
            throw ValidationException::withMessages(['anchor_date' => 'This calendar date does not exist in the selected timezone.']);
        }

        return $local->addDay()->startOfDay()->utc();
    }

    /** Generated skipped civil dates roll forward visibly; no period is discarded. */
    public function occurrence(string $date, string $timezone): array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || $date < '1000-01-01' || $date >= '9999-12-31') {
            throw ValidationException::withMessages(['due_date' => 'The end-of-day deadline is outside the supported database calendar.']);
        }
        $actual = CarbonImmutable::parse($date, $timezone)->toDateString();

        return ['date' => $actual, 'cutoff' => $this->cutoff($actual, $timezone), 'adjustment' => $actual === $date ? null : 'Scheduled local date '.$date.' does not exist in '.$timezone.'; rolled forward to '.$actual.'. Each scheduled period is retained separately.'];
    }
}
