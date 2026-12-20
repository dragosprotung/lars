#!/bin/sh
# Runs a console command in the production container as the app's own user, whoever calls it.
# The database's files belong to that user: one written by root next to them could lock the app out.
set -eu

exec su -s /bin/sh www-data -c 'exec php /app/bin/console "$@"' -- lares-console "$@"
