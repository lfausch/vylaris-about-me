<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class License extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'history' => 'array'];
}
