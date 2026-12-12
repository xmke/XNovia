#!/bin/sh
# Installs the PHP extensions XNovia needs into an official php image (Debian based), and the
# mariadb-dump client used by install/backup.php (works with MySQL and MariaDB servers) and cron
# for the scheduled tasks (docker/crontab).
set -eu
apt-get update
apt-get install -y --no-install-recommends libicu-dev libfreetype6-dev libjpeg62-turbo-dev libpng-dev mariadb-client cron
docker-php-ext-configure gd --with-freetype --with-jpeg
docker-php-ext-install -j"$(nproc)" pdo_mysql gd bcmath intl && { php -m | grep -q "Zend OPcache" || docker-php-ext-install opcache; }
rm -rf /var/lib/apt/lists/*
mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
php -r 'foreach (["pdo_mysql", "gd", "bcmath", "mbstring", "intl", "Zend OPcache"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "missing $e\n"); exit(1); } } if (!defined("PASSWORD_ARGON2ID")) { fwrite(STDERR, "no Argon2id\n"); exit(1); }'
