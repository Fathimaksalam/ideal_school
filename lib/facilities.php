<?php
/**
 * Facilities menu helpers.
 */

require_once __DIR__ . '/facility_icons.php';

function facility_slugify(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'item-' . bin2hex(random_bytes(3));
}

function facility_unique_slug(PDO $pdo, string $title, ?int $excludeId = null): string
{
    $base = facility_slugify($title);
    $slug = $base;
    $i = 2;

    while (true) {
        if ($excludeId) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM facility_items WHERE slug = ? AND id <> ?');
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM facility_items WHERE slug = ?');
            $stmt->execute([$slug]);
        }

        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }

        $slug = $base . '-' . $i;
        $i++;
    }
}

function facility_public_url(array $item): string
{
    return '/website/facility?slug=' . rawurlencode((string) ($item['slug'] ?? ''));
}

function facility_load_images(PDO $pdo, int $itemId): array
{
    $stmt = $pdo->prepare('
        SELECT id, caption, image_path, sort_order
        FROM facility_images
        WHERE facility_item_id = ?
        ORDER BY sort_order ASC, id ASC
    ');
    $stmt->execute([$itemId]);
    return $stmt->fetchAll();
}

function facility_existing_media_path(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '' || !str_starts_with($path, '/media/')) {
        return '';
    }

    return is_file(dirname(__DIR__) . $path) ? $path : '';
}

const FACILITY_HOME_LIMIT = 8;

function facility_home_card_count(PDO $pdo, int $exceptId = 0): int
{
    try {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM facility_items
            WHERE is_active = 1 AND show_on_home = 1 AND id <> ?
        ');
        $stmt->execute([$exceptId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function facility_item_has_photo(PDO $pdo, array $item): bool
{
    if (facility_existing_media_path($item['banner_path'] ?? '') !== '') {
        return true;
    }

    try {
        foreach (facility_load_images($pdo, (int) ($item['id'] ?? 0)) as $image) {
            if (facility_existing_media_path($image['image_path'] ?? '') !== '') {
                return true;
            }
        }
    } catch (Throwable $e) {
        return false;
    }

    return false;
}

/**
 * Facilities chosen for the homepage tiles. At most 8, and each needs a photo.
 *
 * @return list<array{id:int|string,title:string,slug:string,cover:string}>
 */
function facility_showcase_items(?PDO $pdo): array
{
    if (!$pdo) {
        return [];
    }

    try {
        $items = $pdo->query('
            SELECT id, title, slug, banner_path
            FROM facility_items
            WHERE is_active = 1 AND show_on_home = 1
            ORDER BY sort_order ASC, id ASC
        ')->fetchAll();
    } catch (Throwable $e) {
        try {
            $items = $pdo->query('
                SELECT id, title, slug, banner_path
                FROM facility_items
                WHERE is_active = 1
                ORDER BY sort_order ASC, id ASC
            ')->fetchAll();
        } catch (Throwable $inner) {
            return [];
        }
        $items = array_values(array_filter(
            $items,
            static fn (array $item): bool => ($item['slug'] ?? '') !== 'language-lab'
        ));
    }

    $showcase = [];
    foreach ($items as $item) {
        if (count($showcase) >= FACILITY_HOME_LIMIT) {
            break;
        }

        $cover = facility_existing_media_path($item['banner_path'] ?? '');
        if ($cover === '') {
            try {
                foreach (facility_load_images($pdo, (int) $item['id']) as $image) {
                    $cover = facility_existing_media_path($image['image_path'] ?? '');
                    if ($cover !== '') {
                        break;
                    }
                }
            } catch (Throwable $e) {
                $cover = '';
            }
        }

        if ($cover === '') {
            continue;
        }

        $showcase[] = [
            'id'    => $item['id'],
            'title' => (string) $item['title'],
            'slug'  => (string) $item['slug'],
            'cover' => $cover,
        ];
    }

    return $showcase;
}
