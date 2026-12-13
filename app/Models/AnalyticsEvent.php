<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class AnalyticsEvent extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    public $timestamps = false;
}
