<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OperationalRevision extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer'];
    }

    public function programme()
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function risk()
    {
        return $this->belongsTo(IsmsRecord::class, 'risk_id');
    }

    public function scopeCurrentSource(Builder $q): void
    {
        $q->whereHas('programme', fn ($p) => $p->whereColumn('current_activation_id', 'operational_revisions.activation_id'))
            ->whereExists(fn ($p) => $p->selectRaw('1')->from('company_profiles')->whereColumn('client_id', 'operational_revisions.client_id')->whereColumn('current_revision_id', 'operational_revisions.company_revision_id'))
            ->where(fn ($p) => $p->whereNull('risk_id')->orWhereHas('risk', fn ($r) => $r->whereColumn('approved_revision_id', 'operational_revisions.risk_revision_id')->whereHas('approvedRevision', fn ($v) => $v->whereColumn('content_hash', 'operational_revisions.risk_hash'))));
    }
}
