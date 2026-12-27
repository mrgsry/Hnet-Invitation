{{-- Tema starter ZIP — panduan: docs/tema-zip/00-PANDUAN-TEMA-ZIP.md
     Ganti semua "contoh-khitan" di bawah dengan folder tema Anda (sama dengan
     nilai "folder" di template.json). Jangan memakai blok PHP mentah, cetak
     mentah, atau short-echo PHP di tema ZIP — ditolak validator. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta['title'] }}</title>
    <meta name="description" content="{{ $meta['description'] }}">
    @if (! empty($noindex))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:title" content="{{ $meta['title'] }}">
    <meta property="og:description" content="{{ $meta['description'] }}">
    <meta property="og:image" content="{{ $meta['ogImage'] }}">
    <meta property="og:url" content="{{ $meta['ogUrl'] }}">
    <link rel="stylesheet" href="{{ asset('templates/contoh-khitan/css/style.css') }}?v=1">
</head>
<body class="is-locked">

    @include('templates.contoh-khitan.partials.cover')

    <main id="konten">
        <section class="section section--salam">
            <p class="eyebrow">Assalamualaikum Warahmatullahi Wabarakatuh</p>
            <p class="quote">{{ $config['quote'] ?? '' }}</p>
        </section>

        <section class="section">
            <h2 class="section__title">Putra dari</h2>
            <p class="parents">{{ $config['parents']['father'] ?? '' }}</p>
            <p class="parents">&amp; {{ $config['parents']['mother'] ?? '' }}</p>
            <p class="child">{{ $config['child']['name'] ?? 'Nama Anak' }}</p>
            @if (! empty($config['child']['nickname']))
                <p class="child__nick">Akrab disapa {{ $config['child']['nickname'] }}</p>
            @endif
        </section>

        <section class="section" id="acara">
            <h2 class="section__title">Insya Allah diselenggarakan pada</h2>
            <p class="event__day">{{ $config['event']['dayLabel'] ?? '' }}</p>
            <p class="event__time">{{ $config['event']['timeLabel'] ?? '' }}</p>
            <p class="event__place">{{ $config['event']['address'] ?? '' }}</p>
            @if (! empty($config['event']['addressDetail']))
                <p class="event__detail">{{ $config['event']['addressDetail'] }}</p>
            @endif
            @if (! empty($config['event']['mapsUrl']))
                <p><a class="btn btn--ghost" href="{{ $config['event']['mapsUrl'] }}" target="_blank" rel="noopener">Lihat Lokasi</a></p>
            @endif
        </section>

        @if (! empty($config['features']['countdown']))
            <section class="section" data-countdown data-date="{{ $config['event']['dateISO'] ?? '' }}">
                <h2 class="section__title">Menuju hari acara</h2>
                <div class="countdown">
                    <span class="countdown__box"><strong data-countdown-days>0</strong><small>Hari</small></span>
                    <span class="countdown__box"><strong data-countdown-hours>0</strong><small>Jam</small></span>
                    <span class="countdown__box"><strong data-countdown-minutes>0</strong><small>Menit</small></span>
                    <span class="countdown__box"><strong data-countdown-seconds>0</strong><small>Detik</small></span>
                </div>
            </section>
        @endif

        @if (! empty($config['event']['agenda']))
            <section class="section">
                <h2 class="section__title">Susunan Acara</h2>
                <ul class="agenda">
                    @foreach ($config['event']['agenda'] as $item)
                        <li class="agenda__row">
                            <span class="agenda__time">{{ $item['time'] ?? '' }}</span>
                            <span class="agenda__title">{{ $item['title'] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if (! empty($config['features']['gallery']) && ! empty($config['gallery']['photos']))
            <section class="section">
                <h2 class="section__title">Galeri</h2>
                <div class="gallery">
                    @foreach ($config['gallery']['photos'] as $photo)
                        <img class="gallery__item"
                             src="{{ \Illuminate\Support\Str::startsWith($photo, ['http://', 'https://', '/']) ? $photo : ($config['gallery']['folder'] ?? '').$photo }}"
                             alt="Foto galeri {{ $loop->iteration }}"
                             loading="{{ ! empty($config['gallery']['lazy']) ? 'lazy' : 'eager' }}"
                             decoding="async">
                    @endforeach
                </div>
            </section>
        @endif

        @if (! empty($config['features']['amplop']) && ! empty($config['amplop']['account']))
            <section class="section section--amplop">
                <h2 class="section__title">Tanda Kasih</h2>
                <p class="amplop__bank">{{ $config['amplop']['bank'] ?? '' }}</p>
                <p class="amplop__account" data-account>{{ $config['amplop']['account'] }}</p>
                <p class="amplop__holder">a.n. {{ $config['amplop']['holder'] ?? '' }}</p>
                <button type="button" class="btn btn--primary" data-copy="{{ $config['amplop']['account'] }}">Salin Nomor Rekening</button>
            </section>
        @endif

        @if (! empty($config['features']['rsvp']) && ! empty($config['rsvp']['waNumber']))
            <section class="section">
                <h2 class="section__title">Konfirmasi Kehadiran</h2>
                <a class="btn btn--primary" target="_blank" rel="noopener"
                   href="https://wa.me/{{ $config['rsvp']['waNumber'] }}?text={{ urlencode($config['rsvp']['message'] ?? '') }}">Kirim Ucapan via WhatsApp</a>
            </section>
        @endif

        <section class="section section--penutup">
            <p>Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.</p>
            <p class="sender">{{ $config['sender']['host'] ?? '' }}</p>
        </section>
    </main>

    @if (! empty($config['features']['music']))
        <audio id="bg-music" src="{{ $config['music']['src'] ?? '' }}" loop preload="none"></audio>
        <button type="button" id="music-toggle" class="music-toggle" aria-pressed="false" aria-label="Putar / hentikan musik">♪</button>
    @endif

    <script>window.INVITATION = @json($config);</script>
    <script src="{{ asset('templates/contoh-khitan/js/app.js') }}?v=1" defer></script>
</body>
</html>
