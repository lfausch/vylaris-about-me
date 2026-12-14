<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['design' => 'array', 'seo' => 'array', 'visible_from' => 'datetime', 'visible_until' => 'datetime', 'published_at' => 'datetime', 'verified_at' => 'datetime', 'suspended_at' => 'datetime'];

    protected $hidden = ['password'];

    protected static function booted(): void
    {
        // Pages of a company live below its address, all others at the root.
        static::creating(function (Profile $profile) {
            $organization = Organization::find($profile->organization_id);
            $profile->namespace = $organization?->isCompany() ? $organization->id : 0;
        });
        static::updated(function (Profile $profile) {
            // The roster remembers the address, so it can redirect after somebody left.
            if ($profile->wasChanged('slug')) {
                Employee::where('profile_id', $profile->id)->update(['slug' => $profile->slug]);
            }
        });
    }

    /** Address below the base URL: "name" or "company/name". */
    public function path(): string
    {
        return $this->namespace ? $this->organization->slug.'/'.$this->slug : $this->slug;
    }

    public function employee() { return $this->hasOne(Employee::class); }
    public function components() { return $this->hasMany(ProfileComponent::class)->orderBy('position'); }
    public function versions() { return $this->hasMany(ProfileVersion::class)->orderByDesc('number'); }
    public function publishedVersion() { return $this->belongsTo(ProfileVersion::class, 'published_version_id'); }
    public function theme() { return $this->belongsTo(Theme::class); }
    public function domains() { return $this->hasMany(Domain::class); }
}
