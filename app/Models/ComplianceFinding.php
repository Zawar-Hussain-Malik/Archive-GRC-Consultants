<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceFinding extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['submission' => 'array', 'verification' => 'array', 'version' => 'integer', 'due_date' => 'date:Y-m-d', 'closed_at' => 'datetime'];
    }

    public function audit()
    {
        return $this->belongsTo(ComplianceAuditRun::class, 'audit_id');
    }
}
