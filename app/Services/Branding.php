<?php

namespace App\Services;

use App\Models\Organization;

/** White label values: defaults < global settings < reseller settings. */
class Branding
{
    public function __construct(private Settings $settings) {}

    public function for(?Organization $organization = null): array
    {
        $brand = config('platform.branding');
        $layers = [0];
        if ($organization) {
            $reseller = $organization->is_reseller ? $organization->id : $organization->reseller_id;
            if ($reseller) {
                $layers[] = $reseller;
            }
        }
        foreach ($layers as $id) {
            foreach ($this->settings->all($id) as $key => $value) {
                if (str_starts_with($key, 'brand.')) {
                    $brand[substr($key, 6)] = $value;
                }
            }
        }
        // Colours end up inside a style tag.
        foreach (['primary', 'secondary', 'accent'] as $color) {
            if (! preg_match('/^#[0-9a-f]{6}$/i', $brand[$color])) {
                $brand[$color] = config("platform.branding.$color");
            }
        }

        return $brand;
    }
}
