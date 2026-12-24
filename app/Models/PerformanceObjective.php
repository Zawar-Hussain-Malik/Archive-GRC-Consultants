<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceObjective extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'version' => 'integer', 'next_index' => 'integer', 'approved_at' => 'datetime'];
    }

    public function periods()
    {
        return $this->hasMany(ObjectivePeriod::class, 'objective_id');
    }
}
