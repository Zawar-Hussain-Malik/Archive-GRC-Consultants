<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessScopeRevision extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer', 'next_index' => 'integer', 'approved_at' => 'datetime'];
    }
}
