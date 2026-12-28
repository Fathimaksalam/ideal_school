<?php
/**
 * Homepage excerpt and IEMS Family full page for Our Inspiration.
 */

function inspiration_paragraphs(array $inspiration): array
{
    $paragraphs = $inspiration['paragraphs'] ?? [];
    if (!is_array($paragraphs)) {
        $paragraphs = [];
    }

    $paragraphs = array_values(array_filter(array_map(static fn ($p) => trim((string) $p), $paragraphs), static fn ($p) => $p !== ''));
    if ($paragraphs === [] && !empty($inspiration['message'])) {
        $paragraphs = [trim((string) $inspiration['message'])];
    }

    return $paragraphs;
}

function inspiration_home_excerpt(array $inspiration): string
{
    $paragraphs = inspiration_paragraphs($inspiration);
    return $paragraphs[0] ?? '';
}

/** Fallback homepage paragraphs before the photo-height fit runs. */
function inspiration_home_paragraphs(array $inspiration, int $count = 2): array
{
    return array_slice(inspiration_paragraphs($inspiration), 0, max(1, $count));
}

function inspiration_family_url(): string
{
    if (!function_exists('about_page_path_url')) {
        require_once __DIR__ . '/about.php';
    }

    return about_page_path_url('inspiration', ABOUT_GROUP_IEMS_FAMILY);
}

function inspiration_photo_src(array $inspiration): string
{
    $photo = trim((string) ($inspiration['photo'] ?? ''));
    if ($photo === '') {
        return '';
    }

    $full = dirname(__DIR__) . $photo;
    if (!is_file($full)) {
        return '';
    }

    return $photo . '?v=' . filemtime($full);
}
