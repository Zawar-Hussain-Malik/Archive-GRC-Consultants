<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationMessage extends Model
{
    protected $fillable = [
        'conversation_thread_id',
        'client_user_id',
        'admin_user_id',
        'sender_type',
        'body',
        'read_by_admin_at',
        'read_by_client_at',
    ];

    protected function casts(): array
    {
        return [
            'read_by_admin_at' => 'datetime',
            'read_by_client_at' => 'datetime',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ConversationThread::class, 'conversation_thread_id');
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class);
    }

    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function senderName(): string
    {
        return $this->sender_type === 'admin'
            ? ($this->adminUser?->name ?? 'Achieve GRC Consultants')
            : ($this->clientUser?->name ?? 'Client user');
    }
}
