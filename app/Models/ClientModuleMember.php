<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientModuleMember extends Model
{
    public const ROLES = ['manager' => 'Programme manager', 'contributor' => 'Contributor', 'approver' => 'Activation approver', 'viewer' => 'Viewer'];

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'client_user_id');
    }
}
