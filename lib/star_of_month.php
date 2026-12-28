<?php
/**
 * Star of the Month helpers for the public homepage and admin.
 */

function star_photo_file(?string $webPath): ?string
{
    $webPath = trim((string) $webPath);
    if ($webPath === '' || !str_starts_with($webPath, '/media/stars/')) {
        return null;
    }
    $file = basename($webPath);
    $isUpload = (bool) preg_match('/^star_\d{8}_\d{6}_[a-f0-9]{8}\.(jpg|jpeg|png|webp)$/i', $file);
    $isDemo = (bool) preg_match('/^demo_star_[a-z0-9_]+\.(jpg|jpeg|png|webp|svg)$/i', $file);
    if (!$isUpload && !$isDemo) {
        return null;
    }

    $full = dirname(__DIR__) . $webPath;
    return is_file($full) ? $webPath : null;
}

function star_month_names(): array
{
    return [
        1  => 'January',
        2  => 'February',
        3  => 'March',
        4  => 'April',
        5  => 'May',
        6  => 'June',
        7  => 'July',
        8  => 'August',
        9  => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];
}

function star_parse_month(?string $value): ?array
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }

    if (preg_match('/^(\d{4})-(\d{2})$/', $value, $match)) {
        $year  = (int) $match[1];
        $month = (int) $match[2];
        if ($month >= 1 && $month <= 12 && $year >= 2000 && $year <= 2100) {
            return ['year' => $year, 'month' => $month];
        }
        return null;
    }

    $normalized = preg_replace('/\s+/', ' ', str_replace([',', '.', '-'], ' ', $value)) ?? $value;
    $normalized = trim($normalized);
    $months = star_month_names();
    $shortMonths = [];
    foreach ($months as $number => $name) {
        $shortMonths[strtolower(substr($name, 0, 3))] = $number;
    }

    if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $normalized, $match)) {
        $token = strtolower($match[1]);
        $year  = (int) $match[2];
        $month = null;
        foreach ($months as $number => $name) {
            if (strtolower($name) === $token) {
                $month = $number;
                break;
            }
        }
        if ($month === null && isset($shortMonths[$token])) {
            $month = $shortMonths[$token];
        }
        if ($month !== null && $year >= 2000 && $year <= 2100) {
            return ['year' => $year, 'month' => $month];
        }
    }

    if (preg_match('/^(\d{1,2})\s+(\d{4})$/', $normalized, $match)) {
        $month = (int) $match[1];
        $year  = (int) $match[2];
        if ($month >= 1 && $month <= 12 && $year >= 2000 && $year <= 2100) {
            return ['year' => $year, 'month' => $month];
        }
    }

    return null;
}

function star_month_label_from_input(?string $value): ?string
{
    $parsed = star_parse_month($value);
    if ($parsed === null) {
        return null;
    }

    return star_month_names()[$parsed['month']] . ' ' . $parsed['year'];
}

function star_month_input_value(?string $label): string
{
    $parsed = star_parse_month($label);
    if ($parsed === null) {
        return date('Y-m');
    }

    return sprintf('%04d-%02d', $parsed['year'], $parsed['month']);
}

function star_display_month(?string $label): string
{
    $label = trim((string) $label);
    if ($label === '') {
        return '';
    }

    return star_month_label_from_input($label) ?? $label;
}

function star_group_by_month(array $stars): array
{
    $groups = [];
    foreach ($stars as $star) {
        $month = star_display_month($star['month_label'] ?? '');
        $groups[$month][] = $star;
    }

    return $groups;
}

function star_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($letters) >= 2) {
            break;
        }
    }

    return $letters !== '' ? $letters : 'S';
}

function star_load_public(?PDO $pdo): array
{
    if (!$pdo) {
        return [];
    }

    try {
        return $pdo->query("
            SELECT id, student_name, student_class, month_label, image_path
            FROM star_of_month
            WHERE is_active = 1
            ORDER BY sort_order ASC, id DESC
        ")->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}
