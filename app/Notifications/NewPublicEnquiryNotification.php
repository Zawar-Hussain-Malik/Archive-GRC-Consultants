<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewPublicEnquiryNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Enquiry $enquiry)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New website enquiry: '.$this->enquiry->focusLabel())
            ->greeting('New website enquiry received')
            ->line($this->enquiry->company ?: $this->enquiry->name)
            ->line('Contact: '.$this->enquiry->name.' <'.$this->enquiry->email.'>')
            ->line('Framework: '.($this->enquiry->framework ?: 'Not specified'))
            ->line('Service: '.($this->enquiry->service ?: 'Not specified'))
            ->line('Company size: '.$this->enquiry->companySizeLabel())
            ->line('Compliance state: '.$this->enquiry->complianceStateLabel())
            ->line('Need driver: '.$this->enquiry->needDriverLabel())
            ->line($this->enquiry->message)
            ->action('Open request', route('admin.requests.show', $this->enquiry));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'enquiry_id' => $this->enquiry->id,
            'reference' => $this->enquiry->reference,
            'framework' => $this->enquiry->framework,
            'service' => $this->enquiry->service,
        ];
    }
}
