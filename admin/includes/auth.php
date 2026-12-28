<?php
/**
 * Admin Panel authentication & CSRF helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/db.php';

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        header('Location: /admin/login');
        exit;
    }
}

function admin_profile(): array
{
    global $pdo;

    $profile = [
        'username' => (string) ($_SESSION['admin_username'] ?? ''),
        'name'     => (string) ($_SESSION['admin_name'] ?? 'School Admin'),
    ];

    if ($profile['username'] !== '' || empty($_SESSION['admin_id']) || !$pdo) {
        return $profile;
    }

    $stmt = $pdo->prepare('SELECT username, name FROM admin_users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    $user = $stmt->fetch();

    if ($user) {
        $profile['username'] = (string) $user['username'];
        $profile['name'] = (string) $user['name'];
        $_SESSION['admin_username'] = $profile['username'];
        $_SESSION['admin_name'] = $profile['name'];
    }

    return $profile;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
