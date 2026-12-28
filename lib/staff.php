<?php
/**
 * Teaching and non-teaching staff directory helpers.
 */

function staff_types(): array
{
    return [
        'teaching'     => 'Teaching Staff',
        'non-teaching' => 'Non Teaching Staff',
    ];
}

function staff_type_from_slug(string $slug): ?string
{
    return match ($slug) {
        'teaching-staff'     => 'teaching',
        'non-teaching-staff' => 'non-teaching',
        default              => null,
    };
}

function staff_clean_phone(string $phone): string
{
    $phone = trim($phone);
    $phone = preg_replace('/[^\d+\-\s()]/', '', $phone) ?? '';
    return trim($phone);
}

function staff_phone_href(string $phone): string
{
    $digits = preg_replace('/[^\d+]/', '', $phone) ?? '';
    return $digits !== '' ? 'tel:' . $digits : '';
}

function staff_is_uploaded_photo(?string $webPath): bool
{
    $webPath = trim((string) $webPath);
    if ($webPath === '' || !str_starts_with($webPath, '/media/staff/')) {
        return false;
    }

    return (bool) preg_match('/^staff_\d{8}_\d{6}_[a-f0-9]{8}\.(jpg|jpeg|png|webp)$/i', basename($webPath));
}

function staff_photo_file(?string $webPath): ?string
{
    $webPath = trim((string) $webPath);
    if ($webPath === '' || !staff_is_uploaded_photo($webPath)) {
        return null;
    }
    $full = dirname(__DIR__) . $webPath;
    return is_file($full) ? $webPath : null;
}

function staff_load_public(?PDO $pdo, string $staffType): array
{
    if (!$pdo || !isset(staff_types()[$staffType])) {
        return [];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, staff_type, section_name, full_name, designation, qualification, phone, photo_path, sort_order
            FROM staff_members
            WHERE staff_type = ? AND is_active = 1
            ORDER BY sort_order ASC, id ASC
        ");
        $stmt->execute([$staffType]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function staff_group_by_section(array $members): array
{
    $groups = [];
    foreach ($members as $member) {
        $section = trim((string) ($member['section_name'] ?? ''));
        if ($section === '') {
            $section = 'Staff';
        }
        $groups[$section][] = $member;
    }
    return $groups;
}

function staff_initial(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= strtoupper(substr($part, 0, 1));
        if (strlen($letters) >= 2) {
            break;
        }
    }

    return $letters !== '' ? $letters : 'S';
}

function staff_intro_blocks(array $blocks): array
{
    $keep = [];
    foreach ($blocks as $block) {
        $type = (string) ($block['block_type'] ?? '');
        if (in_array($type, ['paragraph', 'subheading', 'image'], true)) {
            $keep[] = $block;
        }
    }
    return $keep;
}

function staff_phone_is_valid(string $phone): bool
{
    if ($phone === '') {
        return true;
    }
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    return strlen($digits) >= 6 && strlen($digits) <= 15;
}

function staff_role_key(string $value): string
{
    $value = strtolower(trim($value));
    $value = str_replace(['&', '/'], ' ', $value);
    $value = preg_replace('/[^a-z0-9\s]/', ' ', $value) ?? $value;
    $skip = ['teacher', 'teachers', 'section', 'department', 'education', 'staff', 'the'];
    $aliases = ['hs' => 'high school'];
    $parts = preg_split('/\s+/', $value) ?: [];
    $kept = [];

    foreach ($parts as $part) {
        if ($part === '' || in_array($part, $skip, true)) {
            continue;
        }
        if (strlen($part) > 3 && str_ends_with($part, 's')) {
            $part = substr($part, 0, -1);
        }
        $kept[] = $aliases[$part] ?? $part;
    }

    return implode(' ', $kept);
}

function staff_designation_is_implied(string $section, string $designation): bool
{
    $sectionKey = staff_role_key($section);
    $designationKey = staff_role_key($designation);

    return $sectionKey !== '' && $sectionKey === $designationKey;
}

function staff_directory_html(array $groups): string
{
    if ($groups === []) {
        return '';
    }

    $html = '<div class="staff-directory">';
    foreach ($groups as $section => $members) {
        $html .= '<section class="staff-section">';
        $html .= '<h3 class="staff-section-title">' . htmlspecialchars((string) $section, ENT_QUOTES, 'UTF-8') . '</h3>';
        $html .= '<div class="staff-grid">';
        foreach ($members as $member) {
            $name = trim((string) ($member['full_name'] ?? ''));
            $designation = trim((string) ($member['designation'] ?? ''));
            $qualification = trim((string) ($member['qualification'] ?? ''));
            $phone = trim((string) ($member['phone'] ?? ''));
            $photo = staff_photo_file($member['photo_path'] ?? null);
            $tel = staff_phone_href($phone);

            $html .= '<article class="staff-card">';
            $html .= '<div class="staff-card-photo">';
            if ($photo) {
                $html .= '<img src="' . htmlspecialchars($photo, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '">';
            } else {
                $html .= '<span>' . htmlspecialchars(staff_initial($name), ENT_QUOTES, 'UTF-8') . '</span>';
            }
            $html .= '</div>';
            $html .= '<div class="staff-card-body">';
            $html .= '<h4>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</h4>';
            if ($designation !== '' && !staff_designation_is_implied((string) $section, $designation)) {
                $html .= '<p class="staff-card-role">' . htmlspecialchars($designation, ENT_QUOTES, 'UTF-8') . '</p>';
            }
            if ($qualification !== '') {
                $html .= '<p class="staff-card-qual"><span>Qualification</span>' . htmlspecialchars($qualification, ENT_QUOTES, 'UTF-8') . '</p>';
            }
            if ($phone !== '') {
                $html .= '<p class="staff-card-phone"><span>Phone</span>';
                if ($tel !== '') {
                    $html .= '<a href="' . htmlspecialchars($tel, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</a>';
                } else {
                    $html .= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
                }
                $html .= '</p>';
            }
            $html .= '</div></article>';
        }
        $html .= '</div></section>';
    }
    $html .= '</div>';

    return $html;
}
