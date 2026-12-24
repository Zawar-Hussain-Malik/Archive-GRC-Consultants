<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningRequirement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function latestRevision()
    {
        return $this->belongsTo(LearningRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(LearningRevision::class, 'approved_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(LearningRevision::class, 'requirement_id');
    }

    public function periods()
    {
        return $this->hasMany(LearningPeriod::class, 'requirement_id');
    }
}
