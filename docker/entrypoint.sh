#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Hapus cache konfigurasi/route lama agar variabel environment terbaru terbaca
rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php bootstrap/cache/events.php

# Buat APP_KEY unik & persisten pada volume storage bila belum diisi lewat .env
KEY_FILE="storage/app/.app_key"
if [ -z "${APP_KEY:-}" ]; then
    if [ -s "$KEY_FILE" ]; then
        APP_KEY="$(tr -d '\r\n' < "$KEY_FILE")"
    else
        APP_KEY="$(php -r "echo 'base64:'.base64_encode(random_bytes(32));")"
        printf '%s' "$APP_KEY" > "$KEY_FILE"
        chmod 600 "$KEY_FILE"
    fi
    export APP_KEY
fi

# Pastikan symlink storage publik tersedia
if [ ! -L public/storage ]; then
    rm -rf public/storage
    php artisan storage:link --no-interaction
fi

echo "[entrypoint] Menunggu database MySQL (${DB_HOST:-db}:${DB_PORT:-3306}) siap..."
php -r '
$host = getenv("DB_HOST") ?: "db";
$port = getenv("DB_PORT") ?: "3306";
$db   = getenv("DB_DATABASE") ?: "sistem_manajemen_aplikasi";
$user = getenv("DB_USERNAME") ?: "simbangda";
$pass = getenv("DB_PASSWORD") ?: "";
$dsn  = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

for ($i = 1; $i <= 60; $i++) {
    try {
        new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
        exit(0);
    } catch (Throwable $e) {
        if ($i === 60) {
            fwrite(STDERR, "[entrypoint] Gagal terhubung ke MySQL: " . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        sleep(2);
    }
}
'

echo "[entrypoint] Menjalankan migrasi database..."
php artisan migrate --force --no-interaction

NEEDS_SEED="$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$hasUsers = Illuminate\Support\Facades\Schema::hasTable("users") && App\Models\User::count() > 0;
$hasApps  = Illuminate\Support\Facades\Schema::hasTable("inventaris_aplikasi") && App\Models\InventarisAplikasi::count() > 0;
echo ($hasUsers && $hasApps) ? "0" : "1";
')"

if [ "${FORCE_DB_SEED:-false}" = "true" ] || [ "$NEEDS_SEED" = "1" ]; then
    echo "[entrypoint] Melakukan seeding data real (434 aplikasi & seluruh master data)..."
    php artisan db:seed --force --no-interaction
else
    echo "[entrypoint] Dataset real sudah tersedia di database; melewati seeding ulang."
fi

echo "[entrypoint] Membangun cache optimasi Laravel..."
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

chown -R www-data:www-data storage bootstrap/cache

echo "[entrypoint] Server siap melayani permintaan di container port 80."
exec "$@"
