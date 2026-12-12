<?php

namespace App\Models;

use App\Models\Concerns\ScopesStaffClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientActivity extends Model
{
    use ScopesStaffClients;

    public const TYPES = [
        'note' => 'Internal note',
        'client_created' => 'Client created',
        'profile_updated' => 'Profile updated',
        'contact_added' => 'Contact added',
        'contact_updated' => 'Contact updated',
        'contact_removed' => 'Contact removed',
        'engagement_created' => 'Engagement created',
        'engagement_updated' => 'Engagement updated',
        'portal_access' => 'Portal access',
        'milestone_updated' => 'Milestone updated',
        'deliverable_updated' => 'Deliverable updated',
        'engagement_closed' => 'Engagement closed',
        'engagement_reopened' => 'Engagement reopened',
    ];

    protected $fillable = [
        'client_id',
        'engagement_id',
        'type',
        'subject',
        'body',
        'author',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? str($this->type)->replace('_', ' ')->title()->toString();
    }
}
