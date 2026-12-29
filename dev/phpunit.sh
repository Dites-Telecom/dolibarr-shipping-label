#!/bin/sh
# Runs PHPUnit in the disposable Dolibarr. Arguments go to PHPUnit.
cd "$(dirname "$0")" || exit 1
exec docker compose exec -T -u www-data -e SHIPPINGLABEL_TEST=1 -w //var/www/html/custom/shippinglabel dolibarr php vendor/phpunit/phpunit/phpunit "$@"
