#!/bin/sh
set -eu

if [ "${RUN_MIGRATIONS:-1}" = "1" ]; then
    attempt=1
    max_attempts=30

    until php bin/console dbal:run-sql "SELECT 1" --quiet >/dev/null 2>&1; do
        if [ "$attempt" -ge "$max_attempts" ]; then
            echo "MariaDB is still unavailable after ${max_attempts} attempts." >&2
            exit 1
        fi

        echo "Waiting for MariaDB (${attempt}/${max_attempts})..."
        attempt=$((attempt + 1))
        sleep 2
    done

    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    php bin/console doctrine:mongodb:schema:update --no-interaction
fi

exec docker-php-entrypoint "$@"
