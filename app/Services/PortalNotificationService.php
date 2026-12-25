<?php

namespace App\Services;

use App\Models\Client;
use App\Notifications\ClientPortalUpdateNotification;
use Throwable;

class PortalNotificationService
{
    public function __construct(private readonly EmailDeliveryService $deliveryService) {}

    public function notifyClient(Client $client, string $type, string $title, ?string $body, ?string $url, array $data = []): void
    {
        $client->clientUsers()
            ->where('is_active', true)
            ->where('role', '!=', 'auditor')
            ->get()
            ->each(function ($clientUser) use ($type, $title, $body, $url, $data): void {
                $preferences = $clientUser->notification_preferences ?? [];
                if (($preferences['portal_updates'] ?? true) === true) {
                    $clientUser->portalNotifications()->create([
                        'type' => $type,
                        'title' => $title,
                        'body' => $body,
                        'url' => $url,
                        'data' => $data,
                    ]);
                }

                if (($preferences['email_updates'] ?? false) === true) {
                    try {
                        $clientUser->notify(new ClientPortalUpdateNotification($title, $body, $url));
                        $this->deliveryService->delivered(ClientPortalUpdateNotification::class, $clientUser->email, $title);
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->deliveryService->failed(ClientPortalUpdateNotification::class, $clientUser->email, $title, $exception);
                    }
                }
            });
    }
}
