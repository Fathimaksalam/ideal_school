<?php
/**
 * Public Website — Homepage
 * Content structure inspired by littleflowerschool.ac.in,
 * with a modern golden-yellow & deep-navy design.
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/leadership.php';
require_once __DIR__ . '/../lib/inspiration.php';
require_once __DIR__ . '/../lib/about.php';
require_once __DIR__ . '/../lib/star_of_month.php';
require_once __DIR__ . '/../lib/urls.php';
require_once __DIR__ . '/../lib/facilities.php';

// Load active hero banners, notices, leadership messages, events, achievements, and Star of the Month from MySQL (managed via Admin Panel)
$banners       = [];
$notices       = [];
$leaders       = [];
$events        = [];
$achievements  = [];
$stars         = [];
$announcements = [];
$facilityShowcase = [];
if ($pdo) {
    try {
        try {
            $bannerRows = $pdo->query("SELECT id, title, subtitle, media_type, image_path, video_path FROM hero_banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
        } catch (Throwable $e) {
            $bannerRows = $pdo->query("SELECT id, title, subtitle, image_path FROM hero_banners WHERE is_active = 1 AND image_path IS NOT NULL AND image_path <> '' ORDER BY sort_order ASC, id ASC")->fetchAll();
        }
        foreach ($bannerRows as $bannerRow) {
            $mediaType = (($bannerRow['media_type'] ?? 'image') === 'video') ? 'video' : 'image';
            $mediaPath = $mediaType === 'video'
                ? (string) ($bannerRow['video_path'] ?? '')
                : (string) ($bannerRow['image_path'] ?? '');
            if ($mediaPath === '' || !is_file(dirname(__DIR__) . $mediaPath)) {
                continue;
            }
            $bannerRow['media_type'] = $mediaType;
            $banners[] = $bannerRow;
        }
        $notices      = $pdo->query("SELECT id, message, link_url FROM notices WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
        $leaders      = $pdo->query("SELECT id, role_title, person_name, message, image_path FROM leadership WHERE is_active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
        $events       = $pdo->query("SELECT id, title, event_date, image_path FROM events WHERE is_active = 1 AND show_on_home = 1 ORDER BY sort_order ASC, id DESC")->fetchAll();
        $achievements = $pdo->query("SELECT id, student_name, student_class, achievement_title, marks, position, image_path FROM achievements WHERE is_active = 1 ORDER BY sort_order ASC, id DESC")->fetchAll();
    } catch (Throwable $e) {
        // Keep empty if tables are not yet ready
    }
    $stars = star_load_public($pdo);
    $facilityShowcase = facility_showcase_items($pdo);
    try {
        $announceRows = $pdo->query("SELECT id, title, image_path, link_url FROM announcements WHERE is_active = 1 AND image_path IS NOT NULL AND image_path <> '' ORDER BY sort_order ASC, id ASC")->fetchAll();
        foreach ($announceRows as $row) {
            $path = (string) ($row['image_path'] ?? '');
            if ($path !== '' && is_file(dirname(__DIR__) . $path)) {
                $announcements[] = $row;
            }
        }
    } catch (Throwable $e) {
        $announcements = [];
    }
}

if (empty($leaders)) {
    foreach ($school['leadership'] as $leader) {
        $leaders[] = [
            'role_title'  => $leader['role'],
            'person_name' => $leader['name'],
            'message'     => $leader['message'],
            'image_path'  => $leader['photo'],
        ];
    }
}

$pageTitle = 'Home';

require __DIR__ . '/includes/header.php';
?>

<!-- Full-Page Hero Banner -->
<section class="hero" id="hero">
    <div class="hero-slides" id="heroSlides">
        <?php if (!empty($banners)): ?>
            <?php foreach ($banners as $idx => $banner): ?>
                <?php
                $isVideo = ($banner['media_type'] ?? 'image') === 'video';
                $videoSrc = $isVideo ? (string) $banner['video_path'] : '';
                $videoType = str_ends_with(strtolower($videoSrc), '.webm') ? 'video/webm' : 'video/mp4';
                ?>
                <div class="hero-slide <?= $idx === 0 ? 'active' : '' ?><?= $isVideo ? ' hero-slide-video' : '' ?>"
                     data-title="<?= htmlspecialchars($banner['title'] ?: $school['hero']['title'], ENT_QUOTES, 'UTF-8') ?>"
                     data-subtitle="<?= htmlspecialchars($banner['subtitle'] ?: $school['hero']['subtitle'], ENT_QUOTES, 'UTF-8') ?>"
                     <?php if (!$isVideo): ?>
                     style="background-image: url('<?= htmlspecialchars($banner['image_path'], ENT_QUOTES, 'UTF-8') ?>');"
                     <?php endif; ?>>
                    <?php if ($isVideo): ?>
                        <video class="hero-video" muted playsinline preload="metadata" <?= $idx === 0 ? 'autoplay' : '' ?>>
                            <source src="<?= htmlspecialchars($videoSrc, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($videoType, ENT_QUOTES, 'UTF-8') ?>">
                        </video>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="hero-slide active"
                 style="background-image: url('<?= htmlspecialchars($school['hero']['image'], ENT_QUOTES, 'UTF-8') ?>');"></div>
        <?php endif; ?>
    </div>
    <div class="hero-overlay" aria-hidden="true"></div>

    <?php if (count($banners) > 1): ?>
        <div class="hero-dots" aria-label="Banner slides">
            <?php foreach ($banners as $idx => $banner): ?>
                <button type="button" class="hero-dot <?= $idx === 0 ? 'active' : '' ?>" data-slide="<?= $idx ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php
    $initialTitle    = !empty($banners[0]['title']) ? $banners[0]['title'] : $school['hero']['title'];
    $initialSubtitle = !empty($banners[0]['subtitle']) ? $banners[0]['subtitle'] : $school['hero']['subtitle'];
    ?>
    <div class="container hero-content">
        <div class="reveal">
            <span class="hero-eyebrow"><?= htmlspecialchars($school['hero']['eyebrow'], ENT_QUOTES, 'UTF-8') ?></span>
            <h1 id="heroTitle"><?= htmlspecialchars($initialTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="hero-subtitle" id="heroSubtitle"><?= htmlspecialchars($initialSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
            <div class="hero-actions">
                <a href="<?= htmlspecialchars($school['hero']['cta_primary']['href'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">
                    <?= htmlspecialchars($school['hero']['cta_primary']['label'], ENT_QUOTES, 'UTF-8') ?> &rarr;
                </a>
                <a href="<?= htmlspecialchars($school['hero']['cta_outline']['href'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">
                    <?= htmlspecialchars($school['hero']['cta_outline']['label'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </div>
    </div>

    <a href="#about" class="hero-scroll-btn" aria-label="Scroll down">&#8964;</a>
</section>

<?php if (!empty($notices)): ?>
<?php
// Repeat short notice lists so the ticker always fills the full screen width with no empty gap
$noticeRepeat = max(1, (int) ceil(6 / count($notices)));
?>
<!-- Slowly Scrolling Notice Bar (below Hero Banner) -->
<div class="notice-ticker" role="region" aria-label="School notices">
    <div class="notice-track">
        <?php for ($loop = 0; $loop < 2; $loop++): ?>
            <div class="notice-group" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
                <?php for ($r = 0; $r < $noticeRepeat; $r++): ?>
                    <?php foreach ($notices as $notice): ?>
                        <?php if (!empty($notice['link_url'])): ?>
                            <a href="<?= htmlspecialchars(ideal_clean_url($notice['link_url']), ENT_QUOTES, 'UTF-8') ?>" class="notice-item">
                                <span class="notice-dot"></span>
                                <?= htmlspecialchars($notice['message'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <span class="notice-item">
                                <span class="notice-dot"></span>
                                <?= htmlspecialchars($notice['message'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endfor; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($banners)): ?>
<script>
(function () {
    const slides = Array.from(document.querySelectorAll('#heroSlides .hero-slide'));
    const dots = document.querySelectorAll('.hero-dot');
    if (!slides.length) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const multi = slides.length > 1;
    let current = 0;
    let timer = null;
    let endedHandler = null;

    function videoOf(slide) {
        return slide ? slide.querySelector('.hero-video') : null;
    }

    function pauseVideos() {
        slides.forEach(function (slide) {
            const video = videoOf(slide);
            if (!video) return;
            video.pause();
        });
    }

    function playActive() {
        const video = videoOf(slides[current]);
        if (!video || reduceMotion) return;
        video.muted = true;
        video.loop = !multi;
        const playPromise = video.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(function () {});
        }
    }

    function clearSchedule() {
        clearTimeout(timer);
        const activeVideo = videoOf(slides[current]);
        if (activeVideo && endedHandler) {
            activeVideo.removeEventListener('ended', endedHandler);
        }
        endedHandler = null;
    }

    function scheduleNext() {
        clearSchedule();
        if (!multi) return;

        const video = videoOf(slides[current]);
        if (video && !reduceMotion) {
            endedHandler = function () {
                goTo(current + 1);
            };
            video.addEventListener('ended', endedHandler);
            timer = setTimeout(function () {
                goTo(current + 1);
            }, 45000);
            return;
        }

        timer = setTimeout(function () {
            goTo(current + 1);
        }, 5500);
    }

    function goTo(index) {
        clearSchedule();
        slides[current].classList.remove('active');
        if (dots[current]) dots[current].classList.remove('active');
        pauseVideos();

        current = (index + slides.length) % slides.length;
        slides[current].classList.add('active');
        if (dots[current]) dots[current].classList.add('active');

        const titleEl = document.getElementById('heroTitle');
        const subEl = document.getElementById('heroSubtitle');
        if (titleEl && slides[current].dataset.title) {
            titleEl.textContent = slides[current].dataset.title;
        }
        if (subEl && slides[current].dataset.subtitle) {
            subEl.textContent = slides[current].dataset.subtitle;
        }

        const video = videoOf(slides[current]);
        if (video) {
            try { video.currentTime = 0; } catch (e) {}
        }
        playActive();
        scheduleNext();
    }

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            goTo(parseInt(dot.dataset.slide, 10));
        });
    });

    playActive();
    scheduleNext();
})();
</script>
<?php endif; ?>

<!-- About Us -->
<section id="about" class="section">
    <div class="container">
        <?php
        $mainPhoto  = is_file(dirname(__DIR__) . '/media/about/about-1.jpg')
            ? '/media/about/about-1.jpg'
            : 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=900&q=80';
        $insetPhoto = is_file(dirname(__DIR__) . '/media/about/about-2.jpg')
            ? '/media/about/about-2.jpg'
            : 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=700&q=80';
        ?>
        <div class="about-modern">
            <!-- Left: Clean Overlapping Featured Photo + Gold Frame + Badge -->
            <div class="about-media reveal-left">
                <div class="about-badge">
                    <strong>Est. 2000</strong>
                    <span>25+ Years of Excellence</span>
                </div>
                <div class="about-main-photo">
                    <img src="<?= htmlspecialchars($mainPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="Students at Ideal English Medium School" loading="lazy">
                </div>
                <div class="about-inset-photo">
                    <img src="<?= htmlspecialchars($insetPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="Classroom at Ideal English Medium School" loading="lazy">
                </div>
            </div>

            <!-- Right: Clean Editorial Content + Highlighted Motto + Concise Bullets -->
            <div class="about-editorial reveal-right">
                <span class="section-kicker">About Us</span>
                <h2>Ideal English Medium School (IEMS)</h2>
                <div class="title-accent"></div>

                <blockquote class="about-motto">
                    &ldquo;<?= htmlspecialchars($school['about_us']['tagline'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
                </blockquote>

                <p>Ideal English Medium School (IEMS) is an unaided English Medium Upper Primary School recognised by the Government of Kerala, located at Padnekad in Hosdurg Sub-district, near Nileshwar. Established in 2000 by the Padnekad Muslim Educational Development Society (PMEDS), the school witnessed remarkable growth after coming under new management in 2016 led by the late V.K.P. Hameedali Haji, earning its upgradation to Upper Primary within three years.</p>
                <p>Today, we are dedicated to providing the right environment, guidance, and opportunities for every child to discover their unique potential, with the aspiration of growing into a High School in the near future.</p>

                <ul class="about-checklist">
                    <li><span class="check-icon">&#10003;</span> Recognised by the Government of Kerala (Est. 2000)</li>
                    <li><span class="check-icon">&#10003;</span> Focus on academic excellence, discipline &amp; creativity</li>
                    <li><span class="check-icon">&#10003;</span> Holistic student-centred learning &amp; leadership</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="home-stats-section" aria-label="School highlights">
    <div class="container">
        <div class="home-stats reveal">
            <div class="home-stat">
                <div class="home-stat-head">
                    <span class="home-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="5.1"/><path d="m8.7 13.3-1.5 7.2 4.8-2.1 4.8 2.1-1.5-7.2"/><path d="M12 6.7v4.6M9.9 9h4.2"/></svg>
                    </span>
                    <strong>25+ Years</strong>
                </div>
                <span>Educational legacy since 2000</span>
            </div>
            <div class="home-stat">
                <div class="home-stat-head">
                    <span class="home-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2 5.2 6.3v5.2c0 4.2 2.8 7.3 6.8 8.4 4-1.1 6.8-4.2 6.8-8.4V6.3L12 3.2z"/><path d="m9.1 12.1 2 2 3.9-4"/></svg>
                    </span>
                    <strong>Recognised</strong>
                </div>
                <span>Govt. English Medium Upper Primary School</span>
            </div>
            <div class="home-stat">
                <div class="home-stat-head">
                    <span class="home-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.1" r="3"/><path d="M5.6 19.1c.9-3.1 3.2-4.7 6.4-4.7s5.5 1.6 6.4 4.7"/><path d="M16.8 5.4c1.5.3 2.6 1.4 3 2.9"/><path d="M4.2 8.3c.4-1.5 1.5-2.6 3-2.9"/></svg>
                    </span>
                    <strong>Holistic Growth</strong>
                </div>
                <span>Academics, arts, sports and values</span>
            </div>
            <div class="home-stat">
                <div class="home-stat-head">
                    <span class="home-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.1"/><path d="M3.9 12h16.2"/><path d="M12 3.9c2.2 2.3 3.4 5.1 3.4 8.1s-1.2 5.8-3.4 8.1c-2.2-2.3-3.4-5.1-3.4-8.1s1.2-5.8 3.4-8.1z"/><path d="M6.2 7.4c1.7.8 3.7 1.2 5.8 1.2s4.1-.4 5.8-1.2M6.2 16.6c1.7-.8 3.7-1.2 5.8-1.2s4.1.4 5.8 1.2"/></svg>
                    </span>
                    <strong>Global Citizens</strong>
                </div>
                <span>Care, knowledge and excellence</span>
            </div>
        </div>
    </div>
</section>

<!-- Inspiration -->
<?php
$inspiration = $school['inspiration'] ?? [];
$inspPhotoSrc = inspiration_photo_src($inspiration);
$inspPhotoOk = $inspPhotoSrc !== '';
$inspParagraphs = inspiration_paragraphs($inspiration);
$inspHomeParagraphs = inspiration_home_paragraphs($inspiration);
$inspMoreUrl = inspiration_family_url();
$inspParagraphsJson = json_encode(
    $inspParagraphs,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<?php if (!empty($inspiration)): ?>
<section id="inspiration" class="section section-alt">
    <div class="container">
        <div class="inspiration-card reveal">
            <div class="inspiration-photo">
                <?php if ($inspPhotoOk): ?>
                    <img src="<?= htmlspecialchars($inspPhotoSrc, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($inspiration['name'] ?? 'Inspiration', ENT_QUOTES, 'UTF-8') ?>"
                         loading="lazy">
                <?php endif; ?>
            </div>
            <div class="inspiration-copy">
                <h2 class="inspiration-label"><?= htmlspecialchars($inspiration['title'] ?? 'Inspiration', ENT_QUOTES, 'UTF-8') ?></h2>
                <h3><?= htmlspecialchars($inspiration['name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                <?php if (!empty($inspiration['role'])): ?>
                    <p class="inspiration-role">
                        <?= htmlspecialchars($inspiration['role'], ENT_QUOTES, 'UTF-8') ?>
                        <?php if (!empty($inspiration['years'])): ?>
                            <span><?= htmlspecialchars($inspiration['years'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <div class="title-accent"></div>
                <?php if ($inspHomeParagraphs !== []): ?>
                    <div class="inspiration-message" id="inspiration-message">
                        <?php foreach ($inspHomeParagraphs as $paragraph): ?>
                            <p><?= htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endforeach; ?>
                    </div>
                    <script type="application/json" id="inspiration-paragraphs"><?= $inspParagraphsJson ?: '[]' ?></script>
                <?php endif; ?>
                <a class="desk-more-link inspiration-more-link" href="<?= htmlspecialchars($inspMoreUrl, ENT_QUOTES, 'UTF-8') ?>">View more</a>
            </div>
        </div>
    </div>
</section>
<?php if ($inspParagraphs !== []): ?>
<script>
(function () {
    var card = document.querySelector('#inspiration .inspiration-card');
    var photo = card ? card.querySelector('.inspiration-photo') : null;
    var copy = card ? card.querySelector('.inspiration-copy') : null;
    var message = document.getElementById('inspiration-message');
    var dataEl = document.getElementById('inspiration-paragraphs');
    if (!card || !photo || !copy || !message || !dataEl) return;

    var paragraphs = [];
    try { paragraphs = JSON.parse(dataEl.textContent || '[]'); } catch (e) { paragraphs = []; }
    paragraphs = paragraphs.filter(function (p) { return String(p || '').trim() !== ''; });
    if (!paragraphs.length) return;

    var fullText = paragraphs.join('\n\n');

    function stacked() {
        return window.matchMedia('(max-width: 960px)').matches;
    }

    function render(text, truncated) {
        var parts = String(text || '').split(/\n\n+/).filter(Boolean);
        message.innerHTML = '';
        parts.forEach(function (part, idx) {
            var p = document.createElement('p');
            var value = part;
            if (truncated && idx === parts.length - 1) {
                value = value.replace(/[.…]+$/, '') + '…';
            }
            p.textContent = value;
            message.appendChild(p);
        });
    }

    function clipAt(text, count) {
        if (count >= text.length) return text;
        var cut = text.slice(0, count).replace(/\s+\S*$/, '').trim();
        return cut || text.slice(0, count).trim();
    }

    function fits() {
        return message.scrollHeight <= message.clientHeight + 1;
    }

    function fitDesktop() {
        copy.style.height = '';
        message.style.maxHeight = '';
        var photoHeight = photo.getBoundingClientRect().height;
        if (photoHeight < 80) return;

        copy.style.height = photoHeight + 'px';
        render(fullText, false);
        if (fits()) return;

        var low = 40;
        var high = fullText.length;
        var best = clipAt(fullText, low);
        while (low <= high) {
            var mid = Math.floor((low + high) / 2);
            var candidate = clipAt(fullText, mid);
            render(candidate, candidate.length < fullText.length);
            if (fits()) {
                best = candidate;
                low = mid + 1;
            } else {
                high = mid - 1;
            }
        }
        render(best, best.length < fullText.length);
    }

    function fitMobile() {
        copy.style.height = '';
        render(paragraphs.slice(0, 2).join('\n\n'), paragraphs.length > 2);
    }

    function fit() {
        if (stacked()) fitMobile();
        else fitDesktop();
    }

    var img = photo.querySelector('img');
    if (img && !img.complete) img.addEventListener('load', fit);
    window.addEventListener('resize', fit);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
    fit();
})();
</script>
<?php endif; ?>
<?php endif; ?>

<!-- Vision & Mission (Navy Showcase Band — before Leadership) -->
<section id="vision-mission" class="mv-band">
    <div class="container">
        <div class="mv-split">
            <div class="mv-block reveal-left">
                <span class="mv-num">01</span>
                <h2>Our Vision</h2>
                <p><?= htmlspecialchars($school['vision'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="mv-divider" aria-hidden="true"></div>

            <div class="mv-block reveal-right">
                <span class="mv-num">02</span>
                <h2>Our Mission</h2>
                <p><?= htmlspecialchars($school['mission'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <p class="mv-closing reveal">
            &ldquo;<?= htmlspecialchars($school['about_us']['closing'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
        </p>
    </div>
</section>

<!-- Principal's Desk & Manager's Desk -->
<section id="leadership" class="section leadership-section">
    <div class="container">
        <div class="section-header reveal">
            <h2>Leadership</h2>
        </div>

        <div class="grid grid-2 desk-grid">
            <?php
            $deskMeta = leadership_desk_meta();
            $i = 0;
            foreach ($leaders as $leader):
                $i++;
                $role        = (string) ($leader['role_title'] ?? '');
                $meta        = $deskMeta[$role] ?? null;
                $photoPath   = leadership_photo_file($leader['image_path'] ?? '');
                $hasPhoto    = $photoPath !== null;
                $deskTitle   = $meta['title'] ?? preg_replace("/'s Desk$/i", '', $role);
                $personName  = trim((string) ($leader['person_name'] ?? ''));
                $displayName = $personName !== '' ? $personName : $deskTitle;
                $designation = $meta['designation'] ?? $role;
                $excerpt     = leadership_home_excerpt($leader['message'] ?? '');
                $moreUrl     = leadership_family_url($role);
                $deskSlug    = (string) ($meta['slug'] ?? '');
                $deskHeading = $role !== '' ? $role : $deskTitle;
            ?>
                <article class="desk-card<?= $deskSlug !== '' ? ' desk-card--' . htmlspecialchars($deskSlug, ENT_QUOTES, 'UTF-8') : '' ?> <?= $i % 2 === 1 ? 'reveal-left' : 'reveal-right' ?> reveal-delay-<?= min($i, 3) ?>">
                    <div class="desk-top">
                        <div class="desk-photo">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <span class="desk-photo-fallback"><?= htmlspecialchars(strtoupper(substr($displayName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="desk-main">
                            <h3><?= htmlspecialchars($deskHeading, ENT_QUOTES, 'UTF-8') ?></h3>
                            <div class="title-accent"></div>
                            <?php if ($excerpt !== ''): ?>
                                <p class="desk-excerpt"><?= htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <?php if ($moreUrl): ?>
                                <a class="desk-more-link" href="<?= htmlspecialchars($moreUrl, ENT_QUOTES, 'UTF-8') ?>">View more</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="desk-meta">
                        <strong><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if ($designation !== ''): ?>
                            <span><?= htmlspecialchars($designation, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($stars)): ?>
<!-- Star of the Month (managed via Admin Panel; hidden if none) -->
<section id="star-of-month" class="star-section">
    <div class="container">
        <canvas class="star-poppers" aria-hidden="true"></canvas>
        <div class="section-header reveal">
            <span class="section-kicker">Pride of Ideal</span>
            <h2>Star of the Month</h2>
            <p>Honouring the student who shines in discipline, manners, responsibility, and academic excellence</p>
        </div>

        <?php
        $starGroups = star_group_by_month($stars);
        $multipleStars = count($stars) > 1;
        $starIndex = 0;
        foreach ($starGroups as $groupMonth => $groupStars):
            $groupCount = count($groupStars);
        ?>
        <div class="star-group">
            <?php if ($multipleStars && $groupMonth !== ''): ?>
                <span class="star-month star-month-shared"><?= htmlspecialchars($groupMonth, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <div class="star-stage<?= $groupCount === 1 ? ' is-featured' : ($groupCount === 2 ? ' is-pair' : '') ?>">
            <?php foreach ($groupStars as $star): $starIndex++; ?>
                <?php
                $starName  = trim((string) ($star['student_name'] ?? ''));
                $starClass = trim((string) ($star['student_class'] ?? ''));
                $starMonth = star_display_month($star['month_label'] ?? '');
                $starPhoto = star_photo_file($star['image_path'] ?? null);
                ?>
                <article class="star-card reveal-scale reveal-delay-<?= min($starIndex, 3) ?>">
                    <?php if (!$multipleStars && $starMonth !== ''): ?>
                        <span class="star-month"><?= htmlspecialchars($starMonth, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <div class="star-frame">
                        <svg class="star-laurel" viewBox="0 0 54 190" aria-hidden="true">
                            <path d="M40 182c-10-30-14-68-8-108 3-20 9-38 16-54" fill="none" stroke="#d9a62c" stroke-width="2.4" stroke-linecap="round"/>
                            <path d="M34 28c-16 4-22 16-16 26 10-2 18-12 16-26z" fill="#f4c84d"/>
                            <path d="M28 52c-18 2-26 14-18 26 12-2 20-12 18-26z" fill="#e7b63a"/>
                            <path d="M24 78c-18 1-26 14-17 26 12-3 20-13 17-26z" fill="#f4c84d"/>
                            <path d="M24 104c-17 2-25 14-16 26 12-3 19-13 16-26z" fill="#e7b63a"/>
                            <path d="M28 130c-16 3-22 14-14 25 11-3 17-12 14-25z" fill="#f4c84d"/>
                            <path d="M34 154c-13 4-17 13-10 22 9-3 13-11 10-22z" fill="#e0ae32"/>
                        </svg>
                        <div class="star-photo">
                            <?php if ($starPhoto): ?>
                                <img src="<?= htmlspecialchars($starPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($starName, ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <span class="star-initials"><?= htmlspecialchars(star_initials($starName), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <svg class="star-laurel star-laurel-right" viewBox="0 0 54 190" aria-hidden="true">
                            <path d="M14 182c10-30 14-68 8-108-3-20-9-38-16-54" fill="none" stroke="#d9a62c" stroke-width="2.4" stroke-linecap="round"/>
                            <path d="M20 28c16 4 22 16 16 26-10-2-18-12-16-26z" fill="#f4c84d"/>
                            <path d="M26 52c18 2 26 14 18 26-12-2-20-12-18-26z" fill="#e7b63a"/>
                            <path d="M30 78c18 1 26 14 17 26-12-3-20-13-17-26z" fill="#f4c84d"/>
                            <path d="M30 104c17 2 25 14 16 26-12-3-19-13-16-26z" fill="#e7b63a"/>
                            <path d="M26 130c16 3 22 14 14 25-11-3-17-12-14-25z" fill="#f4c84d"/>
                            <path d="M20 154c13 4 17 13 10 22-9-3-13-11-10-22z" fill="#e0ae32"/>
                        </svg>
                    </div>
                    <div class="star-ribbon">
                        <div class="star-ribbon-banner">
                            <h3><?= htmlspecialchars($starName, ENT_QUOTES, 'UTF-8') ?></h3>
                            <?php if ($starClass !== ''): ?>
                                <p class="star-class"><?= htmlspecialchars($starClass, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>
                        <svg class="star-medal" viewBox="0 0 64 64" aria-hidden="true">
                            <polygon points="32,3 40.2,22.8 61.5,23.6 44.8,36.8 50.6,57.2 32,45.6 13.4,57.2 19.2,36.8 2.5,23.6 23.8,22.8" fill="#ffd56a" stroke="#d49a00" stroke-width="1.6" stroke-linejoin="round"/>
                            <polygon points="32,12 36.6,23.4 48.8,23.8 39.2,31.4 42.4,43.2 32,36.4 21.6,43.2 24.8,31.4 15.2,23.8 27.4,23.4" fill="#ffe9a3"/>
                        </svg>
                    </div>
                </article>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($events)): ?>
<!-- Upcoming Events (minimal cards — selected by Admin; hidden if none) -->
<section id="events" class="section section-alt events-home">
    <div class="container">
        <div class="section-header reveal">
            <span class="section-kicker">Campus Updates</span>
            <h2>Our Upcoming Events</h2>
            <p>Highlights and upcoming activities at Ideal English Medium School</p>
        </div>

        <div class="events-grid">
            <?php $i = 0; foreach ($events as $event): $i++; ?>
                <?php $hasImg = !empty($event['image_path']) && is_file(dirname(__DIR__) . $event['image_path']); ?>
                <a href="/website/event?id=<?= (int) $event['id'] ?>" class="event-card reveal reveal-delay-<?= min($i, 3) ?>">
                    <div class="event-card-media">
                        <?php if ($hasImg): ?>
                            <img src="<?= htmlspecialchars($event['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                        <?php else: ?>
                            <div class="event-card-fallback"><span>IEMS</span></div>
                        <?php endif; ?>
                    </div>
                    <div class="event-card-body">
                        <div><span class="event-card-date"><?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?></span></div>
                        <h3><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="event-card-more">View Details &rarr;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="events-home-cta reveal">
            <a href="/website/events" class="btn btn-primary">View All Events &rarr;</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Facilities & Features photo showcase -->
<section id="facilities" class="section facilities-section">
    <div class="container">
        <div class="section-header reveal">
            <span class="section-kicker">Campus Life</span>
            <h2>Facilities &amp; Features</h2>
            <p>Modern learning spaces and co-curricular opportunities for holistic growth</p>
        </div>

        <?php if (!empty($facilityShowcase)): ?>
            <div class="facility-showcase">
                <?php foreach ($facilityShowcase as $i => $facility): ?>
                    <a class="facility-tile reveal reveal-delay-<?= min($i + 1, 4) ?>"
                       href="<?= htmlspecialchars(facility_public_url($facility), ENT_QUOTES, 'UTF-8') ?>">
                        <img src="<?= htmlspecialchars($facility['cover'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($facility['title'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="lazy">
                        <span class="facility-tile-label"><?= htmlspecialchars($facility['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="facilities-grid">
                <?php $i = 0; foreach ($school['facilities'] as $facility): $i++; ?>
                    <article class="facility-item reveal reveal-delay-<?= min($i, 4) ?>">
                        <div class="facility-num">0<?= $i ?></div>
                        <div>
                            <h3><?= htmlspecialchars($facility['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($facility['description'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="section-cta reveal" style="margin-top: 1.75rem; text-align: center;">
            <a class="btn btn-primary" href="/website/facility">Explore All Facilities</a>
        </div>
    </div>
</section>

<?php if (!empty($achievements)): ?>
<!-- Achievements (managed via Admin Panel; hidden if none) -->
<section id="achievements" class="section section-alt achievements-section">
    <div class="container">
        <div class="section-header reveal">
            <span class="section-kicker">Pride of Ideal</span>
            <h2>Achievements</h2>
            <p>The awards and academic achievements that inspire us to work with greater dedication</p>
        </div>
    </div>

    <div class="achievers-strip" id="achieversStrip">
            <?php $i = 0; foreach ($achievements as $student): $i++; ?>
                <?php
                $photoPath = $student['image_path'] ?? '';
                $hasPhoto  = $photoPath !== '' && is_file(dirname(__DIR__) . $photoPath);
                $badges    = array_filter([
                    trim((string) ($student['marks'] ?? '')),
                    trim((string) ($student['position'] ?? '')),
                ]);
                $highlight = implode(' • ', $badges);
                $achLabel  = trim((string) ($student['achievement_title'] ?? ''));
                ?>
                <article class="achiever-card reveal-scale reveal-delay-<?= min($i, 4) ?>">
                    <div class="achiever-top">
                        <?php if ($achLabel !== ''): ?>
                            <span class="achiever-top-label"><?= htmlspecialchars($achLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <?php if ($highlight !== ''): ?>
                            <span class="achiever-top-highlight"><?= htmlspecialchars($highlight, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php elseif ($achLabel === ''): ?>
                            <span class="achiever-top-highlight">Pride of IEMS</span>
                        <?php endif; ?>
                    </div>

                    <div class="achiever-photo-wrap">
                        <div class="achiever-photo">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($student['student_name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="achiever-initials"><?= htmlspecialchars(strtoupper(substr((string) $student['student_name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="achiever-bottom">
                        <h3><?= htmlspecialchars($student['student_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if (!empty($student['student_class'])): ?>
                            <div class="achiever-class"><?= htmlspecialchars($student['student_class'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
    </div>
</section>

<script>
(function () {
    const strip = document.getElementById('achieversStrip');
    if (!strip) return;

    let paused = false;
    let rafId = null;
    let direction = 1;

    function updateLayout() {
        const overflows = strip.scrollWidth > strip.clientWidth + 4;
        strip.classList.toggle('is-centered', !overflows);
        return overflows;
    }

    function tick() {
        if (!paused && strip.scrollWidth > strip.clientWidth + 4) {
            strip.scrollLeft += 0.45 * direction;
            if (strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 1) {
                direction = -1;
            } else if (strip.scrollLeft <= 0) {
                direction = 1;
            }
        }
        rafId = requestAnimationFrame(tick);
    }

    strip.addEventListener('mouseenter', () => { paused = true; });
    strip.addEventListener('mouseleave', () => { paused = false; });
    strip.addEventListener('touchstart', () => { paused = true; }, { passive: true });
    strip.addEventListener('touchend', () => { paused = false; }, { passive: true });
    strip.addEventListener('wheel', (e) => {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX) && strip.scrollWidth > strip.clientWidth + 4) {
            e.preventDefault();
            strip.scrollLeft += e.deltaY;
        }
    }, { passive: false });

    window.addEventListener('resize', updateLayout);
    updateLayout();
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        rafId = requestAnimationFrame(tick);
    }
})();
</script>
<?php endif; ?>

<?php if (!empty($announcements)): ?>
<div class="announce-overlay" id="announceOverlay" role="dialog" aria-modal="true" aria-labelledby="announceTitle">
    <div class="announce-dialog">
        <p id="announceTitle" class="announce-sr">School announcements</p>
        <button type="button" class="announce-close" id="announceClose" aria-label="Close announcement">&times;</button>
        <?php if (count($announcements) > 1): ?>
            <button type="button" class="announce-nav announce-prev" id="announcePrev" aria-label="Previous announcement">&#8249;</button>
            <button type="button" class="announce-nav announce-next" id="announceNext" aria-label="Next announcement">&#8250;</button>
        <?php endif; ?>
        <div class="announce-frame">
            <?php foreach ($announcements as $idx => $item): ?>
                <?php
                $posterSrc = (string) $item['image_path'];
                $posterAlt = trim((string) ($item['title'] ?? '')) !== '' ? (string) $item['title'] : 'School announcement';
                $posterLink = ideal_clean_url($item['link_url'] ?? '');
                ?>
                <figure class="announce-slide<?= $idx === 0 ? ' is-active' : '' ?>" data-index="<?= $idx ?>">
                    <?php if ($posterLink !== ''): ?>
                        <a href="<?= htmlspecialchars($posterLink, ENT_QUOTES, 'UTF-8') ?>" class="announce-poster-link">
                            <img src="<?= htmlspecialchars($posterSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($posterAlt, ENT_QUOTES, 'UTF-8') ?>">
                        </a>
                    <?php else: ?>
                        <img src="<?= htmlspecialchars($posterSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($posterAlt, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </div>
        <?php if (count($announcements) > 1): ?>
            <div class="announce-count" id="announceCount">1 / <?= count($announcements) ?></div>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    const overlay = document.getElementById('announceOverlay');
    if (!overlay) return;

    const slides = Array.from(overlay.querySelectorAll('.announce-slide'));
    const closeBtn = document.getElementById('announceClose');
    const prevBtn = document.getElementById('announcePrev');
    const nextBtn = document.getElementById('announceNext');
    const countEl = document.getElementById('announceCount');
    let index = 0;

    function placeCloseButton() {
        if (!closeBtn || overlay.hidden) return;
        const img = overlay.querySelector('.announce-slide.is-active img');
        if (!img) return;
        const poster = img.getBoundingClientRect();
        if (!poster.width || !poster.height) return;

        const header = document.querySelector('.site-header');
        const headerBottom = header ? header.getBoundingClientRect().bottom : 90;
        const size = closeBtn.offsetWidth || 36;
        const gap = 8;
        const top = Math.min(
            Math.max(poster.top + gap, headerBottom + gap),
            window.innerHeight - size - gap
        );
        let left = poster.right + gap;
        if (left + size > window.innerWidth - gap) {
            left = poster.right - size - gap;
        }
        left = Math.max(gap, Math.min(left, window.innerWidth - size - gap));

        closeBtn.style.top = Math.round(top) + 'px';
        closeBtn.style.left = Math.round(left) + 'px';
        closeBtn.style.right = 'auto';
    }

    function show(nextIndex) {
        if (!slides.length) return;
        index = (nextIndex + slides.length) % slides.length;
        slides.forEach((slide, i) => slide.classList.toggle('is-active', i === index));
        if (countEl) countEl.textContent = (index + 1) + ' / ' + slides.length;
        placeCloseButton();
    }

    function closeOverlay() {
        overlay.hidden = true;
        document.body.classList.remove('announce-open');
    }

    document.body.classList.add('announce-open');
    overlay.querySelectorAll('.announce-slide img').forEach(function (img) {
        if (img.complete) return;
        img.addEventListener('load', placeCloseButton);
    });
    window.addEventListener('resize', placeCloseButton);
    placeCloseButton();
    closeBtn?.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        closeOverlay();
    });
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeOverlay();
    });
    prevBtn?.addEventListener('click', function (e) {
        e.stopPropagation();
        show(index - 1);
    });
    nextBtn?.addEventListener('click', function (e) {
        e.stopPropagation();
        show(index + 1);
    });
    document.addEventListener('keydown', function (e) {
        if (overlay.hidden) return;
        if (e.key === 'Escape') closeOverlay();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
