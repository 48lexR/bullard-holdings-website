<?php

// SQLite database on the db_data volume. site-entrypoint.sh creates it from
// init/*.sql the first time the container starts.
$dbPath = getenv('SQLITE_PATH') ?: '/var/www/data/site.db';

$page = $_GET['page'] ?? '';

// Opening a missing file would silently create an empty database, so fail
// clearly instead.
if (!is_file($dbPath)) {
    throw new RuntimeException("No database at $dbPath. Restart the web container to create it from init/*.sql.");
}

$pdo = new PDO("sqlite:$dbPath", null, null, [
    PDO::ATTR_ERRMODE   =>  PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE    =>  PDO::FETCH_ASSOC,
]);

// Per-connection settings SQLite doesn't remember between connections:
// enforce foreign keys (deleting a property deletes its photo rows), and wait
// up to 5 seconds instead of failing if another request is mid-save.
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('PRAGMA busy_timeout = 5000');

unset($dbPath);

function renderPageLinks($pdo): void {
    $stmt = $pdo->query('SELECT content, name FROM pages ORDER BY name');
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

    foreach ($stmt as $page) {
        printf(
            '<a href="%s"%s>%s</a>' . "\n",
            htmlspecialchars($page['content']),
            $page['content'] === $current ? ' aria-current="page"' : '',
            htmlspecialchars($page['name'])
        );
    }
}

?>
