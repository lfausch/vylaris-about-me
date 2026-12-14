<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** White label settings for the platform (scope 0) or a reseller. */
class BrandForm
{
    public const FIELDS = ['name', 'primary', 'secondary', 'accent', 'font', 'footer', 'support_email', 'support_url', 'imprint', 'privacy', 'terms', 'dpa', 'default_theme', 'mail_from_name'];

    public function __construct(private Settings $settings) {}

    public function save(Request $request, int $scope): void
    {
        $color = 'required|regex:/^#[0-9a-f]{6}$/i';
        $data = $request->validate([
            'name' => 'required|string|max:60', 'primary' => $color, 'secondary' => $color, 'accent' => $color,
            'font' => 'required|in:sans,serif,mono,rounded', 'footer' => 'nullable|string|max:300',
            'support_email' => 'nullable|email', 'support_url' => 'nullable|url:http,https',
            'imprint' => 'nullable|string|max:20000', 'privacy' => 'nullable|string|max:40000', 'terms' => 'nullable|string|max:40000', 'dpa' => 'nullable|string|max:40000',
            'default_theme' => 'nullable|integer', 'mail_from_name' => 'nullable|string|max:60',
            'logo' => 'nullable|file|mimetypes:image/png,image/jpeg,image/webp|max:1024',
            'favicon' => 'nullable|file|mimetypes:image/png,image/x-icon,image/vnd.microsoft.icon|max:256',
        ]);
        foreach (self::FIELDS as $field) {
            $this->settings->set("brand.$field", isset($data[$field]) ? (string) $data[$field] : null, $scope);
        }
        foreach (['logo', 'favicon'] as $field) {
            if ($file = $request->file($field)) {
                $path = $file->store("brand/$scope", 'public');
                Storage::disk('public')->setVisibility($path, 'public');
                $this->settings->set("brand.$field", $path, $scope);
            }
        }
    }
}
