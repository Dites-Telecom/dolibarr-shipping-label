#!/bin/sh
# Runs PHPUnit in the disposable Dolibarr. Arguments go to PHPUnit.
# disable_functions: the image forbids proc_open, that a test needs to start its fake proxy.
cd "$(dirname "$0")" || exit 1
exec docker compose exec -T -u www-data -e SHIPPINGLABEL_TEST=1 -w //var/www/html/custom/shippinglabel dolibarr php -d disable_functions= vendor/phpunit/phpunit/phpunit "$@"
