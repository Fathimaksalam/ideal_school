<?php
require __DIR__ . '/includes/auth.php';
require_admin();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (!$pdo) {
        $error = 'Database connection is unavailable.';
    } else {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['admin_id']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($current, (string) $user['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New password and confirmation do not match.';
        } elseif (password_verify($new, (string) $user['password_hash'])) {
            $error = 'New password must be different from the current password.';
        } else {
            $update = $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
            $update->execute([password_hash($new, PASSWORD_DEFAULT), (int) $_SESSION['admin_id']]);
            $success = 'Password updated. Use the new password the next time you sign in.';
        }
    }
}

$adminPage  = 'account';
$adminTitle = 'Change Password';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Change Password</h1>
        <p class="page-lead">Update the admin panel password. You will stay signed in after saving.</p>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card account-card">
    <h2>Admin password</h2>
    <form method="post" action="/admin/account" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="field">
            <label for="current_password">Current password</label>
            <div class="password-wrap">
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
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

        <div class="field">
            <label for="new_password">New password</label>
            <div class="password-wrap">
                <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" required>
                <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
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

        <div class="field">
            <label for="confirm_password">Confirm new password</label>
            <div class="password-wrap">
                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required>
                <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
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

        <div class="actions">
            <button type="submit" class="btn btn-primary">Update Password</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
