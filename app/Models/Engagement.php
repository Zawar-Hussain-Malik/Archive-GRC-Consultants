<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Engagement extends Model
{
    public const STATUSES = ['not_started', 'in_progress', 'completed', 'on_hold'];

    public const STATUS_LABELS = [
        'not_started' => 'Not started',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'on_hold' => 'On hold',
    ];

    protected $fillable = [
        'client_id',
        'framework',
        'service',
        'status',
        'progress_percentage',
        'notes',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percentage' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function focusLabel(): string
    {
        return collect([$this->framework, $this->service])
            ->filter()
            ->implode(' / ') ?: 'Engagement';
    }
}
