<?php
/**
 * Shared leadership desk helpers for homepage and IEMS Family pages.
 */

function leadership_desk_meta(): array
{
    return [
        "Principal's Desk" => [
            'slug'        => 'principal',
            'title'       => 'Principal',
            'designation' => 'Principal, Ideal English Medium School',
        ],
        "Manager's Desk" => [
            'slug'        => 'manager',
            'title'       => 'Manager',
            'designation' => 'Manager, Ideal English Medium School',
        ],
    ];
}

function leadership_slug_from_role(?string $roleTitle): ?string
{
    $meta = leadership_desk_meta();
    $roleTitle = (string) $roleTitle;
    return $meta[$roleTitle]['slug'] ?? null;
}

function leadership_role_from_slug(?string $slug): ?string
{
    $slug = strtolower(trim((string) $slug));
    foreach (leadership_desk_meta() as $role => $meta) {
        if ($meta['slug'] === $slug) {
            return $role;
        }
    }
    return null;
}

function leadership_family_url(?string $roleTitle): ?string
{
    $slug = leadership_slug_from_role($roleTitle);
    if ($slug === null) {
        return null;
    }

    if (!function_exists('about_page_path_url')) {
        require_once __DIR__ . '/about.php';
    }

    return about_page_path_url($slug, ABOUT_GROUP_IEMS_FAMILY);
}

function leadership_paragraphs(?string $message): array
{
    $parts = preg_split("/\r\n|\n|\r/", trim((string) $message)) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn ($p) => $p !== ''));
}

function leadership_trim_text(string $text, int $maxChars): string
{
    $len = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    if ($len <= $maxChars) {
        return $text;
    }

    $cut = function_exists('mb_substr') ? rtrim(mb_substr($text, 0, $maxChars - 1)) : rtrim(substr($text, 0, $maxChars - 1));
    $space = function_exists('mb_strrpos') ? mb_strrpos($cut, ' ') : strrpos($cut, ' ');
    if ($space !== false && $space > 80) {
        $cut = function_exists('mb_substr') ? mb_substr($cut, 0, $space) : substr($cut, 0, $space);
    }

    return $cut . '…';
}

/** First two paragraphs for homepage cards, trimmed so the card stays readable. */
function leadership_preview_paragraphs(?string $message, int $maxChars = 420): array
{
    $paragraphs = leadership_paragraphs($message);
    if (empty($paragraphs)) {
        $fallback = trim((string) $message);
        return $fallback !== '' ? [leadership_trim_text($fallback, $maxChars)] : [];
    }

    $preview = [];
    $used = 0;
    foreach ($paragraphs as $i => $para) {
        if ($i >= 2) {
            break;
        }
        $remaining = $maxChars - $used;
        if ($remaining <= 40) {
            break;
        }
        $chunk = leadership_trim_text($para, $remaining);
        $preview[] = $chunk;
        $used += function_exists('mb_strlen') ? mb_strlen($chunk) : strlen($chunk);
        if (str_ends_with($chunk, '…')) {
            break;
        }
    }

    return $preview;
}

function leadership_excerpt(?string $message, int $maxChars = 420): string
{
    return implode(' ', leadership_preview_paragraphs($message, $maxChars));
}

/** Single homepage excerpt so both desk cards show the same amount of text. */
function leadership_home_excerpt(?string $message, int $maxChars = 260): string
{
    $text = implode(' ', leadership_paragraphs($message));
    if ($text === '') {
        $text = trim((string) $message);
    }

    return $text !== '' ? leadership_trim_text($text, $maxChars) : '';
}

function leadership_load_by_role(?PDO $pdo, string $roleTitle): ?array
{
    if (!$pdo) {
        return null;
    }

    try {
        $stmt = $pdo->prepare('
            SELECT id, role_title, person_name, message, image_path
            FROM leadership
            WHERE role_title = ? AND is_active = 1
            ORDER BY sort_order ASC, id ASC
            LIMIT 1
        ');
        $stmt->execute([$roleTitle]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function leadership_photo_file(?string $webPath): ?string
{
    $webPath = trim((string) $webPath);
    if ($webPath === '') {
        return null;
    }
    $full = dirname(__DIR__) . $webPath;
    return is_file($full) ? $webPath : null;
}
