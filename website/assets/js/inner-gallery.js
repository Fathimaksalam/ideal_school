(function () {
    'use strict';

    const gallery = document.querySelector('[data-inner-gallery]');
    const lightbox = document.getElementById('innerGalleryLightbox');
    if (!gallery || !lightbox) return;

    const items = Array.from(gallery.querySelectorAll('[data-gallery-index]')).map(function (button) {
        return {
            src: button.dataset.gallerySrc,
            alt: button.dataset.galleryAlt || '',
            caption: button.dataset.galleryCaption || '',
            button: button
        };
    });
    if (!items.length) return;

    const img = document.getElementById('innerLbImg');
    const count = document.getElementById('innerLbCount');
    const caption = document.getElementById('innerLbCaption');
    const thumbs = document.getElementById('innerLbThumbs');
    const closeBtn = document.getElementById('innerLbClose');
    const prevBtn = document.getElementById('innerLbPrev');
    const nextBtn = document.getElementById('innerLbNext');
    const zoomBtn = document.getElementById('innerLbZoom');
    const playBtn = document.getElementById('innerLbPlay');
    const fullBtn = document.getElementById('innerLbFull');
    const gridBtn = document.getElementById('innerLbGrid');

    let index = 0;
    let playTimer = null;
    let zoomed = false;

    items.forEach(function (item, i) {
        const thumb = document.createElement('button');
        thumb.type = 'button';
        thumb.className = 'inner-lb-thumb';
        thumb.setAttribute('aria-label', 'Photo ' + (i + 1));
        thumb.innerHTML = '<img src="' + item.src.replace(/"/g, '&quot;') + '" alt="">';
        thumb.addEventListener('click', function () { show(i); });
        thumbs.appendChild(thumb);
        item.button.addEventListener('click', function () { open(i); });
    });

    function show(next) {
        index = (next + items.length) % items.length;
        const item = items[index];
        img.src = item.src;
        img.alt = item.alt;
        count.textContent = (index + 1) + ' / ' + items.length;
        if (item.caption) {
            caption.hidden = false;
            caption.textContent = item.caption;
        } else {
            caption.hidden = true;
            caption.textContent = '';
        }
        Array.from(thumbs.children).forEach(function (thumb, i) {
            thumb.classList.toggle('is-active', i === index);
        });
        zoomed = false;
        lightbox.classList.remove('is-zoomed');
        const stage = lightbox.querySelector('.inner-lb-stage');
        if (stage) {
            stage.scrollLeft = 0;
            stage.scrollTop = 0;
        }
    }

    function open(i) {
        show(i);
        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
        closeBtn.focus();
    }

    function close() {
        stopPlay();
        lightbox.hidden = true;
        document.body.style.overflow = '';
        if (document.fullscreenElement) {
            document.exitFullscreen().catch(function () {});
        }
    }

    function stopPlay() {
        if (playTimer) {
            clearInterval(playTimer);
            playTimer = null;
        }
        playBtn.classList.remove('is-on');
        playBtn.setAttribute('aria-label', 'Play slideshow');
    }

    function togglePlay() {
        if (playTimer) {
            stopPlay();
            return;
        }
        playBtn.classList.add('is-on');
        playBtn.setAttribute('aria-label', 'Pause slideshow');
        playTimer = setInterval(function () { show(index + 1); }, 2800);
    }

    closeBtn.addEventListener('click', close);
    prevBtn.addEventListener('click', function () { show(index - 1); });
    nextBtn.addEventListener('click', function () { show(index + 1); });
    function setZoom(next) {
        zoomed = next;
        lightbox.classList.toggle('is-zoomed', zoomed);
        const stage = lightbox.querySelector('.inner-lb-stage');
        if (stage && !zoomed) {
            stage.scrollLeft = 0;
            stage.scrollTop = 0;
        }
    }

    zoomBtn.addEventListener('click', function () {
        setZoom(!zoomed);
    });
    playBtn.addEventListener('click', togglePlay);
    fullBtn.addEventListener('click', function () {
        if (document.fullscreenElement) {
            document.exitFullscreen().catch(function () {});
        } else if (lightbox.requestFullscreen) {
            lightbox.requestFullscreen().catch(function () {});
        }
    });
    gridBtn.addEventListener('click', function () {
        lightbox.classList.toggle('thumbs-hidden');
    });
    img.addEventListener('click', function () {
        setZoom(!zoomed);
    });
    lightbox.addEventListener('click', function (event) {
        if (event.target === lightbox) close();
    });
    document.addEventListener('keydown', function (event) {
        if (lightbox.hidden) return;
        if (event.key === 'Escape') close();
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });
})();
