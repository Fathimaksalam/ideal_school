<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/../lib/urls.php';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $message   = trim((string) ($_POST['message'] ?? ''));
            $linkUrl   = ideal_clean_url($_POST['link_url'] ?? '');
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            if ($message === '') {
                $error = 'Notice message cannot be empty.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO notices (message, link_url, sort_order, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute([$message, $linkUrl !== '' ? $linkUrl : null, $sortOrder]);
                $success = 'Notice added successfully.';
            }
        } elseif ($action === 'update') {
            $id        = (int) ($_POST['id'] ?? 0);
            $message   = trim((string) ($_POST['message'] ?? ''));
            $linkUrl   = ideal_clean_url($_POST['link_url'] ?? '');
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            if ($message === '') {
                $error = 'Notice message cannot be empty.';
            } else {
                $stmt = $pdo->prepare("UPDATE notices SET message = ?, link_url = ?, sort_order = ? WHERE id = ?");
                $stmt->execute([$message, $linkUrl !== '' ? $linkUrl : null, $sortOrder, $id]);
                $success = 'Notice updated successfully.';
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE notices SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Notice status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM notices WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Notice deleted.';
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM notices WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$notices = $pdo->query("SELECT * FROM notices ORDER BY sort_order ASC, id DESC")->fetchAll();

$adminPage  = 'notices';
$adminTitle = 'Scrolling Notices';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Scrolling Notices</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="notice-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Edit Notice #' . (int) $editing['id'] : 'Add New Notice' ?></h2>
    <form method="post" action="/admin/notices">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="message">Notice Text</label>
                <input type="text" id="message" name="message" value="<?= htmlspecialchars($editing['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Admissions Open 2026-27 (Pre KG to Class IX)" required>
            </div>
            <div class="field">
                <label for="link_url">Optional Link (e.g. #admission)</label>
                <input type="text" id="link_url" name="link_url" value="<?= htmlspecialchars($editing['link_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="#admission">
            </div>
            <div class="field">
                <label for="sort_order">Display Order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>">
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Notice' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/notices" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>All Notices (<?= count($notices) ?>)</h2>
    <?php if (empty($notices)): ?>
        <p style="color: var(--muted);">No notices added yet. Add one above to display it in the scrolling bar below the hero banner.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Notice Message</th>
                        <th>Link</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notices as $n): ?>
                        <tr>
                            <td><?= htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($n['link_url'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $n['sort_order'] ?></td>
                            <td>
                                <span class="badge <?= $n['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $n['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/notices?edit=<?= (int) $n['id'] ?>#notice-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/notices">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $n['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/notices" onsubmit="return confirm('Delete this notice?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
