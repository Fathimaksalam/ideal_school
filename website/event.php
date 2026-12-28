<?php
/**
 * Public Website — Single Event Detail Page
 * Shows full description, cover image, and multi-image gallery.
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';

$eventId = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$event   = null;
$gallery = [];

if ($pdo && $eventId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$eventId]);
        $event = $stmt->fetch() ?: null;

        if ($event) {
            $gStmt = $pdo->prepare("SELECT image_path FROM event_images WHERE event_id = ? ORDER BY sort_order ASC, id ASC");
            $gStmt->execute([$eventId]);
            $gallery = $gStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Throwable $e) {
        $event = null;
    }
}

if (!$event) {
    http_response_code(404);
    $pageTitle = 'Event Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="card" style="text-align:center;padding:3rem 1.5rem;"><h2>Event Not Found</h2><p>This event may have been removed or hidden.</p><p style="margin-top:1.25rem;"><a href="/website/events" class="btn btn-primary">&larr; All Events</a></p></div></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $event['title'];
require_once __DIR__ . '/../lib/page_banners.php';
$pageBanner = page_banner_path($pdo ?? null, 'events');
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner<?= $pageBanner !== '' ? ' has-photo' : '' ?>">
    <?= page_banner_photo_html($pageBanner) ?>
    <div class="container">
        <span class="hero-eyebrow"><?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?></span>
        <h1><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><a href="/website/events" style="color: var(--gold); font-weight: 600;">&larr; Back to All Events</a></p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width: 920px;">
        <?php if (!empty($event['image_path']) && is_file(dirname(__DIR__) . $event['image_path'])): ?>
            <div class="event-detail-cover reveal">
                <img src="<?= htmlspecialchars($event['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
        <?php endif; ?>

        <div class="event-detail-content reveal">
            <span class="event-date"><?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?></span>
            <h2><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="title-accent"></div>
            <p><?= nl2br(htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8')) ?></p>
        </div>

        <?php if (!empty($gallery)): ?>
            <div class="event-gallery-section reveal">
                <h3>Event Gallery</h3>
                <div class="event-gallery-grid">
                    <?php foreach ($gallery as $imgPath): ?>
                        <?php if (is_file(dirname(__DIR__) . $imgPath)): ?>
                            <a href="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="event-gallery-item">
                                <img src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
