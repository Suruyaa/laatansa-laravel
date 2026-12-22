#!/bin/sh
set -e

echo "Menunggu database siap..."
ATTEMPTS=0
until php -r '
$host = getenv("DB_HOST") ?: "db";
$port = getenv("DB_PORT") ?: "3306";
$db = getenv("DB_DATABASE") ?: "laatansa_monitoring";
$user = getenv("DB_USERNAME") ?: "root";
$pass = getenv("DB_PASSWORD") ?: "";
try {
    new PDO("mysql:host=$host;port=$port;dbname=$db", $user, $pass, [PDO::ATTR_TIMEOUT => 2]);
    exit(0);
} catch (Throwable $e) {
    exit(1);
}
' 2>/dev/null; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 60 ]; then
        echo "Database tidak dapat dihubungi setelah 60 percobaan." >&2
        exit 1
    fi
    sleep 1
done

php artisan migrate --force
php artisan db:seed --force || true

exec php artisan serve --host=0.0.0.0 --port=8000
