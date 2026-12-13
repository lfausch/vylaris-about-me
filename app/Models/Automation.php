<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Automation extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['steps' => 'array', 'active' => 'bool'];

    public function runs() { return $this->hasMany(AutomationRun::class)->latest('id'); }
}
