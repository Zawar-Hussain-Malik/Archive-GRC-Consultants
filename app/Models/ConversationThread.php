<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConversationThread extends Model
{
    use ScopesStaffClients;

    public const STATUS_LABELS = [
        'open' => 'Open',
        'awaiting_client' => 'Awaiting client',
        'awaiting_consultant' => 'Awaiting consultant',
        'resolved' => 'Resolved',
    ];

    public const PRIORITY_LABELS = [
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ];

    protected $fillable = [
        'client_id',
        'engagement_id',
        'created_by_client_user_id',
        'subject',
        'status',
        'priority',
        'last_message_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }

    public function createdByClientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'created_by_client_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class)->oldest();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? str($this->status)->replace('_', ' ')->title()->toString();
    }

    public function priorityLabel(): string
    {
        return self::PRIORITY_LABELS[$this->priority] ?? ucfirst((string) $this->priority);
    }
}
