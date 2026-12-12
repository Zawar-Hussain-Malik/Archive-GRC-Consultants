<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Client extends Model
{
    use ScopesStaffClients;
    use SoftDeletes;

    public const STATUSES = ['prospect', 'active', 'on_hold', 'completed', 'archived'];

    public const STATUS_LABELS = [
        'prospect' => 'Prospect',
        'active' => 'Active',
        'on_hold' => 'On hold',
        'completed' => 'Completed',
        'archived' => 'Archived',
    ];

    public const ACCOUNT_TIERS = [
        'standard' => 'Standard',
        'priority' => 'Priority',
        'strategic' => 'Strategic',
    ];

    protected $fillable = [
        'reference',
        'company',
        'legal_name',
        'contact_name',
        'email',
        'phone',
        'website',
        'industry',
        'company_size',
        'location',
        'address_line_1',
        'address_line_2',
        'city',
        'state_region',
        'postal_code',
        'country',
        'status',
        'account_tier',
        'owner',
        'source',
        'case_study_candidate',
        'standards',
        'tags',
        'notes',
        'relationship_summary',
        'last_contact_at',
        'next_review_at',
    ];

    protected function casts(): array
    {
        return [
            'standards' => 'array',
            'tags' => 'array',
            'case_study_candidate' => 'boolean',
            'last_contact_at' => 'datetime',
            'next_review_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Client $client): void {
            $staff = Auth::guard('web')->user();
            if (request()->is('admin', 'admin/*') && $staff?->isConsultant()) {
                DB::table('client_staff_assignments')->insertOrIgnore(['client_id' => $client->id, 'user_id' => $staff->id, 'assigned_by' => $staff->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        static::creating(function (Client $client): void {
            if (! $client->reference) {
                $client->reference = static::newReference();
            }
        });
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }

    public function companyProfile(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function complianceModules(): HasMany
    {
        return $this->hasMany(ClientModule::class);
    }

    public function assignedStaff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'client_staff_assignments')->withTimestamps();
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    public function engagements(): HasMany
    {
        return $this->hasMany(Engagement::class)->latest('updated_at');
    }

    public function clientUsers(): HasMany
    {
        return $this->hasMany(ClientUser::class);
    }

    public function accessEvents(): HasMany
    {
        return $this->hasMany(ClientAccessEvent::class)->latest();
    }

    public function conversationThreads(): HasMany
    {
        return $this->hasMany(ConversationThread::class)->latest('last_message_at');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ClientActivity::class)->latest('occurred_at');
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
                ->orWhere('company', 'like', $like)
                ->orWhere('contact_name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('industry', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('location', 'like', $like)
                ->orWhere('standards', 'like', $like);
        });
    }

    public static function newReference(): string
    {
        do {
            $reference = 'CLI-'.now()->format('Y').'-'.Str::upper(Str::random(5));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function accountTierLabel(): string
    {
        return self::ACCOUNT_TIERS[$this->account_tier] ?? ucfirst((string) $this->account_tier);
    }

    public function formattedAddress(): string
    {
        return collect([
            $this->address_line_1,
            $this->address_line_2,
            $this->city,
            $this->state_region,
            $this->postal_code,
            $this->country,
        ])->filter()->implode(', ') ?: ($this->location ?: 'Not recorded');
    }
}
