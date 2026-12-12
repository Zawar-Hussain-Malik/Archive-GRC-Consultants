<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngagementMilestone extends Model
{
    use ScopesStaffClients;

    public const STATUS_LABELS = [
        'not_started' => 'Not started',
        'in_progress' => 'In progress',
        'blocked' => 'Blocked',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'engagement_id',
        'title',
        'description',
        'status',
        'due_at',
        'completed_at',
        'sort_order',
        'client_visible',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'client_visible' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (EngagementMilestone $milestone): void {
            if ($milestone->status === 'completed') {
                $milestone->completed_at ??= now();
            } else {
                $milestone->completed_at = null;
            }
        });
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? str($this->status)->replace('_', ' ')->title()->toString();
    }
}
