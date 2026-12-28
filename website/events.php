<?php
/**
 * Public Website — All Events Listing Page
 * Clicking any event opens a full detail modal (cover image, full description, multi-image gallery)
 * right on the same page with a close button.
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';

$events      = [];
$galleryByEv = [];

if ($pdo) {
    try {
        $events = $pdo->query("SELECT id, title, event_date, description, image_path FROM events WHERE is_active = 1 ORDER BY sort_order ASC, id DESC")->fetchAll();
        $gRows  = $pdo->query("SELECT event_id, image_path FROM event_images ORDER BY sort_order ASC, id ASC")->fetchAll();
        foreach ($gRows as $row) {
            $galleryByEv[(int) $row['event_id']][] = $row['image_path'];
        }
    } catch (Throwable $e) {
        $events = [];
    }
}

$eventsPayload = [];
foreach ($events as $ev) {
    $id      = (int) $ev['id'];
    $hasImg  = !empty($ev['image_path']) && is_file(dirname(__DIR__) . $ev['image_path']);
    $gallery = [];
    foreach ($galleryByEv[$id] ?? [] as $gPath) {
        if (is_file(dirname(__DIR__) . $gPath)) {
            $gallery[] = $gPath;
        }
    }
    $eventsPayload[$id] = [
        'title'       => $ev['title'],
        'date'        => $ev['event_date'],
        'description' => $ev['description'],
        'cover'       => $hasImg ? $ev['image_path'] : '',
        'gallery'     => $gallery,
    ];
}

$pageTitle = 'Events & Notices';
require_once __DIR__ . '/../lib/page_banners.php';
$pageBanner = page_banner_path($pdo ?? null, 'events');
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner<?= $pageBanner !== '' ? ' has-photo' : '' ?>">
    <?= page_banner_photo_html($pageBanner) ?>
    <div class="container">
        <span class="hero-eyebrow">Campus Updates</span>
        <h1>School Events &amp; Activities</h1>
        <p>Explore upcoming events, celebrations, and memorable moments at Ideal English Medium School.</p>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <?php if (empty($events)): ?>
            <div class="card" style="text-align: center; padding: 3rem 1.5rem;">
                <h3>No Events Published Yet</h3>
                <p>Check back soon for upcoming school events and celebrations.</p>
                <p style="margin-top: 1.25rem;"><a href="/" class="btn btn-primary">&larr; Back to Home</a></p>
            </div>
        <?php else: ?>
            <div class="events-grid">
                <?php $i = 0; foreach ($events as $event): $i++; ?>
                    <?php $hasImg = !empty($event['image_path']) && is_file(dirname(__DIR__) . $event['image_path']); ?>
                    <article class="event-card reveal reveal-delay-<?= min($i, 3) ?>" role="button" tabindex="0" data-event-id="<?= (int) $event['id'] ?>" style="cursor: pointer;">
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
                            <p class="event-card-excerpt"><?= htmlspecialchars(mb_strimwidth($event['description'], 0, 95, '…'), ENT_QUOTES, 'UTF-8') ?></p>
                            <span class="event-card-more">View Details &rarr;</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Event Detail Modal -->
<div id="eventModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-dialog">
        <button type="button" class="modal-close" id="modalCloseBtn" aria-label="Close modal">&times;</button>

        <div id="modalCoverWrap" class="event-detail-cover" style="display: none; margin-top: 0.25rem;">
            <img id="modalCover" src="" alt="">
        </div>

        <div>
            <span id="modalDate" class="event-card-date"></span>
            <h2 id="modalTitle" style="margin: 0.25rem 0 0.75rem; color: var(--primary); font-size: 1.75rem;"></h2>
            <div class="title-accent"></div>
            <p id="modalDesc" style="color: var(--text-muted); font-size: 1rem; line-height: 1.8; white-space: pre-line;"></p>
        </div>
    </div>
</div>

<script>
(function () {
    const eventsData = <?= json_encode($eventsPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const modal = document.getElementById('eventModal');
    const closeBtn = document.getElementById('modalCloseBtn');
    const coverWrap = document.getElementById('modalCoverWrap');
    const coverImg = document.getElementById('modalCover');
    const dateEl = document.getElementById('modalDate');
    const titleEl = document.getElementById('modalTitle');
    const descEl = document.getElementById('modalDesc');

    function openModal(id) {
        const ev = eventsData[id];
        if (!ev) return;

        dateEl.textContent = ev.date;
        titleEl.textContent = ev.title;
        descEl.textContent = ev.description;

        if (ev.cover) {
            coverImg.src = ev.cover;
            coverImg.alt = ev.title;
            coverWrap.style.display = 'block';
        } else {
            coverWrap.style.display = 'none';
        }

        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-event-id]').forEach(card => {
        card.addEventListener('click', () => openModal(card.dataset.eventId));
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openModal(card.dataset.eventId);
            }
        });
    });

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
