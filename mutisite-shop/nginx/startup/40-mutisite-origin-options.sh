#!/bin/sh
set -eu

options=/etc/nginx/mutisite-options
templates=/etc/nginx/mutisite-origin-templates
certificates=/etc/nginx/origin-tls

mkdir -p "$options/http" "$options/server" "$options/php" "$options/static"
rm -f "$options/http/origin.conf" "$options/server/origin.conf" \
    "$options/php/gzip.conf" "$options/static/gzip.conf"

case "${NGINX_GZIP_ENABLED:-0}" in
    0) ;;
    1)
        # Share the same request policy that gates the public page cache.
        printf '%s\n' 'if ($pcp_skip_cache = 0) { gzip on; }' > "$options/php/gzip.conf"
        printf '%s\n' 'gzip on;' > "$options/static/gzip.conf"
        ;;
    *)
        echo 'NGINX_GZIP_ENABLED must be 0 or 1.' >&2
        exit 1
        ;;
esac

case "${NGINX_ORIGIN_TLS_BINDING:-}" in
    '') ;;
    *:443)
        if [ ! -s "$certificates/origin.crt" ] || [ ! -s "$certificates/origin.key" ]; then
            echo 'Origin TLS requires runtime/origin-tls/origin.crt and origin.key.' >&2
            exit 1
        fi
        cp "$templates/http.conf" "$options/http/origin.conf"
        cp "$templates/server.conf" "$options/server/origin.conf"
        ;;
    *)
        echo 'NGINX_ORIGIN_TLS_BINDING must be empty or end in :443.' >&2
        exit 1
        ;;
esac
