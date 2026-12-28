<?php
require __DIR__ . '/includes/auth.php';
require_admin();

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/announcements/';

function announcement_safe_link(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        require_once __DIR__ . '/../lib/urls.php';
        return ideal_clean_url($url);
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    return null;
}

function handle_announcement_upload(array $file, string $uploadDir, string &$error): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Please choose a valid poster image (JPG, PNG, or WebP).';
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

    if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
        $error = 'Each poster must be 8 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'announce_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $error = 'Could not save the uploaded poster.';
        return null;
    }

    return '/media/announcements/' . $filename;
}

function delete_announcement_file(?string $webPath): void
{
    if ($webPath === null || $webPath === '') {
        return;
    }
    $fullPath = dirname(__DIR__) . $webPath;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'upload') {
            $title     = trim((string) ($_POST['title'] ?? ''));
            $linkUrl   = announcement_safe_link((string) ($_POST['link_url'] ?? ''));
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $files     = $_FILES['images'] ?? null;
            $uploaded  = 0;

            if ($linkUrl === null && trim((string) ($_POST['link_url'] ?? '')) !== '') {
                $error = 'Link must start with http://, https://, or /.';
            } elseif (!$files || empty($files['name'][0])) {
                $error = 'Please select at least one poster to upload.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO announcements (title, image_path, link_url, sort_order, is_active) VALUES (?, ?, ?, ?, 1)");
                $count = count($files['name']);
                for ($i = 0; $i < $count; $i++) {
                    if (empty($files['name'][$i]) || ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    $fileError = '';
                    $webPath = handle_announcement_upload([
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i] ?? '',
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ], $uploadDir, $fileError);
                    if ($webPath !== null) {
                        $itemTitle = $title !== '' ? $title : null;
                        if ($count > 1 && $itemTitle !== null) {
                            $itemTitle .= ' ' . ($uploaded + 1);
                        }
                        $stmt->execute([$itemTitle, $webPath, $linkUrl, $sortOrder + $uploaded]);
                        $uploaded++;
                    } elseif ($error === '') {
                        $error = $fileError;
                    }
                }

                if ($uploaded > 0) {
                    $success = $uploaded === 1
                        ? 'Announcement poster uploaded successfully.'
                        : $uploaded . ' announcement posters uploaded successfully.';
                    $error = '';
                } elseif ($error === '') {
                    $error = 'No valid posters were uploaded.';
                }
            }
        } elseif ($action === 'update') {
            $id        = (int) ($_POST['id'] ?? 0);
            $title     = trim((string) ($_POST['title'] ?? ''));
            $rawLink   = trim((string) ($_POST['link_url'] ?? ''));
            $linkUrl   = announcement_safe_link($rawLink);
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Announcement not found.';
            } elseif ($linkUrl === null && $rawLink !== '') {
                $error = 'Link must start with http://, https://, or /.';
            } else {
                $newPath = $existing['image_path'];
                if (!empty($_FILES['image']['name'])) {
                    $uploaded = handle_announcement_upload($_FILES['image'], $uploadDir, $error);
                    if ($uploaded !== null) {
                        delete_announcement_file($existing['image_path'] ?? null);
                        $newPath = $uploaded;
                    }
                }

                if ($error === '' && empty($newPath)) {
                    $error = 'Please upload a poster image.';
                }

                if ($error === '') {
                    $upd = $pdo->prepare("UPDATE announcements SET title = ?, image_path = ?, link_url = ?, sort_order = ? WHERE id = ?");
                    $upd->execute([
                        $title !== '' ? $title : null,
                        $newPath,
                        $linkUrl,
                        $sortOrder,
                        $id,
                    ]);
                    $success = 'Announcement updated successfully.';
                }
            }
        } elseif ($action === 'remove_image') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM announcements WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['image_path'])) {
                delete_announcement_file($row['image_path']);
                $pdo->prepare('UPDATE announcements SET image_path = NULL WHERE id = ?')->execute([$id]);
                $stay = !empty($_POST['stay']);
                header('Location: /admin/announcements' . ($stay ? '?saved=1' : '?edit=' . $id . '&saved=1'));
                exit;
            }
            $error = 'No poster to remove.';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE announcements SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Announcement status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT image_path FROM announcements WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                delete_announcement_file($row['image_path'] ?? null);
                $pdo->prepare("DELETE FROM announcements WHERE id = ?")->execute([$id]);
                $success = 'Announcement deleted.';
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

if (isset($_GET['saved']) && $success === '') {
    $success = 'Saved successfully.';
}

$announcements = [];
try {
    $announcements = $pdo->query("SELECT * FROM announcements ORDER BY sort_order ASC, id DESC")->fetchAll();
} catch (Throwable $e) {
    $error = $error !== '' ? $error : 'Announcements table is not ready. Run php database/migrate.php.';
}

$adminPage  = 'announcements';
$adminTitle = 'Announcements';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Announcements</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="announcement-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Announcement #' . (int) $editing['id'] : 'Add Announcement Posters' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        <?= $editing
            ? 'Update the title, link, order, or replace the poster. The homepage shows the full poster without cropping.'
            : 'Upload one or more poster images. Active posters appear in a homepage popup, all shown at the same display size with the full image visible.' ?>
    </p>

    <?php if ($editing && !empty($editing['image_path'])): ?>
        <?php
        $imagePreviewSrc = $editing['image_path'];
        $imagePreviewAlt = 'Poster Preview';
        $imagePreviewStyle = 'width: 160px; height: 220px; object-fit: contain; background: #f7f4ec;';
        $imagePreviewLabel = 'Current Poster';
        $removeActionUrl = '/admin/announcements';
        $removeHiddenFields = ['action' => 'remove_image', 'id' => (int) $editing['id']];
        require __DIR__ . '/includes/image_preview_remove.php';
        ?>
        <p style="margin: -0.4rem 0 1rem;">
            <button type="button" class="btn btn-outline btn-sm js-view-poster" data-view-src="<?= htmlspecialchars($editing['image_path'], ENT_QUOTES, 'UTF-8') ?>">View Poster</button>
        </p>
    <?php endif; ?>

    <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
        <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Selected poster preview:</p>
        <div id="posterPreviewGrid" class="poster-preview-grid"></div>
    </div>

    <form method="post" action="/admin/announcements" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'upload' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="title">Title (optional)</label>
                <input type="text" id="title" name="title" value="<?= htmlspecialchars($editing['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Annual Day 2026">
            </div>
            <div class="field">
                <?php if ($editing): ?>
                    <label for="image"><?= !empty($editing['image_path']) ? 'Replace Poster (optional, max 8 MB)' : 'Poster Image (max 8 MB)' ?></label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" <?= empty($editing['image_path']) ? 'required' : '' ?>>
                <?php else: ?>
                    <label for="images">Poster Images (JPG/PNG/WebP, max 8 MB each)</label>
                    <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
                <?php endif; ?>
            </div>
            <div class="field">
                <label for="sort_order">Display Order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>">
            </div>
        </div>

        <div class="field">
            <label for="link_url">Optional Link</label>
            <input type="text" id="link_url" name="link_url" value="<?= htmlspecialchars($editing['link_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="https://... or /website/events">
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Upload Posters' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/announcements" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Uploaded Posters (<?= count($announcements) ?>)</h2>
    <?php if (empty($announcements)): ?>
        <p style="color: var(--muted);">No announcement posters yet. Upload one above to show it on the homepage.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Title</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($announcements as $item): ?>
                        <tr>
                            <td>
                                <?php if (!empty($item['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($item['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Poster" class="thumb thumb-poster js-view-poster" data-view-src="<?= htmlspecialchars($item['image_path'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <span style="color: var(--muted); font-size: 0.82rem;">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($item['title'] ?: 'Announcement poster', ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($item['link_url'])): ?>
                                    <div style="color: var(--muted); font-size: 0.85rem; margin-top: 0.2rem;">
                                        <?= htmlspecialchars($item['link_url'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $item['sort_order'] ?></td>
                            <td>
                                <span class="badge <?= $item['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $item['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <?php if (!empty($item['image_path'])): ?>
                                        <button type="button" class="btn btn-outline btn-sm js-view-poster" data-view-src="<?= htmlspecialchars($item['image_path'], ENT_QUOTES, 'UTF-8') ?>">View</button>
                                    <?php endif; ?>
                                    <a href="/admin/announcements?edit=<?= (int) $item['id'] ?>#announcement-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/announcements">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $item['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <?php if (!empty($item['image_path'])): ?>
                                        <form method="post" action="/admin/announcements" onsubmit="return confirm('Remove this poster image? The announcement will stay until you upload a new image or delete it.');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="remove_image">
                                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                            <input type="hidden" name="stay" value="1">
                                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="/admin/announcements" onsubmit="return confirm('Delete this announcement poster?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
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

<div class="poster-viewer" id="posterViewer" hidden>
    <button type="button" class="poster-viewer-close" id="posterViewerClose" aria-label="Close poster view">&times;</button>
    <img id="posterViewerImg" src="" alt="Announcement poster">
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
(function () {
    const viewer = document.getElementById('posterViewer');
    const viewerImg = document.getElementById('posterViewerImg');
    const viewerClose = document.getElementById('posterViewerClose');

    function openViewer(src) {
        if (!viewer || !viewerImg || !src) return;
        viewerImg.src = src;
        viewer.hidden = false;
    }

    function closeViewer() {
        if (!viewer || !viewerImg) return;
        viewer.hidden = true;
        viewerImg.src = '';
    }

    document.querySelectorAll('.js-view-poster').forEach(function (el) {
        el.addEventListener('click', function () {
            openViewer(el.getAttribute('data-view-src') || el.getAttribute('src'));
        });
    });
    viewerClose?.addEventListener('click', closeViewer);
    viewer?.addEventListener('click', function (e) {
        if (e.target === viewer) closeViewer();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeViewer();
    });

    const input = document.getElementById('images') || document.getElementById('image');
    const wrap = document.getElementById('imagePreviewWrap');
    const grid = document.getElementById('posterPreviewGrid');
    if (!input || !wrap || !grid) return;

    let selectedFiles = [];

    function syncInput() {
        const transfer = new DataTransfer();
        selectedFiles.forEach(function (file) { transfer.items.add(file); });
        input.files = transfer.files;
        input.required = selectedFiles.length === 0 && input.hasAttribute('data-was-required');
    }

    if (input.required) {
        input.setAttribute('data-was-required', '1');
    }

    function renderPreviews() {
        grid.innerHTML = '';
        if (!selectedFiles.length) {
            wrap.style.display = 'none';
            return;
        }
        wrap.style.display = 'block';
        selectedFiles.forEach(function (file, index) {
            const card = document.createElement('div');
            card.className = 'poster-preview-card';
            const img = document.createElement('img');
            img.alt = file.name;
            const actions = document.createElement('div');
            actions.className = 'actions';
            const viewBtn = document.createElement('button');
            viewBtn.type = 'button';
            viewBtn.className = 'btn btn-outline btn-sm';
            viewBtn.textContent = 'View';
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-danger btn-sm';
            removeBtn.textContent = 'Remove';
            actions.appendChild(viewBtn);
            actions.appendChild(removeBtn);
            card.appendChild(img);
            card.appendChild(actions);
            grid.appendChild(card);

            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                viewBtn.addEventListener('click', function () { openViewer(e.target.result); });
                img.addEventListener('click', function () { openViewer(e.target.result); });
            };
            reader.readAsDataURL(file);

            removeBtn.addEventListener('click', function () {
                selectedFiles.splice(index, 1);
                syncInput();
                renderPreviews();
            });
        });
    }

    input.addEventListener('change', function () {
        selectedFiles = Array.from(this.files || []);
        renderPreviews();
    });
})();
</script>
