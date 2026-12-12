<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeDocument extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'review_due_at' => 'datetime'];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function latestRevision(): BelongsTo
    {
        return $this->belongsTo(ProgrammeDocumentRevision::class, 'latest_revision_id');
    }

    public function approvedRevision(): BelongsTo
    {
        return $this->belongsTo(ProgrammeDocumentRevision::class, 'approved_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ProgrammeDocumentRevision::class, 'document_id')->orderByDesc('number');
    }
}
