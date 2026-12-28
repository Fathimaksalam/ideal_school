<?php
/**
 * Simple timestamped SQL migration runner.
 * Usage: php database/migrate.php
 */

require __DIR__ . '/../config/db.php';

if (!$pdo) {
    fwrite(STDERR, "Error: Could not connect to MySQL database. Check config/db.php and ensure MySQL is running.\n");
    exit(1);
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `migrations` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `migration` VARCHAR(255) NOT NULL UNIQUE,
        `ran_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$ran = $pdo->query("SELECT migration FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $ran, true)) {
        continue;
    }

    $sql = file_get_contents($file);
    $pdo->exec($sql);

    $stmt = $pdo->prepare("INSERT INTO migrations (migration) VALUES (?)");
    $stmt->execute([$name]);

    echo "Migrated: {$name}\n";
    $count++;
}

if ($count === 0) {
    echo "Nothing to migrate. All migrations are up to date.\n";
}
