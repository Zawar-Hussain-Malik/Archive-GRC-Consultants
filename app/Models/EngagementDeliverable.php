<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EngagementDeliverable extends Model
{
    use ScopesStaffClients;

    public const CATEGORY_LABELS = [
        'policy' => 'Policy',
        'procedure' => 'Procedure',
        'register' => 'Register',
        'record' => 'Record',
        'report' => 'Report',
        'evidence' => 'Other evidence',
        'other' => 'Other',
    ];

    public const STATUS_LABELS = [
        'planned' => 'Planned',
        'requested' => 'Requested',
        'received' => 'Received',
        'in_review' => 'In review',
        'client_review' => 'Client review',
        'approved' => 'Approved',
        'complete' => 'Complete',
    ];

    protected $fillable = [
        'engagement_id',
        'title',
        'category',
        'description',
        'owner',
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
        static::saving(function (EngagementDeliverable $deliverable): void {
            if ($deliverable->status === 'complete') {
                $deliverable->completed_at ??= now();
            } else {
                $deliverable->completed_at = null;
            }
        });
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->latest('version_number');
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class)->where('is_current', true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? ucfirst((string) $this->category);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? str($this->status)->replace('_', ' ')->title()->toString();
    }
}
