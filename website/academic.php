<?php
/**
 * Public Website — Academic section with sidebar navigation
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../lib/academics.php';
require_once __DIR__ . '/../lib/content_blocks.php';
require_once __DIR__ . '/../lib/urls.php';

$menuItems = [];
$item = null;
$files = [];
$contentBlocks = [];
$slug = trim((string) ($_GET['slug'] ?? ''));

if ($pdo) {
    try {
        $menuItems = $pdo->query("
            SELECT id, title, slug, icon_path, item_type, body_content, document_path, link_url, banner_path
            FROM academic_items
            WHERE is_active = 1
            ORDER BY sort_order ASC, id ASC
        ")->fetchAll();
    } catch (Throwable $e) {
        $menuItems = [];
    }
}

if ($slug === '' && !empty($menuItems)) {
    header('Location: /website/academic?slug=' . rawurlencode($menuItems[0]['slug']));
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
            <span class="hero-eyebrow">Academics</span>
            <h1>Page Not Found</h1>
            <p>The academic item you requested is unavailable.</p>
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
        $files = academic_load_files($pdo, (int) $item['id']);
        $contentBlocks = content_blocks_load($pdo, 'academic', (int) $item['id']);
    } catch (Throwable $e) {
        $files = [];
        $contentBlocks = [];
    }
}

// Legacy single document_path support
if (empty($files) && !empty($item['document_path'])) {
    $files[] = [
        'id' => 0,
        'label' => $item['title'],
        'file_path' => $item['document_path'],
        'sort_order' => 0,
    ];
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
        <span class="hero-eyebrow">Academics</span>
        <h1><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <nav class="academic-breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <span aria-hidden="true">»</span>
            <a href="/website/academic">Academics</a>
            <span aria-hidden="true">»</span>
            <span><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
    </div>
</section>

<section class="section academic-section">
    <div class="container academic-layout">
        <aside class="academic-sidebar reveal-left">
            <h2 class="academic-sidebar-title">Academics</h2>
            <button type="button" class="academic-side-toggle" aria-expanded="false" aria-controls="innerSideNav">
                <span class="academic-side-icon"><?= academic_icon_html($item['slug'] ?? '') ?></span>
                <span class="academic-side-toggle-label"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="academic-side-caret" aria-hidden="true"></span>
            </button>
            <nav class="academic-side-nav" id="innerSideNav" aria-label="Academic pages">
                <?php foreach ($menuItems as $menuItem): ?>
                    <?php $isActive = $menuItem['slug'] === $item['slug']; ?>
                    <a class="academic-side-link<?= $isActive ? ' is-active' : '' ?>"
                       href="/website/academic?slug=<?= rawurlencode($menuItem['slug']) ?>">
                        <span class="academic-side-icon">
                            <?= academic_icon_html($menuItem['slug'] ?? '') ?>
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

            <?php if (!empty($files)): ?>
                <div class="academic-downloads">
                    <p class="academic-download-intro"><?= $hasBody ? 'Downloads' : 'Download ' . htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="academic-download-list">
                        <?php foreach ($files as $file): ?>
                            <a class="academic-download-btn"
                               href="<?= htmlspecialchars($file['file_path'], ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank"
                               rel="noopener"
                               download>
                                <span><?= htmlspecialchars($file['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="academic-download-arrow" aria-hidden="true">↓</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (($item['item_type'] ?? '') === 'link' && !empty($item['link_url'])): ?>
                <div class="academic-link-cta">
                    <a class="btn btn-primary" href="<?= htmlspecialchars(ideal_clean_url($item['link_url']), ENT_QUOTES, 'UTF-8') ?>">
                        Continue to <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!$hasBody && empty($files) && empty($item['link_url'])): ?>
                <p class="academic-empty">Content for this section will be updated soon. Please check back later or contact the school office.</p>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
