<?php
/**
 * Copy this file to config/db.php and fill in the database credentials.
 *
 * Local (XAMPP): host=127.0.0.1, db=ideal_school, user=root, pass=''
 * Hostinger: host=localhost, plus the MySQL name, user, and password from hPanel.
 */

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'ideal_school';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Keep error details hidden in production
    $pdo = null;
}
