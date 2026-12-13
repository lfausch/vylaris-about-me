<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileComponent extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['config' => 'array', 'style' => 'array', 'active' => 'bool'];
}
