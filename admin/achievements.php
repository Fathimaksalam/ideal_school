<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/achievers/';

function handle_achiever_upload(array $file, string $uploadDir, string &$error): ?string
{
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please choose a valid image file (JPG, PNG, or WebP).';
        return null;
    }

    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        $error = 'Photo must be 5 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'achiever_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $error = 'Could not save the uploaded photo.';
        return null;
    }

    return '/media/achievers/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $studentName      = trim((string) ($_POST['student_name'] ?? ''));
            $studentClass     = trim((string) ($_POST['student_class'] ?? ''));
            $achievementTitle = trim((string) ($_POST['achievement_title'] ?? ''));
            $marks            = trim((string) ($_POST['marks'] ?? ''));
            $position         = trim((string) ($_POST['position'] ?? ''));

            if ($studentName === '') {
                $error = 'Student name is required.';
            } else {
                $imagePath = null;
                if (!empty($_FILES['image']['name'])) {
                    $imagePath = handle_achiever_upload($_FILES['image'], $uploadDir, $error);
                }

                if ($error === '') {
                    $stmt = $pdo->prepare("INSERT INTO achievements (student_name, student_class, achievement_title, marks, position, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                    $stmt->execute([
                        $studentName,
                        $studentClass !== '' ? $studentClass : null,
                        $achievementTitle,
                        $marks !== '' ? $marks : null,
                        $position !== '' ? $position : null,
                        $imagePath,
                        admin_next_sort_order($pdo, 'achievements'),
                    ]);
                    $success = 'Achievement added successfully.';
                }
            }
        } elseif ($action === 'update') {
            $id               = (int) ($_POST['id'] ?? 0);
            $studentName      = trim((string) ($_POST['student_name'] ?? ''));
            $studentClass     = trim((string) ($_POST['student_class'] ?? ''));
            $achievementTitle = trim((string) ($_POST['achievement_title'] ?? ''));
            $marks            = trim((string) ($_POST['marks'] ?? ''));
            $position         = trim((string) ($_POST['position'] ?? ''));

            $stmt = $pdo->prepare("SELECT * FROM achievements WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Achievement not found.';
            } elseif ($studentName === '') {
                $error = 'Student name is required.';
            } else {
                $newPath = $existing['image_path'];
                if (!empty($_FILES['image']['name'])) {
                    $uploaded = handle_achiever_upload($_FILES['image'], $uploadDir, $error);
                    if ($uploaded !== null) {
                        if (!empty($existing['image_path'])) {
                            $oldFile = dirname(__DIR__) . $existing['image_path'];
                            if (is_file($oldFile)) {
                                @unlink($oldFile);
                            }
                        }
                        $newPath = $uploaded;
                    }
                }

                if ($error === '') {
                    $upd = $pdo->prepare("UPDATE achievements SET student_name = ?, student_class = ?, achievement_title = ?, marks = ?, position = ?, image_path = ? WHERE id = ?");
                    $upd->execute([
                        $studentName,
                        $studentClass !== '' ? $studentClass : null,
                        $achievementTitle,
                        $marks !== '' ? $marks : null,
                        $position !== '' ? $position : null,
                        $newPath,
                        $id,
                    ]);
                    $success = 'Achievement updated successfully.';
                }
            }
        } elseif ($action === 'remove_image') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM achievements WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['image_path'])) {
                $fullPath = dirname(__DIR__) . $row['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $pdo->prepare('UPDATE achievements SET image_path = NULL WHERE id = ?')->execute([$id]);
                header('Location: /admin/achievements?edit=' . $id . '&saved=1');
                exit;
            }
            $error = 'No photo to remove.';
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $success = admin_handle_order_move($pdo, 'achievements') ?? '';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE achievements SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$id]);
            $success = 'Achievement status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT image_path FROM achievements WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                if (!empty($row['image_path'])) {
                    $fullPath = dirname(__DIR__) . $row['image_path'];
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                }
                $pdo->prepare("DELETE FROM achievements WHERE id = ?")->execute([$id]);
                $success = 'Achievement deleted.';
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM achievements WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
if (isset($_GET['saved']) && $success === '') {
    $success = 'Photo removed. You can upload a new one below.';
}

$achievements = $pdo->query("SELECT * FROM achievements ORDER BY sort_order ASC, id DESC")->fetchAll();

$adminPage  = 'achievements';
$adminTitle = 'Achievements';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Student Achievements</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="achievement-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Achievement #' . (int) $editing['id'] : 'Add Student Achievement' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        Add exam toppers, scholarship winners, or competition prize winners. Photos are saved in <code>media/achievers/</code>.
    </p>

    <?php if ($editing && !empty($editing['image_path'])): ?>
        <?php
        $imagePreviewSrc = $editing['image_path'];
        $imagePreviewAlt = 'Student Photo Preview';
        $imagePreviewStyle = 'width: 96px; height: 96px; border-radius: 50%;';
        $imagePreviewLabel = 'Current Photo';
        $removeActionUrl = '/admin/achievements';
        $removeHiddenFields = ['action' => 'remove_image', 'id' => (int) $editing['id']];
        require __DIR__ . '/includes/image_preview_remove.php';
        ?>
    <?php else: ?>
        <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Photo Preview:</p>
            <img id="imagePreview" src="" alt="Student Photo Preview" class="thumb" style="width: 96px; height: 96px; border-radius: 50%;">
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/achievements" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="student_name">Student Name *</label>
                <input type="text" id="student_name" name="student_name" value="<?= htmlspecialchars($editing['student_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Aisha Fathima" required>
            </div>
            <div class="field">
                <label for="student_class">Class</label>
                <input type="text" id="student_class" name="student_class" value="<?= htmlspecialchars($editing['student_class'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Class VII">
            </div>
            <div class="field">
                <label for="achievement_title">Achievement (optional)</label>
                <input type="text" id="achievement_title" name="achievement_title" value="<?= htmlspecialchars($editing['achievement_title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. USS Scholarship / Sub-District Kalolsavam">
            </div>
            <div class="field">
                <label for="marks">Marks / Score (if exam)</label>
                <input type="text" id="marks" name="marks" value="<?= htmlspecialchars($editing['marks'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 98% or Full A+">
            </div>
            <div class="field">
                <label for="position">Position / Prize (if competition)</label>
                <input type="text" id="position" name="position" value="<?= htmlspecialchars($editing['position'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 1st Prize / A Grade">
            </div>
            <div class="field">
                <label for="image"><?= ($editing && !empty($editing['image_path'])) ? 'Replace Photo (optional)' : 'Student Photo (optional)' ?></label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <?= admin_upload_hint_html('achievement') ?>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Achievement' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/achievements" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>All Achievements (<?= count($achievements) ?>)</h2>
    <?php if (empty($achievements)): ?>
        <p style="color: var(--muted);">No achievements added yet. The Achievements section is currently hidden on the homepage.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Student &amp; Class</th>
                        <th>Achievement</th>
                        <th>Marks / Position</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($achievements as $index => $a): ?>
                        <tr>
                            <td>
                                <?php if (!empty($a['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($a['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($a['student_name'], ENT_QUOTES, 'UTF-8') ?>" class="thumb" style="width: 54px; height: 54px; border-radius: 50%;">
                                <?php else: ?>
                                    <span class="badge badge-inactive">No Photo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($a['student_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($a['student_class'])): ?>
                                    <div style="color: var(--muted); font-size: 0.85rem;"><?= htmlspecialchars($a['student_class'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($a['achievement_title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if (!empty($a['marks'])): ?>
                                    <span class="badge badge-active"><?= htmlspecialchars($a['marks'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if (!empty($a['position'])): ?>
                                    <span class="badge" style="background: var(--ivory); color: var(--navy); border: 1px solid var(--gold);"><?= htmlspecialchars($a['position'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if (empty($a['marks']) && empty($a['position'])): ?>
                                    <span style="color: var(--muted);">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?php admin_order_controls('/admin/achievements', (int) $a['id'], $index + 1, $index > 0, $index < count($achievements) - 1); ?></td>
                            <td>
                                <span class="badge <?= $a['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $a['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/achievements?edit=<?= (int) $a['id'] ?>#achievement-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/achievements">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $a['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/achievements" onsubmit="return confirm('Delete this achievement?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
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
<script>
(function () {
    const input = document.getElementById('image');
    const wrap = document.getElementById('imagePreviewWrap');
    const img = document.getElementById('imagePreview');
    if (!input || !wrap || !img) return;

    input.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
})();
</script>
