<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['seo' => 'array', 'publish_at' => 'datetime'];

    public function author() { return $this->belongsTo(User::class, 'author_id'); }
    public function media() { return $this->belongsTo(Media::class); }
    public function terms() { return $this->belongsToMany(Term::class); }
    public function versions() { return $this->hasMany(PageVersion::class)->latest('id'); }
    public function scopeLive($q) { return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('publish_at')->orWhere('publish_at', '<=', now())); }
}
