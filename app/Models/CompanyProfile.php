<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'version' => 'integer'];
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(CompanyProfileRevision::class, 'current_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CompanyProfileRevision::class)->orderByDesc('number');
    }
}
