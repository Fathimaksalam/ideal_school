<?php
/**
 * Shared admin screens for the About, Academics and Facilities menus:
 * a drag-to-reorder list of pages, and a single-save page editor.
 *
 * Usage: page_admin_run($pdo, 'facility');
 */

require_once dirname(__DIR__, 2) . '/lib/content_blocks.php';
require_once dirname(__DIR__, 2) . '/lib/urls.php';
require_once __DIR__ . '/admin_ui.php';

/** Problems the admin can fix; the message is shown as is. */
class PageAdminException extends Exception
{
}

const PAGE_ADMIN_IMAGE_RULE = [
    'types' => [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ],
    'accept'  => 'image/jpeg,image/png,image/webp',
    'max_mb'  => 5,
    'formats' => 'JPG, PNG or WebP',
];

const PAGE_ADMIN_FILE_RULE = [
    'types' => [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ],
    'accept'  => '.pdf,.doc,.docx,image/jpeg,image/png,application/pdf',
    'max_mb'  => 10,
    'formats' => 'PDF, DOC, DOCX, JPG or PNG',
];

function page_admin_config(string $type): array
{
    $configs = [
        'facility' => [
            'table'       => 'facility_items',
            'url'         => '/admin/facilities',
            'nav'         => 'facilities',
            'heading'     => 'Facilities',
            'noun'        => 'facility',
            'placeholder' => 'e.g. Computer Lab',
            'has_type'    => false,
            'slug'        => 'facility_unique_slug',
            'public_url'  => 'facility_public_url',
            'icon'        => 'facility_icon_html',
            'has_banner'  => true,
            'banner_dir'  => '/media/facilities/banners/',
            'banner_prefix' => 'facility_banner_',
            'media'       => [
                'table' => 'facility_images', 'owner' => 'facility_item_id',
                'label' => 'caption', 'path' => 'image_path',
                'dir' => '/media/facilities/gallery/', 'prefix' => 'facility_', 'kind' => 'image',
            ],
        ],
        'academic' => [
            'table'       => 'academic_items',
            'url'         => '/admin/academics',
            'nav'         => 'academics',
            'heading'     => 'Academics',
            'noun'        => 'academic page',
            'placeholder' => 'e.g. Academic Calendar',
            'has_type'    => true,
            'slug'        => 'academic_unique_slug',
            'public_url'  => 'academic_public_url',
            'icon'        => 'academic_icon_html',
            'has_banner'  => true,
            'banner_dir'  => '/media/academics/banners/',
            'banner_prefix' => 'academic_banner_',
            'media'       => [
                'table' => 'academic_files', 'owner' => 'academic_item_id',
                'label' => 'label', 'path' => 'file_path',
                'dir' => '/media/academics/documents/', 'prefix' => 'doc_', 'kind' => 'file',
            ],
        ],
        'about' => [
            'table'       => 'about_items',
            'url'         => '/admin/about',
            'nav'         => 'about',
            'heading'     => 'About',
            'noun'        => 'about page',
            'placeholder' => 'e.g. School Timings',
            'has_type'    => true,
            'slug'        => 'about_unique_slug',
            'public_url'  => 'about_public_url',
            'icon'        => 'about_icon_html',
            'has_banner'  => true,
            'banner_dir'  => '/media/about/banners/',
            'banner_prefix' => 'about_banner_',
            'media'       => [
                'table' => 'about_files', 'owner' => 'about_item_id',
                'label' => 'label', 'path' => 'file_path',
                'dir' => '/media/about/documents/', 'prefix' => 'about_doc_', 'kind' => 'file',
            ],
        ],
    ];

    return $configs[$type] + ['type' => $type];
}

function page_admin_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function page_admin_json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function page_admin_find(PDO $pdo, array $cfg, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM {$cfg['table']} WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function page_admin_load_media(PDO $pdo, array $cfg, int $id): array
{
    $m = $cfg['media'];
    $stmt = $pdo->prepare("
        SELECT id, {$m['label']} AS label, {$m['path']} AS path
        FROM {$m['table']}
        WHERE {$m['owner']} = ?
        ORDER BY sort_order ASC, id ASC
    ");
    $stmt->execute([$id]);
    return $stmt->fetchAll();
}

/**
 * Some About pages get their text from another admin screen.
 * Returns [message, whether page sections are used on that page].
 */
function page_admin_content_note(array $cfg, ?array $item): array
{
    if ($cfg['type'] !== 'about' || !$item) {
        return ['', true];
    }

    $slug = (string) $item['slug'];
    if ($slug === 'teaching-staff' || $slug === 'non-teaching-staff') {
        $detail = $slug === 'teaching-staff'
            ? 'name, qualification and phone number'
            : 'name, designation and phone number';
        return ['Edit the introduction here. Staff details are listed below, with ' . $detail . ' for each person.', true];
    }
    if ($slug === 'inspiration') {
        return ['The text and photo on this page are built into the website, so there are no sections to edit here.', false];
    }

    require_once dirname(__DIR__, 2) . '/lib/leadership.php';
    if (leadership_role_from_slug($slug) !== null) {
        return ['The photo and message on this page are edited in <a href="/admin/leadership">Leadership Desk</a>.', false];
    }

    return ['', true];
}

/* ---------- Saving ---------- */

function page_admin_posted_list(string $field): array
{
    $list = json_decode((string) ($_POST[$field] ?? '[]'), true);
    if (!is_array($list)) {
        throw new PageAdminException('The page could not be read. Please press Save again.');
    }
    return array_values(array_filter($list, 'is_array'));
}

function page_admin_clean_text(mixed $value): string
{
    return trim(str_replace(["\r\n", "\r"], "\n", is_scalar($value) ? (string) $value : ''));
}

/** Stores one upload from field[key]; returns null when nothing was sent for that key. */
function page_admin_store_upload(string $field, string $key, array $rule, string $dir, string $prefix, array &$newFiles): ?string
{
    $files = $_FILES[$field] ?? null;
    if ($key === '' || !is_array($files['name'] ?? null) || !isset($files['name'][$key])) {
        return null;
    }

    $name  = basename((string) $files['name'][$key]);
    $error = (int) $files['error'][$key];
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int) $files['size'][$key] > $rule['max_mb'] * 1024 * 1024) {
        throw new PageAdminException("“{$name}” is too large. The limit is {$rule['max_mb']} MB.");
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new PageAdminException("“{$name}” could not be uploaded. Please try again.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($files['tmp_name'][$key]);
    if (!isset($rule['types'][$mime])) {
        throw new PageAdminException("“{$name}” is not a supported file. Please use {$rule['formats']}.");
    }

    $fullDir = dirname(__DIR__, 2) . $dir;
    if (!is_dir($fullDir)) {
        mkdir($fullDir, 0755, true);
    }

    $path = $dir . $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $rule['types'][$mime];
    if (!move_uploaded_file($files['tmp_name'][$key], dirname(__DIR__, 2) . $path)) {
        throw new PageAdminException("“{$name}” could not be saved on the server.");
    }

    $newFiles[] = $path;
    return $path;
}

/** Stores one upload from a plain file field; returns null when nothing was sent. */
function page_admin_store_single_upload(string $field, array $rule, string $dir, string $prefix, array &$newFiles): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $name  = basename((string) ($file['name'] ?? ''));
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int) ($file['size'] ?? 0) > $rule['max_mb'] * 1024 * 1024) {
        throw new PageAdminException("“{$name}” is too large. The limit is {$rule['max_mb']} MB.");
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new PageAdminException("“{$name}” could not be uploaded. Please try again.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($rule['types'][$mime])) {
        throw new PageAdminException("“{$name}” is not a supported file. Please use {$rule['formats']}.");
    }

    $fullDir = dirname(__DIR__, 2) . $dir;
    if (!is_dir($fullDir)) {
        mkdir($fullDir, 0755, true);
    }

    $path = $dir . $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $rule['types'][$mime];
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__, 2) . $path)) {
        throw new PageAdminException("“{$name}” could not be saved on the server.");
    }

    $newFiles[] = $path;
    return $path;
}

/** Returns table JSON, or null when every cell is empty. */
function page_admin_table_json(array $block): ?string
{
    $clean = static fn ($row): array => array_map('page_admin_clean_text', array_values(is_array($row) ? $row : []));
    $filled = static fn (array $row): bool => implode('', $row) !== '';

    $headers = $clean($block['headers'] ?? []);
    $rows = array_values(array_filter(array_map($clean, is_array($block['rows'] ?? null) ? $block['rows'] : []), $filled));
    if (!$filled($headers)) {
        $headers = [];
    }
    if (!$headers && !$rows) {
        return null;
    }

    return json_encode(['headers' => $headers, 'rows' => $rows], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

/** Checks posted sections and stores their photos. Empty sections are dropped. */
function page_admin_prepare_blocks(array $posted, array $existing, array &$newFiles): array
{
    $rows = [];
    foreach ($posted as $block) {
        $type = (string) ($block['type'] ?? '');
        if (!isset(content_block_types()[$type])) {
            continue;
        }

        $old  = $existing[(int) ($block['id'] ?? 0)] ?? null;
        $text = page_admin_clean_text($block['text'] ?? '');
        $json = null;
        $image = null;

        if ($type === 'table') {
            $text = '';
            $json = page_admin_table_json($block);
            if ($json === null) {
                continue;
            }
        } elseif ($type === 'image') {
            $image = page_admin_store_upload('block_files', (string) ($block['key'] ?? ''), PAGE_ADMIN_IMAGE_RULE, '/media/content/', 'block_', $newFiles)
                ?? ($old['image_path'] ?? null);
            if (!$image) {
                throw new PageAdminException('One photo section has no photo. Choose a photo or remove that section.');
            }
        } elseif ($text === '') {
            continue;
        }

        $rows[] = [
            'id' => $old ? (int) $old['id'] : null,
            'type' => $type,
            'text' => $text !== '' ? $text : null,
            'json' => $json,
            'image' => $image,
        ];
    }

    return $rows;
}

function page_admin_prepare_media(array $posted, array $existing, array $cfg, string $title, array &$newFiles): array
{
    $isImage = $cfg['media']['kind'] === 'image';
    $rule = $isImage ? PAGE_ADMIN_IMAGE_RULE : PAGE_ADMIN_FILE_RULE;
    $rows = [];

    foreach ($posted as $entry) {
        $old = $existing[(int) ($entry['id'] ?? 0)] ?? null;
        $path = page_admin_store_upload('media_files', (string) ($entry['key'] ?? ''), $rule, $cfg['media']['dir'], $cfg['media']['prefix'], $newFiles)
            ?? ($old['path'] ?? null);
        if (!$path) {
            continue;
        }

        $label = page_admin_clean_text($entry['label'] ?? '');
        if (mb_strlen($label) > 180) {
            throw new PageAdminException('Captions and file names can be up to 180 characters.');
        }
        $rows[] = [
            'id' => $old ? (int) $old['id'] : null,
            'label' => $label !== '' ? $label : ($isImage ? null : $title),
            'path' => $path,
        ];
    }

    return $rows;
}

function page_admin_save(PDO $pdo, array $cfg): int
{
    $id = (int) ($_POST['id'] ?? 0);
    $existing = $id > 0 ? page_admin_find($pdo, $cfg, $id) : null;
    if ($id > 0 && !$existing) {
        throw new PageAdminException('This page no longer exists. It may have been deleted.');
    }

    $title = page_admin_clean_text($_POST['title'] ?? '');
    if ($title === '') {
        throw new PageAdminException('Please enter a title.');
    }
    if (mb_strlen($title) > 150) {
        throw new PageAdminException('The title can be up to 150 characters.');
    }

    $fields = ['title' => $title, 'is_active' => empty($_POST['is_active']) ? 0 : 1];

    if ($cfg['has_type']) {
        $itemType = (string) ($_POST['item_type'] ?? 'page');
        $fields['item_type'] = in_array($itemType, ['page', 'document', 'link'], true) ? $itemType : 'page';
        $fields['link_url'] = null;
        if ($fields['item_type'] === 'link') {
            $fields['link_url'] = ideal_clean_url($_POST['link_url'] ?? '');
            if ($fields['link_url'] === '') {
                throw new PageAdminException('Please enter the address the button should open.');
            }
        }
    }
    if ($cfg['type'] === 'about') {
        $fields['menu_group'] = ($_POST['menu_group'] ?? '') === ABOUT_GROUP_IEMS_FAMILY ? ABOUT_GROUP_IEMS_FAMILY : ABOUT_GROUP_MAIN;
    }

    $oldBlocks = $id ? array_column(content_blocks_load($pdo, $cfg['type'], $id), null, 'id') : [];
    $oldMedia  = $id ? array_column(page_admin_load_media($pdo, $cfg, $id), null, 'id') : [];
    $newFiles  = [];

    try {
        // Sections are only posted for pages that use them.
        $blocks = isset($_POST['blocks'])
            ? page_admin_prepare_blocks(page_admin_posted_list('blocks'), $oldBlocks, $newFiles)
            : null;
        if ($blocks !== null && $cfg['type'] === 'about' && in_array((string) ($existing['slug'] ?? ''), ['teaching-staff', 'non-teaching-staff'], true)) {
            foreach ($oldBlocks as $oldId => $oldBlock) {
                if (in_array((string) ($oldBlock['block_type'] ?? ''), ['paragraph', 'subheading', 'image'], true)) {
                    continue;
                }
                $blocks[] = [
                    'id' => (int) $oldId,
                    'type' => (string) $oldBlock['block_type'],
                    'text' => $oldBlock['content_text'],
                    'json' => $oldBlock['content_json'],
                    'image' => $oldBlock['image_path'],
                ];
            }
        }
        $media = page_admin_prepare_media(page_admin_posted_list('media'), $oldMedia, $cfg, $title, $newFiles);

        $oldBanner = $existing['banner_path'] ?? null;
        $bannerPath = $oldBanner;
        if (!empty($cfg['has_banner'])) {
            if (!empty($_POST['remove_banner'])) {
                $bannerPath = null;
            }
            $uploadedBanner = page_admin_store_single_upload(
                'banner_file',
                PAGE_ADMIN_IMAGE_RULE,
                $cfg['banner_dir'],
                $cfg['banner_prefix'],
                $newFiles
            );
            if ($uploadedBanner) {
                $bannerPath = $uploadedBanner;
            }
            $fields['banner_path'] = $bannerPath;
        }

        if ($cfg['type'] === 'facility') {
            require_once dirname(__DIR__, 2) . '/lib/facilities.php';
            $showOnHome = empty($_POST['show_on_home']) ? 0 : 1;
            if ($showOnHome && $fields['is_active']) {
                $hasPhoto = facility_existing_media_path(is_string($bannerPath) ? $bannerPath : '') !== '';
                if (!$hasPhoto) {
                    foreach ($media as $row) {
                        if (facility_existing_media_path($row['path'] ?? '') !== '') {
                            $hasPhoto = true;
                            break;
                        }
                    }
                }
                if (!$hasPhoto) {
                    throw new PageAdminException('Add a banner or gallery photo before showing this facility on the homepage.');
                }
                if (facility_home_card_count($pdo, $id) >= FACILITY_HOME_LIMIT) {
                    throw new PageAdminException('Up to 8 facilities can appear on the homepage. Turn one off first.');
                }
            }
            $fields['show_on_home'] = $showOnHome;
        }

        // Old plain text is loaded into the editor as paragraphs, so the sections now replace it.
        if ($blocks !== null && (!$oldBlocks || !$blocks)) {
            $fields['body_content'] = null;
        }

        $pdo->beginTransaction();

        if ($existing) {
            // The web address (slug) stays the same on rename, so links and icons keep working.
            $set = implode(', ', array_map(static fn ($c) => "{$c} = ?", array_keys($fields)));
            $pdo->prepare("UPDATE {$cfg['table']} SET {$set} WHERE id = ?")->execute([...array_values($fields), $id]);
        } else {
            $fields['slug'] = $cfg['slug']($pdo, $title);
            $fields['sort_order'] = (int) $pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {$cfg['table']}")->fetchColumn();
            $marks = implode(', ', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO {$cfg['table']} (" . implode(', ', array_keys($fields)) . ") VALUES ({$marks})")
                ->execute(array_values($fields));
            $id = (int) $pdo->lastInsertId();
        }

        if ($blocks !== null) {
            $insert = $pdo->prepare('INSERT INTO content_blocks (block_type, content_text, content_json, image_path, sort_order, owner_type, owner_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $update = $pdo->prepare('UPDATE content_blocks SET block_type = ?, content_text = ?, content_json = ?, image_path = ?, sort_order = ? WHERE id = ?');
            foreach ($blocks as $i => $row) {
                $values = [$row['type'], $row['text'], $row['json'], $row['image'], $i + 1];
                $row['id'] ? $update->execute([...$values, $row['id']]) : $insert->execute([...$values, $cfg['type'], $id]);
            }
            $delete = $pdo->prepare('DELETE FROM content_blocks WHERE id = ?');
            foreach (array_diff(array_keys($oldBlocks), array_column($blocks, 'id')) as $goneId) {
                $delete->execute([$goneId]);
            }
        }

        $m = $cfg['media'];
        $insert = $pdo->prepare("INSERT INTO {$m['table']} ({$m['label']}, {$m['path']}, sort_order, {$m['owner']}) VALUES (?, ?, ?, ?)");
        $update = $pdo->prepare("UPDATE {$m['table']} SET {$m['label']} = ?, {$m['path']} = ?, sort_order = ? WHERE id = ?");
        foreach ($media as $i => $row) {
            $values = [$row['label'], $row['path'], $i + 1];
            $row['id'] ? $update->execute([...$values, $row['id']]) : $insert->execute([...$values, $id]);
        }
        $delete = $pdo->prepare("DELETE FROM {$m['table']} WHERE id = ?");
        foreach (array_diff(array_keys($oldMedia), array_column($media, 'id')) as $goneId) {
            $delete->execute([$goneId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        array_map('content_block_delete_media', $newFiles);
        throw $e;
    }

    // Only remove replaced or deleted files once the save has gone through.
    $before = array_column($oldMedia, 'path');
    $after  = array_column($media, 'path');
    if ($blocks !== null) {
        $before = array_merge($before, array_column($oldBlocks, 'image_path'));
        $after  = array_merge($after, array_column($blocks, 'image'));
    }
    if (!empty($cfg['has_banner'])) {
        $before[] = $oldBanner ?? null;
        $after[] = $bannerPath ?? null;
    }
    array_map('content_block_delete_media', array_diff(array_filter($before), array_filter($after)));

    return $id;
}

function page_admin_delete(PDO $pdo, array $cfg, int $id): void
{
    $item = page_admin_find($pdo, $cfg, $id);
    if (!$item) {
        return;
    }

    foreach (page_admin_load_media($pdo, $cfg, $id) as $media) {
        content_block_delete_media($media['path']);
    }
    content_block_delete_media($item['banner_path'] ?? null);
    content_block_delete_media($item['document_path'] ?? null);
    content_blocks_delete_owner($pdo, $cfg['type'], $id);
    $pdo->prepare("DELETE FROM {$cfg['media']['table']} WHERE {$cfg['media']['owner']} = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM {$cfg['table']} WHERE id = ?")->execute([$id]);
}

function page_admin_handle_post(PDO $pdo, array $cfg): void
{
    // PHP drops the whole form when it is over post_max_size.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        page_admin_json(['ok' => false, 'error' => 'The files are too large to send together. Add fewer files, save, then add the rest.'], 413);
    }

    $fromScript = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    if (!verify_csrf()) {
        if ($fromScript) {
            // A new login changes the token; the editor retries once with this one.
            page_admin_json(['ok' => false, 'csrf' => csrf_token(), 'error' => 'Your session changed. Please press Save again.'], 419);
        }
        header('Location: ' . $cfg['url'] . '?msg=expired');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'save_page') {
        try {
            $savedId = page_admin_save($pdo, $cfg);
            page_admin_json(['ok' => true, 'redirect' => $cfg['url'] . '?edit=' . $savedId . '&saved=1']);
        } catch (PageAdminException $e) {
            page_admin_json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            error_log('Page save failed: ' . $e->getMessage());
            page_admin_json(['ok' => false, 'error' => 'The page could not be saved because of a server problem. Your changes are still here; please try again.'], 500);
        }
    }

    if ($action === 'reorder') {
        $ids = json_decode((string) ($_POST['ids'] ?? ''), true);
        if (!is_array($ids)) {
            page_admin_json(['ok' => false, 'error' => 'The new order could not be read.'], 422);
        }
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE {$cfg['table']} SET sort_order = ? WHERE id = ?");
            foreach (array_values($ids) as $i => $itemId) {
                $stmt->execute([$i + 1, (int) $itemId]);
            }
            $pdo->commit();
            page_admin_json(['ok' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Page reorder failed: ' . $e->getMessage());
            page_admin_json(['ok' => false, 'error' => 'The new order could not be saved.'], 500);
        }
    }

    $msg = '';
    if ($action === 'toggle_home' && $cfg['type'] === 'facility') {
        require_once dirname(__DIR__, 2) . '/lib/facilities.php';
        $item = page_admin_find($pdo, $cfg, $id);
        if (!$item) {
            header('Location: ' . $cfg['url'] . '?msg=missing');
            exit;
        }
        if (empty($item['show_on_home'])) {
            if (!facility_item_has_photo($pdo, $item)) {
                header('Location: ' . $cfg['url'] . '?msg=homephoto');
                exit;
            }
            if (!empty($item['is_active']) && facility_home_card_count($pdo, $id) >= FACILITY_HOME_LIMIT) {
                header('Location: ' . $cfg['url'] . '?msg=homelimit');
                exit;
            }
        }
        $pdo->prepare('UPDATE facility_items SET show_on_home = 1 - show_on_home WHERE id = ?')->execute([$id]);
        $msg = 'homepage';
    } elseif ($action === 'toggle') {
        if ($cfg['type'] === 'facility') {
            require_once dirname(__DIR__, 2) . '/lib/facilities.php';
            $item = page_admin_find($pdo, $cfg, $id);
            if ($item && empty($item['is_active']) && !empty($item['show_on_home']) && facility_home_card_count($pdo, $id) >= FACILITY_HOME_LIMIT) {
                $pdo->prepare('UPDATE facility_items SET is_active = 1, show_on_home = 0 WHERE id = ?')->execute([$id]);
                $msg = 'homeoff';
            } else {
                $pdo->prepare("UPDATE {$cfg['table']} SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
                $msg = 'visibility';
            }
        } else {
            $pdo->prepare("UPDATE {$cfg['table']} SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
            $msg = 'visibility';
        }
    } elseif ($action === 'delete') {
        page_admin_delete($pdo, $cfg, $id);
        $msg = 'deleted';
    }
    header('Location: ' . $cfg['url'] . ($msg !== '' ? '?msg=' . $msg : ''));
    exit;
}

/* ---------- Screens ---------- */

function page_admin_run(PDO $pdo, string $type): void
{
    $cfg = page_admin_config($type);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        page_admin_handle_post($pdo, $cfg);
    }

    $item = null;
    if (isset($_GET['edit'])) {
        $item = page_admin_find($pdo, $cfg, (int) $_GET['edit']);
        if (!$item) {
            header('Location: ' . $cfg['url'] . '?msg=missing');
            exit;
        }
    }

    $adminPage  = $cfg['nav'];
    $adminTitle = $item ? 'Edit ' . $item['title'] : $cfg['heading'];
    require __DIR__ . '/header.php';

    if ($item || isset($_GET['new'])) {
        page_admin_render_editor($pdo, $cfg, $item);
        if ($cfg['type'] === 'about' && $item && in_array((string) ($item['slug'] ?? ''), ['teaching-staff', 'non-teaching-staff'], true)) {
            require_once __DIR__ . '/staff_panel.php';
            staff_admin_render_panel($pdo, (string) $item['slug'] === 'teaching-staff' ? 'teaching' : 'non-teaching', '/admin/about?edit=' . (int) $item['id']);
        }
    } else {
        page_admin_render_list($pdo, $cfg);
    }

    $script = '/admin/assets/page-editor.js';
    echo '<script src="' . $script . '?v=' . filemtime(dirname(__DIR__, 2) . $script) . '"></script>';
    require __DIR__ . '/footer.php';
}

function page_admin_render_list(PDO $pdo, array $cfg): void
{
    $items = $pdo->query("SELECT * FROM {$cfg['table']} ORDER BY sort_order ASC, id ASC")->fetchAll();

    $groups = ['' => $items];
    if ($cfg['type'] === 'about') {
        $groups = ['About menu' => [], 'IEMS Family menu' => []];
        foreach ($items as $item) {
            $groups[$item['menu_group'] === ABOUT_GROUP_IEMS_FAMILY ? 'IEMS Family menu' : 'About menu'][] = $item;
        }
    }

    $messages = [
        'deleted'    => ['success', 'Deleted.'],
        'visibility' => ['success', 'Visibility updated.'],
        'homepage'   => ['success', 'Homepage display updated.'],
        'homelimit'  => ['error', 'Up to 8 facilities can appear on the homepage. Turn one off first.'],
        'homephoto'  => ['error', 'Add a banner or gallery photo before showing this facility on the homepage.'],
        'homeoff'    => ['success', 'The facility is visible again. Homepage display was turned off because 8 facilities are already selected.'],
        'missing'    => ['error', 'That page no longer exists.'],
        'expired'    => ['error', 'Your session expired, so nothing was changed. Please try again.'],
    ];
    $message = $messages[(string) ($_GET['msg'] ?? '')] ?? null;
    $homeCount = 0;
    if ($cfg['type'] === 'facility') {
        require_once dirname(__DIR__, 2) . '/lib/facilities.php';
        $homeCount = facility_home_card_count($pdo);
    }
    ?>
    <div class="page-head">
        <div>
            <h1><?= page_admin_e($cfg['heading']) ?></h1>
            <p class="page-lead">Drag a row, or use its arrows, to change the menu order. The order saves by itself.<?= !empty($cfg['has_banner']) ? ' Open a page to add its banner image.' : '' ?><?php if ($cfg['type'] === 'facility'): ?> Homepage tiles use the banner, or the first gallery photo. <?= (int) $homeCount ?> of 8 are selected.<?php endif; ?></p>
        </div>
        <a href="<?= $cfg['url'] ?>?new=1" class="btn btn-primary">+ Add <?= page_admin_e($cfg['noun']) ?></a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $message[0] ?>"><?= page_admin_e($message[1]) ?></div>
    <?php endif; ?>

    <?php foreach ($groups as $groupTitle => $groupItems): ?>
        <div class="card">
            <?php if ($groupTitle !== ''): ?>
                <h2><?= page_admin_e($groupTitle) ?></h2>
            <?php endif; ?>
            <?php if (!$groupItems): ?>
                <p class="pe-hint">Nothing here yet.</p>
            <?php endif; ?>
            <div class="pe-list" data-page-list data-url="<?= $cfg['url'] ?>" data-csrf="<?= page_admin_e(csrf_token()) ?>">
                <?php foreach ($groupItems as $item): ?>
                    <?php $title = page_admin_e($item['title']); ?>
                    <div class="pe-row<?= $item['is_active'] ? '' : ' is-hidden' ?>" data-sort-item data-id="<?= (int) $item['id'] ?>">
                        <span class="pe-handle" data-sort-handle title="Drag to move" aria-hidden="true">⋮⋮</span>
                        <?= $cfg['icon']($item['slug']) ?>
                        <a class="pe-row-title" href="<?= $cfg['url'] ?>?edit=<?= (int) $item['id'] ?>"><?= $title ?></a>
                        <?php if (!$item['is_active']): ?>
                            <span class="badge badge-inactive">Hidden</span>
                        <?php endif; ?>
                        <?php if ($cfg['type'] === 'facility' && !empty($item['show_on_home'])): ?>
                            <span class="badge badge-active">Homepage</span>
                        <?php endif; ?>
                        <div class="pe-row-tools">
                            <button type="button" class="pe-tool" data-move="up" aria-label="Move <?= $title ?> up">↑</button>
                            <button type="button" class="pe-tool" data-move="down" aria-label="Move <?= $title ?> down">↓</button>
                            <a href="<?= $cfg['url'] ?>?edit=<?= (int) $item['id'] ?>" class="btn btn-gold btn-sm">Edit</a>
                            <?php if ($cfg['type'] === 'facility'): ?>
                                <form method="post" action="<?= $cfg['url'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= page_admin_e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_home">
                                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"><?= !empty($item['show_on_home']) ? 'Hide from home' : 'Show on home' ?></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= $cfg['url'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= page_admin_e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm"><?= $item['is_active'] ? 'Hide' : 'Show' ?></button>
                            </form>
                            <form method="post" action="<?= $cfg['url'] ?>" onsubmit="return confirm('Delete this page with all its text and files? This cannot be undone.');">
                                <input type="hidden" name="csrf_token" value="<?= page_admin_e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm pe-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="pe-status" data-list-status role="status"></p>
        </div>
    <?php endforeach; ?>
    <?php
}

/** Sections for the editor; pages that only have old plain text get it as paragraphs. */
function page_admin_editor_blocks(PDO $pdo, array $cfg, ?array $item): array
{
    if (!$item) {
        return [['type' => 'paragraph', 'text' => '']];
    }

    $blocks = [];
    $staffIntroOnly = $cfg['type'] === 'about' && in_array((string) ($item['slug'] ?? ''), ['teaching-staff', 'non-teaching-staff'], true);
    foreach (content_blocks_load($pdo, $cfg['type'], (int) $item['id']) as $row) {
        if ($staffIntroOnly && !in_array((string) $row['block_type'], ['paragraph', 'subheading', 'image'], true)) {
            continue;
        }
        $table = json_decode((string) $row['content_json'], true);
        $blocks[] = [
            'id'      => (int) $row['id'],
            'type'    => $row['block_type'],
            'text'    => (string) $row['content_text'],
            'image'   => $row['image_path'],
            'headers' => $table['headers'] ?? [],
            'rows'    => $table['rows'] ?? [],
        ];
    }

    if (!$blocks) {
        foreach (preg_split('/\n\s*\n/', page_admin_clean_text($item['body_content'] ?? '')) ?: [] as $paragraph) {
            if (trim($paragraph) !== '') {
                $blocks[] = ['type' => 'paragraph', 'text' => trim($paragraph)];
            }
        }
    }

    return $blocks;
}

function page_admin_render_editor(PDO $pdo, array $cfg, ?array $item): void
{
    [$note, $usesBlocks] = page_admin_content_note($cfg, $item);
    $isImage  = $cfg['media']['kind'] === 'image';
    $rule     = $isImage ? PAGE_ADMIN_IMAGE_RULE : PAGE_ADMIN_FILE_RULE;
    $isActive = !$item || $item['is_active'];
    $type     = $item['item_type'] ?? 'page';

    $data = [
        'blocks'    => $usesBlocks ? page_admin_editor_blocks($pdo, $cfg, $item) : null,
        'media'     => $item ? page_admin_load_media($pdo, $cfg, (int) $item['id']) : [],
        'mediaKind' => $cfg['media']['kind'],
        'imageRule' => ['accept' => PAGE_ADMIN_IMAGE_RULE['accept'], 'maxMb' => PAGE_ADMIN_IMAGE_RULE['max_mb'], 'hint' => admin_upload_hint('page_photo')],
        'mediaRule' => ['accept' => $rule['accept'], 'maxMb' => $rule['max_mb']],
        'maxFiles'  => (int) ini_get('max_file_uploads') ?: 20,
        'maxPost'   => ini_parse_quantity_compat((string) ini_get('post_max_size')),
        'hasBanner' => !empty($cfg['has_banner']),
        'banner'    => $item['banner_path'] ?? '',
        'staffIntro' => $cfg['type'] === 'about' && in_array((string) ($item['slug'] ?? ''), ['teaching-staff', 'non-teaching-staff'], true),
    ];
    ?>
    <a class="pe-back" href="<?= $cfg['url'] ?>">← All <?= page_admin_e($cfg['heading']) ?></a>
    <div class="page-head">
        <h1><?= $item ? page_admin_e($item['title']) : 'Add ' . page_admin_e($cfg['noun']) ?></h1>
    </div>

    <form id="page-editor" class="pe-form" method="post" action="<?= $cfg['url'] ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= page_admin_e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_page">
        <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">

        <div class="card">
            <div class="field">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" maxlength="150" value="<?= page_admin_e($item['title'] ?? '') ?>" placeholder="<?= page_admin_e($cfg['placeholder']) ?>" <?= $item ? '' : 'autofocus' ?>>
            </div>

            <?php if ($cfg['has_type']): ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="item_type">Kind of page</label>
                        <select id="item_type" name="item_type">
                            <?php foreach (['page' => 'Text and photos', 'document' => 'Mainly downloads (PDF)', 'link' => 'Button to another page'] as $value => $label): ?>
                                <option value="<?= $value ?>" <?= $type === $value ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($cfg['type'] === 'about'): ?>
                        <div class="field">
                            <label for="menu_group">Show in</label>
                            <select id="menu_group" name="menu_group">
                                <?php foreach ([ABOUT_GROUP_MAIN => 'About menu', ABOUT_GROUP_IEMS_FAMILY => 'IEMS Family menu'] as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($item['menu_group'] ?? ABOUT_GROUP_MAIN) === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="field" id="link-field" <?= $type === 'link' ? '' : 'hidden' ?>>
                        <label for="link_url">Button opens</label>
                        <input type="text" id="link_url" name="link_url" maxlength="500" value="<?= page_admin_e($item['link_url'] ?? '') ?>" placeholder="e.g. /website/admissions">
                    </div>
                </div>
            <?php endif; ?>

            <label class="pe-check">
                <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                Show on the website
            </label>
            <?php if ($cfg['type'] === 'facility'): ?>
                <?php
                require_once dirname(__DIR__, 2) . '/lib/facilities.php';
                $showOnHome = !empty($item['show_on_home']);
                $homeFull = !$showOnHome && facility_home_card_count($pdo, (int) ($item['id'] ?? 0)) >= FACILITY_HOME_LIMIT;
                ?>
                <label class="pe-check" style="margin-top: 0.7rem;">
                    <input type="checkbox" name="show_on_home" value="1" <?= $showOnHome ? 'checked' : '' ?> <?= $homeFull ? 'disabled' : '' ?>>
                    Show on homepage as a tile
                </label>
                <p class="pe-hint"><?= $homeFull ? '8 facilities are already selected for the homepage. Turn one off to choose this one.' : 'Uses the banner, or the first gallery photo. Up to 8 facilities can appear on the homepage.' ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($cfg['has_banner'])): ?>
            <?php $bannerPath = trim((string) ($item['banner_path'] ?? '')); ?>
            <div class="card">
                <h2>Banner image</h2>
                <p class="pe-hint">Shown at the top of this page. A wide photo works best. <?= page_admin_e(admin_upload_hint('page_banner')) ?></p>
                <div class="pe-banner-box">
                    <img id="pe-banner-preview" class="pe-banner-preview" src="<?= $bannerPath !== '' ? page_admin_e($bannerPath) : '' ?>" alt="" <?= $bannerPath === '' ? 'hidden' : '' ?>>
                    <div class="pe-banner-actions">
                        <label class="btn btn-outline pe-file-btn">
                            <span id="pe-banner-label"><?= $bannerPath !== '' ? 'Change banner' : 'Choose banner' ?></span>
                            <input type="file" id="pe-banner-input" name="banner_file" accept="<?= page_admin_e(PAGE_ADMIN_IMAGE_RULE['accept']) ?>">
                        </label>
                        <label class="pe-check" id="pe-banner-remove-wrap" <?= $bannerPath === '' ? 'hidden' : '' ?>>
                            <input type="checkbox" id="pe-banner-remove" name="remove_banner" value="1">
                            Remove current banner
                        </label>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($note !== ''): ?>
            <div class="card pe-note"><?= $note ?></div>
        <?php endif; ?>

        <?php if ($usesBlocks): ?>
            <?php $staffIntroOnly = $cfg['type'] === 'about' && in_array((string) ($item['slug'] ?? ''), ['teaching-staff', 'non-teaching-staff'], true); ?>
            <div class="card">
                <h2><?= $staffIntroOnly ? 'Introduction' : 'Page content' ?></h2>
                <p class="pe-hint"><?= $staffIntroOnly ? 'This text appears above the staff list.' : 'This is the page from top to bottom. Use “+ Add here” to put something between two sections.' ?></p>
                <div id="pe-blocks" class="pe-blocks"></div>
                <div class="pe-add-end">
                    <span>Add to the end:</span>
                    <?php foreach (content_block_types() as $value => $label): ?>
                        <?php if ($staffIntroOnly && !in_array($value, ['paragraph', 'subheading', 'image'], true)) continue; ?>
                        <button type="button" class="btn btn-outline btn-sm" data-add-block="<?= $value ?>"><?= $value === 'image' ? 'Photo' : page_admin_e($label) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2><?= $isImage ? 'Photo gallery' : 'Downloads' ?></h2>
            <p class="pe-hint"><?= $isImage ? 'Shown below the page content. ' . page_admin_e(admin_upload_hint($cfg['type'] === 'facility' ? 'facility_photo' : 'page_photo')) : 'Shown as download buttons below the page content. ' . page_admin_e($rule['formats']) . ', up to ' . $rule['max_mb'] . ' MB each.' ?></p>
            <div id="pe-media" class="pe-media"></div>
            <label class="btn btn-outline pe-file-btn">
                + Add <?= $isImage ? 'photos' : 'files' ?>
                <input type="file" id="pe-media-input" multiple accept="<?= page_admin_e($rule['accept']) ?>">
            </label>
        </div>

        <div class="pe-savebar">
            <button type="submit" class="btn btn-primary" id="pe-save">Save page</button>
            <?php if ($item && $isActive): ?>
                <a href="<?= page_admin_e($cfg['public_url']($item)) ?>" target="_blank" rel="noopener" class="btn btn-outline">View page</a>
            <?php endif; ?>
            <span class="pe-status" id="pe-status" role="status"><?php
                if (isset($_GET['saved'])) {
                    echo $isActive ? 'Saved.' : 'Saved. This page is hidden from the website.';
                }
            ?></span>
            <button type="button" class="pe-undo" id="pe-undo" hidden>Undo</button>
        </div>
    </form>

    <script type="application/json" id="pe-data"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <?php
}

/** "64M" → bytes (ini_parse_quantity needs PHP 8.2; XAMPP ships 8.1). */
function ini_parse_quantity_compat(string $value): int
{
    $units = ['k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3];
    return (int) $value * ($units[strtolower(substr(trim($value), -1))] ?? 1);
}
