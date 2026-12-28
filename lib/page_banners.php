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
