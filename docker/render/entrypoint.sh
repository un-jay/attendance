#!/bin/sh
# 起動のたびに、データベースを作り直して見本のデータを入れる
set -e

PORT="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Renderが自動で作る値は32バイトのbase64なので、Laravelが読める形にする
case "$APP_KEY" in
    '' ) echo 'APP_KEY が設定されていません' >&2; exit 1 ;;
    base64:* ) ;;
    * ) export APP_KEY="base64:${APP_KEY}" ;;
esac
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/demo.sqlite}"

as_app() { runuser -u www-data -- "$@"; }

rm -f "$DB_DATABASE"
as_app touch "$DB_DATABASE"
as_app php artisan optimize
as_app php artisan migrate --force
as_app php artisan db:seed --force

exec apache2-foreground
