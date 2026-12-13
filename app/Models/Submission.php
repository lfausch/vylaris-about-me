<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['data' => 'array'];

    public function profile() { return $this->belongsTo(Profile::class); }
}
