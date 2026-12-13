<?php

/*
 * Builds a signed release archive for shared hosting and the built-in updater.
 *   composer install --no-dev && npm ci && npm run build
 *   UPDATE_PRIVATE_KEY=... php scripts/release.php [stable|beta|staging]
 */

$root = dirname(__DIR__);
$key = base64_decode((string) getenv('UPDATE_PRIVATE_KEY'), true);
if (strlen((string) $key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    fwrite(STDERR, "UPDATE_PRIVATE_KEY is missing (php artisan platform keys).\n");
    exit(1);
}
foreach (['vendor/autoload.php', 'public/build/manifest.json'] as $needed) {
    is_file("$root/$needed") || exit("Missing $needed\n");
}

$version = trim(file_get_contents("$root/VERSION"));
$channel = $argv[1] ?? 'stable';
@mkdir("$root/dist");
$zip = new ZipArchive;
$zip->open("$root/dist/vylaris-about-me-$version.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || exit("Cannot write archive\n");

$include = ['app', 'bootstrap/app.php', 'bootstrap/providers.php', 'config', 'database/migrations', 'database/seeders', 'docs', 'lang', 'public', 'resources', 'routes', 'vendor',
    'artisan', 'composer.json', 'composer.lock', '.env.example', 'VERSION', 'CHANGELOG.md', 'LICENSE', 'README.md'];
$files = [];
foreach ($include as $path) {
    $full = "$root/$path";
    $list = is_dir($full)
        ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS))
        : (is_file($full) ? [new SplFileInfo($full)] : []);
    foreach ($list as $file) {
        $name = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (! $file->isFile() || str_contains($name, '/.git/') || str_starts_with($name, 'public/storage') || $name === 'public/hot') {
            continue;
        }
        $files[$name] = hash_file('sha256', $file->getPathname());
        $zip->addFile($file->getPathname(), $name);
    }
}

$release = json_encode(['version' => $version, 'channel' => $channel, 'requires' => ['php' => '8.3'], 'files' => $files], JSON_UNESCAPED_SLASHES);
$zip->addFromString('release.json', $release);
$zip->addFromString('release.sig', base64_encode(sodium_crypto_sign_detached($release, $key)));
// Empty writable directories for a fresh upload.
foreach (['storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
    $zip->addEmptyDir($dir);
}
$zip->close();
echo "dist/vylaris-about-me-$version.zip: ".count($files)." files\n";
