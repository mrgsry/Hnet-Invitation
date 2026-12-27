/**
 * Live editor preview (docs/04 editor) — canvas pratinjau undangan di
 * editor data customer & admin.
 *
 * Prinsip: satu sumber kebenaran = renderer server (docs/06 §2). Ketikan
 * disimpan (debounce) lewat endpoint simpan yang sama, lalu iframe pratinjau
 * dimuat ulang — app.js tema tidak disentuh sama sekali (docs/06 §3).
 */

const DEBOUNCE_MS = 800;

const TONES = {
    idle: 'text-gray-400',
    busy: 'text-amber-600',
    ok: 'text-emerald-600',
    error: 'text-red-600',
};

function formatClock(date) {
    return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
}

function initLivePreview(root) {
    const form = document.querySelector(root.dataset.formSelector || '#invitation-data-form');
    const frame = root.querySelector('#lp-frame');
    const canvas = root.querySelector('#lp-canvas');
    const shimmer = root.querySelector('#lp-shimmer');
    const status = root.querySelector('#lp-status');
    const btnMobile = root.querySelector('#lp-mobile');
    const btnDesktop = root.querySelector('#lp-desktop');
    const btnRefresh = root.querySelector('#lp-refresh');
    const btnClose = root.querySelector('#lp-close');
    const btnOpen = document.getElementById('lp-open');
    const backdrop = document.getElementById('lp-backdrop');

    if (!form || !frame || !status) return;

    const previewUrl = root.dataset.previewUrl || frame.src;

    let timer = null;
    let saving = false;
    let queued = false;

    const setStatus = (text, tone) => {
        status.textContent = text;
        status.className = 'text-xs font-medium ' + (TONES[tone] ?? TONES.idle);
    };

    function reloadPreview() {
        shimmer.classList.remove('hidden');

        const url = new URL(previewUrl, window.location.href);
        url.searchParams.set('t', String(Date.now()));
        frame.src = url.toString();
    }

    frame.addEventListener('load', () => shimmer.classList.add('hidden'));

    async function save() {
        if (saving) {
            queued = true;

            return;
        }

        saving = true;
        setStatus('Menyimpan…', 'busy');

        try {
            const body = new FormData(form);
            body.set('_method', 'PUT');

            const res = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (res.status === 419) {
                setStatus('Sesi berakhir — muat ulang halaman.', 'error');

                return;
            }

            if (res.status === 422) {
                let message = 'Data ditolak — periksa isian, lalu tekan Simpan.';
                try {
                    const payload = await res.json();
                    const first = payload.errors ? Object.values(payload.errors)[0] : null;
                    if (Array.isArray(first) && first[0]) message = String(first[0]);
                } catch {
                    // Body tidak terbaca — pakai pesan default.
                }
                setStatus(message, 'error');

                return;
            }

            if (!res.ok) {
                setStatus('Gagal menyimpan — coba lagi atau tekan Simpan.', 'error');

                return;
            }

            setStatus('Tersimpan ' + formatClock(new Date()) + ' — pratinjau diperbarui.', 'ok');
            reloadPreview();
        } catch {
            setStatus('Gagal menyimpan — periksa koneksi, lalu tekan Simpan.', 'error');
        } finally {
            saving = false;
            if (queued) {
                queued = false;
                save();
            }
        }
    }

    function scheduleSave() {
        setStatus('Mengetik…', 'busy');
        clearTimeout(timer);
        timer = setTimeout(save, DEBOUNCE_MS);
    }

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);

    btnRefresh.addEventListener('click', () => {
        setStatus('Memuat pratinjau…', 'busy');
        reloadPreview();
    });

    // Toggle lebar kanvas: HP (390px, seperti layar ponsel) ↔ penuh.
    function setCanvasMode(mode) {
        const mobile = mode === 'mobile';
        canvas.style.maxWidth = mobile ? '390px' : '100%';
        btnMobile.setAttribute('aria-pressed', String(mobile));
        btnDesktop.setAttribute('aria-pressed', String(!mobile));
    }

    btnMobile.addEventListener('click', () => setCanvasMode('mobile'));
    btnDesktop.addEventListener('click', () => setCanvasMode('desktop'));
    setCanvasMode('mobile');

    // Drawer pratinjau di layar sempit (< xl); panel selalu tampil di desktop.
    function openPanel() {
        root.classList.remove('max-xl:hidden');
        if (backdrop) backdrop.classList.remove('hidden');
        root.setAttribute('aria-modal', 'true');
        btnClose?.focus();
    }

    function closePanel() {
        root.classList.add('max-xl:hidden');
        if (backdrop) backdrop.classList.add('hidden');
        root.removeAttribute('aria-modal');
        btnOpen?.focus();
    }

    btnOpen?.addEventListener('click', openPanel);
    btnClose?.addEventListener('click', closePanel);
    backdrop?.addEventListener('click', closePanel);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !root.classList.contains('max-xl:hidden')) closePanel();
    });
}

const root = document.getElementById('editor-live-preview');
if (root) initLivePreview(root);