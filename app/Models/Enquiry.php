<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class Enquiry extends Model
{
    use ScopesStaffClients;
    use SoftDeletes;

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

    public const FRAMEWORK_OPTIONS = [
        'ISO 9001',
        'ISO 14001',
        'ISO 45001',
        'NDIS Practice Standards',
        'Aged Care Quality Standards',
    ];

    public const SERVICE_OPTIONS = [
        'Gap Assessment',
        'Risk Documentation',
        'Implementation Support',
        'Internal Audit',
        'Certification Audit Support',
        'Ongoing Maintenance',
    ];

    public const COMPANY_SIZE_OPTIONS = [
        '1-10' => '1-10 people',
        '11-50' => '11-50 people',
        '51-200' => '51-200 people',
        '201-500' => '201-500 people',
        '500-plus' => '500+ people',
    ];

    public const COMPLIANCE_STATE_OPTIONS = [
        'no_system' => 'No system',
        'has_system_needs_review' => 'Has system, needs review',
        'certified_needs_maintenance' => 'Already certified, needs maintenance',
    ];

    public const NEED_DRIVER_OPTIONS = [
        'client_requirement' => 'Client requirement',
        'tender_requirement' => 'Tender requirement',
        'internal_initiative' => 'Internal initiative',
        'other' => 'Other',
    ];

    public const SOURCE_FILTERS = [
        'Website' => 'Public site',
        'portal' => 'Client portal',
        'Manual' => 'Manual/admin',
    ];

    /**
     * Return the published framework catalogue in its public display order.
     *
     * The constants remain as a safe bootstrap fallback for migrations and
     * installations that have not created the catalogue tables yet.
     */
    public static function frameworkOptions(array $include = []): array
    {
        return static::catalogueOptions(Framework::class, self::FRAMEWORK_OPTIONS, $include);
    }

    /**
     * Return the published service catalogue in its public display order.
     */
    public static function serviceOptions(array $include = []): array
    {
        return static::catalogueOptions(Service::class, self::SERVICE_OPTIONS, $include);
    }

    protected $fillable = [
        'reference',
        'name',
        'email',
        'phone',
        'company',
        'framework',
        'service',
        'company_size',
        'current_compliance_state',
        'need_driver',
        'message',
        'source_page',
        'source',
        'status',
        'priority',
        'assignee',
        'client_id',
        'client_user_id',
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

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class);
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
                ->orWhere('framework', 'like', $like)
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

    public function focusLabel(): string
    {
        return collect([$this->framework, $this->service])
            ->filter()
            ->implode(' / ') ?: 'Not specified';
    }

    public function companySizeLabel(): string
    {
        return self::COMPANY_SIZE_OPTIONS[$this->company_size] ?? $this->company_size ?? 'Not recorded';
    }

    public function complianceStateLabel(): string
    {
        return self::COMPLIANCE_STATE_OPTIONS[$this->current_compliance_state] ?? $this->current_compliance_state ?? 'Not recorded';
    }

    public function needDriverLabel(): string
    {
        return self::NEED_DRIVER_OPTIONS[$this->need_driver] ?? $this->need_driver ?? 'Not recorded';
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'Website' => 'Public site',
            'portal' => 'Client portal',
            'Manual', 'Portal' => 'Manual/admin',
            default => $this->source ?: 'Not recorded',
        };
    }

    public function sourceBadgeKey(): string
    {
        return match ($this->source) {
            'portal' => 'portal',
            'Website' => 'website',
            default => 'manual',
        };
    }

    private static function catalogueOptions(string $modelClass, array $fallback, array $include): array
    {
        try {
            $model = new $modelClass;
            $options = Schema::hasTable($model->getTable())
                ? $modelClass::query()->published()->orderBy('order')->orderBy('title')->pluck('title')->all()
                : $fallback;
        } catch (Throwable) {
            $options = $fallback;
        }

        return collect([...$options, ...$include])
            ->filter(fn ($value): bool => filled($value))
            ->map(fn ($value): string => trim((string) $value))
            ->unique()
            ->values()
            ->all();
    }
}
