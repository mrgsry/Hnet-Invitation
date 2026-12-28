/**
 * Video animasi hero publik (landing) — autoplay hanya bila pengguna tidak
 * meminta gerakan dikurangi (prefers-reduced-motion) dan tab sedang terlihat.
 * Selain itu poster tetap tampil sebagai gantinya.
 */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const videos = [...document.querySelectorAll('video[data-autoplay-video]')];

if (videos.length > 0) {
    const sync = () => {
        const allow = !reducedMotion.matches && !document.hidden;

        videos.forEach((video) => {
            if (allow) {
                const attempt = video.play();
                if (attempt && typeof attempt.catch === 'function') attempt.catch(() => {});
            } else {
                video.pause();
            }
        });
    };

    reducedMotion.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
    sync();
}