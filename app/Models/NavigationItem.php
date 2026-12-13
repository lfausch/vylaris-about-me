<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class NavigationItem extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    public $timestamps = false;
}
