<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';
require_once __DIR__ . '/../lib/page_banners.php';
require_once __DIR__ . '/../lib/content_blocks.php';

$success = '';
$error   = '';
$pages   = page_banner_pages();
$aboutSlots = about_home_photo_slots();
$bannerDir = '/media/pages/banners/';

function page_banner_delete_file(?string $webPath): void
{
    $webPath = str_replace('\\', '/', (string) $webPath);
    if ($webPath === '' || !str_starts_with($webPath, '/media/pages/banners/')) {
        return;
    }
    content_block_delete_media($webPath);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pageKey = (string) ($_POST['page_key'] ?? '');

    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (!$pdo) {
        $error = 'Database connection is unavailable.';
    } elseif ($pageKey === 'about_home') {
        try {
            $changed = false;
            foreach ($aboutSlots as $slot => $info) {
                $current = about_home_photo_saved_path($pdo, $slot);
                $next = $current;
                $uploaded = null;
                $removeName = 'remove_' . $slot;
                $fileName = $slot . '_file';

                if (!empty($_POST[$removeName])) {
                    $next = '';
                }

                $file = $_FILES[$fileName] ?? null;
                if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $uploaded = about_home_photo_upload($file, $slot);
                    $next = $uploaded;
                }

                if ($next === $current) {
                    continue;
                }

                about_home_photo_save($pdo, $slot, $next !== '' ? $next : null);
                if ($current !== '' && $current !== $next) {
                    about_home_photo_delete($current);
                }
                $changed = true;
            }

            if (!$changed) {
                throw new RuntimeException('Please choose a photo to change, or tick Remove.');
            }

            $success = 'Homepage About Us photos updated. The website now shows these images.';
        } catch (Throwable $e) {
            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'The About Us photos could not be saved. Please try again.';
        }
    } elseif (!isset($pages[$pageKey])) {
        $error = 'That page could not be updated.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT image_path FROM page_banners WHERE page_key = ? LIMIT 1');
            $stmt->execute([$pageKey]);
            $current = trim((string) $stmt->fetchColumn());
            $next = $current;
            $uploaded = null;

            if (!empty($_POST['remove_banner'])) {
                $next = '';
            }

            $file = $_FILES['banner_file'] ?? null;
            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $name = basename((string) ($file['name'] ?? ''));
                $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE || (int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
                    throw new RuntimeException('The banner image must be 5 MB or smaller.');
                }
                if ($uploadError !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('The banner image could not be uploaded. Please try again.');
                }

                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $types = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];
                if (!isset($types[$mime])) {
                    throw new RuntimeException('Please use a JPG, PNG, or WebP image.');
                }

                $fullDir = dirname(__DIR__) . $bannerDir;
                if (!is_dir($fullDir)) {
                    mkdir($fullDir, 0755, true);
                }

                $uploaded = $bannerDir . $pageKey . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
                if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__) . $uploaded)) {
                    throw new RuntimeException('The banner image could not be saved on the server.');
                }
                $next = $uploaded;
            }

            if ($next === '' && $current === '' && $uploaded === null && empty($_POST['remove_banner'])) {
                throw new RuntimeException('Please choose a banner image.');
            }

            $save = $pdo->prepare('
                INSERT INTO page_banners (page_key, image_path)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE image_path = VALUES(image_path)
            ');
            $save->execute([$pageKey, $next !== '' ? $next : null]);

            if ($current !== '' && $current !== $next) {
                page_banner_delete_file($current);
            }

            $success = $pages[$pageKey]['label'] . ' banner updated. The website now shows this image.';
        } catch (Throwable $e) {
            if (!empty($uploaded)) {
                page_banner_delete_file($uploaded);
            }
            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'The banner could not be saved. Run the database migration and try again.';
        }
    }
}

$banners = [];
if ($pdo) {
    try {
        foreach ($pdo->query('SELECT page_key, image_path FROM page_banners') as $row) {
            $banners[$row['page_key']] = trim((string) ($row['image_path'] ?? ''));
        }
    } catch (Throwable $e) {
        $error = $error !== '' ? $error : 'Page banners are unavailable. Run the database migration and try again.';
    }
}

$adminPage  = 'page_banners';
$adminTitle = 'Page Banners';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Page Banners</h1>
        <p class="page-lead">Change the homepage About Us photos, and add banner images to inner pages such as Admissions, Events, Gallery, and Contact. JPG, PNG or WebP, up to 5 MB.</p>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <h2>Homepage About Us</h2>
    <p class="pe-hint">Choose a photo, check the preview, then click Save About Us photos. <a href="/#about" target="_blank" rel="noopener">Open homepage About Us</a></p>
    <form method="post" action="/admin/page_banners" enctype="multipart/form-data" id="about-home-photo-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="page_key" value="about_home">
        <div class="about-home-photos">
            <?php foreach ($aboutSlots as $slot => $info): ?>
                <?php
                $savedPath = $banners[$info['key']] ?? '';
                $hasSaved = $savedPath !== '' && is_file(dirname(__DIR__) . $savedPath);
                $preview = $hasSaved ? $savedPath : about_home_photo_src($pdo, $slot);
                ?>
                <div class="about-home-photo">
                    <h3><?= htmlspecialchars($info['label'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <img class="about-home-photo-preview<?= $slot === 'inset' ? ' is-inset' : '' ?>" src="<?= htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') ?>" alt="" data-about-preview="<?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="pe-banner-actions">
                        <label class="btn btn-outline pe-file-btn about-home-file-btn">
                            <span><?= $hasSaved ? 'Change photo' : 'Choose photo' ?></span>
                            <input type="file" name="<?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>_file" accept="image/jpeg,image/png,image/webp" data-about-file="<?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>">
                        </label>
                        <?= admin_upload_hint_html($slot === 'inset' ? 'about_inset' : 'about_main') ?>
                        <p class="about-home-file-name" data-about-file-name="<?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>">No new photo selected</p>
                        <?php if ($hasSaved): ?>
                            <label class="pe-check">
                                <input type="checkbox" name="remove_<?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>" value="1">
                                Remove current photo
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Save About Us photos</button>
        </div>
    </form>
</div>

<?php foreach ($pages as $pageKey => $page): ?>
    <?php
    $bannerPath = $banners[$pageKey] ?? '';
    $hasBanner = $bannerPath !== '' && is_file(dirname(__DIR__) . $bannerPath);
    ?>
    <div class="card">
        <h2><?= htmlspecialchars($page['label'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="pe-hint"><a href="<?= htmlspecialchars($page['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Open page</a></p>
        <form method="post" action="/admin/page_banners" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="page_key" value="<?= htmlspecialchars($pageKey, ENT_QUOTES, 'UTF-8') ?>">
            <div class="pe-banner-box">
                <?php if ($hasBanner): ?>
                    <img class="pe-banner-preview" src="<?= htmlspecialchars($bannerPath, ENT_QUOTES, 'UTF-8') ?>" alt="">
                <?php endif; ?>
                <div class="pe-banner-actions">
                    <label class="btn btn-outline pe-file-btn">
                        <span><?= $hasBanner ? 'Change banner' : 'Choose banner' ?></span>
                        <input type="file" name="banner_file" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <?= admin_upload_hint_html('page_banner') ?>
                    <?php if ($hasBanner): ?>
                        <label class="pe-check">
                            <input type="checkbox" name="remove_banner" value="1">
                            Remove current banner
                        </label>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">Save banner</button>
                </div>
            </div>
        </form>
    </div>
<?php endforeach; ?>

<script>
(function () {
    document.querySelectorAll('[data-about-file]').forEach(function (input) {
        input.addEventListener('change', function () {
            const slot = input.getAttribute('data-about-file');
            const file = input.files && input.files[0];
            const preview = document.querySelector('[data-about-preview="' + slot + '"]');
            const nameEl = document.querySelector('[data-about-file-name="' + slot + '"]');
            const label = input.closest('label');
            const labelText = label ? label.querySelector('span') : null;

            if (!file) {
                if (nameEl) nameEl.textContent = 'No new photo selected';
                return;
            }

            if (nameEl) nameEl.textContent = 'Selected: ' + file.name + '. Click Save About Us photos.';
            if (labelText) labelText.textContent = 'Change photo';

            if (preview && file.type.indexOf('image/') === 0) {
                const reader = new FileReader();
                reader.onload = function () {
                    preview.src = String(reader.result || preview.src);
                };
                reader.readAsDataURL(file);
            }
        });
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
