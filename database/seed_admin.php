<?php
/**
 * Creates the default Admin Panel user if it does not already exist.
 * Usage: php database/seed_admin.php
 */

require __DIR__ . '/../config/db.php';

if (!$pdo) {
    fwrite(STDERR, "Error: Could not connect to MySQL.\n");
    exit(1);
}

$username = 'admin';
$email    = '12357idealschool@gmail.com';
$name     = 'School Admin';
$password = 'admin123'; // Change this before going live on Hostinger!

$exists = $pdo->prepare("SELECT id FROM admin_users WHERE username = ?");
$exists->execute([$username]);

if ($exists->fetch()) {
    echo "Admin user '{$username}' already exists.\n";
    exit(0);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO admin_users (username, email, name, password_hash) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $email, $name, $hash]);

echo "Created default admin user: {$username} / {$password}\n";
