{{-- Tema Bordeaux Baroque — Pernikahan (v1.0.2).
     Kontrak ZIP: docs/tema-zip/00-PANDUAN-TEMA-ZIP.md — tanpa blok PHP mentah,
     seluruh data mengalir lewat $config / $meta, interaksi di public/js/app.js. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $meta['title'] }}</title>
    <meta name="description" content="{{ $meta['description'] }}">
    <meta name="theme-color" content="#1d0608">
    @if (! empty($noindex))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $meta['title'] }}">
    <meta property="og:title" content="{{ $meta['title'] }}">
    <meta property="og:description" content="{{ $meta['description'] }}">
    <meta property="og:url" content="{{ $meta['ogUrl'] }}">
    <meta property="og:image" content="{{ $meta['ogImage'] }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $meta['title'] }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('templates/baroque-dark-red/assets/img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Manrope:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('templates/baroque-dark-red/css/style.css') }}?v=3">
</head>
<body class="is-locked">

    @if ($isPreview)
        {{-- Banner pratinjau katalog: tipis, dapat ditutup. --}}
        <style>
            .preview-banner{position:fixed;inset:0 0 auto 0;z-index:9999;display:flex;align-items:center;justify-content:center;gap:.75rem;padding:.5rem 2.5rem .5rem .75rem;background:#7a1622;color:#fbeed7;font:600 12px/1.4 "Manrope",system-ui,sans-serif;text-align:center;}
            .preview-banner a{color:#f1d9a3;text-decoration:underline;}
            .preview-banner__close{position:absolute;right:.25rem;top:50%;transform:translateY(-50%);height:2.25rem;width:2.25rem;border:0;background:transparent;color:#fbeed7;cursor:pointer;font-size:1.25rem;line-height:1;border-radius:.5rem;}
            .preview-banner__close:hover{background:rgba(255,255,255,.15);}
        </style>
        <div class="preview-banner" id="previewBanner" role="region" aria-label="Banner pratinjau">
            <span>Ini pratinjau dengan data contoh — <a href="{{ route('public.template.show', ['template' => $invitation->template->slug]) }}">Buat undangan Anda →</a></span>
            <button type="button" class="preview-banner__close" id="previewBannerClose" aria-label="Tutup banner">&times;</button>
        </div>
    @endif

    <a class="skip-link" href="#salam">Langsung ke isi undangan</a>

    @include('templates.baroque-dark-red.partials.sprite')
    @include('templates.baroque-dark-red.partials.cover')

    <div class="scroll-progress" aria-hidden="true"><span data-progress-bar></span></div>

    <main id="konten" class="page" tabindex="-1">
        @include('templates.baroque-dark-red.partials.salam')
        @include('templates.baroque-dark-red.partials.couple')
        @include('templates.baroque-dark-red.partials.event')

        @if (! empty($config['features']['countdown']))
            @include('templates.baroque-dark-red.partials.countdown')
        @endif

        @include('templates.baroque-dark-red.partials.story')

        @if (! empty($config['features']['gallery']) && ! empty($config['gallery']['photos']))
            @include('templates.baroque-dark-red.partials.gallery')
        @endif

        @if (! empty($config['features']['amplop']))
            @include('templates.baroque-dark-red.partials.amplop')
        @endif

        @if (! empty($config['features']['reservasi']))
            @include('templates.baroque-dark-red.partials.reservasi')
        @endif

        @if (! empty($config['features']['komentar']))
            @include('templates.baroque-dark-red.partials.komentar')
        @endif

        @include('templates.baroque-dark-red.partials.closing')
    </main>
    <nav class="section-dots" data-dots aria-label="Navigasi bagian undangan"></nav>

    @if (! empty($config['features']['autoScroll']))
        {{-- Gulir otomatis per bagian: tombol muncul setelah cover dibuka. --}}
        <button type="button" id="autoscroll-toggle"
                class="autoscroll-toggle{{ ! empty($config['features']['music']) ? ' autoscroll-toggle--stacked' : '' }}"
                aria-pressed="false" aria-label="Mulai gulir otomatis" title="Gulir otomatis antar bagian">
            <svg class="ico autoscroll-toggle__play" aria-hidden="true"><use href="#ico-play"></use></svg>
            <svg class="ico autoscroll-toggle__pause" aria-hidden="true"><use href="#ico-pause"></use></svg>
        </button>
    @endif

    @if (! empty($config['features']['amplop']))
        <a class="gift-fab" href="#amplop" data-gift-fab aria-label="Buka amplop digital" title="Tanda Kasih">
            <span class="gift-fab__icon" aria-hidden="true">
                <svg class="ico"><use href="#ico-gift"></use></svg>
            </span>
        </a>
    @endif

    @if (! empty($config['features']['music']))
        <audio id="bg-music" src="{{ $config['music']['src'] ?? '' }}" loop preload="none" playsinline></audio>
        <button type="button" id="music-toggle" class="music-toggle" aria-pressed="false" aria-label="Putar musik"
                title="{{ $config['music']['autoplayBlockedNote'] ?? 'Putar musik' }}">
            <svg class="ico" aria-hidden="true"><use href="#ico-music"></use></svg>
        </button>
    @endif

    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Lihat foto" hidden>
        <div class="lightbox__backdrop" data-lightbox-close></div>
        <figure class="lightbox__figure">
            <img id="lightbox-img" alt="" decoding="async">
            <figcaption class="lightbox__caption" data-lightbox-caption></figcaption>
        </figure>
        <button type="button" class="lightbox__btn lightbox__btn--prev" data-lightbox-prev aria-label="Sebelumnya">
            <svg class="ico" aria-hidden="true"><use href="#ico-chevron-left"></use></svg>
        </button>
        <button type="button" class="lightbox__btn lightbox__btn--next" data-lightbox-next aria-label="Berikutnya">
            <svg class="ico" aria-hidden="true"><use href="#ico-chevron-right"></use></svg>
        </button>
        <button type="button" class="lightbox__btn lightbox__close" data-lightbox-close aria-label="Tutup">
            <svg class="ico" aria-hidden="true"><use href="#ico-close"></use></svg>
        </button>
    </div>

    <p class="toast" id="toast" role="status" aria-live="polite"></p>

    <script>window.INVITATION = @json($config);</script>
    <script src="{{ asset('templates/baroque-dark-red/js/app.js') }}?v=3" defer></script>
    @if ($isPreview)
        <script>
            (function () {
                var close = document.getElementById('previewBannerClose');
                var banner = document.getElementById('previewBanner');
                if (close && banner) {
                    close.addEventListener('click', function () { banner.remove(); });
                }
            })();
        </script>
    @endif
</body>
</html>
