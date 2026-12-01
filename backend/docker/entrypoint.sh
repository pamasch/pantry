#!/bin/sh
set -e

DB_HOST="${DB_HOST:-database}"
DB_PORT="${DB_PORT:-3306}"

echo "Waiting for ${DB_HOST}:${DB_PORT}..."
# A plain TCP check, not a Doctrine command: doctrine:query:sql needs the
# "pantry" database to already exist (it connects with the configured
# DATABASE_URL, dbname included), but that database is exactly what
# doctrine:database:create below is responsible for creating. Checking the
# port avoids that chicken-and-egg problem.
until php -r "exit(@fsockopen('${DB_HOST}', ${DB_PORT}) ? 0 : 1);"; do
  sleep 1
done
echo "Database server is up."

php bin/console doctrine:database:create --if-not-exists --no-interaction
php bin/console doctrine:migrations:migrate --no-interaction

# Opt-in, not automatic: fixtures:load purges the database, which would
# wipe out anything you added through the UI on every container restart.
if [ "${LOAD_FIXTURES:-0}" = "1" ]; then
  php bin/console doctrine:fixtures:load --no-interaction
fi

exec "$@"
