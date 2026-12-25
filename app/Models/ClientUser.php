<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class ClientUser extends Authenticatable
{
    use Notifiable;

    public const ROLE_LABELS = [
        'account_owner' => 'Account owner',
        'member' => 'Team member',
        'viewer' => 'Read-only viewer',
        'auditor' => 'Auditor — shared packs only',
    ];

    protected $fillable = [
        'client_id',
        'name',
        'title',
        'email',
        'phone',
        'role',
        'timezone',
        'notification_preferences',
        'password',
        'is_active',
        'must_change_password',
        'invited_at',
        'last_invitation_sent_at',
        'password_rotated_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
            'invited_at' => 'datetime',
            'last_invitation_sent_at' => 'datetime',
            'password_rotated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'notification_preferences' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(ClientAccessEvent::class)->latest();
    }

    public function conversationThreads(): HasMany
    {
        return $this->hasMany(ConversationThread::class, 'created_by_client_user_id');
    }

    public function conversationMessages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }

    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class)->visibleTo($this)->latest();
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }
}
