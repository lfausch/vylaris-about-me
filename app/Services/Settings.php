<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    public function all(int $organizationId = 0): array
    {
        return Cache::remember("settings.$organizationId", 300, fn () => Setting::where('organization_id', $organizationId)->pluck('value', 'key')->all());
    }

    public function get(string $key, mixed $default = null, int $organizationId = 0): mixed
    {
        return $this->all($organizationId)[$key] ?? $default;
    }

    public function set(string $key, ?string $value, int $organizationId = 0): void
    {
        if ($value === null || $value === '') {
            Setting::where(['organization_id' => $organizationId, 'key' => $key])->delete();
        } else {
            Setting::updateOrCreate(['organization_id' => $organizationId, 'key' => $key], ['value' => $value]);
        }
        Cache::forget("settings.$organizationId");
    }
}
