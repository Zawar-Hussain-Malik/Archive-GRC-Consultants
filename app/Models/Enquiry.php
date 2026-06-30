<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Enquiry extends Model
{
    public const STATUSES = [
        'new',
        'qualified',
        'proposal',
        'onboarding',
        'in_progress',
        'waiting_client',
        'completed',
        'closed',
    ];

    public const STATUS_LABELS = [
        'new' => 'New',
        'qualified' => 'Qualified',
        'proposal' => 'Proposal',
        'onboarding' => 'Onboarding',
        'in_progress' => 'In progress',
        'waiting_client' => 'Waiting on client',
        'completed' => 'Completed',
        'closed' => 'Closed',
    ];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    protected $fillable = [
        'reference',
        'name',
        'email',
        'phone',
        'company',
        'service',
        'message',
        'source_page',
        'source',
        'status',
        'priority',
        'assignee',
        'client_id',
        'tags',
        'next_action_at',
        'last_contact_at',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'next_action_at' => 'datetime',
            'last_contact_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Enquiry $enquiry): void {
            if (! $enquiry->reference) {
                $enquiry->reference = static::newReference();
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(EnquiryActivity::class)->latest();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['completed', 'closed']);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($search): void {
            $like = "%{$search}%";
            $inner
                ->where('reference', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('company', 'like', $like)
                ->orWhere('service', 'like', $like);
        });
    }

    public static function newReference(): string
    {
        do {
            $reference = 'REQ-'.now()->format('Y').'-'.Str::upper(Str::random(5));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }
}
