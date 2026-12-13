<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function organization() { return $this->belongsTo(Organization::class); }
    public function role() { return $this->belongsTo(Role::class); }
    public function isPending(): bool { return ! $this->accepted_at && ! $this->revoked_at && $this->expires_at->isFuture(); }
}
