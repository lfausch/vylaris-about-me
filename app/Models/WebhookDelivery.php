<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['payload' => 'array', 'delivered_at' => 'datetime', 'next_attempt_at' => 'datetime'];

    public function webhook() { return $this->belongsTo(Webhook::class)->withoutGlobalScope('tenant'); }
}
