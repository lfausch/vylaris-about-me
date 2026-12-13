<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Metric extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['values' => 'array', 'created_at' => 'datetime'];

    public $timestamps = false;
}
