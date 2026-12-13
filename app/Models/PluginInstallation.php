<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class PluginInstallation extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['granted' => 'array', 'config' => 'array', 'secret' => 'encrypted', 'active' => 'bool'];

    public function plugin() { return $this->belongsTo(Plugin::class); }
}
