<?php

namespace App\Services;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Installer
{
    /** @return array<int, array{label:string, ok:bool}> */
    public function requirements(): array
    {
        $checks = [['label' => 'PHP >= 8.3 ('.PHP_VERSION.')', 'ok' => version_compare(PHP_VERSION, '8.3', '>=')]];
        foreach (['pdo', 'mbstring', 'openssl', 'fileinfo', 'gd', 'zip', 'sodium', 'curl', 'dom', 'intl'] as $extension) {
            $checks[] = ['label' => "ext-$extension", 'ok' => extension_loaded($extension)];
        }
        $checks[] = ['label' => 'pdo_mysql / pdo_sqlite', 'ok' => extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite')];
        foreach (['storage', 'bootstrap/cache'] as $path) {
            $checks[] = ['label' => __('Schreibbar: :path', ['path' => $path]), 'ok' => is_writable(base_path($path))];
        }
        $env = app()->environmentFilePath();
        $checks[] = ['label' => __('Konfiguration schreibbar'), 'ok' => $this->databasePreset() !== null || is_writable(is_file($env) ? $env : dirname($env))];

        return $checks;
    }

    /** Set when the container environment already provides the database. */
    public function databasePreset(): ?array
    {
        return config('platform.db_preset') ? [
            'db_connection' => config('database.default'),
            'db_host' => config('database.connections.'.config('database.default').'.host'),
            'db_database' => config('database.connections.'.config('database.default').'.database'),
        ] : null;
    }

    public function database(array $data): void
    {
        if ($this->databasePreset() === null) {
            $connection = $data['db_connection'];
            $values = ['APP_URL' => $data['app_url'], 'DB_CONNECTION' => $connection];
            if ($connection === 'sqlite') {
                $file = database_path('database.sqlite');
                is_file($file) || touch($file);
                config(['database.connections.sqlite.database' => $file]);
            } else {
                foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
                    $value = (string) ($data["db_$key"] ?? ($key === 'port' ? 3306 : ''));
                    $values['DB_'.strtoupper($key)] = $value;
                    config(["database.connections.$connection.$key" => $value]);
                }
            }
            config(['database.default' => $connection]);
            DB::purge($connection);
            DB::connection($connection)->getPdo(); // fail before writing anything
            $this->writeEnvironment($values);
        }
        // A cancelled attempt leaves tables behind that a plain migration trips over. The
        // database of the Docker stack belongs to this app alone, so it can start over as
        // long as nobody has an account. Other databases may be shared and are left alone.
        $startOver = $this->databasePreset() !== null && in_array(config('database.default'), ['mysql', 'mariadb'], true)
            && (! Schema::hasTable('users') || DB::table('users')->doesntExist());
        Artisan::call($startOver ? 'migrate:fresh' : 'migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
    }

    private function writeEnvironment(array $values): void
    {
        $path = app()->environmentFilePath();
        $env = is_file($path) ? file_get_contents($path) : file_get_contents(base_path('.env.example'));
        if (! preg_match('/^APP_KEY=base64:/m', $env)) {
            $values['APP_KEY'] = config('app.key') ?: 'base64:'.base64_encode(random_bytes(32));
        }
        foreach ($values + ['APP_ENV' => 'production', 'APP_DEBUG' => 'false'] as $key => $value) {
            $line = $key.'="'.addcslashes(str_replace(["\r", "\n"], '', $value), '"\\$').'"';
            $env = preg_match("/^#?\s*$key=.*$/m", $env)
                ? preg_replace_callback("/^#?\s*$key=.*$/m", fn () => $line, $env, 1)
                : rtrim($env)."\n$line\n";
        }
        file_put_contents($path, $env);
    }

    public function finish(): void
    {
        file_put_contents(config('platform.installed_marker'), now()->toIso8601String());
    }
}
