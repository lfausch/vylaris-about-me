<?php

/*
 * Builds the one archive for Docker (install.sh) and shared hosting.
 *   composer install --no-dev && npm ci && npm run build
 *   php scripts/release.php [stable|beta|staging]
 * With UPDATE_PRIVATE_KEY set the archive is signed for the built-in updater.
 */

$root = dirname(__DIR__);
$key = base64_decode((string) getenv('UPDATE_PRIVATE_KEY'), true);
$signed = getenv('UPDATE_PRIVATE_KEY') !== false && getenv('UPDATE_PRIVATE_KEY') !== '';
if ($signed && strlen((string) $key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    fwrite(STDERR, "UPDATE_PRIVATE_KEY is invalid (php artisan platform keys).\n");
    exit(1);
}
is_dir("$root/vendor/phpunit") && exit("Dev dependencies installed: run composer install --no-dev first\n");
foreach (['vendor/autoload.php', 'public/build/manifest.json'] as $needed) {
    is_file("$root/$needed") || exit("Missing $needed\n");
}

$version = trim(file_get_contents("$root/VERSION"));
$channel = $argv[1] ?? 'stable';
@mkdir("$root/dist");
$zip = new ZipArchive;
$zip->open("$root/dist/vylaris-about-me-$version.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || exit("Cannot write archive\n");

// Installations verify later updates with this key.
if ($signed) {
    file_put_contents("$root/resources/update.pub", base64_encode(sodium_crypto_sign_publickey_from_secretkey($key))."\n");
} else {
    @unlink("$root/resources/update.pub");
}

$include = ['app', 'bootstrap/app.php', 'bootstrap/providers.php', 'config', 'database/migrations', 'database/seeders', 'docs', 'lang', 'public', 'resources', 'routes', 'vendor',
    'artisan', 'composer.json', 'composer.lock', '.env.example', 'VERSION', 'CHANGELOG.md', 'LICENSE', 'README.md',
    // Shared hosting without a configurable document root.
    '.htaccess',
    // Docker.
    'install.sh', 'Dockerfile', 'docker', 'docker-compose.yml', 'docker-compose.https.yml', 'docker-compose.proxy.yml', '.dockerignore', '.env.docker.example',
    'package.json', 'package-lock.json', '.npmrc', 'vite.config.js'];
$files = [];
foreach ($include as $path) {
    $full = "$root/$path";
    file_exists($full) || exit("Missing $path\n");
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

// Raised in the Dockerfile when an update needs a rebuilt image.
preg_match('/^ENV VAM_RUNTIME=(\d+)$/m', file_get_contents("$root/Dockerfile"), $runtime) || exit("VAM_RUNTIME missing in Dockerfile\n");
$release = json_encode(['version' => $version, 'channel' => $channel, 'requires' => ['php' => '8.3', 'runtime' => (int) $runtime[1]], 'files' => $files], JSON_UNESCAPED_SLASHES);
$zip->addFromString('release.json', $release);
if ($signed) {
    $zip->addFromString('release.sig', base64_encode(sodium_crypto_sign_detached($release, $key)));
}
$zip->setExternalAttributesName('install.sh', ZipArchive::OPSYS_UNIX, 0100755 << 16);
// Empty writable directories for a fresh upload.
foreach (['storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
    $zip->addEmptyDir($dir);
}
$zip->close();
echo "dist/vylaris-about-me-$version.zip: ".count($files)." files\n";
