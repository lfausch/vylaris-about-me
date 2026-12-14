<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_personal' => 'bool', 'is_reseller' => 'bool', 'domain_auto_join' => 'bool', 'domain_verified_at' => 'datetime', 'suspended_at' => 'datetime',
        'approved_at' => 'datetime', 'dpa_accepted_at' => 'datetime', 'rejected_at' => 'datetime', 'review_requested_at' => 'datetime', 'reported_at' => 'datetime', 'company' => 'array'];

    public const TYPES = ['personal', 'company', 'club'];

    /** Companies and clubs have their own address space and employee pages. */
    public function isCompany(): bool
    {
        return $this->type === 'company' || $this->type === 'club';
    }

    public function isClub(): bool
    {
        return $this->type === 'club';
    }

    /** Whether visitors may see the pages of this organisation. */
    public function isLive(): bool
    {
        return ! $this->suspended_at && (! $this->isCompany() || $this->approved_at !== null);
    }

    /** Company page settings merged with their defaults. */
    public function companySettings(): array
    {
        return ($this->company ?? []) + [
            'description' => '', 'website' => '', 'address' => '', 'email' => '', 'phone' => '', 'logo' => '',
            'theme_id' => null, 'color' => '', 'links' => [], 'mode' => 'locked', 'directory' => false, 'setup_done' => false,
        ];
    }

    public function updateCompany(array $values): void
    {
        $this->company = $values + $this->companySettings();
        $this->save();
    }

    public function employees() { return $this->hasMany(Employee::class); }

    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }
    public function reseller() { return $this->belongsTo(self::class, 'reseller_id'); }
    public function plan() { return $this->belongsTo(Plan::class); }
    public function memberships() { return $this->hasMany(Membership::class); }

    /** Ids of this organisation and all ancestors, nearest first. */
    public function lineage(): array
    {
        $ids = [];
        for ($node = $this; $node && ! in_array($node->id, $ids, true); $node = $node->parent) {
            $ids[] = $node->id;
        }

        return $ids;
    }

    /** Ids of all descendants including this one. */
    public function subtree(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier = self::whereIn('parent_id', $frontier)->whereNotIn('id', $ids)->pluck('id')->all()) {
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }
}
