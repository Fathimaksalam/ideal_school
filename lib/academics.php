<?php
/**
 * Academic menu helpers.
 */

require_once __DIR__ . '/academic_icons.php';

function academic_slugify(string $title): string
{
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'item-' . bin2hex(random_bytes(3));
}

function academic_unique_slug(PDO $pdo, string $title, ?int $excludeId = null): string
{
    $base = academic_slugify($title);
    $slug = $base;
    $i = 2;

    while (true) {
        if ($excludeId) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM academic_items WHERE slug = ? AND id <> ?');
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM academic_items WHERE slug = ?');
            $stmt->execute([$slug]);
        }

        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }

        $slug = $base . '-' . $i;
        $i++;
    }
}

/** Every academic item opens the shared sidebar page layout. */
function academic_public_url(array $item): string
{
    return '/website/academic?slug=' . rawurlencode((string) ($item['slug'] ?? ''));
}

function academic_opens_new_tab(array $item): bool
{
    return false;
}

function academic_load_files(PDO $pdo, int $itemId): array
{
    $stmt = $pdo->prepare('
        SELECT id, label, file_path, sort_order
        FROM academic_files
        WHERE academic_item_id = ?
        ORDER BY sort_order ASC, id ASC
    ');
    $stmt->execute([$itemId]);
    return $stmt->fetchAll();
}
