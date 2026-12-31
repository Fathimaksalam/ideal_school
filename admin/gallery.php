<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/gallery/';

function save_gallery_photo(string $tmpPath, int $size, string $uploadDir, string &$error): ?string
{
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }

    if ($size > 5 * 1024 * 1024) {
        $error = 'Each image must be 5 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'gallery_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        $error = 'Could not save uploaded photo.';
        return null;
    }

    return '/media/gallery/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'upload') {
            $title     = trim((string) ($_POST['title'] ?? ''));
            $category  = trim((string) ($_POST['category'] ?? ''));

            if (empty($_FILES['images']['name'][0])) {
                $error = 'Please select at least one photo to upload.';
            } else {
                $uploadedCount = 0;
                $stmt = $pdo->prepare("INSERT INTO gallery_photos (title, category, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, 1)");

                $count = count($_FILES['images']['name']);
                for ($i = 0; $i < $count; $i++) {
                    if (empty($_FILES['images']['name'][$i]) || $_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    $webPath = save_gallery_photo($_FILES['images']['tmp_name'][$i], (int) $_FILES['images']['size'][$i], $uploadDir, $error);
                    if ($webPath !== null) {
                        $stmt->execute([$title !== '' ? $title : null, $category, $webPath, admin_next_sort_order($pdo, 'gallery_photos')]);
                        $uploadedCount++;
                    }
                }

                if ($uploadedCount > 0) {
                    $success = $uploadedCount . ' photo(s) uploaded to gallery.';
                } elseif ($error === '') {
                    $error = 'No valid photos were uploaded.';
                }
            }
        } elseif ($action === 'update') {
            $id        = (int) ($_POST['id'] ?? 0);
            $title     = trim((string) ($_POST['title'] ?? ''));
            $category  = trim((string) ($_POST['category'] ?? ''));

            $stmt = $pdo->prepare("SELECT * FROM gallery_photos WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Photo not found.';
            } else {
                $newPath = $existing['image_path'];
                if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploaded = save_gallery_photo($_FILES['image']['tmp_name'], (int) $_FILES['image']['size'], $uploadDir, $error);
                    if ($uploaded !== null) {
                        $oldFile = dirname(__DIR__) . $existing['image_path'];
                        if (is_file($oldFile)) {
                            @unlink($oldFile);
                        }
                        $newPath = $uploaded;
                    }
                }

                if ($error === '' && empty($newPath)) {
                    $error = 'Please upload a photo.';
                }

                if ($error === '') {
                    $upd = $pdo->prepare("UPDATE gallery_photos SET title = ?, category = ?, image_path = ? WHERE id = ?");
                    $upd->execute([$title !== '' ? $title : null, $category, $newPath, $id]);
                    $success = 'Gallery photo updated.';
                }
            }
        } elseif ($action === 'remove_image') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM gallery_photos WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['image_path'])) {
                $fullPath = dirname(__DIR__) . $row['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $pdo->prepare('UPDATE gallery_photos SET image_path = NULL WHERE id = ?')->execute([$id]);
                header('Location: /admin/gallery?edit=' . $id . '&saved=1');
                exit;
            }
            $error = 'No photo to remove.';
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $success = admin_handle_order_move($pdo, 'gallery_photos') ?? '';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE gallery_photos SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$id]);
            $success = 'Photo visibility updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT image_path FROM gallery_photos WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                $fullPath = dirname(__DIR__) . $row['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $pdo->prepare("DELETE FROM gallery_photos WHERE id = ?")->execute([$id]);
                $success = 'Gallery photo deleted.';
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM gallery_photos WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
if (isset($_GET['saved']) && $success === '') {
    $success = 'Photo removed. Upload a new image below.';
}

$photos = $pdo->query("SELECT * FROM gallery_photos ORDER BY sort_order ASC, id DESC")->fetchAll();

$adminPage  = 'gallery';
$adminTitle = 'Photo Gallery';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Photo Gallery</h1>
    <a href="/website/gallery" target="_blank" class="btn btn-outline">View Public Gallery &rarr;</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="gallery-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Photo #' . (int) $editing['id'] : 'Upload Gallery Photos' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        <?= $editing
            ? 'Update the caption or category, or remove the photo and upload a new one.'
            : 'Select one or multiple photos at once. Saved in <code>media/gallery/</code>.' ?>
    </p>

    <?php if ($editing && !empty($editing['image_path'])): ?>
        <?php
        $imagePreviewSrc = $editing['image_path'];
        $imagePreviewAlt = 'Current photo';
        $imagePreviewStyle = 'width: 150px; height: 100px;';
        $imagePreviewLabel = 'Current Photo';
        $removeActionUrl = '/admin/gallery';
        $removeHiddenFields = ['action' => 'remove_image', 'id' => (int) $editing['id']];
        require __DIR__ . '/includes/image_preview_remove.php';
        ?>
    <?php else: ?>
        <div id="previewGrid" style="display: none; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem;"></div>
    <?php endif; ?>

    <form method="post" action="/admin/gallery" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'upload' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <?php if ($editing): ?>
                    <label for="image"><?= !empty($editing['image_path']) ? 'Replace Photo (optional)' : 'Upload New Photo *' ?></label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" <?= empty($editing['image_path']) ? 'required' : '' ?>>
                    <?= admin_upload_hint_html('gallery') ?>
                <?php else: ?>
                    <label for="images">Select Photo(s) *</label>
                    <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
                    <?= admin_upload_hint_html('gallery') ?>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="category">Category (optional)</label>
                <input type="text" id="category" name="category" list="categoryList" value="<?= htmlspecialchars($editing['category'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Campus, Events, Sports">
                <datalist id="categoryList">
                    <option value="Campus">
                    <option value="Events">
                    <option value="Arts & Kalolsavam">
                    <option value="Sports">
                    <option value="Classrooms">
                </datalist>
            </div>

            <div class="field">
                <label for="title">Caption (optional)</label>
                <input type="text" id="title" name="title" value="<?= htmlspecialchars($editing['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Annual Day Celebration">
            </div>

        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Upload Photo(s)' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/gallery" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Gallery Photos (<?= count($photos) ?>)</h2>
    <?php if (empty($photos)): ?>
        <p style="color: var(--muted);">No photos uploaded yet. Upload your first campus or event photos above!</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Caption</th>
                        <th>Category</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($photos as $index => $p): ?>
                        <tr>
                            <td><img src="<?= htmlspecialchars($p['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Gallery" class="thumb"></td>
                            <td><?= htmlspecialchars($p['title'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?php if (trim((string) $p['category']) !== ''): ?><span class="badge" style="background: var(--ivory); color: var(--navy); border: 1px solid var(--gold);"><?= htmlspecialchars($p['category'], ENT_QUOTES, 'UTF-8') ?></span><?php else: ?>—<?php endif; ?></td>
                            <td><?php admin_order_controls('/admin/gallery', (int) $p['id'], $index + 1, $index > 0, $index < count($photos) - 1); ?></td>
                            <td>
                                <span class="badge <?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $p['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/gallery?edit=<?= (int) $p['id'] ?>#gallery-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/gallery">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $p['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/gallery" onsubmit="return confirm('Delete this photo from the gallery?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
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
    const input = document.getElementById('images') || document.getElementById('image');
    const grid = document.getElementById('previewGrid');
    if (!input || !grid) return;

    input.addEventListener('change', function () {
        if (!this.files || !this.files.length) return;
        grid.innerHTML = '';
        grid.style.display = 'flex';
        Array.from(this.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'thumb';
                img.style.width = '130px';
                img.style.height = '86px';
                grid.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });
})();
</script>
