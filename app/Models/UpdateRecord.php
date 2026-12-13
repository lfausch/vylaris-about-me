<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdateRecord extends Model
{
    protected $table = 'updates';

    protected $guarded = ['id'];
}
