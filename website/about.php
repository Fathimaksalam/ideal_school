<?php
/**
 * Public Website — About & IEMS Family sections with sidebar navigation
 * Clean URLs: /website/about/ideal-school  |  /website/about/iems-family/manager
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../lib/about.php';
require_once __DIR__ . '/../lib/content_blocks.php';
require_once __DIR__ . '/../lib/leadership.php';
require_once __DIR__ . '/../lib/staff.php';
require_once __DIR__ . '/../lib/inspiration.php';
require_once __DIR__ . '/../lib/urls.php';

[$routeGroup, $routePage, $needsLegacyRedirect] = about_resolve_route();

if ($needsLegacyRedirect) {
    header('Location: ' . about_legacy_redirect_url($routeGroup, $routePage), true, 301);
    exit;
}

$requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
if (preg_match('#/website/about(?:\.php)?$#i', $requestPath) && $routePage === '' && $routeGroup === ABOUT_GROUP_MAIN && ($pathInfo = trim((string) ($_SERVER['PATH_INFO'] ?? ''), '/')) === '') {
    $firstMain = ($pdo ? about_first_main_slug($pdo) : null) ?? about_first_main_slug_fallback();
    header('Location: ' . about_page_path_url($firstMain, ABOUT_GROUP_MAIN), true, 302);
    exit;
}

$item = null;
$files = [];
$contentBlocks = [];
$menuItems = [];

if ($pdo) {
    if ($routeGroup === ABOUT_GROUP_IEMS_FAMILY && $routePage === '') {
        $familyItems = about_load_group_items($pdo, ABOUT_GROUP_IEMS_FAMILY);
        $routePage = $familyItems[0]['slug'] ?? 'manager';
        header('Location: ' . about_page_path_url($routePage, ABOUT_GROUP_IEMS_FAMILY), true, 302);
        exit;
    }

    if ($routeGroup === ABOUT_GROUP_MAIN && $routePage === '') {
        $firstMain = about_first_main_slug($pdo) ?? about_first_main_slug_fallback();
        header('Location: ' . about_page_path_url($firstMain, ABOUT_GROUP_MAIN), true, 302);
        exit;
    }

    if ($routePage !== '') {
        try {
            $stmt = $pdo->prepare("
                SELECT id, title, slug, menu_group, item_type, body_content, banner_path, document_path, link_url
                FROM about_items
                WHERE slug = ? AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$routePage]);
            $item = $stmt->fetch() ?: null;
        } catch (Throwable $e) {
            $item = null;
        }
    }
}

// Family page requested on a main URL path → correct location
if ($item && ($item['menu_group'] ?? ABOUT_GROUP_MAIN) === ABOUT_GROUP_IEMS_FAMILY
    && $routeGroup === ABOUT_GROUP_MAIN && $routePage !== '') {
    header('Location: ' . about_page_path_url($routePage, ABOUT_GROUP_IEMS_FAMILY), true, 302);
    exit;
}

if (!$item) {
    http_response_code(404);
    $pageTitle = 'Not Found';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="page-banner">
        <div class="container">
            <span class="hero-eyebrow">About</span>
            <h1>Page Not Found</h1>
            <p>The About page you requested is unavailable.</p>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <a class="btn btn-primary" href="<?= htmlspecialchars(about_index_url(), ENT_QUOTES, 'UTF-8') ?>">Back to About</a>
        </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$activeGroup = (string) ($item['menu_group'] ?? ABOUT_GROUP_MAIN);
if ($pdo) {
    $menuItems = about_sidebar_nav_items($pdo, $activeGroup);
}

if ($pdo) {
    try {
        $files = about_load_files($pdo, (int) $item['id']);
        $contentBlocks = content_blocks_load($pdo, 'about', (int) $item['id']);
    } catch (Throwable $e) {
        $files = [];
        $contentBlocks = [];
    }
}

if (empty($files) && !empty($item['document_path'])) {
    $files[] = [
        'id' => 0,
        'label' => $item['title'],
        'file_path' => $item['document_path'],
        'sort_order' => 0,
    ];
}

$sidebarTitle = about_group_label($activeGroup);
$isFamily = $activeGroup === ABOUT_GROUP_IEMS_FAMILY;
$leaderRole = leadership_role_from_slug($item['slug'] ?? '');
$leaderProfile = $leaderRole ? leadership_load_by_role($pdo, $leaderRole) : null;
$staffType = staff_type_from_slug((string) ($item['slug'] ?? ''));
$staffMembers = ($staffType && $pdo) ? staff_load_public($pdo, $staffType) : [];
$staffGroups = staff_group_by_section($staffMembers);
$staffHtml = $staffMembers !== [] ? staff_directory_html($staffGroups) : '';
$isInspirationPage = (($item['slug'] ?? '') === 'inspiration');
$inspiration = $school['inspiration'] ?? [];
$inspPhotoSrc = $isInspirationPage ? inspiration_photo_src($inspiration) : '';
$inspParagraphs = $isInspirationPage ? inspiration_paragraphs($inspiration) : [];
$pageTitle = $item['title'];
require __DIR__ . '/includes/header.php';

$firstMainSlug = ($pdo ? about_first_main_slug($pdo) : null) ?? about_first_main_slug_fallback();
$aboutHubUrl = about_page_path_url($firstMainSlug, ABOUT_GROUP_MAIN);
$bannerPath = trim((string) ($item['banner_path'] ?? ''));
if ($bannerPath !== '' && !is_file(dirname(__DIR__) . $bannerPath)) {
    $bannerPath = '';
}
?>

<section class="page-banner academic-banner<?= $bannerPath !== '' ? ' has-photo' : '' ?>">
    <?php if ($bannerPath !== ''): ?>
        <img class="page-banner-photo" src="<?= htmlspecialchars($bannerPath, ENT_QUOTES, 'UTF-8') ?>" alt="">
    <?php endif; ?>
    <div class="container">
        <span class="hero-eyebrow"><?= htmlspecialchars($sidebarTitle, ENT_QUOTES, 'UTF-8') ?></span>
        <h1><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <nav class="academic-breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a>
            <span aria-hidden="true">»</span>
            <?php if ($isFamily): ?>
                <a href="<?= htmlspecialchars($aboutHubUrl, ENT_QUOTES, 'UTF-8') ?>">About</a>
                <span aria-hidden="true">»</span>
                <a href="<?= htmlspecialchars(about_family_hub_url(), ENT_QUOTES, 'UTF-8') ?>">IEMS Family</a>
                <span aria-hidden="true">»</span>
                <span><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php else: ?>
                <a href="<?= htmlspecialchars($aboutHubUrl, ENT_QUOTES, 'UTF-8') ?>">About</a>
                <span aria-hidden="true">»</span>
                <span><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </nav>
    </div>
</section>

<section class="section academic-section">
    <div class="container academic-layout">
        <aside class="academic-sidebar reveal-left">
            <h2 class="academic-sidebar-title"><?= htmlspecialchars($sidebarTitle, ENT_QUOTES, 'UTF-8') ?></h2>
            <button type="button" class="academic-side-toggle" aria-expanded="false" aria-controls="innerSideNav">
                <span class="academic-side-icon"><?= about_icon_html($item['slug'] ?? '') ?></span>
                <span class="academic-side-toggle-label"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="academic-side-caret" aria-hidden="true"></span>
            </button>
            <nav class="academic-side-nav" id="innerSideNav" aria-label="<?= htmlspecialchars($sidebarTitle, ENT_QUOTES, 'UTF-8') ?> pages">
                <?php foreach ($menuItems as $menuItem): ?>
                    <?php
                    $isHub = ($menuItem['item_type'] ?? '') === 'hub' || ($menuItem['slug'] ?? '') === 'iems-family';
                    $isActive = !$isHub && ($menuItem['slug'] ?? '') === ($item['slug'] ?? '');
                    ?>
                    <a class="academic-side-link<?= $isActive ? ' is-active' : '' ?>"
                       href="<?= htmlspecialchars(about_public_url($menuItem), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="academic-side-icon">
                            <?= about_icon_html($menuItem['slug'] ?? '') ?>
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
            $renderBlocks = $contentBlocks;
            if ($staffType && $staffHtml !== '') {
                $renderBlocks = staff_intro_blocks($contentBlocks);
            }
            $blocksHtml = content_blocks_render($renderBlocks, $leaderProfile ? null : ($item['body_content'] ?? null));
            $hasBody = $blocksHtml !== '' || $staffHtml !== '';
            $leaderMessage = trim((string) ($leaderProfile['message'] ?? '')) !== ''
                ? (string) $leaderProfile['message']
                : (string) ($item['body_content'] ?? '');
            $leaderParagraphs = leadership_paragraphs($leaderMessage);
            $leaderMeta = $leaderRole ? (leadership_desk_meta()[$leaderRole] ?? null) : null;
            $leaderPhoto = $leaderProfile ? leadership_photo_file($leaderProfile['image_path'] ?? '') : null;
            $leaderName = trim((string) ($leaderProfile['person_name'] ?? $item['title'] ?? ''));
            if ($leaderName === '') {
                $leaderName = (string) ($item['title'] ?? '');
            }
            $leaderDesignation = $leaderMeta['designation'] ?? '';
            ?>

            <?php if ($isInspirationPage && !empty($inspiration)): ?>
                <?php
                $inspParagraphsJson = json_encode(
                    $inspParagraphs,
                    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                );
                ?>
                <div class="inspiration-full" id="inspiration-full">
                    <?php if ($inspPhotoSrc !== ''): ?>
                        <div class="inspiration-full-photo">
                            <img src="<?= htmlspecialchars($inspPhotoSrc, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($inspiration['name'] ?? 'Our Inspiration', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    <?php endif; ?>
                    <div class="inspiration-full-copy">
                        <h3><?= htmlspecialchars($inspiration['name'] ?? $item['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if (!empty($inspiration['role'])): ?>
                            <p class="inspiration-role">
                                <?= htmlspecialchars($inspiration['role'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($inspiration['years'])): ?>
                                    <span><?= htmlspecialchars($inspiration['years'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <div class="academic-page-body cms-content family-profile-body inspiration-full-message" id="inspiration-full-message">
                            <?php foreach ($inspParagraphs as $paragraph): ?>
                                <p><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($inspParagraphs !== []): ?>
                            <script type="application/json" id="inspiration-full-paragraphs"><?= $inspParagraphsJson ?: '[]' ?></script>
                        <?php endif; ?>
                    </div>
                    <div class="academic-page-body cms-content family-profile-body inspiration-full-continue" id="inspiration-full-continue" hidden></div>
                </div>
            <?php elseif ($leaderRole && $leaderProfile): ?>
                <?php
                $leaderParagraphsJson = json_encode(
                    $leaderParagraphs,
                    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                );
                $leaderPhotoSrc = '';
                if ($leaderPhoto) {
                    $leaderPhotoFile = dirname(__DIR__) . $leaderPhoto;
                    $leaderPhotoSrc = $leaderPhoto . (is_file($leaderPhotoFile) ? '?v=' . filemtime($leaderPhotoFile) : '');
                }
                ?>
                <div class="inspiration-full" id="inspiration-full">
                    <div class="inspiration-full-photo inspiration-full-photo--portrait<?= ($item['slug'] ?? '') === 'principal' ? ' inspiration-full-photo--principal' : '' ?>">
                        <?php if ($leaderPhotoSrc !== ''): ?>
                            <img src="<?= htmlspecialchars($leaderPhotoSrc, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($leaderName, ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <span class="inspiration-full-fallback"><?= htmlspecialchars(strtoupper(substr($leaderName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="inspiration-full-copy">
                        <h3><?= htmlspecialchars($leaderName, ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if ($leaderDesignation !== ''): ?>
                            <p class="inspiration-role"><?= htmlspecialchars($leaderDesignation, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <?php if ($leaderParagraphs !== []): ?>
                            <div class="academic-page-body cms-content family-profile-body inspiration-full-message" id="inspiration-full-message">
                                <?php foreach ($leaderParagraphs as $paragraph): ?>
                                    <p><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endforeach; ?>
                            </div>
                            <script type="application/json" id="inspiration-full-paragraphs"><?= $leaderParagraphsJson ?: '[]' ?></script>
                        <?php endif; ?>
                    </div>
                    <div class="academic-page-body cms-content family-profile-body inspiration-full-continue" id="inspiration-full-continue" hidden></div>
                </div>
                <?php
                $managerNote = (($item['slug'] ?? '') === 'manager')
                    ? trim((string) ($item['body_content'] ?? ''))
                    : '';
                ?>
                <?php if ($managerNote !== ''): ?>
                    <div class="academic-page-body cms-content manager-note">
                        <h3 class="cms-block cms-heading">The Management</h3>
                        <?php foreach (preg_split("/\n\s*\n/", $managerNote) ?: [] as $managerParagraph): ?>
                            <?php if (trim($managerParagraph) !== ''): ?>
                                <div class="cms-block cms-paragraph"><?= nl2br(htmlspecialchars(trim($managerParagraph), ENT_QUOTES, 'UTF-8')) ?></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php elseif ($hasBody): ?>
                <?php if ($blocksHtml !== ''): ?>
                    <div class="academic-page-body cms-content">
                        <?= $blocksHtml ?>
                    </div>
                <?php endif; ?>
                <?php if ($staffHtml !== ''): ?>
                    <?= $staffHtml ?>
                <?php endif; ?>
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

            <?php if (!$isInspirationPage && !$leaderProfile && !$hasBody && empty($files) && empty($item['link_url'])): ?>
                <p class="academic-empty">Content for this section will be updated soon. Please check back later or contact the school office.</p>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php if ((!empty($isInspirationPage) && !empty($inspParagraphs)) || (!empty($leaderRole) && !empty($leaderProfile) && !empty($leaderParagraphs))): ?>
<script>
(function () {
    var layout = document.getElementById('inspiration-full');
    var photo = layout ? layout.querySelector('.inspiration-full-photo') : null;
    var copy = layout ? layout.querySelector('.inspiration-full-copy') : null;
    var message = document.getElementById('inspiration-full-message');
    var continued = document.getElementById('inspiration-full-continue');
    var dataEl = document.getElementById('inspiration-full-paragraphs');
    if (!layout || !copy || !message || !continued || !dataEl) return;

    var paragraphs = [];
    try { paragraphs = JSON.parse(dataEl.textContent || '[]'); } catch (e) { paragraphs = []; }
    paragraphs = paragraphs.filter(function (p) { return String(p || '').trim() !== ''; });
    if (!paragraphs.length) return;

    var fullText = paragraphs.join('\n\n');

    function stacked() {
        return window.matchMedia('(max-width: 960px)').matches || !photo;
    }

    function renderInto(el, text) {
        var parts = String(text || '').split(/\n\n+/).filter(Boolean);
        el.innerHTML = '';
        parts.forEach(function (part) {
            var p = document.createElement('p');
            p.textContent = part;
            el.appendChild(p);
        });
    }

    function clipAt(text, count) {
        if (count >= text.length) return text;
        var cut = text.slice(0, count).replace(/\s+\S*$/, '').trim();
        return cut || text.slice(0, count).trim();
    }

    function setContinue(text) {
        if (!text) {
            continued.innerHTML = '';
            continued.hidden = true;
            return;
        }
        continued.hidden = false;
        renderInto(continued, text);
    }

    function fits() {
        return message.scrollHeight <= message.clientHeight + 1;
    }

    function fitClipped(text) {
        var low = 20;
        var high = text.length;
        var best = clipAt(text, Math.min(low, text.length));
        while (low <= high) {
            var mid = Math.floor((low + high) / 2);
            var candidate = clipAt(text, mid);
            renderInto(message, candidate);
            if (fits()) {
                best = candidate;
                low = mid + 1;
            } else {
                high = mid - 1;
            }
        }
        return best;
    }

    function fitDesktop() {
        copy.style.height = '';
        var photoHeight = photo.getBoundingClientRect().height;
        if (photoHeight < 80) return;

        copy.style.height = photoHeight + 'px';
        renderInto(message, fullText);
        if (fits()) {
            setContinue('');
            return;
        }

        var fitted = fitClipped(fullText);
        renderInto(message, fitted);
        var rest = fitted.length < fullText.length ? fullText.slice(fitted.length).replace(/^\s+/, '') : '';
        setContinue(rest);
    }

    function fitMobile() {
        copy.style.height = '';
        renderInto(message, fullText);
        setContinue('');
    }

    function fit() {
        if (stacked()) fitMobile();
        else fitDesktop();
    }

    var img = photo ? photo.querySelector('img') : null;
    if (img && !img.complete) img.addEventListener('load', fit);
    window.addEventListener('resize', fit);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
    fit();
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>