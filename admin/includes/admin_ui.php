<?php
/**
 * Shared admin helpers for image upload hints and list reordering.
 */

function admin_upload_hint(string $kind): string
{
    $hints = [
        'hero_image'     => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 1920 × 1080 px.',
        'hero_video'     => 'MP4 or WebM. File size up to 40 MB. Recommended 1920 × 1080 px.',
        'page_banner'    => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 1920 × 600 px.',
        'about_main'     => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 800 × 840 px.',
        'about_inset'    => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 800 × 600 px.',
        'gallery'        => 'JPG, PNG or WebP. File size up to 5 MB each. Recommended 1200 × 900 px.',
        'announcement'   => 'JPG, PNG or WebP. File size up to 8 MB each. Recommended 1080 × 1350 px.',
        'star'           => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 800 × 1000 px.',
        'leadership'     => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 600 × 800 px.',
        'achievement'    => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 800 × 800 px.',
        'staff'          => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 600 × 800 px.',
        'event_cover'    => 'JPG, PNG or WebP. File size up to 5 MB. Recommended 1200 × 800 px.',
        'event_gallery'  => 'JPG, PNG or WebP. File size up to 5 MB each. Recommended 1200 × 900 px.',
        'page_photo'     => 'JPG, PNG or WebP. File size up to 5 MB each. Recommended 1200 × 900 px.',
        'facility_photo' => 'JPG, PNG or WebP. File size up to 5 MB each. Recommended 1200 × 900 px.',
        'admission'      => 'JPG, PNG or WebP. File size up to 2 MB. Passport-size photo, about 600 × 800 px.',
    ];

    return $hints[$kind] ?? 'JPG, PNG or WebP. File size up to 5 MB.';
}

function admin_upload_hint_html(string $kind): string
{
    return '<p class="upload-size-hint">' . htmlspecialchars(admin_upload_hint($kind), ENT_QUOTES, 'UTF-8') . '</p>';
}

function admin_order_tables(): array
{
    return [
        'hero_banners'   => 'sort_order ASC, id DESC',
        'gallery_photos' => 'sort_order ASC, id DESC',
        'notices'        => 'sort_order ASC, id DESC',
        'announcements'  => 'sort_order ASC, id DESC',
        'star_of_month'  => 'sort_order ASC, id DESC',
        'events'         => 'sort_order ASC, id DESC',
        'achievements'   => 'sort_order ASC, id DESC',
        'leadership'     => 'sort_order ASC, id ASC',
        'event_images'   => 'sort_order ASC, id ASC',
        'staff_members'  => 'sort_order ASC, id ASC',
    ];
}

function admin_move_direction(string $action): string
{
    return $action === 'move_up' ? 'up' : ($action === 'move_down' ? 'down' : '');
}

function admin_swap_ids(array $ids, int $id, string $direction): array
{
    $ids = array_values(array_map('intval', $ids));
    $index = array_search($id, $ids, true);
    if ($index === false) {
        return $ids;
    }

    $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
    if ($swapWith < 0 || $swapWith >= count($ids)) {
        return $ids;
    }

    [$ids[$index], $ids[$swapWith]] = [$ids[$swapWith], $ids[$index]];
    return $ids;
}

function admin_next_sort_order(PDO $pdo, string $table, ?string $ownerColumn = null, $ownerValue = null): int
{
    if (!isset(admin_order_tables()[$table])) {
        return 1;
    }

    $sql = "SELECT COALESCE(MAX(sort_order), 0) + 1 FROM {$table}";
    $params = [];
    if ($ownerColumn !== null) {
        if (!preg_match('/^[a-z_]+$/', $ownerColumn)) {
            return 1;
        }
        $sql .= " WHERE {$ownerColumn} = ?";
        $params[] = $ownerValue;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return max(1, (int) $stmt->fetchColumn());
}

function admin_write_sort_orders(PDO $pdo, string $table, array $ids): void
{
    if (!isset(admin_order_tables()[$table])) {
        return;
    }

    $stmt = $pdo->prepare("UPDATE {$table} SET sort_order = ? WHERE id = ?");
    foreach (array_values($ids) as $index => $id) {
        $stmt->execute([$index + 1, (int) $id]);
    }
}

function admin_move_table_item(PDO $pdo, string $table, int $id, string $direction, ?string $ownerColumn = null, $ownerValue = null): bool
{
    $tables = admin_order_tables();
    if ($id < 1 || !isset($tables[$table]) || !in_array($direction, ['up', 'down'], true)) {
        return false;
    }

    $sql = "SELECT id FROM {$table}";
    $params = [];
    if ($ownerColumn !== null) {
        if (!preg_match('/^[a-z_]+$/', $ownerColumn)) {
            return false;
        }
        $sql .= " WHERE {$ownerColumn} = ?";
        $params[] = $ownerValue;
    }
    $sql .= ' ORDER BY ' . $tables[$table];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $moved = admin_swap_ids($ids, $id, $direction);
    if ($moved === $ids) {
        return false;
    }

    admin_write_sort_orders($pdo, $table, $moved);
    return true;
}

function admin_move_staff_item(PDO $pdo, int $id, string $direction): bool
{
    if ($id < 1 || !in_array($direction, ['up', 'down'], true)) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT staff_type, section_name FROM staff_members WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }

    $list = $pdo->prepare('SELECT id, section_name FROM staff_members WHERE staff_type = ? ORDER BY sort_order ASC, id ASC');
    $list->execute([(string) $row['staff_type']]);
    $members = $list->fetchAll();

    $groups = [];
    foreach ($members as $member) {
        $section = trim((string) ($member['section_name'] ?? ''));
        if ($section === '') {
            $section = 'Staff';
        }
        $groups[$section][] = (int) $member['id'];
    }

    $targetSection = trim((string) ($row['section_name'] ?? ''));
    if ($targetSection === '') {
        $targetSection = 'Staff';
    }
    if (!isset($groups[$targetSection])) {
        return false;
    }

    $before = $groups[$targetSection];
    $groups[$targetSection] = admin_swap_ids($before, $id, $direction);
    if ($groups[$targetSection] === $before) {
        return false;
    }

    $ids = [];
    foreach ($groups as $sectionIds) {
        foreach ($sectionIds as $memberId) {
            $ids[] = $memberId;
        }
    }

    admin_write_sort_orders($pdo, 'staff_members', $ids);
    return true;
}

function admin_handle_order_move(PDO $pdo, string $table, ?string $ownerColumn = null, $ownerValue = null): ?string
{
    $direction = admin_move_direction((string) ($_POST['action'] ?? ''));
    if ($direction === '') {
        return null;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $moved = $table === 'staff_members'
        ? admin_move_staff_item($pdo, $id, $direction)
        : admin_move_table_item($pdo, $table, $id, $direction, $ownerColumn, $ownerValue);

    return $moved ? 'Order updated.' : '';
}

function admin_order_controls(string $actionUrl, int $id, int $position, bool $canUp, bool $canDown, array $hidden = []): void
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    $url = htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8');
    ?>
    <div class="order-move">
        <form method="post" action="<?= $url ?>">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <input type="hidden" name="action" value="move_up">
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php foreach ($hidden as $name => $value): ?>
                <input type="hidden" name="<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>">
            <?php endforeach; ?>
            <button type="submit" class="pe-tool" aria-label="Move up" title="Move up" <?= $canUp ? '' : 'disabled' ?>>↑</button>
        </form>
        <span class="order-move-num"><?= $position ?></span>
        <form method="post" action="<?= $url ?>">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <input type="hidden" name="action" value="move_down">
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php foreach ($hidden as $name => $value): ?>
                <input type="hidden" name="<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>">
            <?php endforeach; ?>
            <button type="submit" class="pe-tool" aria-label="Move down" title="Move down" <?= $canDown ? '' : 'disabled' ?>>↓</button>
        </form>
    </div>
    <?php
}
