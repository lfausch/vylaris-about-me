<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['verified_at' => 'datetime', 'ssl_expires_at' => 'datetime', 'checked_at' => 'datetime'];

    public function profile() { return $this->belongsTo(Profile::class); }
}
