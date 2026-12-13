<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationAction extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime', 'reverted_at' => 'datetime'];

    public function profile() { return $this->belongsTo(Profile::class)->withoutGlobalScope('tenant'); }
    public function moderator() { return $this->belongsTo(User::class, 'user_id'); }
    public function target() { return $this->belongsTo(User::class, 'target_user_id'); }
}
