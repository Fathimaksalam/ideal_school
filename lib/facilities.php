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
