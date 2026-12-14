#!/bin/sh
set -e
cd /var/www/html

# Bring the code volume up to date after the image was rebuilt. A newer version
# that the built-in updater installed is kept.
sync_code() {
    build=$(cat /usr/src/app/.build-id)
    [ "$(cat .build-id 2>/dev/null)" != "$build" ] || return 0
    if [ -f .build-id ] && php -r 'exit(version_compare(trim(file_get_contents("VERSION")), trim(file_get_contents("/usr/src/app/VERSION")), ">") ? 0 : 1);'; then
        echo "Keeping version $(cat VERSION), installed by the updater"
    else
        echo "Installing version $(cat /usr/src/app/VERSION) from the image"
        # Removed first: an interrupted copy starts over next time.
        rm -f .build-id
        find /var/www/html -mindepth 1 -maxdepth 1 ! -name storage -exec rm -rf {} +
        tar -C /usr/src/app --exclude=./.build-id -cf - . | tar -C /var/www/html -xf -
        find /var/www/html -path /var/www/html/storage -prune -o -exec chown www-data:www-data {} +
    fi
    echo "$build" > .build-id
}
mkdir -p storage
# All containers start at once; one copies, the others wait.
(
    flock 9
    sync_code
) 9> storage/.sync.lock

mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

# Keep one APP_KEY across restarts and across all containers.
if [ -z "$APP_KEY" ]; then
    if [ ! -s storage/app/.app-key ]; then
        (set -C; php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/.app-key) 2>/dev/null || true
    fi
    APP_KEY="$(cat storage/app/.app-key)"
    export APP_KEY
fi

chown -R www-data:www-data storage bootstrap/cache

until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Exception $e) { exit(1); }'; do
    echo "Waiting for the database"
    sleep 2
done

as_app() { setpriv --reuid=www-data --regid=www-data --init-groups "$@"; }

if [ "$1" = "apache2-foreground" ]; then
    [ -L public/storage ] || php artisan storage:link >/dev/null
    # Upgrades after an image rebuild.
    if [ -f storage/app/installed ]; then
        as_app php artisan migrate --force
    fi
    exec "$@"
fi

# Worker and scheduler have nothing to do before the web installer has run.
while [ ! -f storage/app/installed ]; do
    sleep 5
done

exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
