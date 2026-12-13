<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = ['events' => 'array', 'secret' => 'encrypted', 'active' => 'bool'];

    public function deliveries() { return $this->hasMany(WebhookDelivery::class)->latest('id'); }
}
