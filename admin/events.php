<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/events/';

function save_event_image(string $tmpPath, int $size, string $uploadDir, string &$error): ?string
{
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }

    if ($size > 5 * 1024 * 1024) {
        $error = 'Each image must be 5 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'event_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        $error = 'Could not save the uploaded image.';
        return null;
    }

    return '/media/events/' . $filename;
}

function save_gallery_uploads(PDO $pdo, int $eventId, array $files, string $uploadDir, string &$error): void
{
    if (empty($files['name']) || !is_array($files['name'])) {
        return;
    }
    $count = count($files['name']);
    $stmt  = $pdo->prepare("INSERT INTO event_images (event_id, image_path, sort_order) VALUES (?, ?, ?)");

    for ($i = 0; $i < $count; $i++) {
        if (empty($files['name'][$i]) || $files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        $webPath = save_event_image($files['tmp_name'][$i], (int) $files['size'][$i], $uploadDir, $error);
        if ($webPath !== null) {
            $stmt->execute([$eventId, $webPath, admin_next_sort_order($pdo, 'event_images', 'event_id', $eventId)]);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $title       = trim((string) ($_POST['title'] ?? ''));
            $eventDate   = trim((string) ($_POST['event_date'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $showOnHome  = isset($_POST['show_on_home']) ? 1 : 0;

            if ($title === '' || $eventDate === '' || $description === '') {
                $error = 'Title, date, and description are required.';
            } else {
                $imagePath = null;
                if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $imagePath = save_event_image($_FILES['image']['tmp_name'], (int) $_FILES['image']['size'], $uploadDir, $error);
                }

                if ($error === '') {
                    $stmt = $pdo->prepare("INSERT INTO events (title, event_date, description, image_path, sort_order, is_active, show_on_home) VALUES (?, ?, ?, ?, ?, 1, ?)");
                    $stmt->execute([$title, $eventDate, $description, $imagePath, admin_next_sort_order($pdo, 'events'), $showOnHome]);
                    $newId = (int) $pdo->lastInsertId();

                    if (!empty($_FILES['gallery_images'])) {
                        save_gallery_uploads($pdo, $newId, $_FILES['gallery_images'], $uploadDir, $error);
                    }

                    $success = 'Event added successfully.';
                }
            }
        } elseif ($action === 'update') {
            $id          = (int) ($_POST['id'] ?? 0);
            $title       = trim((string) ($_POST['title'] ?? ''));
            $eventDate   = trim((string) ($_POST['event_date'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $showOnHome  = isset($_POST['show_on_home']) ? 1 : 0;

            $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Event not found.';
            } elseif ($title === '' || $eventDate === '' || $description === '') {
                $error = 'Title, date, and description are required.';
            } else {
                $newPath = $existing['image_path'];
                if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploaded = save_event_image($_FILES['image']['tmp_name'], (int) $_FILES['image']['size'], $uploadDir, $error);
                    if ($uploaded !== null) {
                        if (!empty($existing['image_path'])) {
                            $oldFile = dirname(__DIR__) . $existing['image_path'];
                            if (is_file($oldFile)) {
                                @unlink($oldFile);
                            }
                        }
                        $newPath = $uploaded;
                    }
                }

                if ($error === '') {
                    $upd = $pdo->prepare("UPDATE events SET title = ?, event_date = ?, description = ?, image_path = ?, show_on_home = ? WHERE id = ?");
                    $upd->execute([$title, $eventDate, $description, $newPath, $showOnHome, $id]);

                    if (!empty($_FILES['gallery_images'])) {
                        save_gallery_uploads($pdo, $id, $_FILES['gallery_images'], $uploadDir, $error);
                    }

                    $success = 'Event updated successfully.';
                }
            }
        } elseif ($action === 'remove_image') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['image_path'])) {
                $fullPath = dirname(__DIR__) . $row['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $pdo->prepare('UPDATE events SET image_path = NULL WHERE id = ?')->execute([$id]);
                header('Location: /admin/events?edit=' . $id . '&saved=1#event-form');
                exit;
            }
            $error = 'No cover image to remove.';
        } elseif ($action === 'move_up' || $action === 'move_down') {
            if (!empty($_POST['img_id'])) {
                $eventId = (int) ($_POST['event_id'] ?? 0);
                $moved = admin_move_table_item($pdo, 'event_images', (int) $_POST['img_id'], admin_move_direction((string) $action), 'event_id', $eventId);
                if ($moved) {
                    header('Location: /admin/events?edit=' . $eventId . '&saved=1#event-gallery');
                    exit;
                }
                $error = 'That gallery photo could not be moved.';
            } else {
                $success = admin_handle_order_move($pdo, 'events') ?? '';
            }
        } elseif ($action === 'delete_gallery_image') {
            $imgId   = (int) ($_POST['img_id'] ?? 0);
            $eventId = (int) ($_POST['event_id'] ?? 0);
            $stmt    = $pdo->prepare("SELECT image_path FROM event_images WHERE id = ?");
            $stmt->execute([$imgId]);
            $imgRow  = $stmt->fetch();

            if ($imgRow) {
                $fullPath = dirname(__DIR__) . $imgRow['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $pdo->prepare("DELETE FROM event_images WHERE id = ?")->execute([$imgId]);
                header('Location: /admin/events?edit=' . $eventId . '&saved=1#event-gallery');
                exit;
            }
        } elseif ($action === 'toggle_home') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE events SET show_on_home = IF(show_on_home = 1, 0, 1) WHERE id = ?")->execute([$id]);
            $success = 'Homepage display setting updated.';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE events SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?")->execute([$id]);
            $success = 'Event status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT image_path FROM events WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                if (!empty($row['image_path'])) {
                    $fullPath = dirname(__DIR__) . $row['image_path'];
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                }
                $gStmt = $pdo->prepare("SELECT image_path FROM event_images WHERE event_id = ?");
                $gStmt->execute([$id]);
                foreach ($gStmt->fetchAll() as $gImg) {
                    $gPath = dirname(__DIR__) . $gImg['image_path'];
                    if (is_file($gPath)) {
                        @unlink($gPath);
                    }
                }
                $pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$id]);
                $success = 'Event deleted.';
            }
        }
    }
}

$editing       = null;
$editingImages = [];
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;

    if ($editing) {
        $gStmt = $pdo->prepare("SELECT * FROM event_images WHERE event_id = ? ORDER BY sort_order ASC, id ASC");
        $gStmt->execute([(int) $editing['id']]);
        $editingImages = $gStmt->fetchAll();
    }
}

$events = $pdo->query("
    SELECT e.*, (SELECT COUNT(*) FROM event_images ei WHERE ei.event_id = e.id) AS gallery_count
    FROM events e
    ORDER BY e.sort_order ASC, e.id DESC
")->fetchAll();

if (isset($_GET['saved']) && $success === '') {
    $success = 'Saved successfully.';
}

$adminPage  = 'events';
$adminTitle = 'Upcoming Events';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Upcoming Events</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="event-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Event #' . (int) $editing['id'] : 'Add New Event' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        Check <strong>Show on Homepage</strong> to feature this event on the main page. All active events appear on the <a href="/website/events" target="_blank" style="text-decoration: underline;">All Events</a> page with their full details and gallery.
    </p>

    <?php if ($editing && !empty($editing['image_path'])): ?>
        <?php
        $imagePreviewSrc = $editing['image_path'];
        $imagePreviewAlt = 'Event Preview';
        $imagePreviewStyle = 'width: 200px; height: 115px;';
        $imagePreviewLabel = 'Current Cover Image';
        $removeActionUrl = '/admin/events';
        $removeHiddenFields = ['action' => 'remove_image', 'id' => (int) $editing['id']];
        require __DIR__ . '/includes/image_preview_remove.php';
        ?>
    <?php else: ?>
        <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Cover Image Preview:</p>
            <img id="imagePreview" src="" alt="Event Preview" class="thumb" style="width: 200px; height: 115px;">
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/events" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="title">Event Title</label>
                <input type="text" id="title" name="title" value="<?= htmlspecialchars($editing['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Annual Day 2026" required>
            </div>
            <div class="field">
                <label for="event_date">Date / Label</label>
                <input type="text" id="event_date" name="event_date" value="<?= htmlspecialchars($editing['event_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. December 18, 2026" required>
            </div>
            <div class="field">
                <label for="image"><?= ($editing && !empty($editing['image_path'])) ? 'Replace Cover Image (optional)' : 'Cover Image (optional)' ?></label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <?= admin_upload_hint_html('event_cover') ?>
            </div>
            <div class="field" style="justify-content: center;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin-top: 1.25rem;">
                    <input type="checkbox" name="show_on_home" value="1" <?= (!$editing || !empty($editing['show_on_home'])) ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                    <span>Show on Homepage</span>
                </label>
            </div>
        </div>

        <div class="field">
            <label for="description">Full Description (shown on Event Detail page)</label>
            <textarea id="description" name="description" rows="4" required placeholder="Detailed event description..." style="padding: 0.62rem 0.8rem; border: 1px solid var(--border); border-radius: 8px; font: inherit; font-size: 0.94rem;"><?= htmlspecialchars($editing['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="field" style="margin-top: 1rem;">
            <label for="gallery_images">Add Gallery Photos (optional, multiple)</label>
            <input type="file" id="gallery_images" name="gallery_images[]" accept="image/jpeg,image/png,image/webp" multiple>
            <?= admin_upload_hint_html('event_gallery') ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Event' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/events" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($editing): ?>
    <div id="event-gallery" class="card">
        <h2>Event Gallery (<?= count($editingImages) ?>)</h2>
        <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
            Remove individual gallery photos here, then upload new ones from the form above.
        </p>
        <?php if (empty($editingImages)): ?>
            <p style="color: var(--muted);">No gallery photos yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Preview</th>
                            <th>File</th>
                            <th>Order</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($editingImages as $gIndex => $gImg): ?>
                            <tr>
                                <td>
                                    <img src="<?= htmlspecialchars($gImg['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="thumb" style="width:90px;height:60px;object-fit:cover;">
                                </td>
                                <td><?= htmlspecialchars(basename($gImg['image_path']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?php admin_order_controls('/admin/events?edit=' . (int) $editing['id'] . '#event-gallery', (int) $gImg['id'], $gIndex + 1, $gIndex > 0, $gIndex < count($editingImages) - 1, ['img_id' => (int) $gImg['id'], 'event_id' => (int) $editing['id']]); ?></td>
                                <td>
                                    <form method="post" action="/admin/events?edit=<?= (int) $editing['id'] ?>#event-gallery" onsubmit="return confirm('Remove this gallery image?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete_gallery_image">
                                        <input type="hidden" name="event_id" value="<?= (int) $editing['id'] ?>">
                                        <input type="hidden" name="img_id" value="<?= (int) $gImg['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>All Events (<?= count($events) ?>)</h2>
    <?php if (empty($events)): ?>
        <p style="color: var(--muted);">No events added yet. The Upcoming Events section is currently hidden on the homepage.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Order</th>
                        <th>Homepage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $index => $ev): ?>
                        <tr>
                            <td>
                                <?php if (!empty($ev['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($ev['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($ev['title'], ENT_QUOTES, 'UTF-8') ?>" class="thumb">
                                <?php else: ?>
                                    <span class="badge badge-inactive">No Cover</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($ev['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </td>
                            <td><?= htmlspecialchars($ev['event_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?php admin_order_controls('/admin/events', (int) $ev['id'], $index + 1, $index > 0, $index < count($events) - 1); ?></td>
                            <td>
                                <form method="post" action="/admin/events">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="toggle_home">
                                    <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                                    <button type="submit" class="badge <?= $ev['show_on_home'] ? 'badge-active' : 'badge-inactive' ?>" style="border: none; cursor: pointer;">
                                        <?= $ev['show_on_home'] ? 'Featured' : 'Events Page Only' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <span class="badge <?= $ev['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $ev['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/events?edit=<?= (int) $ev['id'] ?>#event-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/events">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $ev['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/events" onsubmit="return confirm('Delete this event and all its photos?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
(function () {
    const input = document.getElementById('image');
    const wrap = document.getElementById('imagePreviewWrap');
    const img = document.getElementById('imagePreview');
    if (!input || !wrap || !img) return;

    input.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
})();
</script>
