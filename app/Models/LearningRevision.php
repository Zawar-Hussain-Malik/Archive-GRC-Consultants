<?php

namespace App\Models;

use App\Services\Compliance\Documents\OriginalTemplates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LearningRevision extends Model
{
    protected $guarded = ['id'];

    public function document()
    {
        return $this->belongsTo(ProgrammeDocument::class, 'document_id');
    }

    public function programme()
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function scopeCurrentSource(Builder $query): void
    {
        $query->whereHas('programme', fn ($q) => $q->whereColumn('current_activation_id', 'learning_revisions.activation_id'))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('company_profiles')->whereColumn('client_id', 'learning_revisions.client_id')->whereColumn('current_revision_id', 'learning_revisions.company_revision_id'))
            ->where(fn ($q) => $q->whereNull('document_id')->orWhereHas('document', fn ($d) => $d->whereColumn('approved_revision_id', 'learning_revisions.document_revision_id')->whereHas('approvedRevision', fn ($r) => $r->whereColumn('content_hash', 'learning_revisions.document_hash')->where('template_release', OriginalTemplates::RELEASE)->whereHas('approval', fn ($a) => $a->whereColumn('content_hash', 'learning_revisions.document_hash')))));
    }

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer', 'next_index' => 'integer', 'approved_at' => 'datetime'];
    }
}
