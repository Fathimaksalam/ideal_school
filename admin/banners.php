<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/hero/';

function banner_media_type(array $banner): string
{
    return (($banner['media_type'] ?? 'image') === 'video') ? 'video' : 'image';
}

function banner_delete_media(?string $webPath): void
{
    if ($webPath === null || $webPath === '') {
        return;
    }

    $webPath = str_replace('\\', '/', $webPath);
    if (!str_starts_with($webPath, '/media/hero/')) {
        return;
    }

    $fullPath = dirname(__DIR__) . $webPath;
    $realFile = realpath($fullPath);
    $realRoot = realpath(dirname(__DIR__) . '/media/hero');
    if ($realFile && $realRoot && str_starts_with($realFile, $realRoot) && is_file($realFile)) {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            if (@unlink($realFile) || !is_file($realFile)) {
                return;
            }
            usleep(150000);
        }
    }
}

function banner_upload_error_message(array $file): string
{
    $code = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return 'The selected file is larger than the server upload limit.';
    }
    if ($code === UPLOAD_ERR_NO_FILE) {
        return 'Please choose an image or video file.';
    }
    return 'Please choose a valid image or video file.';
}

function handle_banner_upload(array $file, string $expectedType, string $uploadDir, string &$error): ?array
{
    if (empty($file['name']) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = banner_upload_error_message($file);
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);

    $images = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $videos = [
        'video/mp4'       => 'mp4',
        'application/mp4' => 'mp4',
        'video/webm'      => 'webm',
    ];

    if ($expectedType === 'video') {
        if (!isset($videos[$mime])) {
            $error = 'Only MP4 and WebM videos are allowed.';
            return null;
        }
        if ((int) $file['size'] > 40 * 1024 * 1024) {
            $error = 'Video must be 40 MB or smaller.';
            return null;
        }
        $ext  = $videos[$mime];
        $type = 'video';
    } else {
        if (!isset($images[$mime])) {
            $error = 'Only JPG, PNG, and WebP images are allowed.';
            return null;
        }
        if ((int) $file['size'] > 5 * 1024 * 1024) {
            $error = 'Image must be 5 MB or smaller.';
            return null;
        }
        $ext  = $images[$mime];
        $type = 'image';
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $prefix   = $type === 'video' ? 'banner_video_' : 'banner_';
    $filename = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $error = 'Could not save the uploaded file.';
        return null;
    }

    return [
        'type' => $type,
        'path' => '/media/hero/' . $filename,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'upload' || $action === 'update') {
            $id        = (int) ($_POST['id'] ?? 0);
            $title     = trim((string) ($_POST['title'] ?? ''));
            $subtitle  = trim((string) ($_POST['subtitle'] ?? ''));
            $mediaType = (($_POST['media_type'] ?? 'image') === 'video') ? 'video' : 'image';
            $fileKey   = $mediaType === 'video' ? 'video' : 'image';
            $file      = $_FILES[$fileKey] ?? [];

            $existing = null;
            if ($action === 'update') {
                $stmt = $pdo->prepare('SELECT * FROM hero_banners WHERE id = ?');
                $stmt->execute([$id]);
                $existing = $stmt->fetch() ?: null;
                if (!$existing) {
                    $error = 'Banner not found.';
                }
            }

            $imagePath = $existing['image_path'] ?? null;
            $videoPath = $existing['video_path'] ?? null;
            $hasNewFile = !empty($file['name']);

            if ($error === '' && ($action === 'upload' || $hasNewFile)) {
                $uploaded = handle_banner_upload($file, $mediaType, $uploadDir, $error);
                if ($uploaded !== null) {
                    if ($existing) {
                        banner_delete_media($existing['image_path'] ?? null);
                        banner_delete_media($existing['video_path'] ?? null);
                    }
                    $imagePath = $uploaded['type'] === 'image' ? $uploaded['path'] : null;
                    $videoPath = $uploaded['type'] === 'video' ? $uploaded['path'] : null;
                }
            }

            if ($error === '' && $action === 'update' && !$hasNewFile) {
                $currentType = banner_media_type($existing);
                if ($currentType !== $mediaType) {
                    $error = $mediaType === 'video'
                        ? 'Please upload an MP4 or WebM video for this banner.'
                        : 'Please upload a JPG, PNG, or WebP image for this banner.';
                }
            }

            if ($error === '' && $mediaType === 'image' && empty($imagePath)) {
                $error = 'Please upload a banner image.';
            }
            if ($error === '' && $mediaType === 'video' && empty($videoPath)) {
                $error = 'Please upload a banner video.';
            }

            if ($error === '') {
                if ($action === 'upload') {
                    $stmt = $pdo->prepare('INSERT INTO hero_banners (title, subtitle, media_type, image_path, video_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
                    $stmt->execute([
                        $title !== '' ? $title : null,
                        $subtitle !== '' ? $subtitle : null,
                        $mediaType,
                        $imagePath,
                        $videoPath,
                        admin_next_sort_order($pdo, 'hero_banners'),
                    ]);
                    $success = 'Hero banner uploaded successfully.';
                } else {
                    $upd = $pdo->prepare('UPDATE hero_banners SET title = ?, subtitle = ?, media_type = ?, image_path = ?, video_path = ? WHERE id = ?');
                    $upd->execute([
                        $title !== '' ? $title : null,
                        $subtitle !== '' ? $subtitle : null,
                        $mediaType,
                        $imagePath,
                        $videoPath,
                        $id,
                    ]);
                    $success = 'Hero banner updated successfully.';
                }
            }
        } elseif ($action === 'remove_image') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM hero_banners WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && (!empty($row['image_path']) || !empty($row['video_path']))) {
                banner_delete_media($row['image_path'] ?? null);
                banner_delete_media($row['video_path'] ?? null);
                $pdo->prepare('UPDATE hero_banners SET image_path = NULL, video_path = NULL WHERE id = ?')->execute([$id]);
                header('Location: /admin/banners?edit=' . $id . '&saved=1');
                exit;
            }
            $error = 'No image or video to remove.';
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $success = admin_handle_order_move($pdo, 'hero_banners') ?? '';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('UPDATE hero_banners SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
            $stmt->execute([$id]);
            $success = 'Banner status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT image_path, video_path FROM hero_banners WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                banner_delete_media($row['image_path'] ?? null);
                banner_delete_media($row['video_path'] ?? null);
                $del = $pdo->prepare('DELETE FROM hero_banners WHERE id = ?');
                $del->execute([$id]);
                $success = 'Hero banner deleted.';
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM hero_banners WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

if (isset($_GET['saved']) && $success === '') {
    $success = 'Saved successfully.';
}

$banners = $pdo->query('SELECT * FROM hero_banners ORDER BY sort_order ASC, id DESC')->fetchAll();

$editType = $editing ? banner_media_type($editing) : 'image';
$editHasMedia = $editing && (
    ($editType === 'video' && !empty($editing['video_path']))
    || ($editType === 'image' && !empty($editing['image_path']))
);

$adminPage  = 'banners';
$adminTitle = 'Hero Banners';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Hero Banners</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="banner-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Banner #' . (int) $editing['id'] : 'Add New Hero Banner' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        <?= $editing
            ? 'Update the title or content, or replace the image or video.'
            : 'Add an image or a video banner with a title and short description. Active banners play in order on the homepage.' ?>
    </p>

    <?php if ($editing && $editHasMedia): ?>
        <div id="imagePreviewWrap" class="image-preview-wrap" style="margin-bottom: 1rem;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">
                Current <?= $editType === 'video' ? 'Video' : 'Image' ?>:
            </p>
            <div style="display: flex; align-items: flex-end; gap: 0.85rem; flex-wrap: wrap;">
                <?php if ($editType === 'video'): ?>
                    <video class="thumb banner-video-preview" src="<?= htmlspecialchars($editing['video_path'], ENT_QUOTES, 'UTF-8') ?>" muted playsinline controls preload="metadata" style="width: 240px; height: 135px;"></video>
                <?php else: ?>
                    <img src="<?= htmlspecialchars($editing['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Banner Preview" class="thumb" style="width: 240px; height: 135px;">
                <?php endif; ?>
                <form method="post" action="/admin/banners" onsubmit="return confirm('Remove this <?= $editType === 'video' ? 'video' : 'image' ?>? You can upload a new one after.');" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="remove_image">
                    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Remove <?= $editType === 'video' ? 'Video' : 'Image' ?></button>
                </form>
            </div>
            <p style="margin: 0.45rem 0 0; color: var(--muted); font-size: 0.82rem;">Remove the current file, then choose an image or video below.</p>
        </div>
    <?php else: ?>
        <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
            <p id="bannerPreviewLabel" style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Preview:</p>
            <img id="imagePreview" src="" alt="Banner Preview" class="thumb" style="width: 240px; height: 135px; display: none;">
            <video id="videoPreview" class="thumb banner-video-preview" muted playsinline controls preload="metadata" style="width: 240px; height: 135px; display: none;"></video>
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/banners" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'upload' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="field">
            <label>Banner Type</label>
            <div class="banner-type-options">
                <label>
                    <input type="radio" name="media_type" value="image" <?= $editType === 'image' ? 'checked' : '' ?>>
                    Image
                </label>
                <label>
                    <input type="radio" name="media_type" value="video" <?= $editType === 'video' ? 'checked' : '' ?>>
                    Video
                </label>
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="title">Banner Title</label>
                <input type="text" id="title" name="title" value="<?= htmlspecialchars($editing['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Ideal English Medium School">
            </div>
            <div class="field" id="imageField">
                <label for="image"><?= ($editing && $editType === 'image' && !empty($editing['image_path'])) ? 'Replace Image (optional)' : 'Banner Image' ?></label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <?= admin_upload_hint_html('hero_image') ?>
            </div>
            <div class="field" id="videoField">
                <label for="video"><?= ($editing && $editType === 'video' && !empty($editing['video_path'])) ? 'Replace Video (optional)' : 'Banner Video' ?></label>
                <input type="file" id="video" name="video" accept="video/mp4,video/webm">
                <?= admin_upload_hint_html('hero_video') ?>
            </div>
        </div>

        <div class="field">
            <label for="subtitle">Banner Content / Subtitle</label>
            <textarea id="subtitle" name="subtitle" rows="3" placeholder="Short description shown on the banner..." style="padding: 0.62rem 0.8rem; border: 1px solid var(--border); border-radius: 8px; font: inherit; font-size: 0.94rem;"><?= htmlspecialchars($editing['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Upload Banner' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/banners" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Uploaded Banners (<?= count($banners) ?>)</h2>
    <?php if (empty($banners)): ?>
        <p style="color: var(--muted);">No banners uploaded yet. The homepage currently shows the default navy &amp; gold background.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Title &amp; Content</th>
                        <th>Type</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($banners as $index => $b): ?>
                        <?php $rowType = banner_media_type($b); ?>
                        <tr>
                            <td>
                                <?php if ($rowType === 'video' && !empty($b['video_path'])): ?>
                                    <video class="thumb" src="<?= htmlspecialchars($b['video_path'], ENT_QUOTES, 'UTF-8') ?>" muted playsinline preload="metadata"></video>
                                <?php elseif (!empty($b['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($b['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Banner" class="thumb">
                                <?php else: ?>
                                    <span style="color: var(--muted); font-size: 0.82rem;">No file</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($b['title'] ?: 'Default School Title', ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if (!empty($b['subtitle'])): ?>
                                    <div style="color: var(--muted); font-size: 0.85rem; margin-top: 0.2rem;">
                                        <?= htmlspecialchars(mb_strimwidth($b['subtitle'], 0, 90, '…'), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= $rowType === 'video' ? 'Video' : 'Image' ?></td>
                            <td><?php admin_order_controls('/admin/banners', (int) $b['id'], $index + 1, $index > 0, $index < count($banners) - 1); ?></td>
                            <td>
                                <span class="badge <?= $b['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $b['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/banners?edit=<?= (int) $b['id'] ?>#banner-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/banners">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $b['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/banners" onsubmit="return confirm('Delete this banner?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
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
    const typeInputs = document.querySelectorAll('input[name="media_type"]');
    const imageField = document.getElementById('imageField');
    const videoField = document.getElementById('videoField');
    const imageInput = document.getElementById('image');
    const videoInput = document.getElementById('video');
    const wrap = document.getElementById('imagePreviewWrap');
    const img = document.getElementById('imagePreview');
    const video = document.getElementById('videoPreview');
    const label = document.getElementById('bannerPreviewLabel');
    const editingHasMedia = <?= $editHasMedia ? 'true' : 'false' ?>;
    const originalType = <?= json_encode($editing ? $editType : '') ?>;

    function selectedType() {
        const checked = document.querySelector('input[name="media_type"]:checked');
        return checked ? checked.value : 'image';
    }

    function syncFields() {
        const type = selectedType();
        if (imageField) imageField.style.display = type === 'image' ? '' : 'none';
        if (videoField) videoField.style.display = type === 'video' ? '' : 'none';
        if (imageInput) imageInput.required = type === 'image' && (!editingHasMedia || (originalType !== '' && originalType !== 'image'));
        if (videoInput) videoInput.required = type === 'video' && (!editingHasMedia || (originalType !== '' && originalType !== 'video'));
        if (type !== 'image' && imageInput) imageInput.value = '';
        if (type !== 'video' && videoInput) videoInput.value = '';
    }

    function showPreview(kind, src) {
        if (!wrap) return;
        wrap.style.display = 'block';
        if (label) label.textContent = kind === 'video' ? 'Video Preview:' : 'Image Preview:';
        if (img) {
            img.style.display = kind === 'image' ? 'block' : 'none';
            if (kind === 'image') img.src = src;
        }
        if (video) {
            video.style.display = kind === 'video' ? 'block' : 'none';
            if (kind === 'video') {
                video.src = src;
            } else {
                video.removeAttribute('src');
                video.load();
            }
        }
    }

    typeInputs.forEach(function (input) {
        input.addEventListener('change', syncFields);
    });
    syncFields();

    if (imageInput && img) {
        imageInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                showPreview('image', e.target.result);
            };
            reader.readAsDataURL(file);
        });
    }

    if (videoInput && video) {
        videoInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            showPreview('video', URL.createObjectURL(file));
        });
    }
})();
</script>
