#!/usr/bin/env bash
# Loads dev/seed.sql (test properties and an admin/admin login) into the
# running site's SQLite database. Local testing only. Safe to re-run.
set -euo pipefail
cd "$(dirname "$0")/.."

# Runs as www-data, the user the site runs as, so SQLite's files stay writable.
docker compose exec -T --user www-data http php -r '
    require "/var/www/html/database.php";
    $pdo->exec(stream_get_contents(STDIN));
' < dev/seed.sql

echo "Seeded the database from dev/seed.sql."
