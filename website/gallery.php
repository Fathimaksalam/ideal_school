<?php
/**
 * Public Website — Photo Gallery Page
 * Displays active gallery photos with category filters and a full-screen lightbox viewer.
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';

$photos     = [];
$categories = [];

if ($pdo) {
    try {
        $rows = $pdo->query("SELECT id, title, category, image_path FROM gallery_photos WHERE is_active = 1 ORDER BY sort_order ASC, id DESC")->fetchAll();
        foreach ($rows as $row) {
            if (!empty($row['image_path']) && is_file(dirname(__DIR__) . $row['image_path'])) {
                $photos[] = $row;
                $category = trim((string) ($row['category'] ?? ''));
                if ($category !== '') {
                    $categories[$category] = true;
                }
            }
        }
    } catch (Throwable $e) {
        $photos = [];
    }
}

$categoryList = array_keys($categories);
$pageTitle    = 'Photo Gallery';
require_once __DIR__ . '/../lib/page_banners.php';
$pageBanner = page_banner_path($pdo ?? null, 'gallery');
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner<?= $pageBanner !== '' ? ' has-photo' : '' ?>">
    <?= page_banner_photo_html($pageBanner) ?>
    <div class="container">
        <span class="hero-eyebrow">Campus Moments</span>
        <h1>Photo Gallery</h1>
        <p>Glimpses of campus life, celebrations, sports, and student activities at Ideal English Medium School.</p>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <?php if (empty($photos)): ?>
            <div class="card" style="text-align: center; padding: 3rem 1.5rem;">
                <h3>Gallery Coming Soon</h3>
                <p>School photos will appear here once uploaded from the Admin Panel.</p>
                <p style="margin-top: 1.25rem;"><a href="/" class="btn btn-primary">&larr; Back to Home</a></p>
            </div>
        <?php else: ?>
            <?php if (count($categoryList) > 1): ?>
                <div class="gallery-filters reveal" role="tablist" aria-label="Filter gallery by category">
                    <button type="button" class="filter-pill active" data-filter="all">All Photos</button>
                    <?php foreach ($categoryList as $cat): ?>
                        <button type="button" class="filter-pill" data-filter="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="photo-gallery-grid" id="photoGalleryGrid">
                <?php foreach ($photos as $idx => $photo): ?>
                    <?php
                    $photoCategory = trim((string) ($photo['category'] ?? ''));
                    $photoTitle = trim((string) ($photo['title'] ?? ''));
                    $photoAlt = $photoTitle !== '' ? $photoTitle : ($photoCategory !== '' ? $photoCategory : 'Gallery photo');
                    ?>
                    <figure class="photo-tile reveal" data-category="<?= htmlspecialchars($photoCategory, ENT_QUOTES, 'UTF-8') ?>" data-index="<?= $idx ?>" tabindex="0" role="button">
                        <img src="<?= htmlspecialchars($photo['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($photoAlt, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <figcaption class="photo-tile-caption">
                            <?php if ($photoCategory !== ''): ?>
                                <span class="photo-tile-cat"><?= htmlspecialchars($photoCategory, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <?php if ($photoTitle !== ''): ?>
                                <strong><?= htmlspecialchars($photoTitle, ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php endif; ?>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Full-Screen Lightbox Modal -->
<div id="lightboxModal" class="lightbox-backdrop" role="dialog" aria-modal="true" aria-label="Photo viewer">
    <button type="button" class="lightbox-btn lightbox-close" id="lbClose" aria-label="Close">&times;</button>
    <button type="button" class="lightbox-btn lightbox-prev" id="lbPrev" aria-label="Previous photo">&#8249;</button>
    <div class="lightbox-stage">
        <img id="lbImg" src="" alt="">
        <div class="lightbox-info">
            <span id="lbCat" class="photo-tile-cat"></span>
            <p id="lbTitle"></p>
        </div>
    </div>
    <button type="button" class="lightbox-btn lightbox-next" id="lbNext" aria-label="Next photo">&#8250;</button>
</div>

<script>
(function () {
    const tiles = Array.from(document.querySelectorAll('#photoGalleryGrid .photo-tile'));
    const filters = document.querySelectorAll('.filter-pill');
    const lb = document.getElementById('lightboxModal');
    const lbImg = document.getElementById('lbImg');
    const lbCat = document.getElementById('lbCat');
    const lbTitle = document.getElementById('lbTitle');
    const lbClose = document.getElementById('lbClose');
    const lbPrev = document.getElementById('lbPrev');
    const lbNext = document.getElementById('lbNext');

    let visibleTiles = tiles.slice();
    let currentIndex = 0;

    filters.forEach(btn => {
        btn.addEventListener('click', () => {
            filters.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const filter = btn.dataset.filter;
            visibleTiles = [];
            tiles.forEach(tile => {
                const match = filter === 'all' || tile.dataset.category === filter;
                tile.style.display = match ? '' : 'none';
                if (match) visibleTiles.push(tile);
            });
        });
    });

    function showPhoto(idx) {
        if (!visibleTiles.length) return;
        currentIndex = (idx + visibleTiles.length) % visibleTiles.length;
        const tile = visibleTiles[currentIndex];
        const img = tile.querySelector('img');
        const titleEl = tile.querySelector('strong');
        lbImg.src = img.src;
        lbImg.alt = img.alt;
        lbCat.textContent = tile.dataset.category || '';
        lbTitle.textContent = titleEl ? titleEl.textContent : '';
        lb.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        lb.classList.remove('open');
        document.body.style.overflow = '';
    }

    tiles.forEach(tile => {
        tile.addEventListener('click', () => {
            const idx = visibleTiles.indexOf(tile);
            if (idx !== -1) showPhoto(idx);
        });
        tile.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const idx = visibleTiles.indexOf(tile);
                if (idx !== -1) showPhoto(idx);
            }
        });
    });

    if (lbClose) lbClose.addEventListener('click', closeLightbox);
    if (lbPrev) lbPrev.addEventListener('click', () => showPhoto(currentIndex - 1));
    if (lbNext) lbNext.addEventListener('click', () => showPhoto(currentIndex + 1));
    if (lb) {
        lb.addEventListener('click', (e) => {
            if (e.target === lb) closeLightbox();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (!lb || !lb.classList.contains('open')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') showPhoto(currentIndex - 1);
        if (e.key === 'ArrowRight') showPhoto(currentIndex + 1);
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
