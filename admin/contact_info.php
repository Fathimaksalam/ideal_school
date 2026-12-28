<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/../lib/contact_info.php';

$success = '';
$error   = '';
$info    = contact_info_load($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (!$pdo) {
        $error = 'Database connection is unavailable.';
    } else {
        $info = [
            'address'      => trim((string) ($_POST['address'] ?? '')),
            'phone'        => trim((string) ($_POST['phone'] ?? '')),
            'email'        => trim((string) ($_POST['email'] ?? '')),
            'office_days'  => trim((string) ($_POST['office_days'] ?? '')),
            'office_hours' => trim((string) ($_POST['office_hours'] ?? '')),
        ];

        if ($info['address'] === '') {
            $error = 'Address is required.';
        } elseif ($info['phone'] === '' || contact_info_phones($info['phone']) === []) {
            $error = 'Phone number is required.';
        } elseif ($info['email'] === '' || !filter_var($info['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($info['office_days'] === '') {
            $error = 'Office days are required.';
        } elseif ($info['office_hours'] === '') {
            $error = 'Office hours are required.';
        } else {
            try {
                contact_info_save($pdo, $info);
                $success = 'Contact information updated. The website now shows these details.';
            } catch (Throwable $e) {
                $error = 'Contact information could not be saved. Run the database migration and try again.';
            }
        }
    }
}

$adminPage  = 'contact_info';
$adminTitle = 'Contact Info';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Contact Info</h1>
        <p class="page-lead">Update the school office address, phone, email, and timings. These appear on the Contact page, footer, and admissions page.</p>
    </div>
    <a href="/website/contact" target="_blank" class="btn btn-outline">Open Contact Page &rarr;</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <h2>School office</h2>
    <form method="post" action="/admin/contact_info">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="field">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="3" required><?= htmlspecialchars($info['address'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($info['phone'], ENT_QUOTES, 'UTF-8') ?>" placeholder="0467 228 5485" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($info['email'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="field">
                <label for="office_days">Office days</label>
                <input type="text" id="office_days" name="office_days" value="<?= htmlspecialchars($info['office_days'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Monday – Saturday" required>
            </div>
            <div class="field">
                <label for="office_hours">Office hours</label>
                <input type="text" id="office_hours" name="office_hours" value="<?= htmlspecialchars($info['office_hours'], ENT_QUOTES, 'UTF-8') ?>" placeholder="9:00 AM – 4:00 PM" required>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Save Contact Info</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
