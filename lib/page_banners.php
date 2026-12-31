<?php
/**
 * Banner images for standalone inner pages, managed from the Admin Panel.
 */

function page_banner_pages(): array
{
    return [
        'admissions' => ['label' => 'Admissions', 'url' => '/website/admissions'],
        'events'     => ['label' => 'Events', 'url' => '/website/events'],
        'gallery'    => ['label' => 'Photo Gallery', 'url' => '/website/gallery'],
        'contact'    => ['label' => 'Contact', 'url' => '/website/contact'],
    ];
}

function page_banner_path(?PDO $pdo, string $pageKey): string
{
    if (!$pdo || !isset(page_banner_pages()[$pageKey])) {
        return '';
    }

    try {
        $stmt = $pdo->prepare('SELECT image_path FROM page_banners WHERE page_key = ? LIMIT 1');
        $stmt->execute([$pageKey]);
        $path = trim((string) $stmt->fetchColumn());
    } catch (Throwable $e) {
        return '';
    }

    if ($path === '' || !is_file(dirname(__DIR__) . $path)) {
        return '';
    }

    return $path;
}

function page_banner_photo_html(string $path): string
{
    if ($path === '') {
        return '';
    }

    return '<img class="page-banner-photo" src="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '" alt="">';
}

function about_home_photo_slots(): array
{
    return [
        'main' => [
            'key'      => 'about_home_main',
            'label'    => 'Large photo',
            'fallback' => '/media/about/about-1.jpg',
            'sample'   => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=900&q=80',
        ],
        'inset' => [
            'key'      => 'about_home_inset',
            'label'    => 'Smaller photo',
            'fallback' => '/media/about/about-2.jpg',
            'sample'   => 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=700&q=80',
        ],
    ];
}

function about_home_photo_saved_path(?PDO $pdo, string $slot): string
{
    $slots = about_home_photo_slots();
    if (!$pdo || !isset($slots[$slot])) {
        return '';
    }

    try {
        $stmt = $pdo->prepare('SELECT image_path FROM page_banners WHERE page_key = ? LIMIT 1');
        $stmt->execute([$slots[$slot]['key']]);
        $path = trim((string) $stmt->fetchColumn());
    } catch (Throwable $e) {
        return '';
    }

    if ($path === '' || !is_file(dirname(__DIR__) . $path)) {
        return '';
    }

    return $path;
}

function about_home_photo_src(?PDO $pdo, string $slot): string
{
    $slots = about_home_photo_slots();
    if (!isset($slots[$slot])) {
        return '';
    }

    $saved = about_home_photo_saved_path($pdo, $slot);
    if ($saved !== '') {
        return $saved;
    }

    $fallback = $slots[$slot]['fallback'];
    if (is_file(dirname(__DIR__) . $fallback)) {
        return $fallback;
    }

    return $slots[$slot]['sample'];
}

function about_home_photo_upload(array $file, string $slot): string
{
    $slots = about_home_photo_slots();
    if (!isset($slots[$slot])) {
        throw new RuntimeException('That photo could not be updated.');
    }

    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE || (int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Each photo must be 5 MB or smaller.');
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The photo could not be uploaded. Please try again.');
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

    $dir = '/media/about/';
    $fullDir = dirname(__DIR__) . $dir;
    if (!is_dir($fullDir)) {
        mkdir($fullDir, 0755, true);
    }

    $path = $dir . 'about_home_' . $slot . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__) . $path)) {
        throw new RuntimeException('The photo could not be saved on the server.');
    }

    return $path;
}

function about_home_photo_delete(?string $webPath): void
{
    $webPath = str_replace('\\', '/', (string) $webPath);
    if ($webPath === '' || !str_starts_with($webPath, '/media/about/about_home_')) {
        return;
    }

    $full = dirname(__DIR__) . $webPath;
    if (is_file($full)) {
        @unlink($full);
    }
}

function about_home_photo_save(PDO $pdo, string $slot, ?string $path): void
{
    $slots = about_home_photo_slots();
    if (!isset($slots[$slot])) {
        throw new RuntimeException('That photo could not be updated.');
    }

    $save = $pdo->prepare('
        INSERT INTO page_banners (page_key, image_path)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE image_path = VALUES(image_path)
    ');
    $save->execute([$slots[$slot]['key'], $path !== null && $path !== '' ? $path : null]);
}
