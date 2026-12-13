<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskSchedule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['anchor_date' => 'date', 'interval' => 'integer', 'version' => 'integer', 'next_index' => 'integer', 'remind_days_before' => 'integer'];
    }

    public function setAnchorDateAttribute($value): void
    {
        $this->attributes['anchor_date'] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr((string) $value, 0, 10);
    }

    public function currentRevision()
    {
        return $this->belongsTo(TaskScheduleRevision::class, 'current_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(TaskScheduleRevision::class, 'schedule_id')->orderByDesc('number');
    }

    public function tasks()
    {
        return $this->hasMany(ComplianceTask::class, 'schedule_id');
    }
}
