@extends('layouts.public')

@section('title', SettingService::get('site.meta_title', 'KhitanInvitation — Undangan Digital Khitanan yang Berkesan'))

@section('meta_description', SettingService::get('site.meta_description', 'Buat undangan khitanan digital elegan dalam 30 menit: pilih template, isi editor tanpa kode, bagikan link personal ke setiap tamu lewat WhatsApp.'))

@push('meta')
    @if($heroTemplate)
        <link rel="preload" as="image" href="{{ $heroTemplate->thumbnailUrl() }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ SettingService::get('site.meta_title', 'KhitanInvitation') }}">
        <meta property="og:image" content="{{ $heroTemplate->thumbnailUrl() }}">
    @endif
@endpush

@section('content')

{{-- 1. HERO — latar foto template + gradasi emerald (docs/05 §1) --}}
<section class="relative isolate overflow-hidden bg-brand-dark">
    @if($heroTemplate)
        <img src="{{ $heroTemplate->thumbnailUrl() }}" alt="" aria-hidden="true"
             width="600" height="800" decoding="async"
             class="absolute inset-0 -z-10 h-full w-full object-cover opacity-25">
    @endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-dark/95 via-brand/90 to-brand-dark/85" aria-hidden="true"></div>

    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8 lg:py-24">
        <div class="max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-widest text-gold">Undangan Digital Khitanan</p>
            <h1 class="mt-3 text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                Undangan Digital Khitanan yang Berkesan — Tayang dalam 30 Menit
            </h1>
            <p class="mt-4 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg">
                Pilih template, isi data lewat editor tanpa kode, lalu bagikan link personal ke setiap tamu lewat WhatsApp. Tanpa aplikasi, tanpa ribet.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('public.catalog') }}"
                   class="inline-flex h-12 items-center justify-center rounded-lg bg-white px-6 text-base font-semibold text-brand shadow-sm transition hover:bg-gold-soft focus-visible:outline-2 focus-visible:outline-gold">
                    Lihat Template
                </a>
                <a href="{{ $trialTemplate
                        ? route('public.template.show', ['template' => $trialTemplate->slug])
                        : route('public.catalog') }}"
                   class="inline-flex h-12 items-center justify-center rounded-lg border border-white/60 px-6 text-base font-semibold text-white transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-gold">
                    Coba Gratis
                </a>
            </div>
        </div>
    </div>
</section>

{{-- 2. KEUNGGULAN — 6 kartu ikon (docs/05 §1) --}}
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" aria-labelledby="keunggulanHeading">
    <h2 id="keunggulanHeading" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Kenapa KhitanInvitation?</h2>
    <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach([
            ['Pilih template sendiri', 'Telusuri katalog dan pilih tema yang paling pas untuk acara keluarga Anda.', 'M4 4h16v16H4z'],
            ['Editor visual tanpa kode', 'Isi nama anak, tanggal, alamat, dan unggah foto langsung dari browser.', 'M16 18l6-6-6-6M8 6l-6 6 6 6'],
            ['Link personal per tamu', 'Setiap tamu dibuka dengan sapaan namanya sendiri di halaman cover.', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
            ['Broadcast WhatsApp', 'Pesan undangan + link personal disiapkan otomatis, tinggal kirim.', 'M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z'],
            ['Amplop digital & RSVP', 'Rekening hadiah dan konfirmasi kehadiran tertata rapi dalam satu link.', 'M2 8.5 12 3l10 5.5v7L12 21 2 15.5v-7Z'],
            ['Aktif sampai H+30', 'Undangan tetap online 30 hari setelah acara untuk tamu yang terlambat.', 'M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        ] as $keunggulan)
            <div class="rounded-xl border border-border bg-white p-5 shadow-sm">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-brand-soft text-brand" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $keunggulan[2] }}"/>
                    </svg>
                </span>
                <h3 class="mt-3 text-base font-semibold text-ink">{{ $keunggulan[0] }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-ink/70">{{ $keunggulan[1] }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- 3. TEMPLATE UNGGULAN — kartu is_featured (docs/05 §1) --}}
<section class="bg-brand-soft/60 py-12 lg:py-16" aria-labelledby="unggulanHeading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4">
            <h2 id="unggulanHeading" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Template Unggulan</h2>
            <a href="{{ route('public.catalog') }}" class="shrink-0 py-3 text-sm font-medium text-brand hover:text-accent-ink">
                Lihat Semua →
            </a>
        </div>

        @if($featuredTemplates->isNotEmpty())
            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($featuredTemplates as $featured)
                    <x-template-card :template="$featured"/>
                @endforeach
            </div>
        @else
            <p class="mt-8 rounded-xl border border-border bg-white p-6 text-center text-sm text-ink/70">
                Template unggulan belum tersedia — lihat <a href="{{ route('public.catalog') }}" class="font-medium text-brand underline">katalog</a>.
            </p>
        @endif
    </div>
</section>

{{-- 4. CARA KERJA — dua jalur (docs/05 §1) --}}
<section id="cara-kerja" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-12 sm:px-6 lg:px-8 lg:py-16" aria-labelledby="caraKerjaHeading">
    <h2 id="caraKerjaHeading" class="text-center text-2xl font-bold tracking-tight text-ink sm:text-3xl">Cara Kerja — Dua Jalur</h2>
    <p class="mx-auto mt-2 max-w-prose text-center text-sm text-ink/70">
        Pilih yang paling nyaman: kerjakan sendiri dengan editor visual, atau serahkan ke tim kami.
    </p>
    <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-border bg-white p-6 shadow-sm">
            <p class="inline-flex rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">Jalur A — Kerjakan Sendiri</p>
            <ol class="mt-4 space-y-3 text-sm text-ink/80">
                <li class="flex gap-3"><span class="font-bold text-brand">1.</span> Pilih template di katalog.</li>
                <li class="flex gap-3"><span class="font-bold text-brand">2.</span> Order &amp; bayar (transfer manual, verifikasi ≤ 1×24 jam).</li>
                <li class="flex gap-3"><span class="font-bold text-brand">3.</span> Isi copywriting + unggah foto lewat editor visual.</li>
                <li class="flex gap-3"><span class="font-bold text-brand">4.</span> Publish &amp; bagikan link personal per tamu.</li>
            </ol>
        </div>
        <div class="rounded-2xl border border-gold bg-gold-soft/50 p-6 shadow-sm">
            <p class="inline-flex rounded-full bg-gold-soft px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-gold">Jalur B — Dibantu Tim</p>
            <ol class="mt-4 space-y-3 text-sm text-ink/80">
                <li class="flex gap-3"><span class="font-bold text-accent-ink">1.</span> Isi formulir brief (cerita, jadwal, foto).</li>
                <li class="flex gap-3"><span class="font-bold text-accent-ink">2.</span> Tim admin menyetelkan undangan ≤ 1×24 jam kerja.</li>
                <li class="flex gap-3"><span class="font-bold text-accent-ink">3.</span> Anda review hasilnya.</li>
                <li class="flex gap-3"><span class="font-bold text-accent-ink">4.</span> Publish &amp; bagikan — revisi kecil tetap bisa.</li>
            </ol>
        </div>
    </div>
</section>

{{-- 5. PORTOFOLIO — undangan published bertanda is_portfolio (docs/05 §1) --}}
<section id="portofolio" class="scroll-mt-20 bg-brand-soft/60 py-12 lg:py-16" aria-labelledby="portofolioHeading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 id="portofolioHeading" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Portofolio Undangan</h2>
        <p class="mt-2 max-w-prose text-sm text-ink/70">
            Contoh undangan nyata yang pernah dibuat dengan platform ini — klik untuk membuka pratinjau.
        </p>

        @if($portfolios->isNotEmpty())
            <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($portfolios as $portfolio)
                    <a href="{{ route('invitation.show', ['slug' => $portfolio->slug]) }}"
                       class="group overflow-hidden rounded-xl border border-border bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md focus-visible:outline-2 focus-visible:outline-gold">
                        <div class="relative">
                            <img src="{{ $portfolio->template->thumbnailUrl() }}"
                                 alt="Pratinjau {{ $portfolio->title }}"
                                 width="600" height="800" loading="lazy" decoding="async"
                                 class="aspect-[3/4] w-full object-cover">
                            <span class="absolute right-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-brand ring-1 ring-border">
                                Contoh
                            </span>
                        </div>
                        <div class="p-4">
                            <p class="text-xs uppercase tracking-wide text-ink/60">{{ $portfolio->template->category?->name }}</p>
                            <h3 class="mt-1 text-base font-semibold text-ink group-hover:text-brand">{{ $portfolio->title }}</h3>
                            <p class="mt-2 inline-flex items-center gap-1 py-2 text-sm font-medium text-brand">
                                Buka pratinjau
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 8 8 17M17 8H9m8 0v8"/>
                                </svg>
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <p class="mt-8 rounded-xl border border-border bg-white p-6 text-center text-sm text-ink/70">
                Portofolio belum tersedia. Lihat contoh lewat halaman <a href="{{ route('public.catalog') }}" class="font-medium text-brand underline">katalog template</a>.
            </p>
        @endif
    </div>
</section>

{{-- 6. TESTIMONI — statis fase awal (docs/05 §1) --}}
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16" aria-labelledby="testimoniHeading">
    <h2 id="testimoniHeading" class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Kata Mereka</h2>
    <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach([
            ['Bu Rina', 'Sukabumi', 'Tamu semua bilang undangannya cakep banget. Cuma 1 malam edit, besoknya langsung disebar ke grup keluarga.'],
            ['Pak Dedi', 'Bogor', 'Link per tamu bikin undangan terasa personal. Broadcast WA-nya hemat waktu — 80 tamu selesai 10 menit.'],
            ['Bu Fitri', 'Depok', 'Awalnya takut ribet, ternyata cukup isi form. Amplop digitalnya juga membantu, tamu bisa transfer langsung.'],
        ] as $testimoni)
            <figure class="rounded-xl border border-border bg-white p-5 shadow-sm">
                <div class="flex gap-1 text-gold" aria-hidden="true">
                    @for($i = 0; $i < 5; $i++)
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.07 3.29a1 1 0 0 0 .95.69h3.46c.97 0 1.37 1.24.59 1.81l-2.8 2.03a1 1 0 0 0-.36 1.12l1.07 3.29c.3.92-.76 1.69-1.54 1.12l-2.8-2.03a1 1 0 0 0-1.18 0l-2.8 2.03c-.78.57-1.84-.2-1.54-1.12l1.07-3.29a1 1 0 0 0-.36-1.12L2.98 8.72c-.78-.57-.38-1.81.59-1.81h3.46a1 1 0 0 0 .95-.69l1.07-3.29Z"/></svg>
                    @endfor
                </div>
                <blockquote class="mt-3 text-sm leading-relaxed text-ink/80">{{ $testimoni[2] }}</blockquote>
                <figcaption class="mt-3 text-xs text-ink/60">
                    <span class="font-semibold text-ink">{{ $testimoni[0] }}</span> — {{ $testimoni[1] }}
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>

{{-- 7. FAQ — accordion <details> (tanpa JS) — docs/05 §1 --}}
<section id="faq" class="scroll-mt-20 bg-brand-soft/60 py-12 lg:py-16" aria-labelledby="faqHeading">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <h2 id="faqHeading" class="text-center text-2xl font-bold tracking-tight text-ink sm:text-3xl">Pertanyaan Umum</h2>
        <div class="mt-8 space-y-3">
            @foreach([
                ['Bagaimana cara bayarnya?', 'Transfer manual ke rekening yang tertera saat order, lalu unggah bukti pembayaran. Verifikasi ≤ 1×24 jam — undangan langsung aktif setelah diverifikasi.'],
                ['Berapa lama undangan aktif?', 'Undangan aktif sampai 30 hari setelah tanggal acara (H+30), sehingga tamu yang terlambat tetap bisa membuka.'],
                ['Bisa dibantu tim admin?', 'Bisa. Pilih opsi "Dibantu Tim" saat order, isi formulir brief, dan tim kami menyetelkan undangan ≤ 1×24 jam kerja. Anda tinggal review dan publish.'],
                ['Bisa edit setelah undangan aktif?', 'Bisa. Editor visual tetap terbuka sampai H+30 — perbaiki data, foto, atau musik kapan pun tanpa mengubah link.'],
                ['Bisa naik paket tanpa ganti link?', 'Bisa. Link undangan tetap sama; fitur dan tema mengikuti paket baru yang Anda pilih.'],
                ['Apakah ada watermark iklan di undangan?', 'Tidak ada iklan. Hanya kredit kecil "dibuat dengan KhitanInvitation" di footer — dapat disembunyikan pada paket Premium.'],
            ] as $faq)
                <details class="group rounded-xl border border-border bg-white p-4 shadow-sm">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-ink [&::-webkit-details-marker]:hidden">
                        {{ $faq[0] }}
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand transition group-open:rotate-45" aria-hidden="true">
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

{{-- 8. CTA PENUTUP + footer dari layout (docs/05 §1) --}}
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
    <div class="rounded-2xl bg-brand-dark px-6 py-12 text-center">
        <h2 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Siap menyebar undangan dalam 30 menit?</h2>
        <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-white/85">
            Pilih template sekarang, isi data keluarga Anda, dan bagikan link personal ke setiap tamu lewat WhatsApp.
        </p>
        <a href="{{ route('public.catalog') }}"
           class="mt-6 inline-flex h-12 items-center justify-center rounded-lg bg-white px-8 text-base font-semibold text-brand shadow-sm transition hover:bg-gold-soft focus-visible:outline-2 focus-visible:outline-gold">
            Lihat Template
        </a>
    </div>
</section>
@endsection




