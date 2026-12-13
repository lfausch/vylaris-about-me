<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['current_period_end' => 'datetime'];

    public function plan() { return $this->belongsTo(Plan::class); }
}
