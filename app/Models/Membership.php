<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // Leaving a company also removes the employee page.
        static::deleted(function (Membership $membership) {
            foreach (Employee::where(['organization_id' => $membership->organization_id, 'user_id' => $membership->user_id])->get() as $employee) {
                app(\App\Services\Onboarding::class)->offboard($employee);
            }
        });
    }

    public function user() { return $this->belongsTo(User::class); }
    public function role() { return $this->belongsTo(Role::class); }
    public function organization() { return $this->belongsTo(Organization::class); }
}
