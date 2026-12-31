<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/../lib/star_of_month.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/stars/';

function handle_star_upload(array $file, string $uploadDir, string &$error): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Please choose a valid photo (JPG, PNG, or WebP).';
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
        $error = 'Only JPG, PNG, and WebP photos are allowed.';
        return null;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $error = 'Photo must be 5 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'star_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        $error = 'Could not save the uploaded photo.';
        return null;
    }

    return '/media/stars/' . $filename;
}

function delete_star_photo(?string $webPath): void
{
    if ($webPath === null || $webPath === '') {
        return;
    }
    if (!str_starts_with($webPath, '/media/stars/')) {
        return;
    }
    $full = dirname(__DIR__) . $webPath;
    if (is_file($full)) {
        @unlink($full);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $studentName  = trim((string) ($_POST['student_name'] ?? ''));
            $studentClass = trim((string) ($_POST['student_class'] ?? ''));
            $monthLabel   = star_month_label_from_input($_POST['month_value'] ?? '');

            if ($studentName === '') {
                $error = 'Student name is required.';
            } elseif ($studentClass === '') {
                $error = 'Class is required.';
            } elseif ($monthLabel === null) {
                $error = 'Please choose a month and year.';
            } elseif (empty($_FILES['image']['name'])) {
                $error = 'Student photo is required.';
            } else {
                $imagePath = handle_star_upload($_FILES['image'], $uploadDir, $error);
                if ($error === '' && $imagePath !== null) {
                    $stmt = $pdo->prepare("INSERT INTO star_of_month (student_name, student_class, month_label, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmt->execute([
                        $studentName,
                        $studentClass,
                        $monthLabel,
                        $imagePath,
                        admin_next_sort_order($pdo, 'star_of_month'),
                    ]);
                    $success = 'Star of the Month added. It now appears on the homepage.';
                }
            }
        } elseif ($action === 'update') {
            $id           = (int) ($_POST['id'] ?? 0);
            $studentName  = trim((string) ($_POST['student_name'] ?? ''));
            $studentClass = trim((string) ($_POST['student_class'] ?? ''));
            $monthLabel   = star_month_label_from_input($_POST['month_value'] ?? '');

            $stmt = $pdo->prepare("SELECT * FROM star_of_month WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Star of the Month record not found.';
            } elseif ($studentName === '') {
                $error = 'Student name is required.';
            } elseif ($studentClass === '') {
                $error = 'Class is required.';
            } elseif ($monthLabel === null) {
                $error = 'Please choose a month and year.';
            } else {
                $newPath = $existing['image_path'];
                if (!empty($_FILES['image']['name'])) {
                    $uploaded = handle_star_upload($_FILES['image'], $uploadDir, $error);
                    if ($uploaded !== null) {
                        delete_star_photo($existing['image_path'] ?? null);
                        $newPath = $uploaded;
                    }
                }

                if ($error === '') {
                    $upd = $pdo->prepare("UPDATE star_of_month SET student_name = ?, student_class = ?, month_label = ?, image_path = ? WHERE id = ?");
                    $upd->execute([
                        $studentName,
                        $studentClass,
                        $monthLabel,
                        $newPath,
                        $id,
                    ]);
                    $success = 'Star of the Month updated.';
                }
            }
        } elseif ($action === 'remove_photo') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM star_of_month WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['image_path'])) {
                delete_star_photo($row['image_path']);
                $pdo->prepare('UPDATE star_of_month SET image_path = NULL WHERE id = ?')->execute([$id]);
                header('Location: /admin/star_of_month?edit=' . $id . '&saved=1');
                exit;
            }
            $error = 'No photo to remove.';
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $success = admin_handle_order_move($pdo, 'star_of_month') ?? '';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE star_of_month SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$id]);
            $success = 'Star of the Month status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT image_path FROM star_of_month WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                delete_star_photo($row['image_path'] ?? null);
                $pdo->prepare("DELETE FROM star_of_month WHERE id = ?")->execute([$id]);
                $success = 'Star of the Month deleted.';
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM star_of_month WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
if (isset($_GET['saved']) && $success === '') {
    $success = 'Photo removed. Upload a new photo so it can show on the homepage.';
}

$stars = $pdo->query("SELECT * FROM star_of_month ORDER BY sort_order ASC, id DESC")->fetchAll();
$currentPhoto = $editing ? star_photo_file($editing['image_path'] ?? null) : null;
$monthValue = star_month_input_value($editing['month_label'] ?? null);

$adminPage  = 'star_of_month';
$adminTitle = 'Star of the Month';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Star of the Month</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="star-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Star #' . (int) $editing['id'] : 'Add Star of the Month' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        Add the student photo, name, and class. The homepage section stays hidden until at least one Star of the Month is active.
    </p>

    <?php if ($editing && $currentPhoto): ?>
        <div class="image-preview-wrap" style="margin-bottom: 1rem;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Current Photo:</p>
            <div class="actions">
                <img src="<?= htmlspecialchars($currentPhoto, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($editing['student_name'], ENT_QUOTES, 'UTF-8') ?>"
                     class="thumb"
                     style="width: 120px; height: 150px; object-fit: cover;">
                <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($currentPhoto, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">View</a>
                <form method="post" action="/admin/star_of_month" onsubmit="return confirm('Remove this photo? You can upload a new one after.');" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="remove_photo">
                    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                </form>
            </div>
            <p style="margin: 0.45rem 0 0; color: var(--muted); font-size: 0.82rem;">Remove the current photo, or choose a new file below to replace it.</p>
        </div>
    <?php else: ?>
        <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Photo Preview:</p>
            <img id="imagePreview" src="" alt="Student Photo Preview" class="thumb" style="width: 120px; height: 150px; object-fit: cover;">
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/star_of_month" enctype="multipart/form-data">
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
                <label for="student_class">Class *</label>
                <input type="text" id="student_class" name="student_class" value="<?= htmlspecialchars($editing['student_class'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Class VII" required>
            </div>
            <div class="field">
                <label for="month_value">Month and Year *</label>
                <input type="month" id="month_value" name="month_value" value="<?= htmlspecialchars($monthValue, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="field">
                <label for="image"><?= $editing ? ($currentPhoto ? 'Replace Photo (optional)' : 'Student Photo (optional)') : 'Student Photo *' ?></label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" <?= $editing ? '' : 'required' ?>>
                <?= admin_upload_hint_html('star') ?>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Star of the Month' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/star_of_month" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>All Stars (<?= count($stars) ?>)</h2>
    <?php if (empty($stars)): ?>
        <p style="color: var(--muted);">No Star of the Month added yet. The homepage section is currently hidden.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Month</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stars as $index => $star): ?>
                        <?php $thumb = star_photo_file($star['image_path'] ?? null); ?>
                        <tr>
                            <td>
                                <?php if ($thumb): ?>
                                    <img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($star['student_name'], ENT_QUOTES, 'UTF-8') ?>" class="thumb" style="width: 54px; height: 68px; object-fit: cover;">
                                <?php else: ?>
                                    <span class="badge badge-inactive">No Photo</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= htmlspecialchars($star['student_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><?= htmlspecialchars($star['student_class'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(star_display_month($star['month_label'] ?? '') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?php admin_order_controls('/admin/star_of_month', (int) $star['id'], $index + 1, $index > 0, $index < count($stars) - 1); ?></td>
                            <td>
                                <span class="badge <?= $star['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $star['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/star_of_month?edit=<?= (int) $star['id'] ?>#star-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/star_of_month">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $star['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $star['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/star_of_month" onsubmit="return confirm('Delete this Star of the Month? This permanently removes the student record and photo.');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $star['id'] ?>">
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
