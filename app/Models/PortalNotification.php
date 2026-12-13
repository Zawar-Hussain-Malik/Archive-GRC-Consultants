<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalNotification extends Model
{
    protected $fillable = ['client_user_id', 'client_module_id', 'type', 'title', 'body', 'url', 'data', 'read_at'];

    protected function casts(): array
    {
        return ['data' => 'array', 'read_at' => 'datetime'];
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function scopeVisibleTo(Builder $query, ClientUser $actor): void
    {
        $query->where(fn ($q) => $q->whereNull('client_module_id')->orWhereHas('programme', fn ($m) => $m->where('client_id', $actor->client_id)->whereNotIn('access_status', ['blocked', 'requested'])->whereHas('client')));
        if ($actor->is_active === false) {
            $query->whereRaw('1=0');
        }
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
