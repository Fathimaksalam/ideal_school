<?php
/**
 * Public Website — Facilities section with sidebar navigation
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../lib/facilities.php';
require_once __DIR__ . '/../lib/content_blocks.php';

$menuItems = [];
$item = null;
$images = [];
$contentBlocks = [];
$slug = trim((string) ($_GET['slug'] ?? ''));

if ($pdo) {
    try {
        $menuItems = $pdo->query("
            SELECT *
            FROM facility_items
            WHERE is_active = 1
            ORDER BY sort_order ASC, id ASC
        ")->fetchAll();
    } catch (Throwable $e) {
        $menuItems = [];
    }
}

if ($slug === '' && !empty($menuItems)) {
    header('Location: /website/facility?slug=' . rawurlencode($menuItems[0]['slug']));
    exit;
}

foreach ($menuItems as $menuItem) {
    if ($menuItem['slug'] === $slug) {
        $item = $menuItem;
        break;
    }
}

if (!$item) {
    http_response_code(404);
    $pageTitle = 'Not Found';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="page-banner">
        <div class="container">
            <span class="hero-eyebrow">Facilities</span>
            <h1>Page Not Found</h1>
            <p>The facility you requested is unavailable.</p>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <a class="btn btn-primary" href="/">Back to Home</a>
        </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

if ($pdo) {
    try {
        $images = facility_load_images($pdo, (int) $item['id']);
        $contentBlocks = content_blocks_load($pdo, 'facility', (int) $item['id']);
    } catch (Throwable $e) {
        $images = [];
        $contentBlocks = [];
    }
}

$bannerPath = trim((string) ($item['banner_path'] ?? ''));
if ($bannerPath !== '' && !is_file(dirname(__DIR__) . $bannerPath)) {
    $bannerPath = '';
}

$pageTitle = $item['title'];
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner academic-banner<?= $bannerPath !== '' ? ' has-photo' : '' ?>">
    <?php if ($bannerPath !== ''): ?>
        <img class="page-banner-photo" src="<?= htmlspecialchars($bannerPath, ENT_QUOTES, 'UTF-8') ?>" alt="">
    <?php endif; ?>
    <div class="container">
        <span class="hero-eyebrow">Facilities</span>
        <h1><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <nav class="academic-breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <span aria-hidden="true">»</span>
            <a href="/website/facility">Facilities</a>
            <span aria-hidden="true">»</span>
            <span><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
    </div>
</section>

<section class="section academic-section">
    <div class="container academic-layout">
        <aside class="academic-sidebar reveal-left">
            <h2 class="academic-sidebar-title">Facilities</h2>
            <nav class="academic-side-nav" aria-label="Facility pages">
                <?php foreach ($menuItems as $menuItem): ?>
                    <?php $isActive = $menuItem['slug'] === $item['slug']; ?>
                    <a class="academic-side-link<?= $isActive ? ' is-active' : '' ?>"
                       href="/website/facility?slug=<?= rawurlencode($menuItem['slug']) ?>">
                        <span class="academic-side-icon">
                            <?= facility_icon_html($menuItem['slug'] ?? '') ?>
                        </span>
                        <span class="academic-side-label"><?= htmlspecialchars($menuItem['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>

        <article class="academic-main reveal">
            <header class="academic-main-head">
                <h2><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="title-accent"></div>
            </header>

            <?php
            $blocksHtml = content_blocks_render($contentBlocks, $item['body_content'] ?? null);
            $hasBody = $blocksHtml !== '';
            ?>
            <?php if ($hasBody): ?>
                <div class="academic-page-body cms-content">
                    <?= $blocksHtml ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($images)): ?>
                <div class="facility-gallery">
                    <h3 class="facility-gallery-title">Gallery</h3>
                    <div class="facility-gallery-grid">
                        <?php foreach ($images as $image): ?>
                            <figure class="facility-gallery-item">
                                <a href="<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                                    <img src="<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($image['caption'] !== null && $image['caption'] !== '' ? $image['caption'] : $item['title'], ENT_QUOTES, 'UTF-8') ?>"
                                         loading="lazy">
                                </a>
                                <?php if (!empty($image['caption'])): ?>
                                    <figcaption><?= htmlspecialchars($image['caption'], ENT_QUOTES, 'UTF-8') ?></figcaption>
                                <?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$hasBody && empty($images)): ?>
                <p class="academic-empty">Content for this facility will be updated soon. Please check back later or contact the school office.</p>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
