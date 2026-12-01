#!/usr/bin/env bash
# Chemical Inventory - run on localhost (macOS / Linux). Needs PHP 8.1+ with mysqli + mbstring and a local MySQL/MariaDB.
cd "$(dirname "$0")"
export INVENTORY_DEV_LOGIN=1
echo
echo " Open:  http://localhost:8080/        Stop with Ctrl+C"
echo
exec php -S localhost:8080 tests/router.php
