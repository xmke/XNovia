#!/bin/sh
# Debian 13 security updates for the Apache and PHP-FPM images.
set -eu
apt-get update --error-on=any
DEBIAN_FRONTEND=noninteractive apt-get upgrade -y --no-install-recommends
rm -rf /var/lib/apt/lists/*

# Check every binary built from each affected source package.
dpkg-query -W -f='${source:Package} ${source:Version}\n' > /tmp/installed-sources
while read -r source version; do
    case "$source" in
        apache2) minimum='2.4.72-1~deb13u1' ;;     # DSA-6699-1
        glibc)   minimum='2.41-12+deb13u6' ;;     # DSA-6693-1
        openssl) minimum='3.5.10-1~deb13u1' ;;    # DSA-6682-1
        libzstd) minimum='1.5.7+dfsg-1+deb13u1' ;; # DSA-6657-1
        shadow)  minimum='1:4.17.4-2+deb13u1' ;;  # DSA-6661-1
        *) continue ;;
    esac
    if ! dpkg --compare-versions "$version" ge "$minimum"; then
        echo "$source $version < $minimum" >&2
        exit 1
    fi
done < /tmp/installed-sources
rm /tmp/installed-sources
