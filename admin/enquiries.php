<?php
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../lib/admission_ack.php';
require_admin();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $id     = (int) ($_POST['id'] ?? 0);

        if ($action === 'update_status') {
            $status = (string) ($_POST['status'] ?? 'new');
            if (!in_array($status, ['new', 'contacted', 'closed'], true)) {
                $status = 'new';
            }
            $pdo->prepare("UPDATE admission_enquiries SET status = ? WHERE id = ?")->execute([$status, $id]);
            $success = 'Application status updated.';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("SELECT photo_path FROM admission_enquiries WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && !empty($row['photo_path'])) {
                $full = dirname(__DIR__) . $row['photo_path'];
                if (is_file($full)) {
                    @unlink($full);
                }
            }
            $pdo->prepare("DELETE FROM admission_enquiries WHERE id = ?")->execute([$id]);
            $success = 'Application deleted.';
        }
    }
}

$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, ['all', 'new', 'contacted', 'closed'], true)) {
    $filter = 'all';
}

$school = require __DIR__ . '/../config/school.php';
$classOptions = $school['admissions']['class_options'] ?? [];
$classFilter = trim((string) ($_GET['class'] ?? ''));
if ($classFilter !== '' && !in_array($classFilter, $classOptions, true)) {
    $classFilter = '';
}

$search = trim((string) ($_GET['q'] ?? ''));
if (strlen($search) > 80) {
    $search = substr($search, 0, 80);
}

$viewId = isset($_GET['view']) && ctype_digit((string) $_GET['view']) ? (int) $_GET['view'] : 0;
$viewing = null;
if ($viewId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM admission_enquiries WHERE id = ?");
    $stmt->execute([$viewId]);
    $viewing = $stmt->fetch() ?: null;
}

$where = [];
$params = [];
if ($filter !== 'all') {
    $where[] = 'status = ?';
    $params[] = $filter;
}
if ($classFilter !== '') {
    $where[] = 'student_class = ?';
    $params[] = $classFilter;
}
if ($search !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
    $searchParts = [
        'student_name LIKE ?',
        'father_name LIKE ?',
        'mother_name LIKE ?',
        'contact_no LIKE ?',
        'whatsapp LIKE ?',
        'mobile LIKE ?',
    ];
    array_push($params, $like, $like, $like, $like, $like, $like);

    $normalized = strtoupper((string) preg_replace('/\s+/', '', $search));
    if (preg_match('/^(?:IEMS-?)?(?:\d{4}-?)?0*(\d+)$/', $normalized, $match)) {
        $searchParts[] = 'id = ?';
        $params[] = (int) $match[1];
    }

    $where[] = '(' . implode(' OR ', $searchParts) . ')';
}

$sql = 'SELECT * FROM admission_enquiries';
if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enquiries = $stmt->fetchAll();

$listQuery = static function (string $status, string $search, string $classFilter, int $viewId = 0): string {
    $params = [];
    if ($status !== 'all') {
        $params['status'] = $status;
    }
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($classFilter !== '') {
        $params['class'] = $classFilter;
    }
    if ($viewId > 0) {
        $params['view'] = $viewId;
    }
    return '/admin/enquiries' . ($params !== [] ? '?' . http_build_query($params) : '');
};
$listUrl = $listQuery($filter, $search, $classFilter);

$newCount = (int) $pdo->query("SELECT COUNT(*) FROM admission_enquiries WHERE status = 'new'")->fetchColumn();

$adminPage  = 'enquiries';
$adminTitle = 'Admission Applications';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Admission Applications</h1>
    <a href="/website/admissions" target="_blank" class="btn btn-outline">Open Admission Form &rarr;</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($viewing): ?>
    <div class="card" style="border: 2px solid var(--gold);">
        <div class="page-head" style="margin-bottom: 1rem;">
            <h2 style="margin: 0;">Application No: <?= htmlspecialchars(admission_application_no((int) $viewing['id'], $viewing['created_at'] ?? null), ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="actions">
                <a href="/website/admission-ack?id=<?= (int) $viewing['id'] ?>" class="btn btn-gold btn-sm">Download PDF</a>
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm">Close Details</a>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 140px 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div>
                <?php if (!empty($viewing['photo_path']) && is_file(dirname(__DIR__) . $viewing['photo_path'])): ?>
                    <img src="<?= htmlspecialchars($viewing['photo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Student Photo" style="width: 140px; height: 160px; object-fit: cover; border-radius: 10px; border: 1px solid var(--border);">
                <?php else: ?>
                    <div style="width: 140px; height: 160px; border-radius: 10px; background: var(--ivory); display: grid; place-items: center; color: var(--muted); border: 1px solid var(--border);">No Photo</div>
                <?php endif; ?>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem 1.25rem; font-size: 0.92rem;">
                <div><strong>Name:</strong> <?= htmlspecialchars($viewing['student_name'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>DOB:</strong> <?= htmlspecialchars(date('d M Y', strtotime($viewing['date_of_birth'])), ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Gender:</strong> <?= htmlspecialchars($viewing['gender'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Class:</strong> <?= htmlspecialchars($viewing['student_class'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Religion:</strong> <?= htmlspecialchars($viewing['religion'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Caste:</strong> <?= htmlspecialchars($viewing['caste'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Place of Birth:</strong> <?= htmlspecialchars($viewing['place_of_birth'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>ID Mark:</strong> <?= htmlspecialchars($viewing['identification_mark'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Aadhaar:</strong> <?= htmlspecialchars($viewing['aadhar_no'] ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Email:</strong> <?= htmlspecialchars($viewing['email'] ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Father:</strong> <?= htmlspecialchars($viewing['father_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($viewing['father_occupation'], ENT_QUOTES, 'UTF-8') ?>)</div>
                <div><strong>Mother:</strong> <?= htmlspecialchars($viewing['mother_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($viewing['mother_occupation'], ENT_QUOTES, 'UTF-8') ?>)</div>
                <div><strong>Contact:</strong> <?= htmlspecialchars($viewing['contact_no'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>WhatsApp:</strong> <?= htmlspecialchars($viewing['whatsapp'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Mobile:</strong> <?= htmlspecialchars($viewing['mobile'], ENT_QUOTES, 'UTF-8') ?></div>
                <div><strong>Submitted:</strong> <?= htmlspecialchars(date('d M Y, h:i A', strtotime($viewing['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
                <div style="grid-column: 1 / -1;"><strong>Address:</strong> <?= nl2br(htmlspecialchars($viewing['address'], ENT_QUOTES, 'UTF-8')) ?></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 1.25rem;">
    <form class="enquiry-filters" method="get" action="/admin/enquiries">
        <?php if ($filter !== 'all'): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <div class="field enquiry-search-field">
            <label for="enquiry-search">Search name, contact, or application no.</label>
            <input type="text" id="enquiry-search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Name, phone, or IEMS-2026-00001">
        </div>
        <div class="field enquiry-class-field">
            <label for="enquiry-class">Class</label>
            <select id="enquiry-class" name="class">
                <option value="">All classes</option>
                <?php foreach ($classOptions as $classOption): ?>
                    <option value="<?= htmlspecialchars($classOption, ENT_QUOTES, 'UTF-8') ?>" <?= $classFilter === $classOption ? 'selected' : '' ?>>
                        <?= htmlspecialchars($classOption, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="enquiry-filter-actions">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($search !== '' || $classFilter !== ''): ?>
                <a href="<?= htmlspecialchars($listQuery($filter, '', ''), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm">Clear</a>
            <?php endif; ?>
        </div>
    </form>
    <div class="actions" style="flex-wrap: wrap;">
        <a href="<?= htmlspecialchars($listQuery('all', $search, $classFilter), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?> btn-sm">All</a>
        <a href="<?= htmlspecialchars($listQuery('new', $search, $classFilter), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filter === 'new' ? 'btn-primary' : 'btn-outline' ?> btn-sm">New (<?= $newCount ?>)</a>
        <a href="<?= htmlspecialchars($listQuery('contacted', $search, $classFilter), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filter === 'contacted' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Contacted</a>
        <a href="<?= htmlspecialchars($listQuery('closed', $search, $classFilter), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filter === 'closed' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Closed</a>
    </div>
</div>

<div class="card">
    <h2>Applications (<?= count($enquiries) ?>)</h2>
    <?php if (empty($enquiries)): ?>
        <p style="color: var(--muted);">No admission applications match this search.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Application No</th>
                        <th>Student</th>
                        <th>Class</th>
                        <th>Parent Contact</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enquiries as $e): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars(admission_application_no((int) $e['id'], $e['created_at'] ?? null), ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($e['student_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="color: var(--muted); font-size: 0.82rem;"><?= htmlspecialchars($e['gender'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td><?= htmlspecialchars($e['student_class'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div><?= htmlspecialchars($e['father_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div style="font-size: 0.85rem;">
                                    <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', $e['mobile']), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($e['mobile'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </div>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.85rem; color: var(--muted);">
                                <?= htmlspecialchars(date('d M Y', strtotime($e['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php
                                $badgeClass = match ($e['status']) {
                                    'contacted' => 'badge-active',
                                    'closed'    => 'badge-inactive',
                                    default     => '',
                                };
                                $badgeStyle = $e['status'] === 'new' ? 'background: #fef3c7; color: #92400e;' : '';
                                ?>
                                <span class="badge <?= $badgeClass ?>" style="<?= $badgeStyle ?>">
                                    <?= htmlspecialchars(ucfirst($e['status']), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="<?= htmlspecialchars($listQuery($filter, $search, $classFilter, (int) $e['id']), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-gold btn-sm">View</a>
                                    <a href="/website/admission-ack?id=<?= (int) $e['id'] ?>" class="btn btn-outline btn-sm">PDF</a>
                                    <form method="post" action="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                                        <select name="status" onchange="this.form.submit()" style="padding: 0.35rem 0.5rem; border: 1px solid var(--border); border-radius: 6px; font: inherit; font-size: 0.82rem;">
                                            <option value="new" <?= $e['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                            <option value="contacted" <?= $e['status'] === 'contacted' ? 'selected' : '' ?>>Contacted</option>
                                            <option value="closed" <?= $e['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                                        </select>
                                    </form>
                                    <form method="post" action="<?= htmlspecialchars($listUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Delete this application?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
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
