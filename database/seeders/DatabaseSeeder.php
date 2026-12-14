<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Template;
use App\Models\Theme;
use App\Services\Accounts;
use Illuminate\Database\Seeder;

/** Base data only. No demo users and no sample statistics. */
class DatabaseSeeder extends Seeder
{
    public function run(Accounts $accounts): void
    {
        foreach (array_keys(config('platform.system_roles')) as $key) {
            $accounts->systemRole($key);
        }

        if (! Plan::whereNull('reseller_id')->exists()) {
            $all = array_fill_keys(array_keys(config('platform.features')), true);
            $none = array_fill_keys(array_keys(config('platform.features')), false);
            Plan::create(['name' => 'Free', 'slug' => 'free', 'is_default' => true, 'limits' => ['profiles' => 3, 'members' => 3, 'employees' => 5, 'storage_mb' => 200, 'domains' => 1, 'analytics_days' => 90] + $none]);
            Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_monthly' => 900, 'price_yearly' => 9000, 'limits' => ['profiles' => 25, 'members' => 10, 'employees' => 50, 'storage_mb' => 5000, 'domains' => 10, 'analytics_days' => 730] + $all]);
            Plan::create(['name' => 'Business', 'slug' => 'business', 'price_monthly' => 2900, 'price_yearly' => 29000, 'limits' => ['profiles' => null, 'members' => null, 'employees' => null, 'storage_mb' => 50000, 'domains' => null, 'analytics_days' => null] + $all]);
        }

        foreach (config('themes.presets') as $name => $tokens) {
            Theme::firstOrCreate(['organization_id' => null, 'name' => $name], ['tokens' => $tokens + config('themes.default'), 'premium' => in_array($name, config('themes.premium'), true)]);
        }

        $block = fn (string $type, array $config, array $style = []) => ['uid' => substr(md5($type.json_encode($config)), 0, 10), 'type' => $type, 'config' => $config, 'style' => $style, 'active' => true];
        foreach ([
            'Link in Bio' => [$block('header', ['name' => 'Name']), $block('links', ['items' => []]), $block('social', ['items' => []])],
            'Unternehmen' => [$block('header', ['name' => 'Firma']), $block('business', [], ['span' => 6]), $block('contact', ['title' => 'Kontakt', 'form' => true], ['span' => 6])],
            'Verein' => [$block('header', ['name' => 'Verein']), $block('text', ['heading' => 'Über uns']), $block('widget', ['mode' => 'calendar', 'title' => 'Termine'], ['span' => 6]), $block('links', ['items' => []], ['span' => 6])],
        ] as $name => $components) {
            Template::firstOrCreate(['organization_id' => null, 'name' => $name], ['snapshot' => ['title' => $name, 'design' => ['layout' => 'flow', 'width' => 760], 'theme' => [], 'components' => $components]]);
        }
    }
}
