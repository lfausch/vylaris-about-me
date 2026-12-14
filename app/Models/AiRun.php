<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One request to the profile assistant. Contents are stored encrypted and only briefly. */
class AiRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['input' => 'encrypted:array', 'result' => 'encrypted:array'];

    public function user() { return $this->belongsTo(User::class); }
    public function profile() { return $this->belongsTo(Profile::class)->withoutGlobalScope('tenant'); }

    /** A job that never came back must not block the next one. */
    public function pending(): bool
    {
        return in_array($this->status, ['queued', 'running'], true) && $this->created_at->gt(now()->subMinutes(10));
    }
}
