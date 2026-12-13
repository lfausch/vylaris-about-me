<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $guarded = ['id'];

    public function profile() { return $this->belongsTo(Profile::class)->withoutGlobalScope('tenant'); }
}
