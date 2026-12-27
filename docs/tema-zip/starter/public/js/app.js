/* Tema starter ZIP — interaksi ringan tanpa dependensi. */
(function () {
    'use strict';

    var cfg = window.INVITATION || {};

    // Cover: buka undangan (coverLock on) atau langsung lepas saat fitur mati.
    var cover = document.getElementById('cover');
    var openBtn = document.getElementById('cover-open');

    function unlock() {
        if (cover) { cover.classList.add('hidden'); }
        document.body.classList.remove('is-locked');
    }

    if (openBtn) { openBtn.addEventListener('click', unlock); }

    var coverLocked = !cfg.features || cfg.features.coverLock !== false;
    if (!coverLocked) { unlock(); }

    // Countdown: isi angka tiap detik dari data-date (ISO 8601 dengan zona).
    var countdown = document.querySelector('[data-countdown]');

    if (countdown) {
        var target = Date.parse(countdown.getAttribute('data-date') || '');

        var write = function (selector, value) {
            var node = countdown.querySelector(selector);
            if (node) { node.textContent = String(value); }
        };

        var tick = function () {
            if (isNaN(target)) { return; }

            var diff = Math.max(0, target - Date.now());
            var seconds = Math.floor(diff / 1000);

            write('[data-countdown-days]', Math.floor(seconds / 86400));
            write('[data-countdown-hours]', Math.floor((seconds % 86400) / 3600));
            write('[data-countdown-minutes]', Math.floor((seconds % 3600) / 60));
            write('[data-countdown-seconds]', seconds % 60);
        };

        tick();
        window.setInterval(tick, 1000);
    }

    // Amplop: salin nomor rekening.
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var value = button.getAttribute('data-copy') || '';

            if (!navigator.clipboard || !value) { return; }

            navigator.clipboard.writeText(value).then(function () {
                button.textContent = 'Tersalin ✓';
                window.setTimeout(function () { button.textContent = 'Salin Nomor Rekening'; }, 2000);
            });
        });
    });

    // Musik: putar / hentikan.
    var audio = document.getElementById('bg-music');
    var musicBtn = document.getElementById('music-toggle');

    if (audio && musicBtn) {
        musicBtn.addEventListener('click', function () {
            if (audio.paused) {
                audio.play().then(function () { musicBtn.setAttribute('aria-pressed', 'true'); }).catch(function () {});
            } else {
                audio.pause();
                musicBtn.setAttribute('aria-pressed', 'false');
            }
        });
    }
})();
