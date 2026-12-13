<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use BelongsToOrganization;

    protected $table = 'media';

    protected $guarded = ['id'];

    use \Illuminate\Database\Eloquent\SoftDeletes;
    public function versions() { return $this->hasMany(MediaVersion::class)->orderByDesc('version'); }
    public function url(bool $thumb = false): string { return route('media.show', [$this->uuid, 'v' => $this->version, 'thumb' => $thumb ? 1 : null]); }
    public function isImage(): bool { return str_starts_with($this->mime, 'image/'); }
}
