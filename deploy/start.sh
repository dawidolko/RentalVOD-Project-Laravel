#!/bin/sh
# start.sh: the one process tree of the container. It caches the configuration, the routes and the views, builds the
# database from the sample data (php artisan app:reset-demo) and then keeps three things running: PHP-FPM, nginx and a
# clock that puts the sample data back every night at 02:00 UTC. When PHP-FPM or nginx ends, the container ends with it
# and Docker starts it again. Settings come from the environment (deploy/init-env.sh). It runs as www-data, never as root.
set -eu
cd "${DEMO_ROOT:-/var/www/html}"

if [ -z "${APP_KEY:-}" ]; then
    echo "start: APP_KEY is not set (deploy/init-env.sh makes it)" >&2
    exit 1
fi

[ -e "$DB_DATABASE" ] || : > "$DB_DATABASE"
php artisan config:cache --quiet
php artisan route:cache --quiet
php artisan view:cache --quiet
php artisan app:reset-demo --quiet

nightly() {
    while :; do
        sleep "$((86400 - ($(date +%s) - 7200) % 86400))"
        nice -n 10 php artisan app:reset-demo --quiet || echo "start: the nightly reset failed" >&2
    done
}

php-fpm -F &
fpm=$!
nginx -e /dev/stderr -c /etc/nginx/demo.conf -g "daemon off;" &
web=$!
nightly &
clock=$!

stop() {
    kill -QUIT "$web" "$fpm" 2> /dev/null || true
    kill "$clock" 2> /dev/null || true
    wait "$web" "$fpm" 2> /dev/null || true
    exit 0
}
trap stop TERM INT QUIT

echo "start: ready on port 3000"
while kill -0 "$fpm" 2> /dev/null && kill -0 "$web" 2> /dev/null; do
    sleep 5 &
    wait $! || true
done
echo "start: PHP-FPM or nginx has ended" >&2
exit 1
