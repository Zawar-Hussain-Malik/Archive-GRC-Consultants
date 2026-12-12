<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientPortalUserRequest;
use App\Http\Requests\UpdateClientPortalUserRequest;
use App\Models\Client;
use App\Models\ClientUser;
use App\Notifications\ClientPortalInvitationNotification;
use App\Services\EmailDeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ClientPortalAccessController extends Controller
{
    public function __construct(private readonly EmailDeliveryService $deliveryService) {}

    public function store(StoreClientPortalUserRequest $request, Client $client): RedirectResponse
    {
        $temporaryPassword = Str::password(18);

        $clientUser = DB::transaction(function () use ($request, $client, $temporaryPassword): ClientUser {
            $clientUser = $client->clientUsers()->create([
                ...$request->safe()->only(['name', 'email', 'role']),
                'password' => $temporaryPassword,
                'is_active' => true,
                'must_change_password' => true,
                'password_rotated_at' => now(),
            ]);

            $this->recordEvent($client, $clientUser, 'access_created', 'Portal access created', 'A new client portal user was provisioned.');
            $this->recordClientActivity($client, 'Portal access created for '.$clientUser->name.'.');

            return $clientUser;
        });

        $deliveryStatus = 'not_requested';
        if ($request->boolean('send_invitation', true)) {
            $deliveryStatus = $this->sendInvitation($client, $clientUser, $temporaryPassword);
        }

        return $this->withCredentials(
            redirect(route('admin.clients.show', $client).'#portal-access'),
            $clientUser,
            $temporaryPassword,
            match ($deliveryStatus) {
                'sent' => 'Portal access created and the invitation was sent.',
                'logged' => 'Portal access created. Email is in local-capture mode, so copy the one-time credentials now.',
                'failed' => 'Portal access created, but email delivery failed. Copy the one-time credentials now.',
                default => 'Portal access created. Copy the one-time credentials now.',
            },
        );
    }

    public function update(UpdateClientPortalUserRequest $request, Client $client, ClientUser $clientUser): RedirectResponse
    {
        $this->ensureClientUser($client, $clientUser);
        $clientUser->update($request->validated());

        $this->recordEvent($client, $clientUser, 'profile_updated', 'Portal user updated', 'The user name, email address or access role was updated.');

        return back()->with('success', 'Portal user updated.');
    }

    public function rotate(Client $client, ClientUser $clientUser): RedirectResponse
    {
        $this->ensureClientUser($client, $clientUser);
        $temporaryPassword = $this->rotatePassword($client, $clientUser);

        return $this->withCredentials(
            back(),
            $clientUser,
            $temporaryPassword,
            'A new temporary password was generated. It will only be shown once.',
        );
    }

    public function resend(Client $client, ClientUser $clientUser): RedirectResponse
    {
        $this->ensureClientUser($client, $clientUser);

        if (! $clientUser->is_active) {
            return back()->withErrors(['portal_access' => 'Activate this portal user before sending an invitation.']);
        }

        $temporaryPassword = $this->rotatePassword($client, $clientUser);
        $deliveryStatus = $this->sendInvitation($client, $clientUser, $temporaryPassword);

        return $this->withCredentials(
            back(),
            $clientUser,
            $temporaryPassword,
            match ($deliveryStatus) {
                'sent' => 'A new invitation and temporary password were sent.',
                'logged' => 'A new password was generated. Email is in local-capture mode, so copy the credentials now.',
                default => 'The password was reset, but email delivery failed. Copy the one-time credentials now.',
            },
        );
    }

    public function toggle(Client $client, ClientUser $clientUser): RedirectResponse
    {
        $this->ensureClientUser($client, $clientUser);
        $clientUser->update(['is_active' => ! $clientUser->is_active]);

        $type = $clientUser->is_active ? 'access_activated' : 'access_deactivated';
        $state = $clientUser->is_active ? 'activated' : 'deactivated';
        $this->recordEvent($client, $clientUser, $type, 'Portal access '.ucfirst($state), 'The client portal user was '.$state.'.');
        $this->recordClientActivity($client, 'Portal access '.$state.' for '.$clientUser->name.'.');

        return back()->with('success', 'Portal access '.$state.'.');
    }

    private function rotatePassword(Client $client, ClientUser $clientUser): string
    {
        $temporaryPassword = Str::password(18);

        $clientUser->update([
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'password_rotated_at' => now(),
        ]);

        $this->recordEvent($client, $clientUser, 'password_rotated', 'Temporary password generated', 'The previous password was replaced and cannot be recovered.');
        $this->recordClientActivity($client, 'Portal credentials rotated for '.$clientUser->name.'.');

        return $temporaryPassword;
    }

    private function sendInvitation(Client $client, ClientUser $clientUser, string $temporaryPassword): string
    {
        $subject = 'Your Achieve GRC Consultants client portal access';

        try {
            Notification::route('mail', $clientUser->email)
                ->notify(new ClientPortalInvitationNotification($client, $clientUser, $temporaryPassword));

            $deliveryStatus = $this->deliveryService->delivered(
                ClientPortalInvitationNotification::class,
                $clientUser->email,
                $subject,
            );

            if ($deliveryStatus === 'sent') {
                $clientUser->update([
                    'invited_at' => $clientUser->invited_at ?? now(),
                    'last_invitation_sent_at' => now(),
                ]);
                $this->recordEvent($client, $clientUser, 'invitation_sent', 'Portal invitation sent', 'An invitation was sent to '.$clientUser->email.'.');
            } else {
                $this->recordEvent($client, $clientUser, 'invitation_logged', 'Portal invitation captured locally', 'SMTP is not configured; the invitation was written to the local mail log.');
            }

            return $deliveryStatus;
        } catch (Throwable $exception) {
            report($exception);
            $this->deliveryService->failed(ClientPortalInvitationNotification::class, $clientUser->email, $subject, $exception);
            $this->recordEvent($client, $clientUser, 'invitation_failed', 'Portal invitation failed', 'Email delivery failed; the administrator can copy the credentials manually.');

            return 'failed';
        }
    }

    private function recordEvent(Client $client, ClientUser $clientUser, string $type, string $subject, string $description): void
    {
        try {
            if (Schema::hasTable('client_access_events')) {
                $actor = auth()->user();

                $client->accessEvents()->create([
                    'client_user_id' => $clientUser->id,
                    'type' => $type,
                    'subject' => $subject,
                    'description' => $description,
                    'actor_name' => $actor?->name,
                    'actor_email' => $actor?->email,
                    'metadata' => ['role' => $clientUser->role, 'email' => $clientUser->email],
                ]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function recordClientActivity(Client $client, string $body): void
    {
        try {
            if (Schema::hasTable('client_activities')) {
                $client->activities()->create([
                    'type' => 'portal_access',
                    'subject' => 'Client portal access changed',
                    'body' => $body,
                    'author' => auth()->user()?->name,
                    'occurred_at' => now(),
                ]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function ensureClientUser(Client $client, ClientUser $clientUser): void
    {
        abort_unless($clientUser->client_id === $client->id, 404);
    }

    private function withCredentials(RedirectResponse $response, ClientUser $clientUser, string $temporaryPassword, string $message): RedirectResponse
    {
        return $response
            ->with('success', $message)
            ->with('portal_credentials', [
                'name' => $clientUser->name,
                'url' => route('portal.login'),
                'username' => $clientUser->email,
                'password' => $temporaryPassword,
            ]);
    }
}
