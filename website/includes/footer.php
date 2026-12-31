</main>

<?php
$footerSocialLinks = [];
if (!empty($pdo)) {
    require_once dirname(__DIR__, 2) . '/lib/social_links.php';
    $footerSocialLinks = social_public_links($pdo);
}
require_once dirname(__DIR__, 2) . '/lib/contact_info.php';
$school = school_apply_contact($school, $pdo ?? null);
$footerOfficePhones = $school['contact']['office_phones'] ?? [];
$footerPrincipalPhones = $school['contact']['principal_phones'] ?? [];
if (!is_array($footerOfficePhones) || $footerOfficePhones === []) {
    $footerOfficePhones = $school['contact']['phones'] ?? [];
    if (!is_array($footerOfficePhones)) {
        $footerOfficePhones = contact_info_phones((string) $footerOfficePhones);
    }
}
if (!is_array($footerPrincipalPhones)) {
    $footerPrincipalPhones = contact_info_phones((string) $footerPrincipalPhones);
}
?>
<footer id="contact" class="site-footer">
    <div class="container footer-grid reveal">
        <div class="footer-brand">
            <img src="<?= htmlspecialchars($school['logo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($school['name'], ENT_QUOTES, 'UTF-8') ?>" class="footer-logo">
            <p class="footer-tagline"><?= htmlspecialchars($school['tagline'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (!empty($footerSocialLinks)): ?>
                <div class="footer-social">
                    <span>Follow us</span>
                    <div class="footer-social-links">
                        <?php foreach ($footerSocialLinks as $social): ?>
                            <a href="<?= htmlspecialchars($social['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= htmlspecialchars($social['label'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= social_icon_svg($social['platform']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="footer-nav">
            <h4>Quick Links</h4>
            <ul class="footer-links">
                <li><a href="/">Home</a></li>
                <?php if (!empty($aboutItems)): ?>
                    <li><a href="<?= htmlspecialchars(about_public_url($aboutItems[0]), ENT_QUOTES, 'UTF-8') ?>">About</a></li>
                <?php else: ?>
                    <li><a href="/#about">About</a></li>
                <?php endif; ?>
                <?php if (!empty($academicItems)): ?>
                    <li><a href="/website/academic?slug=<?= rawurlencode($academicItems[0]['slug']) ?>">Academics</a></li>
                <?php endif; ?>
                <li><a href="/website/admissions">Admissions</a></li>
                <li><a href="/website/events">Events</a></li>
                <li><a href="/website/gallery">Photo Gallery</a></li>
                <li><a href="/website/contact">Contact</a></li>
                <li><a href="/website/facility">Facilities</a></li>
                <li><a href="/#achievements">Achievements</a></li>
            </ul>
        </div>

        <div class="footer-contact">
            <h4>Contact Us</h4>
            <p class="footer-contact-item">
                <span>Address</span>
                <?= htmlspecialchars($school['contact']['address'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php if (!empty($footerOfficePhones)): ?>
                <p class="footer-contact-item">
                    <span>Office</span>
                    <span class="footer-phone-list">
                        <?php foreach ($footerOfficePhones as $phone): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $phone), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $phone, ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </span>
                </p>
            <?php endif; ?>
            <?php if (!empty($footerPrincipalPhones)): ?>
                <p class="footer-contact-item">
                    <span>Principal</span>
                    <span class="footer-phone-list">
                        <?php foreach ($footerPrincipalPhones as $phone): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $phone), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $phone, ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </span>
                </p>
            <?php endif; ?>
            <p class="footer-contact-item">
                <span>Email</span>
                <a href="mailto:<?= htmlspecialchars($school['contact']['email'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($school['contact']['email'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            </p>
            <a class="footer-contact-btn" href="/website/contact">Send a message</a>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($school['name'], ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</p>
            <p><?= htmlspecialchars($school['location'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
</footer>

<script>
(function () {
    const progress = document.getElementById('scrollProgress');
    const header = document.querySelector('.site-header');
    const navLinks = document.querySelectorAll('.site-nav > a[href^="#"]');
    const sections = Array.from(navLinks)
        .map(a => document.querySelector(a.getAttribute('href')))
        .filter(Boolean);

    function onScroll() {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        if (progress && docHeight > 0) {
            progress.style.width = Math.min(100, (scrollTop / docHeight) * 100) + '%';
        }
        if (header) {
            header.classList.toggle('scrolled', scrollTop > 20);
        }
        if (sections.length) {
            let currentId = '';
            sections.forEach(sec => {
                if (scrollTop >= sec.offsetTop - 130) {
                    currentId = '#' + sec.id;
                }
            });
            navLinks.forEach(link => {
                link.classList.toggle('active', link.getAttribute('href') === currentId);
            });
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    const navToggle = document.querySelector('.nav-toggle');
    const siteNav = document.querySelector('.site-nav');
    let lockedScrollY = 0;

    function setMenuOpen(open) {
        if (!siteNav || !navToggle) return;
        const isOpen = siteNav.classList.contains('open');
        if (open === isOpen) return;

        siteNav.classList.toggle('open', open);
        navToggle.classList.toggle('is-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');

        if (open) {
            lockedScrollY = window.scrollY || document.documentElement.scrollTop || 0;
            document.body.style.top = '-' + lockedScrollY + 'px';
            document.body.classList.add('nav-open');
        } else {
            document.body.classList.remove('nav-open');
            document.body.style.top = '';
            window.scrollTo(0, lockedScrollY);
            document.querySelectorAll('.nav-dropdown').forEach(drop => {
                drop.classList.remove('open');
                const btn = drop.querySelector('.nav-dropdown-toggle');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
        }
    }

    if (navToggle && siteNav) {
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setMenuOpen(!siteNav.classList.contains('open'));
        });

        siteNav.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => setMenuOpen(false));
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setMenuOpen(false);
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 1100) setMenuOpen(false);
        });
    }

    // Academics mega-menu (hover on desktop, click/tap on mobile)
    const dropdowns = document.querySelectorAll('.nav-dropdown');
    dropdowns.forEach(drop => {
        const toggle = drop.querySelector('.nav-dropdown-toggle');
        if (!toggle) return;

        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            const isOpen = drop.classList.contains('open');
            dropdowns.forEach(d => {
                d.classList.remove('open');
                const btn = d.querySelector('.nav-dropdown-toggle');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                drop.classList.add('open');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.nav-dropdown')) {
            dropdowns.forEach(d => {
                d.classList.remove('open');
                const btn = d.querySelector('.nav-dropdown-toggle');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
        }
    });

    const starSection = document.getElementById('star-of-month');
    const starCanvas = starSection ? starSection.querySelector('.star-poppers') : null;
    if (starSection && starCanvas && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const ctx = starCanvas.getContext('2d');
        const colors = ['#ffc94a', '#ffd56e', '#fff6d8', '#ffffff', '#ffe08a', '#f0c45c'];
        let particles = [];
        let flashes = [];
        let running = false;
        let viewW = 1;
        let viewH = 1;

        function resizeCanvas() {
            const rect = starSection.getBoundingClientRect();
            const ratio = Math.min(window.devicePixelRatio || 1, 2);
            viewW = Math.max(1, Math.round(rect.width));
            viewH = Math.max(1, Math.round(rect.height));
            starCanvas.width = Math.round(viewW * ratio);
            starCanvas.height = Math.round(viewH * ratio);
            starCanvas.style.width = viewW + 'px';
            starCanvas.style.height = viewH + 'px';
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        }

        function burst(originX, originY, count) {
            const dir = originX < viewW / 2 ? 1 : -1;
            flashes.push({ x: originX, y: originY, life: 1 });
            for (let i = 0; i < count; i++) {
                const angle = (-Math.PI / 2) + dir * (0.28 + Math.random() * 0.7);
                const speed = 6.2 + Math.random() * 7.4;
                const ribbon = i % 3 !== 0;
                particles.push({
                    x: originX,
                    y: originY,
                    vx: Math.cos(angle) * speed,
                    vy: Math.sin(angle) * speed,
                    w: ribbon ? 9 + Math.random() * 6 : 8 + Math.random() * 6,
                    h: ribbon ? 16 + Math.random() * 12 : 8 + Math.random() * 6,
                    rot: Math.random() * Math.PI,
                    vr: (Math.random() - 0.5) * 0.28,
                    color: colors[i % colors.length],
                    circle: !ribbon,
                    life: 1,
                    decay: 0.0036 + Math.random() * 0.003
                });
            }
        }

        function tick() {
            ctx.clearRect(0, 0, viewW, viewH);
            flashes = flashes.filter(f => f.life > 0);
            flashes.forEach(f => {
                f.life -= 0.035;
                ctx.save();
                ctx.globalAlpha = Math.max(0, f.life) * 0.85;
                ctx.strokeStyle = '#ffc94a';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.arc(f.x, f.y, 18 + (1 - f.life) * 46, 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            });
            particles = particles.filter(p => p.life > 0);
            particles.forEach(p => {
                p.vy += 0.13;
                p.vx *= 0.992;
                p.x += p.vx;
                p.y += p.vy;
                p.rot += p.vr;
                p.life -= p.decay;
                ctx.save();
                ctx.globalAlpha = Math.max(0, Math.min(1, p.life * 1.4));
                ctx.translate(p.x, p.y);
                ctx.rotate(p.rot);
                ctx.fillStyle = p.color;
                if (p.circle) {
                    ctx.beginPath();
                    ctx.arc(0, 0, p.w / 2, 0, Math.PI * 2);
                    ctx.fill();
                } else {
                    ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
                }
                ctx.restore();
            });
            if (particles.length || flashes.length) {
                requestAnimationFrame(tick);
            } else {
                running = false;
                ctx.clearRect(0, 0, viewW, viewH);
            }
        }

        function celebrate() {
            if (running) return;
            resizeCanvas();
            particles = [];
            flashes = [];
            burst(42, viewH * 0.72, 78);
            burst(viewW - 42, viewH * 0.72, 78);
            running = true;
            requestAnimationFrame(tick);
            window.setTimeout(() => {
                if (!running) return;
                burst(viewW * 0.22, viewH * 0.55, 28);
                burst(viewW * 0.78, viewH * 0.55, 28);
            }, 280);
        }

        if ('IntersectionObserver' in window) {
            const starIo = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && entry.intersectionRatio >= 0.35) {
                        celebrate();
                        starIo.disconnect();
                    }
                });
            }, { threshold: [0.35, 0.6] });
            starIo.observe(starSection);
        } else {
            celebrate();
        }
        window.addEventListener('resize', () => {
            if (!running) resizeCanvas();
        });
    }

    document.querySelectorAll('.academic-sidebar').forEach(function (sidebar) {
        const toggle = sidebar.querySelector('.academic-side-toggle');
        const nav = sidebar.querySelector('.academic-side-nav');
        if (!toggle || !nav) return;

        function setOpen(open) {
            sidebar.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', String(open));
        }

        toggle.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('is-open'));
        });
        document.addEventListener('click', function (event) {
            if (!sidebar.contains(event.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') setOpen(false);
        });
    });

    const els = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale');
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        els.forEach(el => el.classList.add('is-visible'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0, rootMargin: '0px 0px -40px 0px' });
    els.forEach(el => io.observe(el));
})();
</script>

</body>
</html>
