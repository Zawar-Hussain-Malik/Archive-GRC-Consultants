<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleActivation extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['context' => 'array', 'approved_at' => 'datetime'];
    }

    public function profileRevision(): BelongsTo
    {
        return $this->belongsTo(CompanyProfileRevision::class, 'company_profile_revision_id');
    }
}
