<?php

namespace App\Services;

use App\Models\EmailDeliveryLog;
use Illuminate\Support\Facades\Schema;
use Throwable;

class EmailDeliveryService
{
    public function delivered(string $notificationClass, string $recipient, ?string $subject = null): string
    {
        $status = $this->usesLocalCapture() ? 'logged' : 'sent';

        $this->record([
            'notification_class' => $notificationClass,
            'recipient' => $recipient,
            'subject' => $subject,
            'status' => $status,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);

        return $status;
    }

    public function failed(string $notificationClass, string $recipient, ?string $subject, Throwable $exception): void
    {
        $this->record([
            'notification_class' => $notificationClass,
            'recipient' => $recipient,
            'subject' => $subject,
            'status' => 'failed',
            'error' => str($exception->getMessage())->limit(1000)->toString(),
            'failed_at' => now(),
        ]);
    }

    public function usesLocalCapture(): bool
    {
        return in_array(config('mail.default'), ['log', 'array'], true);
    }

    public function isConfiguredForDelivery(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    public function transportLabel(): string
    {
        return match (config('mail.default')) {
            'log' => 'Local mail log',
            'array' => 'In-memory test mailer',
            default => str((string) config('mail.default'))->upper()->toString(),
        };
    }

    private function record(array $attributes): void
    {
        try {
            if (Schema::hasTable('email_delivery_logs')) {
                EmailDeliveryLog::create($attributes);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
