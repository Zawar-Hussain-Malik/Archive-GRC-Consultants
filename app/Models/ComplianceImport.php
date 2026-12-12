<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplianceImport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'attempt' => 'integer', 'attempt_version' => 'integer', 'on_hold' => 'boolean', 'decisions' => 'array', 'started_at' => 'datetime', 'consented_at' => 'datetime', 'raw_expires_at' => 'datetime', 'review_expires_at' => 'datetime', 'raw_disposed_at' => 'datetime', 'working_disposed_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'uploaded_by');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ImportSource::class, 'import_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ImportCandidate::class, 'import_id');
    }
}
