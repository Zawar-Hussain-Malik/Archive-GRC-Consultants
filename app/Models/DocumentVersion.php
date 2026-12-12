<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentVersion extends Model
{
    use ScopesStaffClients;

    public const SCAN_LABELS = [
        'pending' => 'Scan pending',
        'passed' => 'Scan passed',
        'failed' => 'Blocked',
        'unavailable' => 'Scanner unavailable',
        'error' => 'Scan error',
    ];

    protected $fillable = [
        'engagement_deliverable_id',
        'version_number',
        'original_name',
        'stored_path',
        'disk',
        'mime_type',
        'extension',
        'size_bytes',
        'sha256',
        'uploaded_by_admin_id',
        'release_notes',
        'is_current',
        'scan_status',
        'scan_message',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'size_bytes' => 'integer',
            'version_number' => 'integer',
            'scanned_at' => 'datetime',
        ];
    }

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(EngagementDeliverable::class, 'engagement_deliverable_id');
    }

    public function uploadedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_admin_id');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(DocumentAccessLog::class)->latest();
    }

    public function scanLabel(): string
    {
        return self::SCAN_LABELS[$this->scan_status] ?? ucfirst((string) $this->scan_status);
    }

    public function isAccessible(): bool
    {
        return $this->scan_status === 'passed'
            || ($this->scan_status === 'unavailable' && ! config('documents.require_malware_scan'));
    }

    public function isPreviewable(): bool
    {
        return $this->isAccessible() && in_array($this->mime_type, config('documents.preview_mime_types'), true);
    }

    public function formattedSize(): string
    {
        if ($this->size_bytes >= 1048576) {
            return number_format($this->size_bytes / 1048576, 1).' MB';
        }

        return number_format(max($this->size_bytes / 1024, 0.1), 1).' KB';
    }
}
