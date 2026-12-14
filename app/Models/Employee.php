<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A person on the roster of a company or club, with the page that belongs to them. */
class Employee extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['link_ids' => 'array', 'listed' => 'bool', 'invited_at' => 'datetime'];

    /** Rows that occupy a seat of the plan. */
    public const COUNTED = ['invited', 'active'];

    public function organization() { return $this->belongsTo(Organization::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function profile() { return $this->belongsTo(Profile::class)->withoutGlobalScope('tenant'); }
}
