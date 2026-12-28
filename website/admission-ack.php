<?php
/**
 * Download admission acknowledgement PDF.
 * Public: requires matching id + ack_token.
 * Admin (logged in): may download by id alone.
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/contact_info.php';
$school = school_apply_contact($school, $pdo ?? null);
require __DIR__ . '/../lib/admission_ack.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id    = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$token = trim((string) ($_GET['token'] ?? ''));

$isAdmin = !empty($_SESSION['admin_id']);

if (!$pdo || $id < 1) {
    http_response_code(404);
    echo 'Acknowledgement not found.';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM admission_enquiries WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo 'Acknowledgement not found.';
    exit;
}

$storedToken = (string) ($row['ack_token'] ?? '');

if (!$isAdmin) {
    if ($token === '' || $storedToken === '' || !hash_equals($storedToken, $token)) {
        http_response_code(403);
        echo 'Invalid or expired acknowledgement link.';
        exit;
    }
}

// Ensure older rows get a token for future public links
if ($storedToken === '') {
    $storedToken = bin2hex(random_bytes(16));
    $pdo->prepare('UPDATE admission_enquiries SET ack_token = ? WHERE id = ?')->execute([$storedToken, $id]);
    $row['ack_token'] = $storedToken;
}

$pdf = build_admission_ack_pdf($row, $school);
$filename = admission_application_no((int) $row['id'], $row['created_at'] ?? null) . '_acknowledgement.pdf';
$pdf->Output('D', $filename);
exit;
