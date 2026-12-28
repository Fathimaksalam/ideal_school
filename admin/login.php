<?php
require __DIR__ . '/includes/auth.php';

if (is_admin_logged_in()) {
    header('Location: /admin');
    exit;
}

$error = '';
$loginValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginValue = trim((string) ($_POST['username'] ?? ''));

    if (!verify_csrf()) {
        $error = 'Invalid session token. Please try again.';
    } elseif (!$pdo) {
        $error = 'Database connection failed. Please make sure MySQL is running.';
    } else {
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare("SELECT id, username, name, password_hash FROM admin_users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$loginValue, $loginValue]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = $user['id'];
            $_SESSION['admin_name']     = $user['name'];
            $_SESSION['admin_username'] = $user['username'];
            header('Location: /admin');
            exit;
        } else {
            $error = 'Incorrect username/email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Ideal English Medium School</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/media/logo/favicon-32.png">
    <link rel="apple-touch-icon" href="/media/logo/apple-touch-icon.png">
    <link rel="stylesheet" href="/admin/assets/admin.css?v=20261222login">
</head>
<body class="login-page">
    <div class="login-box">
        <img class="login-logo" src="/media/logo/ideal_school_logo.png" alt="Ideal English Medium School">
        <h1>Admin Login</h1>
        <p>Ideal English Medium School, Padannakkad</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="/admin/login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="field">
                <label for="username">Username/Email</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($loginValue, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required autofocus>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    <button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                        <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2.2 12s3.4-6.5 9.8-6.5S21.8 12 21.8 12s-3.4 6.5-9.8 6.5S2.2 12 2.2 12Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                            <circle cx="12" cy="12" r="2.7" fill="none" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 3l18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M9.9 5.8A10.8 10.8 0 0 1 12 5.5c6.4 0 9.8 6.5 9.8 6.5a16 16 0 0 1-3.2 3.7M6.2 6.7C3.7 8.5 2.2 12 2.2 12s3.4 6.5 9.8 6.5c1.4 0 2.7-.3 3.8-.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M10.2 10.3a2.7 2.7 0 0 0 3.6 3.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">Sign In</button>
        </form>

        <p style="margin-top: 1.25rem; text-align: center;">
            <a href="/">&larr; Back to Website</a>
        </p>
    </div>
    <script>
    (function () {
        const input = document.getElementById('password');
        const toggle = document.getElementById('passwordToggle');
        if (!input || !toggle) return;

        toggle.addEventListener('click', function () {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.classList.toggle('is-visible', show);
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    })();
    </script>
</body>
</html>
