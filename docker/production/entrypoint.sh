#!/bin/sh
# web                 serves the website and the API
# migrate             updates the database
# console <command>   runs a command of the API, such as a scheduled task
set -eu
api=/app/mobicoop-platform/api
umask 027
mkdir -p /app/var/sessions "$api/var/documents"

# A database last updated by Doctrine Migrations 1 or 2 names its versions by their number only.
convert_versions() {
  namespace=DoctrineMigrations
  [ "$2" = migration_versions ] || namespace='App\\Migrations'
  if php "$1" dbal:run-sql "SHOW TABLES LIKE '$2'" | grep -q "$2"; then
    php "$1" dbal:run-sql "ALTER TABLE $2 MODIFY version VARCHAR(191) NOT NULL"
    php "$1" dbal:run-sql "UPDATE $2 SET version = CONCAT('$namespace\\\\Version', version) WHERE version REGEXP '^[0-9]{14}\$'"
    php "$1" doctrine:migrations:sync-metadata-storage --no-interaction
  fi
}

case "${1:-web}" in
  web)
    : "${SITE_HOST:?}" "${API_HOST:?}" "${DATA_HOST:?}"
    export MOBILE_HOST="${MOBILE_HOST:-}"
    cp -Rn /opt/upload-defaults/. "$api/public/upload/"
    php "$api/bin/console" cache:warmup --no-interaction
    php /app/bin/console cache:warmup --no-interaction
    exec apache2-foreground
    ;;
  migrate)
    convert_versions "$api/bin/console" migration_versions
    php "$api/bin/console" doctrine:migrations:migrate --no-interaction --allow-no-migration
    convert_versions /app/bin/console client_migs
    exec php /app/bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    ;;
  console)
    shift
    exec php "$api/bin/console" "$@"
    ;;
  *)
    exec "$@"
    ;;
esac
