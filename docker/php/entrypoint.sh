#!/bin/sh
set -e

# The repo is bind-mounted, so storage/ and bootstrap/cache/ are owned by the host
# user, whose UID may not match the container's www-data. Fix ownership at startup
# (as root) so compiled views, config cache and framework cache are always writable,
# regardless of the host UID. php-fpm then drops to www-data for the actual workers.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
