#!/bin/sh
set -eu

su -s /bin/sh www-data -c 'cd /var/www/html && php artisan migrate --force'

if [ "${RENDER_DEMO_SEED:-false}" = "true" ]; then
    su -s /bin/sh www-data -c 'cd /var/www/html && php artisan db:seed --force'
fi

exec "$@"
