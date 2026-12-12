<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientPortalUpdateNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $title,
        private readonly ?string $body,
        private readonly ?string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->title)->greeting('Hello '.$notifiable->name.',')->line($this->body ?: 'There is a new update in your Achieve GRC Consultants client portal.');

        if ($this->url) {
            $message->action('View portal update', $this->url);
        }

        return $message->line('Sign in to your secure portal for the full record.');
    }
}
