<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/leadership/';

$deskOptions = [
    "Manager's Desk"   => ['order' => 1, 'designation' => 'Manager, Ideal English Medium School'],
    "Principal's Desk" => ['order' => 2, 'designation' => 'Principal, Ideal English Medium School'],
];

function handle_leader_upload(array $file, string $uploadDir, string &$error): ?string
{
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please choose a valid image file (JPG, PNG, or WebP).';
        return null;
    }

    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        $error = 'Image must be 5 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'leader_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $error = 'Could not save the uploaded photo.';
        return null;
    }

    return '/media/leadership/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $roleTitle  = (string) ($_POST['role_title'] ?? "Principal's Desk");
            if (!isset($deskOptions[$roleTitle])) {
                $roleTitle = "Principal's Desk";
            }
            $personName = trim((string) ($_POST['person_name'] ?? ''));
            $message    = trim((string) ($_POST['message'] ?? ''));
            if ($personName === '' || $message === '') {
                $error = 'Name and message are required.';
            } else {
                $imagePath = null;
                if (!empty($_FILES['image']['name'])) {
                    $imagePath = handle_leader_upload($_FILES['image'], $uploadDir, $error);
                }

                if ($error === '') {
                    $stmt = $pdo->prepare("INSERT INTO leadership (role_title, person_name, message, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                    $stmt->execute([$roleTitle, $personName, $message, $imagePath, admin_next_sort_order($pdo, 'leadership')]);
                    $success = 'Leadership entry added successfully.';
                }
            }
        } elseif ($action === 'update') {
            $id         = (int) ($_POST['id'] ?? 0);
            $roleTitle  = (string) ($_POST['role_title'] ?? "Principal's Desk");
            if (!isset($deskOptions[$roleTitle])) {
                $roleTitle = "Principal's Desk";
            }
            $personName = trim((string) ($_POST['person_name'] ?? ''));
            $message    = trim((string) ($_POST['message'] ?? ''));
            $stmt = $pdo->prepare("SELECT * FROM leadership WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $error = 'Leadership entry not found.';
            } elseif ($personName === '' || $message === '') {
                $error = 'Name and message are required.';
            } else {
                $newPath = $existing['image_path'];
                if (!empty($_FILES['image']['name'])) {
                    $uploaded = handle_leader_upload($_FILES['image'], $uploadDir, $error);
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
                    $upd = $pdo->prepare("UPDATE leadership SET role_title = ?, person_name = ?, message = ?, image_path = ? WHERE id = ?");
                    $upd->execute([$roleTitle, $personName, $message, $newPath, $id]);
                    $success = 'Leadership entry updated successfully.';
                }
            }
        } elseif ($action === 'remove_image') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM leadership WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['image_path'])) {
                $fullPath = dirname(__DIR__) . $row['image_path'];
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
                $pdo->prepare('UPDATE leadership SET image_path = NULL WHERE id = ?')->execute([$id]);
                header('Location: /admin/leadership?edit=' . $id . '&saved=1');
                exit;
            }
            $error = 'No photo to remove.';
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $success = admin_handle_order_move($pdo, 'leadership') ?? '';
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE leadership SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$id]);
            $success = 'Leadership status updated.';
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT image_path FROM leadership WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if ($row) {
                if (!empty($row['image_path'])) {
                    $fullPath = dirname(__DIR__) . $row['image_path'];
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                }
                $del = $pdo->prepare("DELETE FROM leadership WHERE id = ?");
                $del->execute([$id]);
                $success = 'Leadership entry deleted.';
            }
        }
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM leadership WHERE id = ?");
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
if (isset($_GET['saved']) && $success === '') {
    $success = 'Photo removed. You can upload a new one below.';
}

$leaders = $pdo->query("SELECT * FROM leadership ORDER BY sort_order ASC, id ASC")->fetchAll();

$adminPage  = 'leadership';
$adminTitle = 'Leadership Desk';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Leadership Desk</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div id="leadership-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing ' . htmlspecialchars($editing['role_title'], ENT_QUOTES, 'UTF-8') : 'Add Leadership Message' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        Select Principal's Desk or Manager's Desk, then enter the Name, Photo, and Message.
    </p>

    <?php if ($editing && !empty($editing['image_path'])): ?>
        <?php
        $imagePreviewSrc = $editing['image_path'];
        $imagePreviewAlt = 'Leader Photo Preview';
        $imagePreviewStyle = 'width: 96px; height: 96px; border-radius: 50%;';
        $imagePreviewLabel = 'Current Photo';
        $removeActionUrl = '/admin/leadership';
        $removeHiddenFields = ['action' => 'remove_image', 'id' => (int) $editing['id']];
        require __DIR__ . '/includes/image_preview_remove.php';
        ?>
    <?php else: ?>
        <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Photo Preview:</p>
            <img id="imagePreview" src="" alt="Leader Photo Preview" class="thumb" style="width: 96px; height: 96px; border-radius: 50%;">
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/leadership" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="field">
                <label for="role_title">Desk</label>
                <select id="role_title" name="role_title" style="padding: 0.62rem 0.8rem; border: 1px solid var(--border); border-radius: 8px; font: inherit; font-size: 0.94rem; background: #fff;">
                    <?php foreach (array_keys($deskOptions) as $desk): ?>
                        <option value="<?= htmlspecialchars($desk, ENT_QUOTES, 'UTF-8') ?>" <?= ($editing['role_title'] ?? '') === $desk ? 'selected' : '' ?>>
                            <?= htmlspecialchars($desk, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="person_name">Name</label>
                <input type="text" id="person_name" name="person_name" value="<?= htmlspecialchars($editing['person_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Mr. / Mrs. Name" required>
            </div>
            <div class="field">
                <label for="image"><?= ($editing && !empty($editing['image_path'])) ? 'Replace Photo (optional)' : 'Photo (optional)' ?></label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                <?= admin_upload_hint_html('leadership') ?>
            </div>
        </div>

        <div class="field">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="4" required placeholder="Write the message here..." style="padding: 0.62rem 0.8rem; border: 1px solid var(--border); border-radius: 8px; font: inherit; font-size: 0.94rem;"><?= htmlspecialchars($editing['message'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Save Entry' ?></button>
            <?php if ($editing): ?>
                <a href="/admin/leadership" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Leadership Entries (<?= count($leaders) ?>)</h2>
    <?php if (empty($leaders)): ?>
        <p style="color: var(--muted);">No leadership entries added yet. Add Principal's Desk or Manager's Desk above.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Desk &amp; Name</th>
                        <th>Message</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leaders as $index => $l): ?>
                        <tr>
                            <td>
                                <?php if (!empty($l['image_path'])): ?>
                                    <img src="<?= htmlspecialchars($l['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($l['person_name'], ENT_QUOTES, 'UTF-8') ?>" class="thumb" style="width: 56px; height: 56px; border-radius: 50%;">
                                <?php else: ?>
                                    <span class="badge badge-inactive">No Photo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($l['role_title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="font-weight: 600; color: var(--navy); margin-top: 0.15rem;"><?= htmlspecialchars($l['person_name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td style="max-width: 320px; color: var(--muted); font-size: 0.86rem;">
                                <?= htmlspecialchars(mb_strimwidth($l['message'], 0, 100, '…'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?php admin_order_controls('/admin/leadership', (int) $l['id'], $index + 1, $index > 0, $index < count($leaders) - 1); ?></td>
                            <td>
                                <span class="badge <?= $l['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $l['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/leadership?edit=<?= (int) $l['id'] ?>#leadership-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="/admin/leadership">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $l['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="/admin/leadership" onsubmit="return confirm('Delete this leadership entry?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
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
