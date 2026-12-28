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
            <button type="button" class="academic-side-toggle" aria-expanded="false" aria-controls="innerSideNav">
                <span class="academic-side-icon"><?= facility_icon_html($item['slug'] ?? '') ?></span>
                <span class="academic-side-toggle-label"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="academic-side-caret" aria-hidden="true"></span>
            </button>
            <nav class="academic-side-nav" id="innerSideNav" aria-label="Facility pages">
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
                <div class="facility-gallery" data-inner-gallery>
                    <div class="facility-gallery-grid">
                        <?php foreach ($images as $index => $image): ?>
                            <?php
                            $caption = trim((string) ($image['caption'] ?? ''));
                            $alt = $caption !== '' ? $caption : $item['title'];
                            ?>
                            <figure class="facility-gallery-item">
                                <button type="button"
                                        class="facility-gallery-open"
                                        data-gallery-index="<?= (int) $index ?>"
                                        data-gallery-src="<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-gallery-alt="<?= htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') ?>"
                                        data-gallery-caption="<?= htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="View photo<?= $caption !== '' ? ': ' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') : '' ?>">
                                    <img src="<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') ?>"
                                         loading="lazy">
                                    <span class="facility-gallery-eye" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </span>
                                </button>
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

<?php if (!empty($images)): ?>
<div class="inner-lb" id="innerGalleryLightbox" hidden>
    <div class="inner-lb-top">
        <span class="inner-lb-count" id="innerLbCount">1 / 1</span>
        <div class="inner-lb-tools">
            <button type="button" class="inner-lb-tool" id="innerLbZoom" aria-label="Zoom photo">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/></svg>
            </button>
            <button type="button" class="inner-lb-tool" id="innerLbPlay" aria-label="Play slideshow">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
            </button>
            <button type="button" class="inner-lb-tool" id="innerLbFull" aria-label="Full screen">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H3v5M16 3h5v5M8 21H3v-5M21 16v5h-5"/></svg>
            </button>
            <button type="button" class="inner-lb-tool" id="innerLbGrid" aria-label="Show thumbnails">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M4 4h7v7H4zm9 0h7v7h-7zM4 13h7v7H4zm9 0h7v7h-7z"/></svg>
            </button>
            <button type="button" class="inner-lb-tool" id="innerLbClose" aria-label="Close">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
    <button type="button" class="inner-lb-nav inner-lb-prev" id="innerLbPrev" aria-label="Previous photo">&#8249;</button>
    <div class="inner-lb-stage">
        <img id="innerLbImg" src="" alt="">
        <p class="inner-lb-caption" id="innerLbCaption" hidden></p>
    </div>
    <button type="button" class="inner-lb-nav inner-lb-next" id="innerLbNext" aria-label="Next photo">&#8250;</button>
    <div class="inner-lb-thumbs" id="innerLbThumbs"></div>
</div>
<script src="/website/assets/js/inner-gallery.js?v=20261228gallery2"></script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
