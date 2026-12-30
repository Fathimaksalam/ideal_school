<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/../lib/staff.php';

$success   = '';
$error     = '';
$uploadDir = dirname(__DIR__) . '/media/staff/';
$types     = staff_types();

function handle_staff_upload(array $file, string $uploadDir, string &$error): ?string
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Please choose a valid photo (JPG, PNG, or WebP).';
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
        $error = 'Only JPG, PNG, and WebP photos are allowed.';
        return null;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $error = 'Photo must be 5 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'staff_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        $error = 'Could not save the uploaded photo.';
        return null;
    }

    return '/media/staff/' . $filename;
}

function delete_staff_photo(?string $webPath): void
{
    if ($webPath === null || $webPath === '') {
        return;
    }
    if (!str_starts_with($webPath, '/media/staff/')) {
        return;
    }
    $full = dirname(__DIR__) . $webPath;
    if (is_file($full)) {
        @unlink($full);
    }
}

$filterType = (string) ($_GET['type'] ?? $_POST['type'] ?? 'teaching');
if (!isset($types[$filterType])) {
    $filterType = 'teaching';
}

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? $_POST['page'] ?? 1));

function staff_admin_safe_return(string $url): string
{
    $url = trim($url);
    if (preg_match('#^/admin/about\?edit=\d+$#', $url)) {
        return $url;
    }
    return '';
}

function staff_admin_list_url(string $type, int $page, ?int $editId = null, bool $saved = false): string
{
    $query = [
        'type' => $type,
        'page' => max(1, $page),
    ];
    if ($editId !== null) {
        $query['edit'] = $editId;
    }
    if ($saved) {
        $query['saved'] = 1;
    }

    return '/admin/staff?' . http_build_query($query);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add' || $action === 'update') {
            $id            = (int) ($_POST['id'] ?? 0);
            $staffType     = (string) ($_POST['staff_type'] ?? '');
            $sectionName   = trim((string) ($_POST['section_name'] ?? ''));
            $fullName      = trim((string) ($_POST['full_name'] ?? ''));
            $designation   = trim((string) ($_POST['designation'] ?? ''));
            $qualification = trim((string) ($_POST['qualification'] ?? ''));
            $phone         = staff_clean_phone((string) ($_POST['phone'] ?? ''));
            $sortOrder     = (int) ($_POST['sort_order'] ?? 0);
            $filterType    = isset($types[$staffType]) ? $staffType : $filterType;

            if (!isset($types[$staffType])) {
                $error = 'Please choose Teaching or Non Teaching staff.';
            } elseif ($fullName === '') {
                $error = 'Please enter the staff name.';
            } elseif (mb_strlen($fullName) > 150) {
                $error = 'Staff name must be 150 characters or fewer.';
            } elseif ($staffType === 'non-teaching' && $designation === '') {
                $error = 'Please enter the designation.';
            } elseif (mb_strlen($designation) > 150) {
                $error = 'Designation must be 150 characters or fewer.';
            } elseif (mb_strlen($qualification) > 180) {
                $error = 'Qualification must be 180 characters or fewer.';
            } elseif (mb_strlen($sectionName) > 120) {
                $error = 'Section name must be 120 characters or fewer.';
            } elseif (!staff_phone_is_valid($phone)) {
                $error = 'Please enter a valid phone number.';
            } else {
                $photoPath = null;
                $existing  = null;
                if ($action === 'update') {
                    $stmt = $pdo->prepare('SELECT * FROM staff_members WHERE id = ?');
                    $stmt->execute([$id]);
                    $existing = $stmt->fetch();
                    if (!$existing) {
                        $error = 'Staff member not found.';
                    } else {
                        $photoPath = $existing['photo_path'];
                    }
                }

                if ($error === '' && !empty($_FILES['photo']['name'])) {
                    $uploaded = handle_staff_upload($_FILES['photo'], $uploadDir, $error);
                    if ($uploaded !== null) {
                        if ($existing && !empty($existing['photo_path']) && $existing['photo_path'] !== $uploaded) {
                            delete_staff_photo($existing['photo_path']);
                        }
                        $photoPath = $uploaded;
                    }
                } elseif ($error === '' && $action === 'update' && (string) ($_POST['remove_photo'] ?? '') === '1' && $existing && !empty($existing['photo_path'])) {
                    delete_staff_photo($existing['photo_path']);
                    $photoPath = null;
                }

                if ($error === '') {
                    if ($staffType === 'teaching') {
                        if ($designation === '') {
                            $designation = $sectionName !== '' ? $sectionName : 'Teacher';
                        }
                    } else {
                        $qualification = '';
                    }
                    if ($action === 'add') {
                        $stmt = $pdo->prepare("
                            INSERT INTO staff_members
                                (staff_type, section_name, full_name, designation, qualification, phone, photo_path, sort_order, is_active)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                        ");
                        $stmt->execute([$staffType, $sectionName, $fullName, $designation, $qualification, $phone, $photoPath, $sortOrder]);
                        $success = 'Staff member added successfully.';
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE staff_members
                            SET staff_type = ?, section_name = ?, full_name = ?, designation = ?, qualification = ?, phone = ?, photo_path = ?, sort_order = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$staffType, $sectionName, $fullName, $designation, $qualification, $phone, $photoPath, $sortOrder, $id]);
                        $success = 'Staff member updated successfully.';
                    }
                }
            }
        } elseif ($action === 'remove_photo') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM staff_members WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['photo_path'])) {
                delete_staff_photo($row['photo_path']);
                $pdo->prepare('UPDATE staff_members SET photo_path = NULL WHERE id = ?')->execute([$id]);
                $stayOnList = !empty($_POST['stay']);
                $returnUrl = staff_admin_safe_return((string) ($_POST['return'] ?? ''));
                $redirect = $returnUrl !== ''
                    ? $returnUrl . '&staff_edit=' . $id . '&staff_photo_removed=1'
                    : staff_admin_list_url((string) $row['staff_type'], $page, $stayOnList ? null : $id, true);
                header('Location: ' . $redirect);
                exit;
            }
            $error = 'No photo to remove.';
            $returnUrl = staff_admin_safe_return((string) ($_POST['return'] ?? ''));
            if ($returnUrl !== '' && $id > 0) {
                header('Location: ' . $returnUrl . '&staff_edit=' . $id);
                exit;
            }
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT staff_type FROM staff_members WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $pdo->prepare('UPDATE staff_members SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]);
                $filterType = (string) $row['staff_type'];
                $success = 'Staff status updated.';
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT staff_type, photo_path FROM staff_members WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                delete_staff_photo($row['photo_path'] ?? null);
                $pdo->prepare('DELETE FROM staff_members WHERE id = ?')->execute([$id]);
                $filterType = (string) $row['staff_type'];
                $success = 'Staff member deleted.';
            }
        }
    }

    $returnUrl = staff_admin_safe_return((string) ($_POST['return'] ?? ''));
    if ($success !== '' && $error === '' && $returnUrl !== '') {
        $join = str_contains($returnUrl, '?') ? '&' : '?';
        header('Location: ' . $returnUrl . $join . 'staff_saved=1');
        exit;
    }
}

$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM staff_members WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
    if ($editing) {
        $filterType = (string) $editing['staff_type'];
        if (!isset($_GET['page']) && !isset($_POST['page'])) {
            $rankStmt = $pdo->prepare('
                SELECT COUNT(*) FROM staff_members
                WHERE staff_type = ?
                  AND (sort_order < ? OR (sort_order = ? AND id < ?))
            ');
            $rankStmt->execute([
                $filterType,
                (int) $editing['sort_order'],
                (int) $editing['sort_order'],
                (int) $editing['id'],
            ]);
            $page = intdiv((int) $rankStmt->fetchColumn(), $perPage) + 1;
        }
    }
}

if (isset($_GET['saved']) && $success === '') {
    $success = 'Saved successfully.';
}

$members = [];
$totalMembers = 0;
$totalPages = 1;
try {
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM staff_members WHERE staff_type = ?');
    $countStmt->execute([$filterType]);
    $totalMembers = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalMembers / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;
    $stmt = $pdo->prepare("SELECT * FROM staff_members WHERE staff_type = ? ORDER BY sort_order ASC, id ASC LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute([$filterType]);
    $members = $stmt->fetchAll();
} catch (Throwable $e) {
    $error = $error !== '' ? $error : 'Staff table is not ready. Run php database/migrate.php.';
}

$listUrl = staff_admin_list_url($filterType, $page);
$fromRow = $totalMembers === 0 ? 0 : (($page - 1) * $perPage) + 1;
$toRow = min($totalMembers, $page * $perPage);

$adminPage  = 'staff';
$adminTitle = 'Staff Directory';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Staff Directory</h1>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="actions" style="margin-bottom: 1rem;">
    <a href="<?= htmlspecialchars(staff_admin_list_url('teaching', 1), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filterType === 'teaching' ? 'btn-primary' : 'btn-outline' ?>">Teaching Staff</a>
    <a href="<?= htmlspecialchars(staff_admin_list_url('non-teaching', 1), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filterType === 'non-teaching' ? 'btn-primary' : 'btn-outline' ?>">Non Teaching Staff</a>
</div>

<div id="staff-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
    <h2><?= $editing ? 'Editing Staff #' . (int) $editing['id'] : 'Add Staff Member' ?></h2>
    <p style="color: var(--muted); font-size: 0.88rem; margin-top: -0.5rem; margin-bottom: 1rem;">
        <?= $filterType === 'teaching'
            ? 'Teaching staff need a name, qualification, and phone number.'
            : 'Non-teaching staff need a name, designation, and phone number.' ?>
        Photos can be viewed or removed at any time.
    </p>

    <?php if ($editing && staff_photo_file($editing['photo_path'] ?? null)): ?>
        <div class="image-preview-wrap" style="margin-bottom: 1rem;">
            <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Current Photo:</p>
            <div class="actions">
                <img src="<?= htmlspecialchars($editing['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($editing['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                     class="thumb"
                     style="width: 120px; height: 150px; object-fit: cover;">
                <a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($editing['photo_path'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">View</a>
                <button type="button" class="btn btn-danger btn-sm" id="staff-remove-photo">Remove</button>
            </div>
            <p id="staff-photo-removed-note" hidden style="margin: 0.45rem 0 0; color: var(--muted); font-size: 0.82rem;">Photo will be removed when you save.</p>
            <p style="margin: 0.45rem 0 0; color: var(--muted); font-size: 0.82rem;">Remove the current photo, or choose a new file below to replace it.</p>
        </div>
    <?php endif; ?>

    <div id="imagePreviewWrap" style="margin-bottom: 1rem; display: none;">
        <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;">Selected Photo Preview:</p>
        <div class="actions">
            <img id="imagePreview" src="" alt="Staff Preview" class="thumb" style="width: 120px; height: 150px; object-fit: cover;">
            <button type="button" class="btn btn-outline btn-sm" id="viewSelectedPhoto">View</button>
            <button type="button" class="btn btn-danger btn-sm" id="removeSelectedPhoto">Remove</button>
        </div>
    </div>

    <form method="post" action="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <input type="hidden" name="remove_photo" id="staff-remove-photo-flag" value="0">
        <input type="hidden" name="type" value="<?= htmlspecialchars($filterType, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="page" value="<?= (int) $page ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <input type="hidden" name="staff_type" value="<?= htmlspecialchars($filterType, ENT_QUOTES, 'UTF-8') ?>">
            <div class="field">
                <label for="full_name">Name</label>
                <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($editing['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <?php if ($filterType === 'teaching'): ?>
            <div class="field">
                <label for="qualification">Qualification</label>
                <input type="text" id="qualification" name="qualification" value="<?= htmlspecialchars($editing['qualification'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. B.Ed., TTC">
            </div>
            <input type="hidden" name="designation" value="<?= htmlspecialchars($editing['designation'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <?php else: ?>
            <div class="field">
                <label for="designation">Designation</label>
                <input type="text" id="designation" name="designation" required value="<?= htmlspecialchars($editing['designation'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Accountant">
            </div>
            <?php endif; ?>
            <div class="field">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($editing['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 9400708951">
            </div>
            <div class="field">
                <label for="section_name">Section / Department</label>
                <input type="text" id="section_name" name="section_name" value="<?= htmlspecialchars($editing['section_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Kindergarten, Office Staff">
            </div>
            <div class="field">
                <label for="photo"><?= ($editing && !empty($editing['photo_path'])) ? 'Replace Photo (optional, max 5 MB)' : 'Photo (optional, max 5 MB)' ?></label>
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="field">
                <label for="sort_order">Display Order</label>
                <input type="number" id="sort_order" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? 0) ?>">
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Save Changes' : 'Add Staff Member' ?></button>
            <?php if ($editing): ?>
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2><?= htmlspecialchars($types[$filterType], ENT_QUOTES, 'UTF-8') ?> (<?= (int) $totalMembers ?>)</h2>
    <?php if ($totalMembers === 0): ?>
        <p style="color: var(--muted);">No staff members added yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name &amp; Details</th>
                        <th>Section</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <?php if (staff_photo_file($member['photo_path'] ?? null)): ?>
                                    <img src="<?= htmlspecialchars($member['photo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="thumb" style="width: 56px; height: 70px; object-fit: cover;">
                                <?php else: ?>
                                    <span style="color: var(--muted); font-size: 0.82rem;">No photo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="color: var(--muted); font-size: 0.85rem; margin-top: 0.2rem;">
                                    <?php if ($filterType === 'teaching'): ?>
                                        <?= htmlspecialchars($member['qualification'] !== '' ? $member['qualification'] : 'Qualification not added', ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        <?= htmlspecialchars($member['designation'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($member['phone'] !== ''): ?>
                                    <div style="color: var(--muted); font-size: 0.85rem;"><?= htmlspecialchars($member['phone'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($member['section_name'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $member['sort_order'] ?></td>
                            <td>
                                <span class="badge <?= $member['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $member['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="<?= htmlspecialchars(staff_admin_list_url($filterType, $page, (int) $member['id']), ENT_QUOTES, 'UTF-8') ?>#staff-form" class="btn btn-gold btn-sm">Edit</a>
                                    <form method="post" action="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                                        <input type="hidden" name="type" value="<?= htmlspecialchars($filterType, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="page" value="<?= (int) $page ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"><?= $member['is_active'] ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="post" action="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Delete this staff member?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                                        <input type="hidden" name="type" value="<?= htmlspecialchars($filterType, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="page" value="<?= (int) $page ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <p class="pagination-meta">Showing <?= (int) $fromRow ?>–<?= (int) $toRow ?> of <?= (int) $totalMembers ?></p>
            <?php if ($totalPages > 1): ?>
                <nav class="pagination-pages" aria-label="Staff pages">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars(staff_admin_list_url($filterType, $page - 1), ENT_QUOTES, 'UTF-8') ?>">Previous</a>
                    <?php else: ?>
                        <span class="is-disabled">Previous</span>
                    <?php endif; ?>

                    <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                        <?php if ($pageNumber === $page): ?>
                            <span class="is-current" aria-current="page"><?= $pageNumber ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars(staff_admin_list_url($filterType, $pageNumber), ENT_QUOTES, 'UTF-8') ?>"><?= $pageNumber ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= htmlspecialchars(staff_admin_list_url($filterType, $page + 1), ENT_QUOTES, 'UTF-8') ?>">Next</a>
                    <?php else: ?>
                        <span class="is-disabled">Next</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    const input = document.getElementById('photo');
    const wrap = document.getElementById('imagePreviewWrap');
    const img = document.getElementById('imagePreview');
    const viewBtn = document.getElementById('viewSelectedPhoto');
    const removeBtn = document.getElementById('removeSelectedPhoto');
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

    viewBtn?.addEventListener('click', function () {
        if (img.src) window.open(img.src, '_blank');
    });

    removeBtn?.addEventListener('click', function () {
        input.value = '';
        img.src = '';
        wrap.style.display = 'none';
    });
})();

(function () {
    const removeBtn = document.getElementById('staff-remove-photo');
    const flag = document.getElementById('staff-remove-photo-flag');
    const photoInput = document.getElementById('photo');
    const note = document.getElementById('staff-photo-removed-note');
    if (!removeBtn || !flag) return;

    removeBtn.addEventListener('click', function () {
        flag.value = '1';
        const preview = removeBtn.closest('.image-preview-wrap');
        const current = preview ? preview.querySelector('img.thumb') : null;
        if (current) current.hidden = true;
        removeBtn.hidden = true;
        removeBtn.style.display = 'none';
        if (note) note.hidden = false;
        if (photoInput) photoInput.value = '';
    });

    photoInput?.addEventListener('change', function () {
        if (this.files && this.files.length) flag.value = '0';
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
