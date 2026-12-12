# syntax=docker/dockerfile:1
#
# XNovia container images. Targets:
#   apache (default)  PHP + Apache, serves the whole game on port 80
#   fpm               PHP-FPM on port 9000, behind the nginx target or another web server
#   nginx             nginx serving the static files and passing PHP to the fpm container
#
#   docker build -t xnovia .
#   docker build --target fpm -t xnovia-fpm .
#   docker build --target nginx -t xnovia-nginx .
#
# See help/tech/docker.md.

ARG PHP_VERSION=8.5
# Version label of the images (the release workflow passes the content of VERSION).
ARG XNOVIA_VERSION=dev

# --- PHP dependencies --------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# The composer image has its own PHP version; the platform is the runtime image below.
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-autoloader --no-scripts --ignore-platform-reqs
# Authoritative class map of the dependencies and of src/: a class is found by one array lookup,
# never by looking for files (the code of an image does not change, every class is in the map).
COPY src ./src
RUN composer dump-autoload --no-dev --no-interaction --classmap-authoritative --no-scripts \
 && rm -rf src

# --- Application files (see .dockerignore) ------------------------------------
FROM busybox:stable AS source
COPY . /app
COPY --from=vendor /app/vendor /app/vendor
# Build contexts from Windows mark every file executable and the folder world-writable:
# folders 755, files 644 (the PHP images then give cache/ and config/ to www-data only).
RUN mkdir -p /app/cache/templates /app/cache/admin /app/cache/language /app/cache/compiled /app/config \
 && find /app -type d -exec chmod 755 {} + \
 && find /app -type f -exec chmod 644 {} +

# --- PHP with the extensions the game needs ------------------------------------
# pdo_mysql (database), gd (banner image), bcmath (large numbers), intl (ICU messages), opcache.
# mbstring, json and Argon2id password hashing are built into the official images.
FROM php:${PHP_VERSION}-apache AS apache-php
ENV TZ=UTC
COPY --chmod=0755 docker/php-extensions.sh /usr/local/bin/xnovia-php-extensions
RUN xnovia-php-extensions

FROM php:${PHP_VERSION}-fpm AS fpm-php
ENV TZ=UTC
COPY --chmod=0755 docker/php-extensions.sh /usr/local/bin/xnovia-php-extensions
RUN xnovia-php-extensions

# --- fpm -----------------------------------------------------------------------
FROM fpm-php AS fpm
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
WORKDIR /var/www/html
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-xnovia.ini
COPY --from=source --chown=root:www-data /app /var/www/html
# The php images create /var/www/html world-writable (1777): only root may change the code.
RUN chown root:www-data /var/www/html && chmod 0755 /var/www/html \
 && chown -R www-data:www-data cache config && chmod -R u+rwX,g+rwX,o-rwx cache config \
 && install -d -o www-data -g www-data -m 0750 /var/backups/xnovia \
 && install -d -m 1733 /var/lib/php/sessions
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/xnovia-entrypoint
COPY --chmod=0644 docker/crontab /etc/cron.d/xnovia
ENTRYPOINT ["xnovia-entrypoint"]
CMD ["php-fpm"]
EXPOSE 9000

# --- nginx -----------------------------------------------------------------------
FROM nginx:stable-alpine AS nginx
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
# Host name of the fpm container, substituted into the configuration at start.
ENV XNOVIA_FPM_HOST=app
COPY docker/nginx.conf /etc/nginx/templates/default.conf.template
COPY --from=source /app /var/www/html
# nginx only serves static files; PHP code and settings stay in the fpm container.
RUN cd /var/www/html && rm -rf vendor src includes templates language config cache db install help backups \
        composer.json composer.lock Dockerfile compose*.yaml docker
EXPOSE 80

# --- apache (default) ----------------------------------------------------------
FROM apache-php AS apache
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
WORKDIR /var/www/html
# The project's .htaccess (denied directories, legacy address rewriting) is read once at start
# as part of the configuration: with AllowOverride None, Apache does not look for and parse
# .htaccess files in the folders of every request (the php image allows them from /var/www/).
# Static files are cached 7 days by browsers, as with the nginx image (scripts and stylesheets
# carry a version, see View\Asset).
RUN a2enmod rewrite headers expires \
 && printf '%s\n' '<Directory /var/www/>' '    AllowOverride None' '</Directory>' \
        '<Directory /var/www/html/>' '    Include /var/www/html/.htaccess' '</Directory>' \
        '<FilesMatch "(?i)\.(?:css|js|png|gif|jpe?g|ico|svg|webp)$">' '    ExpiresActive On' '    ExpiresDefault "access plus 7 days"' '</FilesMatch>' \
        'ServerTokens Prod' 'ServerSignature Off' \
        '# HTTPS seen by PHP when a TLS proxy in front sets X-Forwarded-Proto.' \
        'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' > /etc/apache2/conf-available/xnovia.conf \
 && a2enconf xnovia
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-xnovia.ini
COPY --from=source --chown=root:www-data /app /var/www/html
# The php images create /var/www/html world-writable (1777): only root may change the code.
RUN chown root:www-data /var/www/html && chmod 0755 /var/www/html \
 && chown -R www-data:www-data cache config && chmod -R u+rwX,g+rwX,o-rwx cache config \
 && install -d -o www-data -g www-data -m 0750 /var/backups/xnovia \
 && install -d -m 1733 /var/lib/php/sessions
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/xnovia-entrypoint
COPY --chmod=0644 docker/crontab /etc/cron.d/xnovia
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
    CMD php -d allow_url_fopen=1 -r 'exit(@file_get_contents("http://127.0.0.1/index.php?page=login") === false ? 1 : 0);'
ENTRYPOINT ["xnovia-entrypoint"]
CMD ["apache2-foreground"]
EXPOSE 80
