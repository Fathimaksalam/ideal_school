    </main>
</div>
<script>
(function () {
    const nav = document.querySelector('.admin-nav');
    const active = nav && nav.querySelector('a.active');
    if (nav && active) {
        active.scrollIntoView({ block: 'nearest' });
    }

    document.querySelectorAll('.password-toggle').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            const wrap = toggle.closest('.password-wrap');
            const input = wrap && wrap.querySelector('input');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.classList.toggle('is-visible', show);
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
})();
</script>
</body>
</html>
