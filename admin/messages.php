<?php
require __DIR__ . '/includes/auth.php';
require_admin();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        if ($action === 'mark_read') {
            $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?")->execute([$id]);
            $success = 'Message marked as read.';
        } elseif ($action === 'archive') {
            $pdo->prepare("UPDATE contact_messages SET status = 'archived' WHERE id = ?")->execute([$id]);
            $success = 'Message archived.';
        } elseif ($action === 'mark_new') {
            $pdo->prepare("UPDATE contact_messages SET status = 'new' WHERE id = ?")->execute([$id]);
            $success = 'Message marked as new.';
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
            $success = 'Message deleted.';
        }
    }
}

$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, ['all', 'new', 'read', 'archived'], true)) {
    $filter = 'all';
}

$viewId = isset($_GET['view']) && ctype_digit((string) $_GET['view']) ? (int) $_GET['view'] : 0;
$viewing = null;
if ($viewId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ?');
    $stmt->execute([$viewId]);
    $viewing = $stmt->fetch() ?: null;
    if ($viewing && $viewing['status'] === 'new') {
        $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?")->execute([$viewId]);
        $viewing['status'] = 'read';
    }
}

if ($filter === 'all') {
    $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE status = ? ORDER BY created_at DESC');
    $stmt->execute([$filter]);
    $messages = $stmt->fetchAll();
}

$newCount = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();

$adminPage  = 'messages';
$adminTitle = 'Contact Messages';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <h1>Contact Messages</h1>
    <a href="/website/contact" target="_blank" class="btn btn-outline">Open Contact Page &rarr;</a>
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
            <h2 style="margin: 0;"><?= htmlspecialchars($viewing['subject'], ENT_QUOTES, 'UTF-8') ?></h2>
            <a href="/admin/messages?status=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm">Close</a>
        </div>
        <div style="display:grid; gap: 0.55rem; font-size: 0.95rem; margin-bottom: 1.25rem;">
            <div><strong>From:</strong> <?= htmlspecialchars($viewing['name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>Email:</strong> <a href="mailto:<?= htmlspecialchars($viewing['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($viewing['email'], ENT_QUOTES, 'UTF-8') ?></a></div>
            <div><strong>Phone:</strong> <?= htmlspecialchars($viewing['phone'] ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>Received:</strong> <?= htmlspecialchars(date('d M Y, h:i A', strtotime($viewing['created_at'])), ENT_QUOTES, 'UTF-8') ?></div>
            <div><strong>Status:</strong> <?= htmlspecialchars(ucfirst($viewing['status']), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div style="padding: 1rem; background: var(--ivory); border-radius: 10px; border: 1px solid var(--border); white-space: pre-wrap;"><?= htmlspecialchars($viewing['message'], ENT_QUOTES, 'UTF-8') ?></div>
        <div class="actions" style="margin-top: 1rem;">
            <a class="btn btn-primary btn-sm" href="mailto:<?= htmlspecialchars($viewing['email'], ENT_QUOTES, 'UTF-8') ?>?subject=Re:%20<?= rawurlencode($viewing['subject']) ?>">Reply by Email</a>
            <form method="post" action="/admin/messages?status=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="archive">
                <input type="hidden" name="id" value="<?= (int) $viewing['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm">Archive</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 1.25rem;">
    <div class="actions" style="flex-wrap: wrap;">
        <a href="/admin/messages" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?> btn-sm">All</a>
        <a href="/admin/messages?status=new" class="btn <?= $filter === 'new' ? 'btn-primary' : 'btn-outline' ?> btn-sm">New (<?= $newCount ?>)</a>
        <a href="/admin/messages?status=read" class="btn <?= $filter === 'read' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Read</a>
        <a href="/admin/messages?status=archived" class="btn <?= $filter === 'archived' ? 'btn-primary' : 'btn-outline' ?> btn-sm">Archived</a>
    </div>
</div>

<div class="card">
    <h2>Messages (<?= count($messages) ?>)</h2>
    <?php if (empty($messages)): ?>
        <p style="color: var(--muted);">No contact messages for this filter.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>From</th>
                        <th>Received</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $msg): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($msg['subject'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php
                                $preview = (string) $msg['message'];
                                if (strlen($preview) > 60) {
                                    $preview = substr($preview, 0, 57) . '…';
                                }
                                ?>
                                <div style="color: var(--muted); font-size: 0.82rem;"><?= htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <?= htmlspecialchars($msg['name'], ENT_QUOTES, 'UTF-8') ?>
                                <div style="font-size: 0.82rem;"><a href="mailto:<?= htmlspecialchars($msg['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($msg['email'], ENT_QUOTES, 'UTF-8') ?></a></div>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.85rem; color: var(--muted);">
                                <?= htmlspecialchars(date('d M Y', strtotime($msg['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php
                                $badgeStyle = match ($msg['status']) {
                                    'new' => 'background:#fef3c7;color:#92400e;',
                                    'archived' => '',
                                    default => '',
                                };
                                $badgeClass = $msg['status'] === 'archived' ? 'badge-inactive' : ($msg['status'] === 'read' ? 'badge-active' : '');
                                ?>
                                <span class="badge <?= $badgeClass ?>" style="<?= $badgeStyle ?>"><?= htmlspecialchars(ucfirst($msg['status']), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="/admin/messages?status=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>&view=<?= (int) $msg['id'] ?>" class="btn btn-gold btn-sm">View</a>
                                    <?php if ($msg['status'] !== 'new'): ?>
                                        <form method="post" action="/admin/messages?status=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="mark_new">
                                            <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">Mark New</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="/admin/messages?status=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">Mark Read</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="/admin/messages?status=<?= htmlspecialchars($filter, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Delete this message?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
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
