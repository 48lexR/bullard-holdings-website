#!/usr/bin/env bash
# Creates a login for the admin pages, or resets the password of an existing
# one, while the site is running. Every user can manage all properties.
#
#   ./scripts/create-user.sh            # asks for the username and password
#   ./scripts/create-user.sh alice      # asks for the password only
#
# The password is read without echoing and passed to PHP on stdin, so it never
# shows up in shell history or the process list. To script it, pipe it in:
#   printf '%s\n' "$PASSWORD" | ./scripts/create-user.sh alice
set -euo pipefail

MIN_PASSWORD_LENGTH=8

cd "$(dirname "$0")/.."

if ! docker compose ps --status running --services 2>/dev/null | grep -qx http; then
    echo "The site isn't running. Start it first with: docker compose up -d" >&2
    exit 1
fi

username="${1:-}"
if [ -z "$username" ]; then
    read -rp "Username: " username
fi
username="$(printf '%s' "$username" | sed 's/^[[:space:]]*//; s/[[:space:]]*$//')"
if [ -z "$username" ] || [ "${#username}" -gt 255 ]; then
    echo "The username must be 1 to 255 characters." >&2
    exit 1
fi

if [ -t 0 ]; then
    read -rsp "Password for $username: " password; echo
    read -rsp "Type it again: " confirm; echo
    if [ "$password" != "$confirm" ]; then
        echo "The passwords don't match. Nothing was changed." >&2
        exit 1
    fi
else
    IFS= read -r password || true
fi
if [ "${#password}" -lt "$MIN_PASSWORD_LENGTH" ]; then
    echo "The password must be at least $MIN_PASSWORD_LENGTH characters. Nothing was changed." >&2
    exit 1
fi

# Runs inside the web container, using the site's own database connection.
# It runs as www-data so any files SQLite creates stay writable by the site.
# Exit codes: 0 created, 2 password reset, 3 user exists and RESET wasn't set.
read -r -d '' php <<'PHP' || true
require '/var/www/html/database.php';
$username = getenv('NEW_USERNAME');
$hash = password_hash(rtrim(stream_get_contents(STDIN), "\r\n"), PASSWORD_DEFAULT);

$stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
$stmt->execute([$username]);
$id = $stmt->fetchColumn();

if ($id === false) {
    $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute([$username, $hash]);
    exit(0);
}
if (getenv('RESET') !== '1') {
    exit(3);
}
$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
exit(2);
PHP

run() {
    printf '%s' "$password" | docker compose exec -T --user www-data -e NEW_USERNAME="$username" -e RESET="$1" http php -r "$php"
}

status=0
run 0 || status=$?

if [ "$status" -eq 3 ]; then
    answer=n
    if [ -t 0 ]; then
        read -rp "A user named $username already exists. Reset their password? [y/N] " answer
    fi
    if [[ ! "$answer" =~ ^[Yy] ]]; then
        echo "Nothing was changed."
        exit 1
    fi
    status=0
    run 1 || status=$?
fi

case "$status" in
    0) echo "Created user $username. They can log in at /login.php." ;;
    2) echo "Reset the password for $username." ;;
    *) echo "Something went wrong (exit code $status). Nothing may have been saved." >&2; exit "$status" ;;
esac
