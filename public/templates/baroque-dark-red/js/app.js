/* Bordeaux Baroque — Pernikahan: interaksi tema tanpa dependensi.
   Kontrak data: window.INVITATION (lihat docs/tema-zip/00-PANDUAN-TEMA-ZIP.md). */
(function () {
    'use strict';

    var root = document.documentElement;
    root.classList.add('js');

    var cfg = window.INVITATION || {};
    var features = cfg.features || {};
    var body = document.body;
    var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    function $(selector, scope) { return (scope || document).querySelector(selector); }
    function $$(selector, scope) { return Array.prototype.slice.call((scope || document).querySelectorAll(selector)); }
    function on(node, event, handler) { if (node) { node.addEventListener(event, handler); } return node; }
    function clamp(value, min, max) { return Math.min(max, Math.max(min, value)); }
    function pad(value) { var text = String(value); return text.length < 2 ? '0' + text : text; }

    /* ---------- Toast kecil ---------- */
    var toastNode = document.getElementById('toast');
    var toastTimer = null;

    function toast(message) {
        if (!toastNode || !message) { return; }
        toastNode.textContent = message;
        toastNode.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () { toastNode.classList.remove('is-visible'); }, 2600);
    }

    /* ---------- Salin ke papan klip (dengan fallback) ---------- */
    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.top = '-1000px';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy'));
            } catch (error) {
                reject(error);
            }
            document.body.removeChild(area);
        });
    }

    /* ---------- Cover: buka undangan ---------- */
    var cover = document.getElementById('cover');
    var openBtn = document.getElementById('cover-open');
    var isOpened = false;

    function markOpened() {
        if (isOpened) { return; }
        isOpened = true;
        body.classList.remove('is-opening');
        body.classList.add('is-open');
        body.classList.remove('is-locked');
        if (cover) { cover.setAttribute('aria-hidden', 'true'); }
        if (music && features.music) { startMusic(); }
        if (features.autoScroll) {
            var first = document.getElementById('salam');
            if (first) {
                window.setTimeout(function () {
                    first.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
                }, 140);
            }
        }
    }

    function openCover() {
        if (isOpened) { return; }
        if (!cover || reduceMotion) { markOpened(); return; }
        body.classList.add('is-opening');
        window.setTimeout(markOpened, 900);
    }

    on(openBtn, 'click', openCover);

    if (!cover || features.coverLock === false) {
        markOpened();
    }

    /* ---------- Sapaan tamu dari ?to=Nama (pelengkap link personal) ---------- */
    (function guestFromQuery() {
        var wrap = $('[data-cover-guest]');
        var nameNode = $('[data-guest-name]');
        if (!wrap || !nameNode) { return; }
        var guest = '';
        try {
            guest = (new URLSearchParams(window.location.search).get('to') || '').slice(0, 60).trim();
        } catch (error) {
            guest = '';
        }
        if (guest && !nameNode.textContent.trim()) {
            nameNode.textContent = guest;
        }
        wrap.classList.toggle('is-hidden', !nameNode.textContent.trim());
    })();

    /* ---------- Hitung mundur (ISO +07:00 dari renderer → akurat WIB) ---------- */
    (function countdown() {
        var node = $('[data-countdown]');
        if (!node) { return; }
        var target = Date.parse(node.getAttribute('data-date') || '');
        if (isNaN(target)) { return; }

        var boxes = $('.countdown', node);
        var done = $('[data-countdown-done]', node);
        var fields = {
            days: $('[data-countdown-days]', node),
            hours: $('[data-countdown-hours]', node),
            minutes: $('[data-countdown-minutes]', node),
            seconds: $('[data-countdown-seconds]', node)
        };
        var timer = null;

        function tick() {
            var total = Math.floor(Math.max(0, target - Date.now()) / 1000);
            if (fields.days) { fields.days.textContent = pad(Math.floor(total / 86400)); }
            if (fields.hours) { fields.hours.textContent = pad(Math.floor((total % 86400) / 3600)); }
            if (fields.minutes) { fields.minutes.textContent = pad(Math.floor((total % 3600) / 60)); }
            if (fields.seconds) { fields.seconds.textContent = pad(total % 60); }
            if (total === 0) {
                if (done) { done.hidden = false; }
                if (boxes) { boxes.hidden = true; }
                window.clearInterval(timer);
            }
        }

        timer = window.setInterval(tick, 1000);
        tick();
    })();

    /* ---------- Mesin gulir: progress bar, pin, parallax, galeri horizontal ---------- */
    var pins = $$('[data-pin]');
    var horizontalPins = $$('[data-pin-horizontal]');
    var parallaxNodes = $$('[data-parallax]');
    var progressBar = $('[data-progress-bar]');
    var storyProgress = $('[data-story-progress]');
    var storyBox = storyProgress ? storyProgress.closest('.story') : null;
    var giftFabIcon = $('.gift-fab__icon');
    var wideScreen = window.matchMedia ? window.matchMedia('(min-width: 768px)').matches : window.innerWidth >= 768;
    var animate = !reduceMotion;
    var ticking = false;

    function layoutHorizontalPins() {
        horizontalPins.forEach(function (pin) {
            var stage = $('.pin__stage', pin);
            var track = $('[data-gallery-track]', pin);
            if (!stage || !track) { return; }

            var hint = $('.gallery-stage__hint', pin);

            if (!wideScreen || !animate) {
                pin.classList.remove('is-pinned');
                pin.style.height = '';
                track.style.transform = '';
                if (hint) { hint.hidden = false; }
                return;
            }

            var overflow = Math.max(0, track.scrollWidth - stage.clientWidth);
            if (hint) { hint.hidden = overflow === 0; }

            if (overflow > 0) {
                pin.classList.add('is-pinned');
                pin.style.height = (window.innerHeight + overflow) + 'px';
                pin.dataset.overflow = String(overflow);
            } else {
                pin.classList.remove('is-pinned');
                pin.style.height = '';
                pin.dataset.overflow = '0';
            }
        });
    }

    function update() {
        ticking = false;

        var scrollY = window.pageYOffset || root.scrollTop || 0;
        var viewport = window.innerHeight;
        var docHeight = Math.max(body.scrollHeight, root.scrollHeight);

        if (progressBar) {
            var max = Math.max(1, docHeight - viewport);
            progressBar.style.transform = 'scaleX(' + clamp(scrollY / max, 0, 1).toFixed(4) + ')';
        }

        pins.forEach(function (pin) {
            var total = pin.offsetHeight - viewport;
            var p = 0;
            if (total > 0) {
                p = clamp(-pin.getBoundingClientRect().top / total, 0, 1);
            }
            pin.style.setProperty('--p', p.toFixed(4));

            if (pin.classList.contains('is-pinned')) {
                var track = $('[data-gallery-track]', pin);
                var overflow = Number(pin.dataset.overflow || 0);
                if (track) {
                    track.style.transform = 'translate3d(' + (-p * overflow).toFixed(1) + 'px,0,0)';
                }
            }
        });

        if (animate) {
            parallaxNodes.forEach(function (node) {
                var rect = node.getBoundingClientRect();
                if (rect.bottom < -viewport || rect.top > viewport * 2) { return; }
                var speed = parseFloat(node.getAttribute('data-parallax')) || 0.15;
                var offset = (rect.top + rect.height / 2 - viewport / 2) * -speed;
                node.style.transform = 'translate3d(0,' + offset.toFixed(1) + 'px,0)';
            });
        }

        if (storyBox && storyProgress) {
            var storyRect = storyBox.getBoundingClientRect();
            var span = Math.max(1, storyRect.height + viewport * 0.5);
            storyProgress.style.transform = 'scaleY(' + clamp((viewport * 0.85 - storyRect.top) / span, 0, 1).toFixed(4) + ')';
        }

        if (giftFabIcon && animate) {
            giftFabIcon.style.setProperty('--tilt', ((scrollY * 0.14) % 360).toFixed(1) + 'deg');
        }
    }

    function requestUpdate() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', function () {
        wideScreen = window.matchMedia ? window.matchMedia('(min-width: 768px)').matches : window.innerWidth >= 768;
        layoutHorizontalPins();
        requestUpdate();
    });

    layoutHorizontalPins();
    requestUpdate();

    /* ---------- Reveal elemen saat masuk viewport ---------- */
    (function reveal() {
        var nodes = $$('[data-reveal]');
        if (!nodes.length) { return; }
        if (reduceMotion || !('IntersectionObserver' in window)) {
            nodes.forEach(function (node) { node.classList.add('is-revealed'); });
            return;
        }
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
        nodes.forEach(function (node) { observer.observe(node); });
    })();

    /* ---------- Titik navigasi bagian (dibangun dari section[data-dot]) ---------- */
    (function dots() {
        var nav = $('[data-dots]');
        if (!nav) { return; }
        var sections = $$('main section[data-dot]').filter(function (section) { return !!section.id; });
        if (!sections.length) { nav.hidden = true; return; }

        var pairs = sections.map(function (section) {
            var link = document.createElement('a');
            link.className = 'section-dots__dot';
            link.href = '#' + section.id;
            link.setAttribute('aria-label', section.getAttribute('data-dot') || section.id);
            link.title = section.getAttribute('data-dot') || '';
            nav.appendChild(link);
            return { link: link, section: section };
        });

        if (!('IntersectionObserver' in window)) { return; }

        var spy = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                pairs.forEach(function (pair) {
                    pair.link.classList.toggle('is-active', pair.section === entry.target);
                });
            });
        }, { rootMargin: '-45% 0px -45% 0px', threshold: 0 });

        sections.forEach(function (section) { spy.observe(section); });
    })();

    /* ---------- Gulir otomatis per bagian (fitur autoScroll) ---------- */
    (function autoScroll() {
        var btn = document.getElementById('autoscroll-toggle');
        if (!btn || !features.autoScroll) { return; }

        var STEP_MS = 7000;
        var timer = null;
        var active = false;

        function sections() {
            return $$('main [data-dot]').filter(function (el) {
                return !el.hidden && window.getComputedStyle(el).display !== 'none';
            });
        }

        function nearest(list) {
            var index = 0;
            var best = Infinity;
            list.forEach(function (el, i) {
                var distance = Math.abs(el.getBoundingClientRect().top);
                if (distance < best) { best = distance; index = i; }
            });
            return index;
        }

        function step() {
            var list = sections();
            if (!list.length) { return false; }
            var from = nearest(list);
            var to = Math.min(from + 1, list.length - 1);
            if (to === from) { return false; }
            list[to].scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
            return true;
        }

        function paint(stateOn) {
            btn.classList.toggle('is-playing', stateOn);
            btn.setAttribute('aria-pressed', stateOn ? 'true' : 'false');
            btn.setAttribute('aria-label', stateOn ? 'Jeda gulir otomatis' : 'Mulai gulir otomatis');
        }

        function stop() {
            if (timer) { window.clearInterval(timer); timer = null; }
            if (!active) { return; }
            active = false;
            paint(false);
        }

        function start() {
            if (active || body.classList.contains('is-locked')) { return; }
            active = true;
            paint(true);
            toast('Gulir otomatis menyala — gulir sendiri untuk berhenti.');
            // Langsung maju satu bagian supaya tombol terasa bekerja.
            if (!step()) { stop(); return; }
            timer = window.setInterval(function () { if (!step()) { stop(); } }, STEP_MS);
        }

        on(btn, 'click', function () {
            if (active) { stop(); } else { start(); }
        });

        // Gulir manual pengguna menghentikan gulir otomatis (tombolnya sendiri dikecualikan).
        ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach(function (name) {
            window.addEventListener(name, function (event) {
                if (!active) { return; }
                var target = event.target;
                if (target && target.closest && target.closest('#autoscroll-toggle')) { return; }
                stop();
            }, { passive: name !== 'keydown' });
        });
    })();

    /* ---------- Lightbox galeri ---------- */
    (function lightbox() {
        var box = document.getElementById('lightbox');
        var image = document.getElementById('lightbox-img');
        var caption = $('[data-lightbox-caption]', box || document);
        var triggers = $$('[data-lightbox]');
        if (!box || !image || !triggers.length) { return; }

        var current = 0;

        function show(index) {
            current = (index + triggers.length) % triggers.length;
            var source = triggers[current];
            image.src = source.currentSrc || source.src || '';
            image.alt = source.alt || '';
            if (caption) { caption.textContent = source.getAttribute('data-caption') || source.alt || ''; }
        }

        function open(index) {
            show(index);
            box.hidden = false;
            body.classList.add('is-locked');
            var closeBtn = $('.lightbox__close', box);
            if (closeBtn) { closeBtn.focus(); }
        }

        function close() {
            box.hidden = true;
            if (isOpened) { body.classList.remove('is-locked'); }
            image.removeAttribute('src');
            var trigger = triggers[current];
            if (trigger && trigger.focus) { trigger.focus(); }
        }

        triggers.forEach(function (trigger, index) {
            on(trigger, 'click', function () { open(index); });
        });

        on($('[data-lightbox-prev]', box), 'click', function () { show(current - 1); });
        on($('[data-lightbox-next]', box), 'click', function () { show(current + 1); });
        $$('[data-lightbox-close]', box).forEach(function (node) { on(node, 'click', close); });

        on(document, 'keydown', function (event) {
            if (box.hidden) { return; }
            if (event.key === 'Escape') { close(); }
            if (event.key === 'ArrowLeft') { show(current - 1); }
            if (event.key === 'ArrowRight') { show(current + 1); }
        });
    })();

    /* ---------- Amplop digital: buka/tutup + salin rekening + FAB hadiah ---------- */
    (function gifts() {
        var cards = $$('[data-gift]');

        function setOpen(card, open) {
            card.classList.toggle('is-open', open);
            var toggle = $('[data-gift-toggle]', card);
            var text = $('[data-gift-text]', card);
            if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
            if (text) { text.textContent = open ? 'Tutup Sampul' : 'Buka Sampul'; }
        }

        cards.forEach(function (card) {
            on($('[data-gift-toggle]', card), 'click', function () {
                setOpen(card, !card.classList.contains('is-open'));
            });
        });

        on($('[data-gift-fab]'), 'click', function (event) {
            var first = cards[0];
            if (!first) { return; }
            event.preventDefault();
            setOpen(first, true);
            first.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
        });

        $$('[data-copy]').forEach(function (button) {
            on(button, 'click', function () {
                var value = button.getAttribute('data-copy') || '';
                var label = $('span', button) || button;
                if (!value) { return; }
                copyText(value).then(function () {
                    var original = label.textContent;
                    label.textContent = 'Tersalin ✓';
                    toast('Nomor rekening tersalin.');
                    window.setTimeout(function () { label.textContent = original; }, 2200);
                }).catch(function () {
                    toast('Tidak bisa menyalin otomatis. Salin manual: ' + value);
                });
            });
        });
    })();

    /* ---------- Salin tautan undangan ---------- */
    $$('[data-share-copy]').forEach(function (button) {
        on(button, 'click', function () {
            var url = button.getAttribute('data-share-copy') || window.location.href;
            copyText(url).then(function () {
                toast('Tautan undangan tersalin.');
            }).catch(function () {
                toast('Tautan gagal disalin.');
            });
        });
    });

    /* ---------- Unduh kalender (.ics) ---------- */
    (function calendar() {
        function icsText(value) {
            return String(value || '').replace(/([,;\\])/g, '\\$1').replace(/\r?\n/g, '\\n');
        }

        function stamp(date) {
            return date.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
        }

        $$('[data-ics]').forEach(function (button) {
            on(button, 'click', function () {
                var start = new Date(button.getAttribute('data-ics-start') || '');
                if (isNaN(start.getTime())) { toast('Tanggal acara belum tersedia.'); return; }

                var end = new Date(start.getTime() + 2 * 3600 * 1000);
                var lines = [
                    'BEGIN:VCALENDAR',
                    'VERSION:2.0',
                    'PRODID:-//Bordeaux Baroque//Undangan//ID',
                    'CALSCALE:GREGORIAN',
                    'BEGIN:VEVENT',
                    'UID:' + Date.now() + '@undangan',
                    'DTSTAMP:' + stamp(new Date()),
                    'DTSTART:' + stamp(start),
                    'DTEND:' + stamp(end),
                    'SUMMARY:' + icsText(button.getAttribute('data-ics-title') || 'Undangan'),
                    'LOCATION:' + icsText(button.getAttribute('data-ics-location') || ''),
                    'DESCRIPTION:Sampai jumpa di hari bahagia kami.',
                    'END:VEVENT',
                    'END:VCALENDAR'
                ];

                var link = document.createElement('a');
                link.href = URL.createObjectURL(new Blob([lines.join('\r\n')], { type: 'text/calendar;charset=utf-8' }));
                link.download = button.getAttribute('data-ics-file') || 'undangan.ics';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.setTimeout(function () { URL.revokeObjectURL(link.href); }, 1500);
                toast('Undangan kalender tersimpan.');
            });
        });
    })();

    /* ---------- Musik latar ---------- */
    var music = document.getElementById('bg-music');
    var musicBtn = document.getElementById('music-toggle');

    function syncMusicButton() {
        if (!musicBtn || !music) { return; }
        var playing = !music.paused;
        musicBtn.classList.toggle('is-playing', playing);
        musicBtn.setAttribute('aria-pressed', playing ? 'true' : 'false');
        musicBtn.setAttribute('aria-label', playing ? 'Hentikan musik' : 'Putar musik');
    }

    function startMusic() {
        if (!music) { return; }
        var promise = music.play();
        if (promise && promise.catch) {
            promise.catch(function () { syncMusicButton(); });
        }
    }

    if (music && musicBtn) {
        on(musicBtn, 'click', function () {
            if (music.paused) { startMusic(); } else { music.pause(); }
        });
        on(music, 'play', syncMusicButton);
        on(music, 'pause', syncMusicButton);
        syncMusicButton();
    }

    /* ---------- Form buku tamu: reservasi kehadiran + ucapan/doa ---------- */
    (function guestForms() {
        var forms = $$('[data-guest-form]');
        if (!forms.length) { return; }

        var tokenNode = $('meta[name="csrf-token"]');
        var csrf = tokenNode ? tokenNode.getAttribute('content') : '';

        var summaryNodes = {
            hadir: $('[data-summary-hadir]'),
            ragu: $('[data-summary-ragu]'),
            tidak: $('[data-summary-tidak]')
        };

        function setSummary(summary) {
            if (!summary) { return; }
            if (summaryNodes.hadir) { summaryNodes.hadir.textContent = String(summary.hadir || 0); }
            if (summaryNodes.ragu) { summaryNodes.ragu.textContent = String(summary.ragu || 0); }
            if (summaryNodes.tidak) { summaryNodes.tidak.textContent = String(summary['tidak_hadir'] || 0); }
        }

        function buildMessage(entry) {
            var article = document.createElement('article');
            article.className = 'message';

            var head = document.createElement('header');
            head.className = 'message__head';
            var name = document.createElement('strong');
            name.className = 'message__name';
            name.textContent = entry.name || '';
            head.appendChild(name);

            if (entry.attendanceLabel) {
                var badge = document.createElement('span');
                badge.className = 'badge badge--' + (entry.attendance || 'hadir');
                badge.textContent = entry.attendanceLabel;
                head.appendChild(badge);
            }
            article.appendChild(head);

            if (entry.message) {
                var text = document.createElement('p');
                text.className = 'message__text';
                text.textContent = entry.message;
                article.appendChild(text);
            }

            var time = document.createElement('time');
            time.className = 'message__time';
            time.textContent = entry.time || '';
            article.appendChild(time);

            return article;
        }

        function prependMessage(entry) {
            var list = $('[data-messages]');
            if (!list || !entry) { return; }
            var empty = $('[data-messages-empty]', list);
            if (empty) { empty.remove(); }
            list.insertBefore(buildMessage(entry), list.firstChild);
        }

        forms.forEach(function (form) {
            var errorNode = $('[data-form-error]', form);
            var okNode = $('[data-form-ok]', form);
            var submit = $('[data-form-submit]', form);
            var kind = form.getAttribute('data-form-kind') || 'komentar';

            function showError(message) {
                if (!errorNode) { toast(message); return; }
                errorNode.textContent = message || 'Kiriman belum berhasil. Coba sekali lagi.';
                errorNode.hidden = false;
            }

            on(form, 'submit', function (event) {
                // Tanpa fetch/FormData: biarkan form terkirim biasa (redirect + flash).
                if (!window.fetch || !window.FormData) { return; }
                event.preventDefault();
                if (errorNode) { errorNode.hidden = true; errorNode.textContent = ''; }
                if (okNode) { okNode.hidden = true; }
                if (submit) { submit.disabled = true; }

                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, status: response.status, data: data };
                    }, function () {
                        return { ok: response.ok, status: response.status, data: null };
                    });
                }).then(function (result) {
                    if (submit) { submit.disabled = false; }

                    if (!result.ok) {
                        var data = result.data || {};
                        var message = 'Kiriman belum berhasil. Coba sekali lagi.';
                        if (result.status === 429) {
                            message = 'Terlalu banyak kiriman sekaligus. Tunggu sebentar lalu coba lagi.';
                        } else if (data.errors) {
                            var keys = Object.keys(data.errors);
                            if (keys.length) { message = data.errors[keys[0]][0] || message; }
                        } else if (data.message) {
                            message = data.message;
                        }
                        showError(message);
                        return;
                    }

                    var bodyData = result.data || {};
                    prependMessage(bodyData.message);
                    setSummary(bodyData.summary);
                    form.reset();
                    if (okNode) { okNode.hidden = false; }
                    toast(kind === 'reservasi' ? 'Konfirmasi terkirim. Terima kasih!' : 'Doa & ucapan terkirim. Terima kasih!');
                }).catch(function () {
                    if (submit) { submit.disabled = false; }
                    showError('Koneksi terputus. Coba lagi atau kabari lewat WhatsApp.');
                });
            });
        });
    })();






})();
