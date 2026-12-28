/**
 * Carousel sorotan publik (landing & katalog) — docs/05 §2, docs/11 §4.
 *
 * Tanpa library: slide berpindah tiap 9 detik, progress bar di titik navigasi
 * (durasi diatur CSS `.ds-dot__fill`). Template bisa diganti lewat ponsel
 * samping, titik, pil kategori (menyaring pool slide di klien), tombol panah
 * keyboard, atau swipe. Berhenti saat kursor/fokus masuk atau tab tidak
 * terlihat, dan tidak auto-advance bila pengguna memilih `prefers-reduced-motion`.
 */

const INTERVAL_MS = 9000;
const SWIPE_MIN_PX = 40;

function initCarousel(root) {
    const slides = [...root.querySelectorAll('[data-slide]')];
    const dots = [...root.querySelectorAll('[data-carousel-dot]')];
    if (slides.length < 2 || dots.length === 0) return;

    const controls = root.querySelector('[data-carousel-controls]');
    const filters = [...root.querySelectorAll('[data-carousel-filter]')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    let current = 0;
    let pool = slides.map((_, i) => i);
    let timer = null;
    let paused = false;
    let swipeStart = null;
    let swipeConsumed = false;

    function show(index) {
        current = pool.includes(index) ? index : (pool[0] ?? 0);

        slides.forEach((slide, i) => {
            const active = i === current;
            slide.hidden = !active;
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        dots.forEach((dot, i) => {
            const active = i === current;
            dot.hidden = !pool.includes(i);
            dot.setAttribute('aria-pressed', active ? 'true' : 'false');

            const fill = dot.querySelector('.ds-dot__fill');
            if (!fill) return;

            // Ulangi animasi progress dari nol (reflow memaksa restart).
            fill.classList.remove('is-running');
            if (active) {
                void fill.offsetWidth;
                fill.classList.add('is-running');
            }
        });
    }

    function step(offset) {
        const at = pool.indexOf(current);
        show(pool[(at + offset + pool.length) % pool.length]);
    }

    function stop() {
        if (timer) window.clearInterval(timer);
        timer = null;
    }

    function run() {
        stop();
        if (paused || reducedMotion.matches || document.hidden) return;
        timer = window.setInterval(() => step(1), INTERVAL_MS);
    }

    function pause(flag) {
        paused = flag;
        root.classList.toggle('is-paused', paused);
        if (paused) stop();
        else run();
    }

    function go(offset) {
        step(offset);
        run();
    }

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            show(i);
            run();
        });
    });

    root.querySelectorAll('[data-carousel-goto]').forEach((button) => {
        button.addEventListener('click', () => {
            go(button.dataset.carouselGoto === 'prev' ? -1 : 1);
        });
    });

    filters.forEach((filter) => {
        filter.addEventListener('click', () => {
            const slug = filter.dataset.carouselFilter;
            pool = slug === 'semua'
                ? slides.map((_, i) => i)
                : slides.reduce((ids, slide, i) => (slide.dataset.category === slug ? [...ids, i] : ids), []);
            if (pool.length === 0) pool = slides.map((_, i) => i);

            filters.forEach((item) => {
                item.setAttribute('aria-pressed', item === filter ? 'true' : 'false');
            });

            show(pool[0]);
            run();
        });
    });

    root.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        go(event.key === 'ArrowLeft' ? -1 : 1);
    });

    root.querySelectorAll('[data-carousel-stage]').forEach((stage) => {
        stage.addEventListener('pointerdown', (event) => {
            swipeStart = { x: event.clientX, y: event.clientY };
            swipeConsumed = false;
        });

        stage.addEventListener('pointerup', (event) => {
            if (!swipeStart) return;
            const dx = event.clientX - swipeStart.x;
            const dy = event.clientY - swipeStart.y;
            swipeStart = null;
            if (Math.abs(dx) < SWIPE_MIN_PX || Math.abs(dx) < Math.abs(dy)) return;

            swipeConsumed = true;
            go(dx < 0 ? 1 : -1);
        });

        stage.addEventListener('pointercancel', () => {
            swipeStart = null;
        });

        // Geseran tidak boleh ikut memicu klik ponsel/tautan di panggung.
        stage.addEventListener('click', (event) => {
            if (!swipeConsumed) return;
            event.preventDefault();
            event.stopPropagation();
            swipeConsumed = false;
        }, true);
    });

    root.addEventListener('pointerenter', () => pause(true));
    root.addEventListener('pointerleave', () => pause(false));
    root.addEventListener('focusin', () => pause(true));
    root.addEventListener('focusout', () => pause(false));

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
        else run();
    });

    reducedMotion.addEventListener('change', () => {
        show(current);
        run();
    });

    // Tanpa JS kontrol tersembunyi; setelah carousel siap baru ditampilkan.
    if (controls) controls.classList.remove('hidden');

    show(0);
    run();
}

document.querySelectorAll('[data-carousel]').forEach(initCarousel);
