<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/includes/admin_ui.php';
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

function staff_admin_safe_return(string $url): string
{
    $url = trim($url);
    if (preg_match('#^/admin/about\?edit=\d+$#', $url)) {
        return $url;
    }
    return '';
}

function staff_admin_about_url(PDO $pdo, string $staffType, ?int $staffEditId = null, array $extra = []): string
{
    $slug = $staffType === 'non-teaching' ? 'non-teaching-staff' : 'teaching-staff';
    try {
        $stmt = $pdo->prepare('SELECT id FROM about_items WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $id = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        $id = 0;
    }

    if ($id < 1) {
        return '/admin/about';
    }

    $query = ['edit' => $id];
    if ($staffEditId !== null && $staffEditId > 0) {
        $query['staff_edit'] = $staffEditId;
    }
    foreach ($extra as $key => $value) {
        $query[$key] = $value;
    }

    return '/admin/about?' . http_build_query($query);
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
                        $stmt->execute([$staffType, $sectionName, $fullName, $designation, $qualification, $phone, $photoPath, admin_next_sort_order($pdo, 'staff_members', 'staff_type', $staffType)]);
                        $success = 'Staff member added successfully.';
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE staff_members
                            SET staff_type = ?, section_name = ?, full_name = ?, designation = ?, qualification = ?, phone = ?, photo_path = ?
                            WHERE id = ?
                        ");
                        $stmt->execute([$staffType, $sectionName, $fullName, $designation, $qualification, $phone, $photoPath, $id]);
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
                $returnUrl = staff_admin_safe_return((string) ($_POST['return'] ?? ''));
                if ($returnUrl === '') {
                    $returnUrl = staff_admin_about_url($pdo, (string) $row['staff_type']);
                }
                header('Location: ' . $returnUrl . '&staff_edit=' . $id . '&staff_photo_removed=1');
                exit;
            }
            $error = 'No photo to remove.';
            $returnUrl = staff_admin_safe_return((string) ($_POST['return'] ?? ''));
            if ($returnUrl === '') {
                $returnUrl = staff_admin_about_url($pdo, $filterType, $id > 0 ? $id : null);
            } elseif ($id > 0) {
                $returnUrl .= '&staff_edit=' . $id;
            }
            header('Location: ' . $returnUrl);
            exit;
        } elseif ($action === 'move_up' || $action === 'move_down') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT staff_type FROM staff_members WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $filterType = (string) $row['staff_type'];
            }
            $success = admin_handle_order_move($pdo, 'staff_members') ?? '';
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
    if ($returnUrl === '') {
        $returnUrl = staff_admin_about_url($pdo, $filterType);
    }
    $join = str_contains($returnUrl, '?') ? '&' : '?';
    if ($error !== '') {
        header('Location: ' . $returnUrl . $join . 'staff_error=' . rawurlencode($error));
        exit;
    }
    if ($success !== '') {
        header('Location: ' . $returnUrl . $join . 'staff_saved=1');
        exit;
    }
    header('Location: ' . $returnUrl);
    exit;
}

$editId = isset($_GET['edit']) && ctype_digit((string) $_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT staff_type FROM staff_members WHERE id = ?');
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if ($row && isset($types[(string) $row['staff_type']])) {
        $filterType = (string) $row['staff_type'];
    }
}

header('Location: ' . staff_admin_about_url($pdo, $filterType, $editId > 0 ? $editId : null));
exit;
