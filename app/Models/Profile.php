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
    public function components() { return $this->hasMany(ProfileComponent::class)->orderBy('position'); }
    public function versions() { return $this->hasMany(ProfileVersion::class)->orderByDesc('number'); }
    public function publishedVersion() { return $this->belongsTo(ProfileVersion::class, 'published_version_id'); }
    public function theme() { return $this->belongsTo(Theme::class); }
    public function domains() { return $this->hasMany(Domain::class); }
}
