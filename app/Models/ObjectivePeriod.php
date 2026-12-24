<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObjectivePeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['origin' => 'array', 'version' => 'integer', 'sequence' => 'integer', 'due_date' => 'date:Y-m-d', 'due_at' => 'immutable_datetime'];
    }

    public function objective()
    {
        return $this->belongsTo(PerformanceObjective::class, 'objective_id');
    }

    public function latestMeasurement()
    {
        return $this->belongsTo(ObjectiveMeasurement::class, 'latest_measurement_id');
    }

    public function measurements()
    {
        return $this->hasMany(ObjectiveMeasurement::class, 'period_id');
    }

    public function task()
    {
        return $this->hasOne(ComplianceTask::class, 'objective_period_id');
    }
}
