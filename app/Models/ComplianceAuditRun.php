<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceAuditRun extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sources' => 'array', 'report' => 'array', 'version' => 'integer', 'planned_on' => 'date:Y-m-d', 'accepted_at' => 'datetime'];
    }

    public function findings()
    {
        return $this->hasMany(ComplianceFinding::class, 'audit_id');
    }
}
