<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/../lib/star_of_month.php';

$bannerCount = 0;
$noticeCount = 0;
$announceCount = 0;
$leaderCount = 0;
$eventCount  = 0;
$achCount    = 0;
$starCount   = 0;
$galCount    = 0;
$aboutCount  = 0;
$staffCount  = 0;
$staffAdminUrl = '/admin/about';
$academicCount = 0;
$facilityCount = 0;
$socialCount = 0;
$enqCount    = 0;
$msgCount    = 0;
$starRows    = [];
if ($pdo) {
    $bannerCount = (int) $pdo->query("SELECT COUNT(*) FROM hero_banners WHERE is_active = 1")->fetchColumn();
    $noticeCount = (int) $pdo->query("SELECT COUNT(*) FROM notices WHERE is_active = 1")->fetchColumn();
    try {
        $announceCount = (int) $pdo->query("SELECT COUNT(*) FROM announcements WHERE is_active = 1 AND image_path IS NOT NULL AND image_path <> ''")->fetchColumn();
    } catch (Throwable $e) {
        $announceCount = 0;
    }
    $leaderCount = (int) $pdo->query("SELECT COUNT(*) FROM leadership WHERE is_active = 1")->fetchColumn();
    $eventCount  = (int) $pdo->query("SELECT COUNT(*) FROM events WHERE is_active = 1")->fetchColumn();
    $achCount    = (int) $pdo->query("SELECT COUNT(*) FROM achievements WHERE is_active = 1")->fetchColumn();
    try {
        $starCount = (int) $pdo->query("SELECT COUNT(*) FROM star_of_month WHERE is_active = 1")->fetchColumn();
        $starRows = $pdo->query("SELECT student_name, student_class, month_label, image_path FROM star_of_month WHERE is_active = 1 ORDER BY sort_order ASC, id DESC LIMIT 4")->fetchAll();
    } catch (Throwable $e) {
        $starCount = 0;
        $starRows = [];
    }
    $galCount    = (int) $pdo->query("SELECT COUNT(*) FROM gallery_photos WHERE is_active = 1")->fetchColumn();
    try {
        $aboutCount = (int) $pdo->query("SELECT COUNT(*) FROM about_items WHERE is_active = 1")->fetchColumn();
    } catch (Throwable $e) {
        $aboutCount = 0;
    }
    try {
        $staffCount = (int) $pdo->query("SELECT COUNT(*) FROM staff_members WHERE is_active = 1")->fetchColumn();
    } catch (Throwable $e) {
        $staffCount = 0;
    }
    $staffAdminUrl = '/admin/about';
    try {
        $aboutStaffId = (int) $pdo->query("SELECT id FROM about_items WHERE slug = 'teaching-staff' LIMIT 1")->fetchColumn();
        if ($aboutStaffId > 0) {
            $staffAdminUrl = '/admin/about?edit=' . $aboutStaffId;
        }
    } catch (Throwable $e) {
        $staffAdminUrl = '/admin/about';
    }
    try {
        $academicCount = (int) $pdo->query("SELECT COUNT(*) FROM academic_items WHERE is_active = 1")->fetchColumn();
    } catch (Throwable $e) {
        $academicCount = 0;
    }
    try {
        $facilityCount = (int) $pdo->query("SELECT COUNT(*) FROM facility_items WHERE is_active = 1")->fetchColumn();
    } catch (Throwable $e) {
        $facilityCount = 0;
    }
    try {
        $socialCount = (int) $pdo->query("SELECT COUNT(*) FROM social_links WHERE is_active = 1 AND url IS NOT NULL AND url <> ''")->fetchColumn();
    } catch (Throwable $e) {
        $socialCount = 0;
    }
    $enqCount    = (int) $pdo->query("SELECT COUNT(*) FROM admission_enquiries WHERE status = 'new'")->fetchColumn();
    try {
        $msgCount = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn();
    } catch (Throwable $e) {
        $msgCount = 0;
    }
}

$adminPage  = 'dashboard';
$adminTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="page-lead">A live view of what is published on the website. Open any card to manage it.</p>
    </div>
</div>

<div class="dash-attention">
    <a href="/admin/enquiries" class="dash-attention-card<?= $enqCount > 0 ? ' is-hot' : '' ?>">
        <strong><?= $enqCount ?></strong>
        <span>New admission enquiries</span>
    </a>
    <a href="/admin/messages" class="dash-attention-card<?= $msgCount > 0 ? ' is-hot' : '' ?>">
        <strong><?= $msgCount ?></strong>
        <span>New contact messages</span>
    </a>
</div>

<?php if ($starRows): ?>
<div class="card dash-stars-card">
    <div class="dash-card-head">
        <h2>Star of the Month</h2>
        <a href="/admin/star_of_month">Manage stars</a>
    </div>
    <div class="dash-stars">
        <?php foreach ($starRows as $star): ?>
            <?php $starPhoto = star_photo_file($star['image_path'] ?? null); ?>
            <article class="dash-star">
                <?php if ($starPhoto): ?>
                    <img src="<?= htmlspecialchars($starPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $star['student_name'], ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                    <span class="dash-star-initials"><?= htmlspecialchars(star_initials((string) $star['student_name']), ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <div>
                    <strong><?= htmlspecialchars((string) $star['student_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars(trim((string) $star['student_class'] . ' · ' . (string) $star['month_label'], ' ·'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="stats-grid">
    <a class="stat-card" href="/admin/banners">
        <strong><?= $bannerCount ?></strong>
        <span>Active Hero Banners</span>
    </a>
    <a class="stat-card" href="/admin/notices">
        <strong><?= $noticeCount ?></strong>
        <span>Active Scrolling Notices</span>
    </a>
    <a class="stat-card" href="/admin/announcements">
        <strong><?= $announceCount ?></strong>
        <span>Active Announcements</span>
    </a>
    <a class="stat-card" href="/admin/leadership">
        <strong><?= $leaderCount ?></strong>
        <span>Active Leadership Messages</span>
    </a>
    <a class="stat-card" href="<?= htmlspecialchars($staffAdminUrl, ENT_QUOTES, 'UTF-8') ?>">
        <strong><?= $staffCount ?></strong>
        <span>Active Staff Profiles</span>
    </a>
    <a class="stat-card" href="/admin/events">
        <strong><?= $eventCount ?></strong>
        <span>Active Upcoming Events</span>
    </a>
    <a class="stat-card" href="/admin/achievements">
        <strong><?= $achCount ?></strong>
        <span>Active Achievements</span>
    </a>
    <a class="stat-card" href="/admin/star_of_month">
        <strong><?= $starCount ?></strong>
        <span>Active Star of the Month</span>
    </a>
    <a class="stat-card" href="/admin/gallery">
        <strong><?= $galCount ?></strong>
        <span>Gallery Photos</span>
    </a>
    <a class="stat-card" href="/admin/about">
        <strong><?= $aboutCount ?></strong>
        <span>About Menu Items</span>
    </a>
    <a class="stat-card" href="/admin/academics">
        <strong><?= $academicCount ?></strong>
        <span>Academic Menu Items</span>
    </a>
    <a class="stat-card" href="/admin/facilities">
        <strong><?= $facilityCount ?></strong>
        <span>Facility Menu Items</span>
    </a>
    <a class="stat-card" href="/admin/social_links">
        <strong><?= $socialCount ?></strong>
        <span>Footer Social Links</span>
    </a>
    <a class="stat-card" href="/admin/contact_info">
        <strong>Edit</strong>
        <span>Contact Info</span>
    </a>
    <a class="stat-card" href="/admin/account">
        <strong>Edit</strong>
        <span>Change Password</span>
    </a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
