<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/../lib/social_links.php';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (!$pdo) {
        $error = 'Database connection is unavailable.';
    } else {
        $posted = $_POST['links'] ?? [];
        if (!is_array($posted)) {
            $error = 'Social links could not be saved.';
        } else {
            $updates = [];
            foreach (social_all_links($pdo) as $row) {
                $id = (int) $row['id'];
                $input = $posted[$id] ?? [];
                $rawUrl = is_array($input) ? trim((string) ($input['url'] ?? '')) : '';
                $normalized = social_normalize_url($rawUrl);

                if ($normalized === false) {
                    $error = $row['label'] . ' link must be a valid web address.';
                    break;
                }

                $show = is_array($input) && !empty($input['is_active']);
                $updates[] = [
                    'id' => $id,
                    'url' => $normalized,
                    'is_active' => ($normalized !== null && $show) ? 1 : 0,
                ];
            }

            if ($error === '') {
                $stmt = $pdo->prepare("UPDATE social_links SET url = ?, is_active = ? WHERE id = ?");
                foreach ($updates as $update) {
                    $stmt->execute([$update['url'], $update['is_active'], $update['id']]);
                }
                $success = 'Social media links updated. Visible icons now appear in the website footer.';
            }
        }
    }
}

$links = [];
if ($pdo) {
    try {
        $links = social_all_links($pdo);
    } catch (Throwable $e) {
        $error = $error !== '' ? $error : 'Social links table is not ready yet. Run the database migration.';
    }
}

$adminPage  = 'social_links';
$adminTitle = 'Social Links';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Social Links</h1>
        <p class="page-lead">Add the school profile links. Only links marked Show appear as icons in the website footer.</p>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <h2>Footer icons</h2>
    <?php if (empty($links)): ?>
        <p style="color: var(--muted);">No social platforms are available yet.</p>
    <?php else: ?>
        <form method="post" action="/admin/social_links">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($links as $link): ?>
                <div class="social-admin-row">
                    <div class="field">
                        <label for="url-<?= (int) $link['id'] ?>"><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            type="text"
                            id="url-<?= (int) $link['id'] ?>"
                            name="links[<?= (int) $link['id'] ?>][url]"
                            value="<?= htmlspecialchars((string) ($link['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="https://"
                        >
                    </div>
                    <label class="social-admin-show">
                        <input type="checkbox" name="links[<?= (int) $link['id'] ?>][is_active]" value="1" <?= !empty($link['is_active']) ? 'checked' : '' ?>>
                        Show
                    </label>
                </div>
            <?php endforeach; ?>
            <div class="actions">
                <button type="submit" class="btn btn-primary">Save Links</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
