<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Turns untrusted builder input into the shape defined in config/components.php. */
class Components
{
    public const STYLE = [
        'span' => [1, 12], 'mobile_span' => [1, 12], 'padding' => [0, 96], 'margin' => [0, 96], 'radius' => [0, 48],
        'border' => [0, 8], 'size' => [12, 28], 'x' => [0, 100], 'y' => [0, 4000], 'w' => [10, 100],
    ];

    public function clean(array $component): ?array
    {
        $type = $component['type'] ?? '';
        $definition = config("components.$type");
        if (! $definition) {
            return null;
        }

        return [
            'uid' => preg_match('/^[a-z0-9]{6,16}$/', $component['uid'] ?? '') ? $component['uid'] : Str::lower(Str::random(10)),
            'type' => $type,
            'config' => $this->fields($definition['fields'], (array) ($component['config'] ?? [])),
            'style' => $this->style((array) ($component['style'] ?? [])),
            'active' => (bool) ($component['active'] ?? true),
            'starts_at' => null,
        ];
    }

    private function fields(array $fields, array $input): array
    {
        $out = [];
        foreach ($fields as $name => $field) {
            $type = $field[0];
            $value = $input[$name] ?? null;
            if ($type === 'list') {
                $out[$name] = collect(is_array($value) ? $value : [])->take(60)
                    ->map(fn ($row) => $this->fields($field[2], (array) $row))->values()->all();

                continue;
            }
            $out[$name] = $this->value($type, $value, $field[2] ?? []);
        }

        return $out;
    }

    private function value(string $type, mixed $value, array $options): mixed
    {
        if ($type === 'bool') {
            return (bool) $value;
        }
        if ($value === null || ! is_scalar($value)) {
            return $type === 'select' ? $options[0] : '';
        }
        $value = trim((string) $value);

        return match ($type) {
            'select' => in_array($value, $options, true) ? $value : $options[0],
            'number' => $value === '' ? '' : max(0, min(2000000000, (int) $value)),
            'media' => preg_match('/^[0-9a-f-]{36}$/', $value) ? $value : '',
            'url' => $this->url($value, false),
            'link' => $this->url($value, true),
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : '',
            'datetime' => strtotime($value) ? date('Y-m-d\TH:i', strtotime($value)) : '',
            'code' => mb_substr($value, 0, 20000),
            'markdown', 'textarea' => mb_substr($value, 0, 10000),
            default => mb_substr($value, 0, 300),
        };
    }

    /** Only harmless schemes; internal links start with a single slash. */
    public function url(string $value, bool $allowLocal): string
    {
        if ($value === '') {
            return '';
        }
        if ($allowLocal && preg_match('#^(/(?![/\\\\])|\#)#', $value)) {
            return mb_substr($value, 0, 500);
        }
        if (preg_match('#^(mailto|tel):[^\s<>"]+$#i', $value) && $allowLocal) {
            return $value;
        }
        if (! preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)) {
            $value = 'https://'.$value;
        }

        return preg_match('#^https?://[^\s<>"]+$#i', $value) ? mb_substr($value, 0, 500) : '';
    }

    public function style(array $input): array
    {
        $out = [];
        foreach (self::STYLE as $key => [$min, $max]) {
            if (isset($input[$key]) && is_numeric($input[$key])) {
                $out[$key] = max($min, min($max, (int) $input[$key]));
            }
        }
        foreach (['background', 'color'] as $key) {
            if (preg_match('/^#[0-9a-f]{6}$/i', $input[$key] ?? '')) {
                $out[$key] = $input[$key];
            }
        }
        foreach (['shadow' => ['none', 'soft', 'strong', 'glow'], 'animation' => ['none', 'fade', 'rise', 'zoom', 'slide'], 'device' => ['all', 'desktop', 'mobile']] as $key => $allowed) {
            if (in_array($input[$key] ?? null, $allowed, true)) {
                $out[$key] = $input[$key];
            }
        }

        return $out;
    }

    /** What a person may change on top of a theme. */
    public const LOOK = [
        'font' => ['sans', 'serif', 'mono', 'rounded'], 'button' => ['solid', 'outline', 'soft'],
        'card' => ['glass', 'flat', 'outline', 'none'], 'corners' => ['square', 'rounded', 'pill'],
        'links' => ['list', 'grid'], 'effect' => ['none', 'snow', 'fireflies', 'confetti'],
    ];

    /** Page wide design settings. */
    public function design(array $input): array
    {
        $out = ['layout' => ($input['layout'] ?? '') === 'free' ? 'free' : 'flow'];
        $out['width'] = max(360, min(1400, (int) ($input['width'] ?? 720)));
        $out['gap'] = max(0, min(64, (int) ($input['gap'] ?? 16)));
        $out['height'] = max(400, min(6000, (int) ($input['height'] ?? 1200)));
        foreach (['background', 'background2'] as $key) {
            if (preg_match('/^#[0-9a-f]{6}$/i', $input[$key] ?? '')) {
                $out[$key] = $input[$key];
            }
        }
        foreach (self::LOOK as $key => $allowed) {
            if (in_array($input[$key] ?? null, $allowed, true)) {
                $out[$key] = $input[$key];
            }
        }
        if (preg_match('/^#[0-9a-f]{6}$/i', $input['primary'] ?? '')) {
            $out['primary'] = $input['primary'];
        }
        if (! empty($input['ring'])) {
            $out['ring'] = true;
        }
        if (preg_match('/^[0-9a-f-]{36}$/', $input['background_image'] ?? '')) {
            $out['background_image'] = $input['background_image'];
        }

        return $out;
    }
}
