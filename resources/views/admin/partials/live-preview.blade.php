@props(['previewUrl', 'formSelector' => '#invitation-data-form'])

{{-- Panel pratinjau langsung editor data (docs/04) — dipakai customer & admin.
     Pratinjau sama-origin sehingga X-Frame-Options SAMEORIGIN tetap lolos. --}}
<div id="editor-live-preview"
     data-preview-url="{{ $previewUrl }}"
     data-form-selector="{{ $formSelector }}"
     role="dialog"
     aria-label="Panel pratinjau undangan"
     class="max-xl:fixed max-xl:inset-x-3 max-xl:top-20 max-xl:bottom-3 max-xl:z-40 max-xl:hidden xl:sticky xl:top-24 xl:h-[calc(100vh-8rem)] flex flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-lg"
>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 border-b border-border px-4 py-3">
        <h2 class="text-sm font-semibold text-ink">Pratinjau Langsung</h2>
        <p id="lp-status" role="status" aria-live="polite" class="text-xs font-medium text-gray-400">Mengikuti data tersimpan</p>

        <div class="ms-auto flex items-center gap-2">
            <div class="flex rounded-lg border border-border p-0.5" role="group" aria-label="Lebar kanvas pratinjau">
                <button type="button" id="lp-mobile" aria-pressed="true"
                        class="rounded-md px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 aria-pressed:bg-brand aria-pressed:text-paper">
                    📱 HP
                </button>
                <button type="button" id="lp-desktop" aria-pressed="false"
                        class="rounded-md px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 aria-pressed:bg-brand aria-pressed:text-paper">
                    🖥️ Desktop
                </button>
            </div>
            <button type="button" id="lp-refresh" title="Muat ulang pratinjau" aria-label="Muat ulang pratinjau"
                    class="rounded-lg border border-border p-1.5 text-gray-600 hover:bg-gray-50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356m-4.992 4.992A8.25 8.25 0 0 0 5.566 5.566a8.25 8.25 0 1 0 12.868 12.868m0-4.992h-4.992m4.992 0v4.992"/>
                </svg>
            </button>
            <button type="button" id="lp-close" aria-label="Tutup panel pratinjau"
                    class="rounded-lg border border-border p-1.5 text-gray-600 hover:bg-gray-50 xl:hidden">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M6 18 18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="relative flex-1 overflow-hidden bg-gray-100 p-3">
        <div id="lp-canvas" class="relative mx-auto h-full w-full">
            <iframe id="lp-frame" src="{{ $previewUrl }}" title="Pratinjau undangan"
                    class="h-full w-full rounded-xl border border-border bg-white"></iframe>
            <div id="lp-shimmer" aria-hidden="true"
                 class="pointer-events-none absolute inset-0 hidden animate-pulse rounded-xl bg-white/70 motion-reduce:animate-none"></div>
        </div>
    </div>
</div>

{{-- Pembuka drawer pratinjau — hanya layar sempit (< xl). --}}
<button type="button" id="lp-open"
        class="xl:hidden fixed bottom-4 end-4 z-40 rounded-full bg-brand px-4 py-3 text-sm font-semibold text-paper shadow-lg hover:bg-brand-dark">
    👁️ Lihat Pratinjau
</button>
<div id="lp-backdrop" class="fixed inset-0 z-30 bg-black/40" hidden></div>
