<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['tokens' => 'array', 'premium' => 'boolean'];
}
