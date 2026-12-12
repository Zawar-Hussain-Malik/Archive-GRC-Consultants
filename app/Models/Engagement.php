<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Engagement extends Model
{
    use ScopesStaffClients;

    public const STATUSES = ['not_started', 'in_progress', 'completed', 'on_hold'];

    public const STATUS_LABELS = [
        'not_started' => 'Not started',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'on_hold' => 'On hold',
    ];

    public const STAGE_LABELS = [
        'discovery' => 'Discovery',
        'gap_assessment' => 'Gap assessment',
        'planning' => 'Planning',
        'development' => 'Development',
        'implementation' => 'Implementation',
        'review' => 'Internal review',
        'client_review' => 'Client review',
        'approval' => 'Approval',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'client_id',
        'reference',
        'framework',
        'service',
        'title',
        'scope',
        'status',
        'current_stage',
        'consultant_owner',
        'commercial_reference',
        'progress_percentage',
        'notes',
        'client_summary',
        'next_action',
        'client_next_action',
        'next_action_at',
        'started_at',
        'target_date',
        'completed_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percentage' => 'integer',
            'started_at' => 'datetime',
            'target_date' => 'datetime',
            'next_action_at' => 'datetime',
            'completed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Engagement $engagement): void {
            $engagement->reference ??= static::newReference();
        });

        static::saving(function (Engagement $engagement): void {
            if ($engagement->status === 'completed') {
                $engagement->progress_percentage = 100;
                $engagement->completed_at ??= now();
                $engagement->closed_at ??= now();
                $engagement->current_stage = 'completed';
            }

            if ($engagement->status === 'in_progress') {
                $engagement->started_at ??= now();
                $engagement->completed_at = null;
                $engagement->closed_at = null;
            }

            if ($engagement->status !== 'completed' && $engagement->progress_percentage < 100) {
                $engagement->completed_at = null;
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ClientActivity::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(EngagementMilestone::class)->orderBy('sort_order')->orderBy('due_at');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(EngagementDeliverable::class)->orderBy('sort_order')->orderBy('due_at');
    }

    public function conversationThreads(): HasMany
    {
        return $this->hasMany(ConversationThread::class)->latest('last_message_at');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function stageLabel(): string
    {
        return self::STAGE_LABELS[$this->current_stage] ?? str($this->current_stage)->replace('_', ' ')->title()->toString();
    }

    public function isLocked(): bool
    {
        return $this->status === 'completed';
    }

    public function recalculateProgress(): void
    {
        if ($this->isLocked()) {
            return;
        }

        $milestoneScores = $this->milestones()->pluck('status')->map(fn (string $status): int => match ($status) {
            'completed' => 100,
            'in_progress' => 50,
            'blocked' => 25,
            default => 0,
        });
        $deliverableScores = $this->deliverables()->pluck('status')->map(fn (string $status): int => match ($status) {
            'complete' => 100,
            'approved' => 90,
            'client_review' => 75,
            'in_review' => 60,
            'received' => 45,
            'requested' => 25,
            default => 5,
        });
        $scores = $milestoneScores->concat($deliverableScores);

        if ($scores->isNotEmpty()) {
            $this->update(['progress_percentage' => (int) round($scores->average())]);
        }
    }

    public function focusLabel(): string
    {
        if ($this->title) {
            return $this->title;
        }

        return collect([$this->framework, $this->service])
            ->filter()
            ->implode(' / ') ?: 'Engagement';
    }

    public static function newReference(): string
    {
        do {
            $reference = 'ENG-'.now()->format('Y').'-'.Str::upper(Str::random(5));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
