<?php

namespace App\Services;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Shared by super admin and resellers. Prices are entered in major units. */
class PlanForm
{
    public function save(Request $request, ?Plan $plan, ?int $resellerId): Plan
    {
        $rules = [
            'name' => 'required|string|max:60', 'currency' => 'required|in:CHF,EUR,USD,GBP',
            'price_monthly' => 'required|numeric|min:0|max:100000', 'price_yearly' => 'required|numeric|min:0|max:1000000',
            'price_once' => 'required|numeric|min:0|max:1000000',
        ];
        foreach (array_keys(config('platform.limits')) as $key) {
            $rules["limits.$key"] = 'nullable|integer|min:0';
        }
        $data = $request->validate($rules);
        $limits = [];
        foreach (array_keys(config('platform.limits')) as $key) {
            $value = $data['limits'][$key] ?? null;
            $limits[$key] = $value === null ? null : (int) $value;
        }
        foreach (array_keys(config('platform.features')) as $key) {
            $limits[$key] = $request->boolean("features.$key");
        }
        foreach (['price_monthly', 'price_yearly', 'price_once'] as $key) {
            $data[$key] = (int) round($data[$key] * 100);
        }
        $data['limits'] = $limits;
        $data['is_default'] = $request->boolean('is_default');
        $data['active'] = $request->boolean('active');

        return DB::transaction(function () use ($data, $plan, $resellerId) {
            if ($data['is_default']) {
                Plan::where('reseller_id', $resellerId)->update(['is_default' => false]);
            }
            if ($plan) {
                $plan->update($data);

                return $plan;
            }
            $slug = Str::slug($data['name']);
            if (Plan::where('reseller_id', $resellerId)->where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(4));
            }

            return Plan::create($data + ['slug' => $slug, 'reseller_id' => $resellerId]);
        });
    }
}
