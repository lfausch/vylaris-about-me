<?php
// Returns every string the application translates.
$keys = [];
foreach (['app', 'resources/views', 'routes'] as $dir) {
    $dir = base_path($dir);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $code = file_get_contents($f);
        preg_match_all("/(?:__|trans_choice)\(\s*'((?:[^'\\\\]|\\\\.)*)'/", $code, $m);
        foreach ($m[1] as $k) $keys[stripslashes($k)] = 1;
    }
}
// Labels that are translated through variables.
$walk = function ($v) use (&$walk, &$keys) {
    if (is_array($v)) foreach ($v as $x) $walk($x);
    elseif (is_string($v) && preg_match('/^[A-ZÄÖÜ]/u', $v)) $keys[$v] = 1;
};
foreach (['platform.limits', 'platform.features', 'platform.permissions', 'platform.events', 'platform.kinds'] as $c) $walk(config($c));
foreach (config('components') as $def) {
    $walk($def['label'] ?? null);
    foreach ($def['fields'] as $field) { $walk($field[1]); if (in_array($field[0], ['list'])) foreach ($field[2] as $sub) $walk($sub[1]); }
}
$walk(array_values(App\Services\PluginRegistry::PERMISSIONS));
ksort($keys);
return array_keys($keys);
