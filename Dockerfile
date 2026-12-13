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
FROM php:${PHP_VERSION}-apache-trixie AS apache-php
ENV TZ=UTC
COPY --chmod=0755 docker/php-extensions.sh /usr/local/bin/xnovia-php-extensions
RUN xnovia-php-extensions

FROM php:${PHP_VERSION}-fpm-trixie AS fpm-php
ENV TZ=UTC
COPY --chmod=0755 docker/php-extensions.sh /usr/local/bin/xnovia-php-extensions
RUN xnovia-php-extensions

# Refresh Debian security fixes independently of the cached extension builds.
FROM apache-php AS apache-security
RUN --mount=type=bind,source=docker/debian-security.sh,target=/tmp/security.sh sh /tmp/security.sh

FROM fpm-php AS fpm-security
RUN --mount=type=bind,source=docker/debian-security.sh,target=/tmp/security.sh sh /tmp/security.sh

# --- fpm -----------------------------------------------------------------------
FROM fpm-security AS fpm
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
WORKDIR /var/www/html
# PHP-FPM workers (pm = static, see docker/php-fpm.conf) and where PHP-FPM listens (a port, or
# the path of a unix socket: compose.nginx.yaml).
ENV XNOVIA_FPM_WORKERS=32 \
    XNOVIA_FPM_LISTEN=9000
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-xnovia.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-xnovia.conf
# The image logs every request on stderr: nginx already logs them.
RUN sed -i '/^access\.log/d' /usr/local/etc/php-fpm.d/docker.conf
COPY --from=source --chown=root:www-data /app /var/www/html
# The php images create /var/www/html world-writable (1777): only root may change the code.
RUN chown root:www-data /var/www/html && chmod 0755 /var/www/html \
 && chown -R www-data:www-data cache config && chmod -R u+rwX,g+rwX,o-rwx cache config \
 && install -d -o www-data -g www-data -m 0750 /var/backups/xnovia \
 && install -d -m 1733 /var/lib/php/sessions \
 && install -d -o www-data -g www-data -m 0755 /run/xnovia
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/xnovia-entrypoint
COPY --chmod=0644 docker/crontab /etc/cron.d/xnovia
ENTRYPOINT ["xnovia-entrypoint"]
CMD ["php-fpm"]
EXPOSE 9000

# --- nginx -----------------------------------------------------------------------
# Keep application sources and build tools out of every layer served by nginx.
FROM busybox:stable AS assets
WORKDIR /public
COPY --parents css emoticones images scripts skins favicon.ico robots.txt ./
# nginx checks that the index exists before redirecting / internally to PHP-FPM.
RUN touch index.php \
 && find . -name '*.sh' -delete \
 && find . -type d -exec chmod 755 {} + \
 && find . -type f -exec chmod 644 {} + \
 && find . -type f \( -name '*.css' -o -name '*.js' -o -name '*.svg' -o -name '*.txt' -o -name '*.ico' \) \
        -size +1k -exec gzip -9 -k {} \;

FROM alpine:3.25 AS nginx
# Minimum revisions for CVE-2026-4738, CVE-2026-140044 and CVE-2026-107891.
# Omit optional modules that pull in libxml2 (CVE-2025-8732).
RUN apk upgrade --no-cache \
 && apk add --no-cache nginx gettext-envsubst \
 && apk info -e 'zlib>=1.4-r0' 'busybox>=1.38.0-r9' 'musl>=1.2.6-r7' \
 && ! apk info -e libxml2 \
 && mkdir -p /etc/nginx/conf.d \
 && ln -s /dev/stdout /var/log/nginx/access.log \
 && ln -s /dev/stderr /var/log/nginx/error.log
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
# Host name of the fpm container, substituted into the configuration at start.
# XNOVIA_FPM_SOCKET (path of PHP-FPM's unix socket) replaces it when set (docker/nginx-fpm.envsh).
ENV XNOVIA_FPM_HOST=app
COPY docker/nginx-main.conf /etc/nginx/nginx.conf
COPY docker/nginx.conf /etc/nginx/templates/default.conf.template
COPY --chmod=0755 docker/nginx-fpm.envsh /usr/local/bin/xnovia-nginx
COPY --from=assets /public /var/www/html
STOPSIGNAL SIGQUIT
ENTRYPOINT ["xnovia-nginx"]
CMD ["nginx", "-g", "daemon off;"]
EXPOSE 80

# --- apache (default) ----------------------------------------------------------
FROM apache-security AS apache
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
WORKDIR /var/www/html
# Settings in docker/apache.conf (.htaccess read once at start, cache headers, keep-alive,
# prefork processes). Modules and configurations the game does not use are disabled (directory
# listings, content negotiation, server-status, basic authentication, CGI).
# XNOVIA_APACHE_WORKERS: requests in progress at most (MaxRequestWorkers).
ENV XNOVIA_APACHE_WORKERS=150
COPY docker/apache.conf /etc/apache2/conf-available/xnovia.conf
RUN a2enmod rewrite headers expires \
 && a2dismod -f autoindex negotiation status auth_basic authn_file authz_user access_compat \
 && a2disconf serve-cgi-bin other-vhosts-access-log \
 && a2enconf xnovia \
 && sed -i 's#^\(\s*CustomLog .*access\.log combined\)$#\1 env=!xnovia_static#' /etc/apache2/sites-available/000-default.conf \
 && grep -q 'env=!xnovia_static' /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-xnovia.ini
COPY --from=source --chown=root:www-data /app /var/www/html
# The php images create /var/www/html world-writable (1777): only root may change the code.
RUN chown root:www-data /var/www/html && chmod 0755 /var/www/html \
 && chown -R www-data:www-data cache config && chmod -R u+rwX,g+rwX,o-rwx cache config \
 && install -d -o www-data -g www-data -m 0750 /var/backups/xnovia \
 && install -d -m 1733 /var/lib/php/sessions
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/xnovia-entrypoint
COPY --chmod=0644 docker/crontab /etc/cron.d/xnovia
# curl (in the php images) instead of a PHP CLI process started every 30 s.
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
    CMD curl -fsS -o /dev/null --max-time 4 'http://127.0.0.1/index.php?page=login' || exit 1
ENTRYPOINT ["xnovia-entrypoint"]
CMD ["apache2-foreground"]
EXPOSE 80
