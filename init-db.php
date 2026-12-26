<?php
// Creates the SQLite database from the schema files. Run by site-entrypoint.sh
// when the web container starts and no database exists yet:
//
//   php init-db.php <database path> <folder of .sql files>
//
// The database is built under a temporary name and only renamed into place
// once every file has run, so a failed run never leaves a half-made database
// behind (the next start simply tries again).

[$script, $dbPath, $initDir] = $argv + [null, null, null];
if (!$dbPath || !$initDir) {
    fwrite(STDERR, "Usage: php $script <database path> <folder of .sql files>\n");
    exit(2);
}

$files = glob(rtrim($initDir, '/') . '/*.sql');
sort($files);
if (!$files) {
    fwrite(STDERR, "init-db: no .sql files found in $initDir\n");
    exit(1);
}

$tmp = $dbPath . '.creating';
@unlink($tmp);

try {
    $pdo = new PDO("sqlite:$tmp", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->beginTransaction();
    foreach ($files as $file) {
        echo "init-db: running ", basename($file), "\n";
        $pdo->exec(file_get_contents($file));
    }
    $pdo->commit();
    // WAL lets visitors keep reading while an admin saves. The setting is
    // stored in the database file, so it only needs to be set once.
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo = null;
} catch (Throwable $e) {
    $pdo = null;
    @unlink($tmp);
    fwrite(STDERR, "init-db: failed, no database created: {$e->getMessage()}\n");
    exit(1);
}

if (!rename($tmp, $dbPath)) {
    fwrite(STDERR, "init-db: couldn't move the new database into place at $dbPath\n");
    exit(1);
}
echo "init-db: created $dbPath\n";
