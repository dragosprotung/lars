#!/bin/sh
# Starts the production container.
# Anything but php-fpm (a console command) runs as it is.
set -eu

if [ "${1:-}" = "php-fpm" ]; then
    # The web server in front serves the static files from a folder of its own.
    # This container fills that folder from its image on every start, so the assets always match the code.
    if [ -d /srv/public ]; then
        cp -a /app/public/. /srv/public/
        # What the image no longer has goes last, once the new files are in place.
        (cd /srv/public && find . -type f | while read -r file; do
            [ -e "/app/public/$file" ] || rm -f "$file"
        done)
    fi

    # php-fpm's workers run as www-data, so the database and its folder have to be theirs.
    mkdir -p /app/data
    chown -R www-data:www-data /app/data
    su -s /bin/sh www-data -c 'php /app/bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration'
fi

exec docker-php-entrypoint "$@"
