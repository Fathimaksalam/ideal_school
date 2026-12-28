<?php
/**
 * About / IEMS Family menu helpers.
 */

require_once __DIR__ . '/about_icons.php';

const ABOUT_GROUP_MAIN = 'main';
const ABOUT_GROUP_IEMS_FAMILY = 'iems-family';

function about_slugify(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'item-' . bin2hex(random_bytes(3));
}

function about_unique_slug(PDO $pdo, string $title, ?int $excludeId = null): string
{
    $base = about_slugify($title);
    $slug = $base;
    $i = 2;

    while (true) {
        if ($excludeId) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM about_items WHERE slug = ? AND id <> ?');
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM about_items WHERE slug = ?');
            $stmt->execute([$slug]);
        }

        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }

        $slug = $base . '-' . $i;
        $i++;
    }
}

/** Pretty path (Apache + router) — same structure as path-info URLs */
function about_index_url(): string
{
    return '/website/about';
}

function about_family_hub_url(): string
{
    return about_page_path_url('', ABOUT_GROUP_IEMS_FAMILY);
}

/**
 * Primary public URLs (work on PHP built-in server without router.php).
 */
function about_page_path_url(string $pageKey, string $group = ABOUT_GROUP_MAIN): string
{
    $pageKey = trim($pageKey);
    if ($group === ABOUT_GROUP_IEMS_FAMILY) {
        if ($pageKey === '') {
            return '/website/about/iems-family';
        }

        return '/website/about/iems-family/' . rawurlencode($pageKey);
    }

    if ($pageKey === '') {
        return '/website/about';
    }

    return '/website/about/' . rawurlencode($pageKey);
}

function about_page_url(string $pageKey, string $group = ABOUT_GROUP_MAIN): string
{
    return about_page_path_url($pageKey, $group);
}

function about_public_url(array $item): string
{
    if (($item['item_type'] ?? '') === 'hub' || ($item['slug'] ?? '') === 'iems-family') {
        return about_family_hub_url();
    }

    return about_page_url(
        (string) ($item['slug'] ?? ''),
        (string) ($item['menu_group'] ?? ABOUT_GROUP_MAIN)
    );
}

/**
 * Resolve clean /website/about/... path or redirect legacy ?slug= / ?group= URLs.
 *
 * @return array{0: string, 1: string, 2: bool} group, page key, whether legacy redirect needed
 */
function about_resolve_route(): array
{
    $pathInfo = trim((string) ($_SERVER['PATH_INFO'] ?? ''), '/');
    if ($pathInfo !== '') {
        if (preg_match('#^iems-family(?:/([a-z0-9-]+))?$#i', $pathInfo, $m)) {
            $page = isset($m[1]) && $m[1] !== '' ? strtolower($m[1]) : '';

            return [ABOUT_GROUP_IEMS_FAMILY, $page, false];
        }
        if (preg_match('#^[a-z0-9-]+$#i', $pathInfo)) {
            return [ABOUT_GROUP_MAIN, strtolower($pathInfo), false];
        }
    }

    $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
    $path = rtrim($path, '/') ?: '/';

    if (preg_match('#/website/about/iems-family/([a-z0-9-]+)$#i', $path, $m)) {
        return [ABOUT_GROUP_IEMS_FAMILY, strtolower($m[1]), true];
    }
    if (preg_match('#/website/about/iems-family$#i', $path)) {
        return [ABOUT_GROUP_IEMS_FAMILY, '', true];
    }
    if (preg_match('#/website/about/([a-z0-9-]+)$#i', $path, $m)) {
        return [ABOUT_GROUP_MAIN, strtolower($m[1]), true];
    }
    if (preg_match('#/website/about$#i', $path)) {
        return [ABOUT_GROUP_MAIN, '', true];
    }

    // Legacy ?slug= / ?group= query URLs
    $legacyGroup = trim((string) ($_GET['group'] ?? ''));
    $legacyPage = trim((string) ($_GET['slug'] ?? ''));

    if ($legacyGroup !== '' || $legacyPage !== '') {
        if ($legacyGroup === ABOUT_GROUP_IEMS_FAMILY) {
            return [ABOUT_GROUP_IEMS_FAMILY, $legacyPage !== '' ? $legacyPage : 'manager', true];
        }

        return [ABOUT_GROUP_MAIN, $legacyPage, true];
    }

    return [ABOUT_GROUP_MAIN, '', false];
}

function about_legacy_redirect_url(string $group, string $pageKey): string
{
    if ($group === ABOUT_GROUP_IEMS_FAMILY) {
        return about_page_path_url($pageKey !== '' ? $pageKey : 'manager', ABOUT_GROUP_IEMS_FAMILY);
    }

    if ($pageKey === '') {
        return about_page_path_url(about_first_main_slug_fallback(), ABOUT_GROUP_MAIN);
    }

    return about_page_path_url($pageKey, ABOUT_GROUP_MAIN);
}

function about_first_main_slug_fallback(): string
{
    return 'ideal-school';
}

function about_sidebar_nav_items(PDO $pdo, string $group): array
{
    $items = about_load_group_items($pdo, $group);
    if ($group !== ABOUT_GROUP_MAIN) {
        return $items;
    }

    $hub = [
        'title'      => 'IEMS Family',
        'slug'       => 'iems-family',
        'item_type'  => 'hub',
        'menu_group' => ABOUT_GROUP_MAIN,
    ];

    $out = [];
    $hubInserted = false;
    foreach ($items as $item) {
        $out[] = $item;
        if ($item['slug'] === 'our-motto') {
            $out[] = $hub;
            $hubInserted = true;
        }
    }

    if (!$hubInserted) {
        $out[] = $hub;
    }

    return $out;
}

function about_group_label(string $group): string
{
    return $group === ABOUT_GROUP_IEMS_FAMILY ? 'IEMS Family' : 'About';
}

function about_load_group_items(PDO $pdo, string $group): array
{
    $stmt = $pdo->prepare("
        SELECT id, title, slug, menu_group, item_type, body_content, document_path, link_url
        FROM about_items
        WHERE is_active = 1 AND menu_group = ?
        ORDER BY sort_order ASC, id ASC
    ");
    $stmt->execute([$group]);
    return $stmt->fetchAll();
}

function about_mega_menu_items(PDO $pdo): array
{
    $items = about_load_group_items($pdo, ABOUT_GROUP_MAIN);
    $hub = [
        'title'       => 'IEMS Family',
        'slug'        => 'iems-family',
        'item_type'   => 'hub',
        'menu_group'  => ABOUT_GROUP_MAIN,
        'link_url'    => null,
        'document_path' => null,
    ];

    $out = [];
    $hubInserted = false;
    foreach ($items as $item) {
        $out[] = $item;
        if ($item['slug'] === 'our-motto') {
            $out[] = $hub;
            $hubInserted = true;
        }
    }

    if (!$hubInserted) {
        $out[] = $hub;
    }

    return $out;
}

function about_first_main_slug(PDO $pdo): ?string
{
    $items = about_load_group_items($pdo, ABOUT_GROUP_MAIN);
    if (!empty($items[0]['slug'])) {
        return (string) $items[0]['slug'];
    }

    return null;
}

function about_load_files(PDO $pdo, int $itemId): array
{
    $stmt = $pdo->prepare('
        SELECT id, label, file_path, sort_order
        FROM about_files
        WHERE about_item_id = ?
        ORDER BY sort_order ASC, id ASC
    ');
    $stmt->execute([$itemId]);
    return $stmt->fetchAll();
}