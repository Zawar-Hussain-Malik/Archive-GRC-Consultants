<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\ClientUser;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientPortalInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Client $client,
        private readonly ClientUser $clientUser,
        private readonly string $temporaryPassword,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Achieve GRC Consultants client portal access')
            ->greeting('Hello '.$this->clientUser->name.',')
            ->line('Achieve GRC Consultants has created secure portal access for '.$this->client->company.'.')
            ->line('Username: '.$this->clientUser->email)
            ->line('Temporary password: '.$this->temporaryPassword)
            ->line('For security, this temporary password is not retained in readable form by Achieve GRC Consultants. Please keep it private.')
            ->action('Open client portal', route('portal.login'))
            ->line('Your access role is '.$this->clientUser->roleLabel().'.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'client_id' => $this->client->id,
            'client_user_id' => $this->clientUser->id,
        ];
    }
}
