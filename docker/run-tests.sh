#!/bin/sh
# Runs the integration tests in Docker (PHP 8.3 + MariaDB 11.4).
# Any arguments are passed to PHPUnit, e.g. `docker/run-tests.sh --filter Visibility`.
set -e

cd "$(dirname "$0")/.."

export HOST_UID="$(id -u)" HOST_GID="$(id -g)"
compose="docker compose -f docker/compose.yml"

trap '$compose down --volumes=false >/dev/null 2>&1' EXIT

$compose run --rm php sh -c 'composer install --no-interaction --quiet && composer test:setup >/dev/null && vendor/bin/phpunit -c tests/phpunit.integration.xml "$@"' -- "$@"
