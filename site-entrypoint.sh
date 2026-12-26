#!/bin/sh
# Runs each time the web container starts, then hands off to the stock
# php:apache entrypoint.
set -e

DB_PATH="${SQLITE_PATH:-/var/www/data/site.db}"
DB_DIR="$(dirname "$DB_PATH")"

# Uploaded photos and leases (static_data volume).
mkdir -p /var/www/assets
chown www-data:www-data /var/www/assets

# First start: create the database from the schema in /usr/local/share/site/init.
mkdir -p "$DB_DIR"
if [ ! -s "$DB_PATH" ]; then
    echo "No database at $DB_PATH yet; creating it from the schema."
    php /usr/local/share/site/init-db.php "$DB_PATH" /usr/local/share/site/init
fi

# SQLite writes temporary files next to the database, so PHP needs to own the
# whole folder, not just the file.
chown -R www-data:www-data "$DB_DIR"

exec docker-php-entrypoint "$@"
