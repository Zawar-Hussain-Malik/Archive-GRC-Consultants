<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManagementReview extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['period_start' => 'date:Y-m-d', 'period_end' => 'date:Y-m-d', 'planned_on' => 'date:Y-m-d', 'snapshot' => 'array', 'data' => 'array', 'version' => 'integer', 'approved_at' => 'datetime'];
    }

    public function tasks()
    {
        return $this->hasMany(ComplianceTask::class, 'management_review_id');
    }

    public function package(): array
    {
        return [
            ...$this->only(['title', 'timezone', 'chair_user_id', 'chair_name', 'chair_role', 'authority_basis', 'snapshot', 'data']),
            'period_start' => $this->period_start->toDateString(), 'period_end' => $this->period_end->toDateString(), 'planned_on' => $this->planned_on->toDateString(),
        ];
    }
}
