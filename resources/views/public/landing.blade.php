@extends('layouts.public')

@section('title', SettingService::get('site.meta_title', 'HnetInvitation — Undangan Digital untuk Momen Berkesan'))

@section('meta_description', SettingService::get('site.meta_description', 'Buat undangan digital elegan dalam 30 menit: pilih template, isi editor tanpa kode, bagikan link personal ke setiap tamu lewat WhatsApp.'))

@push('meta')
    {{-- Hero tidak lagi memakai cover template: preload elemen LCP = poster video gift. --}}
    <link rel="preload" as="image" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url('img/bg-gift-poster.jpg') }}">
    @if($heroTemplate)
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ SettingService::get('site.meta_title', 'HnetInvitation') }}">
        <meta property="og:image" content="{{ $heroTemplate->thumbnailUrl() }}">
    @endif
@endpush

@section('content')

{{-- 1. HERO (docs/05 §1) — video gift jadi latar kanan full-bleed (pengganti cover template), konten di kiri --}}
<section class="relative isolate overflow-hidden border-b border-border bg-paper">
    <div class="pointer-events-none absolute inset-0 -z-10 select-none overflow-hidden" aria-hidden="true">
        <video data-autoplay-video
               class="absolute inset-y-0 right-0 h-full w-full object-cover object-center lg:w-[58%]"
               width="960" height="540"
               autoplay muted loop playsinline preload="metadata"
               poster="{{ \Illuminate\Support\Facades\Storage::disk('public')->url('img/bg-gift-poster.jpg') }}">
            <source src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url('img/bg-gift.mp4') }}" type="video/mp4">
        </video>
        {{-- Veil di kotak yang sama dengan video (lihat .ds-hero-fade di app.css) — sisi kiri memudar ke warna paper --}}
        <div class="ds-hero-fade absolute inset-y-0 right-0 w-full lg:w-[58%]"></div>
    </div>

    <div class="relative mx-auto flex min-h-[520px] max-w-7xl flex-col justify-center px-4 py-14 sm:px-6 lg:min-h-[620px] lg:px-8 lg:py-20">
        <div class="max-w-xl lg:max-w-[520px]">
            <p class="inline-flex items-center gap-2 rounded-full bg-brand-soft px-4 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-dark">
                <span class="h-1.5 w-1.5 rounded-full bg-coral" aria-hidden="true"></span>
                Undangan Digital Keluarga
            </p>
            <h1 class="mt-5 text-[32px] font-bold leading-[1.08] tracking-tight text-ink sm:text-[42px] lg:text-[48px]">
                Undangan Digital untuk <span class="text-brand">Momen Berkesan</span> — Tayang dalam 30 Menit
            </h1>
            <p class="mt-4 max-w-xl text-base leading-relaxed text-ink/75 sm:text-lg">
                Pilih template, isi data lewat editor tanpa kode, lalu bagikan link personal ke setiap tamu lewat WhatsApp. Tanpa aplikasi, tanpa ribet.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('public.catalog') }}"
                   class="inline-flex h-12 items-center justify-center gap-3 rounded-full bg-brand pl-7 pr-2 text-base font-semibold text-white shadow-sm transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                    Lihat Template
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/20" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7m0 0h-7m7 0v7"/>
                        </svg>
                    </span>
                </a>
                <a href="{{ $trialTemplate
                        ? route('public.template.show', ['template' => $trialTemplate->slug])
                        : route('public.catalog') }}"
                   class="inline-flex h-12 items-center justify-center rounded-full border border-border bg-white/90 px-7 text-base font-semibold text-ink backdrop-blur transition hover:border-brand hover:text-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                    Coba Gratis
                </a>
            </div>
            <ul class="mt-8 space-y-3">
                @foreach([
                    ['01', 'Undangan Digital', $totalActive.' desain siap pakai, RSVP, dan amplop digital', route('public.catalog')],
                    ['02', 'Editor Tanpa Kode', 'Isi data lewat editor visual, pratinjau langsung', route('public.landing').'#cara-kerja'],
                    ['03', 'Broadcast WhatsApp', 'Link personal per tamu, kehadiran tercatat rapi', route('public.landing').'#keunggulan'],
                ] as [$nomor, $judul, $keterangan, $tujuan])
                    <li>
                        <a href="{{ $tujuan }}"
                           class="group flex items-center gap-4 rounded-2xl border border-border bg-white/90 px-5 py-4 shadow-sm backdrop-blur transition hover:-translate-y-0.5 hover:border-brand hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                            <span class="text-sm font-bold tracking-tight text-brand-dark">{{ $nomor }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-base font-semibold text-ink">{{ $judul }}</span>
                                <span class="mt-0.5 block text-sm text-ink/70">{{ $keterangan }}</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-ink/40 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-brand"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7m0 0h-7m7 0v7"/>
                            </svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        {{-- Kartu statistik mengapung pojok kanan bawah (desktop) — angka nyata dari database --}}
        <div class="hidden lg:absolute lg:bottom-10 lg:right-8 lg:block">
            <div class="rounded-2xl border border-border bg-white/90 px-6 py-4 shadow-xl backdrop-blur">
                <p class="text-3xl font-bold tracking-tight text-ink">{{ number_format($publishedCount, 0, ',', '.') }}</p>
                <p class="mt-0.5 text-sm text-ink/70">undangan sudah tayang</p>
            </div>
        </div>
    </div>
</section>
{{-- 2. STRIP ANGKA — angka nyata dari database, bukan klaim karangan (docs/05 §1) --}}
<section class="border-b border-border bg-white" aria-label="Angka singkat platform">
    <dl class="mx-auto grid max-w-7xl grid-cols-1 divide-y divide-border px-4 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:px-6 lg:px-8">
        <div class="py-6 text-center sm:py-8">
            <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-gold">Desain siap pakai</dt>
            <dd class="mt-1 text-3xl font-bold text-ink">{{ $totalActive }}</dd>
        </div>
        <div class="py-6 text-center sm:py-8">
            <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-gold">Undangan tayang</dt>
            <dd class="mt-1 text-3xl font-bold text-ink">{{ $publishedCount }}</dd>
        </div>
        <div class="py-6 text-center sm:py-8">
            <dt class="text-xs font-semibold uppercase tracking-[0.18em] text-gold">Rata-rata siap tayang</dt>
            <dd class="mt-1 text-3xl font-bold text-ink">30 menit</dd>
        </div>
    </dl>
</section>

{{-- 3. PILAR — tiga kartu bernomor (docs/05 §1) --}}
<section id="keunggulan" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-12 sm:px-6 lg:px-8 lg:py-16" aria-labelledby="pilarHeading">
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold">Alurnya sesederhana ini</p>
    <h2 id="pilarHeading" class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Tiga langkah, undangan siap disebar</h2>

    <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-3">
        @foreach([
            ['01', 'Pilih desain', 'Telusuri katalog, coba pratinjau demo lewat tombol Coba Langsung, lalu pilih yang paling pas dengan acara keluarga.', 'bg-brand-soft'],
            ['02', 'Isi data tanpa kode', 'Editor visual: nama anak, jadwal tasyakuran, alamat, foto galeri, dan musik latar — semua dari browser.', 'bg-gold-soft'],
            ['03', 'Bagikan & pantau tamu', 'Link personal per tamu lewat WhatsApp; konfirmasi kehadiran dan amplop digital tercatat rapi.', 'bg-brand-soft'],
        ] as $pilar)
            <article class="rounded-2xl border border-border bg-white p-6 shadow-sm">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-full {{ $pilar[3] }} text-sm font-bold text-ink">{{ $pilar[0] }}</span>
                <h3 class="mt-4 text-lg font-semibold text-ink">{{ $pilar[1] }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-ink/75">{{ $pilar[2] }}</p>
            </article>
        @endforeach
    </div>

    <ul class="mt-6 flex flex-wrap gap-2">
        @foreach(['Broadcast WhatsApp otomatis', 'Amplop digital & RSVP', 'Aktif sampai H+30', 'Tanpa watermark iklan'] as $fitur)
            <li class="inline-flex items-center gap-2 rounded-full border border-border bg-white px-4 py-2 text-sm text-ink">
                <svg class="h-4 w-4 text-accent-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/>
                </svg>
                {{ $fitur }}
            </li>
        @endforeach
    </ul>
</section>
{{-- 4. SOROTAN — carousel desain unggulan, komponen yang sama dengan katalog --}}
<x-catalog-spotlight :templates="$spotlightTemplates" :demo-template-ids="$demoTemplateIds"/>

{{-- 5. KATALOG RINGKAS — chip kategori + 8 desain terbaru (docs/05 §1) --}}
<section id="katalog" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-12 sm:px-6 lg:px-8 lg:py-16" aria-labelledby="katalogLandingHeading">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold">Katalog desain</p>
            <h2 id="katalogLandingHeading" class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Semua Desain</h2>
            <p class="mt-2 max-w-prose text-sm text-ink/70">
                Saring cepat lewat kategori, atau buka katalog lengkap untuk pencarian dan urutan harga.
            </p>
        </div>
        <a href="{{ route('public.catalog') }}"
           class="inline-flex h-11 shrink-0 items-center rounded-full border border-border bg-white px-5 text-sm font-semibold text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
            Lihat Semua Desain →
        </a>
    </div>

    @if($categories->isNotEmpty())
        <nav class="mt-6 flex flex-wrap gap-2" aria-label="Kategori template">
            <a href="{{ route('public.catalog') }}"
               class="inline-flex h-11 items-center rounded-full border border-border bg-white px-4 text-sm font-medium text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Semua
            </a>
            @foreach($categories as $category)
                <a href="{{ route('public.catalog', ['kategori' => $category->slug]) }}"
                   class="inline-flex h-11 items-center rounded-full border border-border bg-white px-4 text-sm font-medium text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                    {{ $category->name }}
                </a>
            @endforeach
        </nav>
    @endif

    @if($latestTemplates->isNotEmpty())
        <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($latestTemplates as $template)
                <x-template-card :template="$template" :has-demo="in_array($template->id, $demoTemplateIds)"/>
            @endforeach
        </div>
    @else
        <p class="mt-8 rounded-2xl border border-border bg-white p-6 text-center text-sm text-ink/70">
            Template belum tersedia — silakan kembali lagi nanti.
        </p>
    @endif
</section>
{{-- 6. CARA KERJA — dua jalur (docs/05 §1) --}}
<section id="cara-kerja" class="scroll-mt-20 border-y border-border bg-brand-soft/50 py-12 lg:py-16" aria-labelledby="caraKerjaHeading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 id="caraKerjaHeading" class="text-center text-2xl font-bold tracking-tight text-ink sm:text-3xl">Cara Kerja — Dua Jalur</h2>
        <p class="mx-auto mt-2 max-w-prose text-center text-sm text-ink/70">
            Pilih yang paling nyaman: kerjakan sendiri dengan editor visual, atau serahkan ke tim kami.
        </p>
        <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-border bg-white p-6 shadow-sm">
                <p class="inline-flex rounded-full bg-brand px-3 py-1 text-xs font-semibold text-white">Jalur A — Kerjakan Sendiri</p>
                <ol class="mt-4 space-y-3 text-sm text-ink/80">
                    <li class="flex gap-3"><span class="font-bold text-brand">1.</span> Pilih template di katalog.</li>
                    <li class="flex gap-3"><span class="font-bold text-brand">2.</span> Order &amp; bayar (transfer manual, verifikasi ≤ 1×24 jam).</li>
                    <li class="flex gap-3"><span class="font-bold text-brand">3.</span> Isi copywriting + unggah foto lewat editor visual.</li>
                    <li class="flex gap-3"><span class="font-bold text-brand">4.</span> Publish &amp; bagikan link personal per tamu.</li>
                </ol>
            </div>
            <div class="rounded-2xl border border-gold bg-gold-soft/60 p-6 shadow-sm">
                <p class="inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-gold">Jalur B — Dibantu Tim</p>
                <ol class="mt-4 space-y-3 text-sm text-ink/80">
                    <li class="flex gap-3"><span class="font-bold text-accent-ink">1.</span> Isi formulir brief (cerita, jadwal, foto).</li>
                    <li class="flex gap-3"><span class="font-bold text-accent-ink">2.</span> Tim admin menyetelkan undangan ≤ 1×24 jam kerja.</li>
                    <li class="flex gap-3"><span class="font-bold text-accent-ink">3.</span> Anda review hasilnya.</li>
                    <li class="flex gap-3"><span class="font-bold text-accent-ink">4.</span> Publish &amp; bagikan — revisi kecil tetap bisa.</li>
                </ol>
            </div>
        </div>
    </div>
</section>
{{-- 7. PORTOFOLIO — undangan published bertanda is_portfolio, scroll-snap horizontal (docs/05 §1) --}}
<section id="portofolio" class="scroll-mt-20 py-12 lg:py-16" aria-labelledby="portofolioHeading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold">Contoh nyata</p>
        <h2 id="portofolioHeading" class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Portofolio Undangan</h2>
        <p class="mt-2 max-w-prose text-sm text-ink/70">
            Contoh undangan nyata yang pernah dibuat dengan platform ini — geser ke samping untuk melihat lainnya, klik untuk membuka pratinjau.
        </p>

        @if($portfolios->isNotEmpty())
            <ul class="no-scrollbar mt-8 flex snap-x snap-mandatory gap-4 overflow-x-auto pb-4" aria-label="Daftar portofolio undangan">
                @foreach($portfolios as $portfolio)
                    <li class="w-64 shrink-0 snap-start sm:w-72">
                        <a href="{{ route('invitation.show', ['slug' => $portfolio->slug]) }}"
                           class="group flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                            <div class="relative">
                                <img src="{{ $portfolio->template->thumbnailUrl() }}"
                                     alt="Pratinjau {{ $portfolio->title }}"
                                     width="600" height="800" loading="lazy" decoding="async"
                                     class="aspect-[3/4] w-full object-cover">
                                <span class="absolute right-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-border">
                                    Contoh
                                </span>
                            </div>
                            <div class="flex flex-1 flex-col p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gold">{{ $portfolio->template->category?->name }}</p>
                                <h3 class="mt-1 text-base font-semibold text-ink group-hover:text-brand">{{ $portfolio->title }}</h3>
                                <p class="mt-auto inline-flex items-center gap-1 pt-3 text-sm font-medium text-brand">
                                    Buka pratinjau
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8 8 17M17 8H9m8 0v8"/>
                                    </svg>
                                </p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-8 rounded-2xl border border-border bg-white p-6 text-center text-sm text-ink/70">
                Portofolio belum tersedia. Lihat contoh lewat halaman <a href="{{ route('public.catalog') }}" class="font-medium text-brand underline">katalog template</a>.
            </p>
        @endif
    </div>
</section>
{{-- 8. TESTIMONI — statis fase awal (docs/05 §1) --}}
<section class="border-y border-border bg-gold-soft/40 py-12 lg:py-16" aria-labelledby="testimoniHeading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold">Cerita keluarga</p>
        <h2 id="testimoniHeading" class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Kata Mereka</h2>
        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['Bu Rina', 'Sukabumi', 'Tamu semua bilang undangannya cakep banget. Cuma 1 malam edit, besoknya langsung disebar ke grup keluarga.'],
                ['Pak Dedi', 'Bogor', 'Link per tamu bikin undangan terasa personal. Broadcast WA-nya hemat waktu — 80 tamu selesai 10 menit.'],
                ['Bu Fitri', 'Depok', 'Awalnya takut ribet, ternyata cukup isi form. Amplop digitalnya juga membantu, tamu bisa transfer langsung.'],
            ] as $testimoni)
                <figure class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <div class="flex gap-1 text-coral" aria-hidden="true">
                        @for($i = 0; $i < 5; $i++)
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.07 3.29a1 1 0 0 0 .95.69h3.46c.97 0 1.37 1.24.59 1.81l-2.8 2.03a1 1 0 0 0-.36 1.12l1.07 3.29c.3.92-.76 1.69-1.54 1.12l-2.8-2.03a1 1 0 0 0-1.18 0l-2.8 2.03c-.78.57-1.84-.2-1.54-1.12l1.07-3.29a1 1 0 0 0-.36-1.12L2.98 8.72c-.78-.57-.38-1.81.59-1.81h3.46a1 1 0 0 0 .95-.69l1.07-3.29Z"/></svg>
                        @endfor
                    </div>
                    <blockquote class="mt-3 text-sm leading-relaxed text-ink/80">{{ $testimoni[2] }}</blockquote>
                    <figcaption class="mt-3 text-xs text-ink/70">
                        <span class="font-semibold text-ink">{{ $testimoni[0] }}</span> — {{ $testimoni[1] }}
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
{{-- 9. FAQ — accordion <details> (tanpa JS) — docs/05 §1 --}}
<section id="faq" class="scroll-mt-20 py-12 lg:py-16" aria-labelledby="faqHeading">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <p class="text-center text-xs font-semibold uppercase tracking-[0.2em] text-gold">Masih ragu?</p>
        <h2 id="faqHeading" class="mt-2 text-center text-2xl font-bold tracking-tight text-ink sm:text-3xl">Pertanyaan Umum</h2>
        <div class="mt-8 space-y-3">
            @foreach([
                ['Bagaimana cara bayarnya?', 'Transfer manual ke rekening yang tertera saat order, lalu unggah bukti pembayaran. Verifikasi ≤ 1×24 jam — undangan langsung aktif setelah diverifikasi.'],
                ['Berapa lama undangan aktif?', 'Undangan aktif sampai 30 hari setelah tanggal acara (H+30), sehingga tamu yang terlambat tetap bisa membuka.'],
                ['Bisa dibantu tim admin?', 'Bisa. Pilih opsi "Dibantu Tim" saat order, isi formulir brief, dan tim kami menyetelkan undangan ≤ 1×24 jam kerja. Anda tinggal review dan publish.'],
                ['Bisa edit setelah undangan aktif?', 'Bisa. Editor visual tetap terbuka sampai H+30 — perbaiki data, foto, atau musik kapan pun tanpa mengubah link.'],
                ['Bisa naik paket tanpa ganti link?', 'Bisa. Link undangan tetap sama; fitur dan tema mengikuti paket baru yang Anda pilih.'],
                ['Apakah ada watermark iklan di undangan?', 'Tidak ada iklan. Hanya kredit kecil "dibuat dengan HnetInvitation" di footer — dapat disembunyikan pada paket Premium.'],
            ] as $faq)
                <details class="group rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-ink [&::-webkit-details-marker]:hidden">
                        {{ $faq[0] }}
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold-soft text-accent-ink transition group-open:rotate-45" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" d="M12 5v14m-7-7h14"/>
                            </svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-sm leading-relaxed text-ink/75">{{ $faq[1] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
{{-- 10. CTA PENUTUP + footer dari layout (docs/05 §1) --}}
<section class="mx-auto max-w-7xl px-4 pb-12 sm:px-6 lg:px-8 lg:pb-16">
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-dark via-brand to-brand-dark px-6 py-12 text-center sm:px-10">
        <div class="absolute -left-10 -top-10 h-48 w-48 rounded-full bg-sky/25 blur-3xl" aria-hidden="true"></div>
        <div class="absolute -bottom-12 -right-8 h-56 w-56 rounded-full bg-coral/25 blur-3xl" aria-hidden="true"></div>

        <h2 class="relative text-2xl font-bold tracking-tight text-white sm:text-3xl">Siap menyebar undangan dalam 30 menit?</h2>
        <p class="relative mx-auto mt-3 max-w-xl text-sm leading-relaxed text-white/85">
            Pilih template sekarang, isi data keluarga Anda, dan bagikan link personal ke setiap tamu lewat WhatsApp.
        </p>
        <div class="relative mt-6 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('public.catalog') }}"
               class="inline-flex h-12 items-center justify-center rounded-full bg-white px-8 text-base font-semibold text-brand shadow-sm transition hover:bg-gold-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Lihat Template
            </a>
            <a href="{{ $trialTemplate
                    ? route('public.template.show', ['template' => $trialTemplate->slug])
                    : route('public.catalog') }}"
               class="inline-flex h-12 items-center justify-center rounded-full border border-white/70 px-8 text-base font-semibold text-white transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Coba Gratis
            </a>
        </div>
    </div>
</section>
@endsection
