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

# --- PHP runtime --------------------------------------------------------------
# mariadb-connector-c supplies caching_sha2_password for backups of MySQL 8.
FROM alpine:3.25 AS php-runtime
ARG PHP_VERSION
ENV TZ=UTC
RUN apk upgrade --no-cache \
 && apk add --no-cache 'php85>=8.5.13' php85-bcmath php85-ctype php85-fileinfo php85-gd \
        php85-iconv php85-intl php85-mbstring php85-openssl php85-pdo_mysql php85-posix \
        php85-session php85-sodium php85-tokenizer php85-zlib icu-data-full tzdata \
        'mariadb-client>=11.8.10-r0' mariadb-connector-c \
 && apk info -e 'musl>=1.2.6-r7' 'busybox>=1.38.0-r9' 'zlib>=1.4-r0' \
        'libssl3>=3.5.10-r0' 'libcrypto3>=3.5.10-r0' 'libxml2>=2.13.9-r5' \
 && php -r 'if (PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION !== $argv[1] || !defined("PASSWORD_ARGON2ID")) exit(1); \
        foreach (["pdo_mysql", "gd", "bcmath", "mbstring", "intl", "Zend OPcache"] as $ext) \
            if (!extension_loaded($ext)) { fwrite(STDERR, "Missing $ext\n"); exit(1); }' "$PHP_VERSION" \
 && mariadb-dump --version \
 && test -s /usr/lib/mariadb/plugin/caching_sha2_password.so \
 && delgroup www-data && addgroup -S -g 33 www-data \
 && adduser -S -D -H -u 33 -G www-data -h /var/www www-data
WORKDIR /var/www/html
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/xnovia-entrypoint
COPY --chmod=0600 docker/crontab /etc/crontabs/root
COPY docker/php.ini /etc/php85/conf.d/zz-xnovia.ini
# Keep server sockets exclusive to CLI. Both SAPIs still load the common conf.d files.
RUN sed -n '/^disable_functions =/p' /etc/php85/conf.d/zz-xnovia.ini > /etc/php85/php-cli.ini \
 && sed -i '/^disable_functions =/d' /etc/php85/conf.d/zz-xnovia.ini \
 && sed 's/$/,stream_socket_server/' /etc/php85/php-cli.ini >> /etc/php85/php.ini
# Check the production autoloader and Unix datagrams with the final PHP settings.
RUN --mount=type=bind,from=vendor,source=/app/vendor,target=/tmp/vendor \
    php -r 'require "/tmp/vendor/autoload.php"; \
        $loop = new React\EventLoop\StreamSelectLoop(); \
        $server = stream_socket_server("udg:///tmp/xnovia-build.sock", $errno, $error, STREAM_SERVER_BIND); \
        $client = stream_socket_client("udg:///tmp/xnovia-build.sock"); \
        if (!$server || !$client || fwrite($client, "1") !== 1 || stream_socket_recvfrom($server, 1) !== "1") exit(1); \
        unlink("/tmp/xnovia-build.sock");'
ENTRYPOINT ["xnovia-entrypoint"]

# PHPUnit needs XML extensions that the game does not use.
FROM php-runtime AS php-test
RUN apk add --no-cache php85-dom php85-xml php85-xmlwriter php85-phar
ENTRYPOINT ["php", "-d", "disable_functions="]

# --- fpm -----------------------------------------------------------------------
FROM php-runtime AS fpm
RUN apk add --no-cache php85-fpm && ln -s /usr/sbin/php-fpm85 /usr/sbin/php-fpm
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
# PHP-FPM workers (pm = static, see docker/php-fpm.conf) and where PHP-FPM listens (a port, or
# the path of a unix socket: compose.nginx.yaml).
ENV XNOVIA_FPM_WORKERS=32 \
    XNOVIA_FPM_LISTEN=9000
COPY docker/php-fpm.conf /etc/php85/php-fpm.d/www.conf
COPY --from=source --chown=root:www-data /app /var/www/html
RUN chown root:www-data /var/www/html && chmod 0755 /var/www/html \
 && chown -R www-data:www-data cache config && chmod -R u+rwX,g+rwX,o-rwx cache config \
 && install -d -o www-data -g www-data -m 0750 /var/backups/xnovia \
 && install -d -m 1733 /var/lib/php/sessions \
 && install -d -o www-data -g www-data -m 0755 /run/xnovia \
 && php-fpm -t
STOPSIGNAL SIGQUIT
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
FROM php-runtime AS apache
RUN apk add --no-cache 'apache2>=2.4.72-r0' 'libexpat>=2.11.0-r0' php85-apache2 curl
ARG XNOVIA_VERSION
LABEL org.opencontainers.image.title="XNovia" \
      org.opencontainers.image.version="${XNOVIA_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0-or-later"
# Settings in docker/apache.conf (.htaccess read once at start, cache headers, keep-alive,
# prefork processes). Modules and configurations the game does not use are disabled (directory
# listings, content negotiation, server-status, basic authentication, CGI).
# XNOVIA_APACHE_WORKERS: requests in progress at most (MaxRequestWorkers).
ENV XNOVIA_APACHE_WORKERS=150
COPY docker/apache.conf /etc/apache2/httpd.conf
COPY --from=source --chown=root:www-data /app /var/www/html
RUN chown root:www-data /var/www/html && chmod 0755 /var/www/html \
 && chown -R www-data:www-data cache config && chmod -R u+rwX,g+rwX,o-rwx cache config \
 && install -d -o www-data -g www-data -m 0750 /var/backups/xnovia \
 && install -d -m 1733 /var/lib/php/sessions \
 && httpd -t
# Avoid starting PHP CLI every 30 seconds.
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
    CMD curl -fsS -o /dev/null --max-time 4 'http://127.0.0.1/index.php?page=login' || exit 1
STOPSIGNAL SIGWINCH
CMD ["/usr/sbin/httpd", "-D", "FOREGROUND"]
EXPOSE 80
