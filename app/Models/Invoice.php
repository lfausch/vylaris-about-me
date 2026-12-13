<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['paid_at' => 'datetime', 'refunded_at' => 'datetime'];

    public function subscription() { return $this->belongsTo(Subscription::class); }
}
