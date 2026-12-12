<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientAccessEvent extends Model
{
    public const TYPE_LABELS = [
        'access_created' => 'Access created',
        'invitation_sent' => 'Invitation sent',
        'invitation_failed' => 'Invitation failed',
        'profile_updated' => 'Access profile updated',
        'password_rotated' => 'Password rotated',
        'access_activated' => 'Access activated',
        'access_deactivated' => 'Access deactivated',
        'signed_in' => 'Signed in',
        'password_changed' => 'Password changed',
    ];

    protected $fillable = [
        'client_id',
        'client_user_id',
        'type',
        'subject',
        'description',
        'actor_name',
        'actor_email',
        'metadata',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? str($this->type)->replace('_', ' ')->title()->toString();
    }
}
