<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogEntry extends Model
{
    protected $table = 'logs';

    protected $guarded = ['id'];

    protected $casts = ['context' => 'array', 'created_at' => 'datetime'];

    public $timestamps = false;
    public function user() { return $this->belongsTo(User::class); }
}
