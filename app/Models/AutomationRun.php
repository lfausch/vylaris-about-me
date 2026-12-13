<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutomationRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['payload' => 'array', 'queue' => 'array', 'log' => 'array', 'resume_at' => 'datetime'];

    public function automation() { return $this->belongsTo(Automation::class)->withoutGlobalScope('tenant'); }
}
