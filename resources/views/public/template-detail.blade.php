@extends('layouts.public')

@section('title', $template->name.' — Template Undangan KhitanInvitation')

@section('meta_description', Str::limit(strip_tags((string) $template->description), 155, '…'))

@push('meta')
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $template->name }} — Template Undangan">
    <meta property="og:description" content="{{ Str::limit(strip_tags((string) $template->description), 155, '…') }}">
    <meta property="og:image" content="{{ $template->thumbnailUrl() }}">
@endpush

@section('content')


{{-- 3. DETAIL TEMPLATE — 2 kolom (docs/05 §3) --}}
<nav class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8" aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-2 text-sm text-ink/60">
        <li><a href="{{ route('public.catalog') }}" class="hover:text-accent-ink">Katalog</a></li>
        <li aria-hidden="true">/</li>
        <li>{{ $template->category?->name ?? 'Undangan' }}</li>
        <li aria-hidden="true">/</li>
        <li aria-current="page" class="font-medium text-ink">{{ $template->name }}</li>
    </ol>
</nav>

<section class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">

        {{-- KOLOM KIRI: galeri + iframe preview live (lazy) --}}
        <div>
            <figure>
                <button type="button" id="lightboxTrigger"
                        class="block w-full overflow-hidden rounded-xl border border-border shadow-sm focus-visible:outline-2 focus-visible:outline-gold"
                        aria-label="Perbesar pratinjau {{ $template->name }}">
                    <img src="{{ $template->thumbnailUrl() }}"
                         alt="Tangkapan layar template {{ $template->name }}"
                         width="600" height="800" decoding="async"
                         class="aspect-[3/4] w-full object-cover">
                </button>
            </figure>

            {{-- Iframe preview live: lazy load saat scroll mendekat (IntersectionObserver) --}}
            <div class="mt-6 rounded-xl border border-border bg-white p-4 shadow-sm">
                <h2 class="text-base font-semibold text-ink">Pratinjau Langsung</h2>
                <p class="mt-1 text-sm text-ink/70">Undangan contoh dengan data palsu — tampil persis seperti nanti.</p>

                <div class="relative mt-3 aspect-[4/5] overflow-hidden rounded-lg border border-border bg-paper sm:aspect-[16/9]">
                    <iframe data-src="{{ route('public.template.preview', ['template' => $template->slug]) }}"
                            title="Pratinjau langsung undangan {{ $template->name }}"
                            class="absolute inset-0 h-full w-full"
                            loading="lazy" referrerpolicy="no-referrer"></iframe>
                </div>

                <a href="{{ route('public.template.preview', ['template' => $template->slug]) }}"
                   target="_blank" rel="noopener"
                   class="mt-3 inline-flex h-11 items-center justify-center rounded-lg border border-border bg-white px-5 text-sm font-medium text-brand hover:bg-brand-soft focus-visible:outline-2 focus-visible:outline-gold">
                    Buka Pratinjau Penuh ↗
                </a>
            </div>
        </div>

        {{-- KOLOM KANAN: info + CTA (sticky di desktop) --}}
        <div class="lg:sticky lg:top-24 lg:self-start">
            <p class="inline-flex rounded-full bg-gold-soft px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-gold">
                {{ $template->category?->name ?? 'Undangan' }}
            </p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $template->name }}</h1>

            @if(filled($template->description))
                <p class="mt-3 max-w-prose text-sm leading-relaxed text-ink/75">{{ $template->description }}</p>
            @endif

            @if(($features = $template->featureList()) !== [])
                <div class="mt-5">
                    <h2 class="text-sm font-semibold text-ink">Yang Anda dapatkan</h2>
                    <ul class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach($features as $feature)
                            <li class="flex items-start gap-2 text-sm text-ink/80">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                </svg>
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-6 rounded-xl border border-border bg-white p-5 shadow-sm">
                <p>
                    @if($template->hasPromo())
                        <span class="text-base text-ink/50 line-through">{{ $template->originalPriceLabel() }}</span>
                        <span class="ml-2 text-3xl font-bold text-brand">{{ $template->priceLabel() }}</span>
                    @else
                        <span class="text-3xl font-bold text-brand">{{ $template->priceLabel() }}</span>
                    @endif
                </p>

                <a href="{{ $orderUrl }}"
                   class="mt-4 inline-flex h-12 w-full items-center justify-center rounded-lg bg-brand px-6 text-base font-semibold text-paper transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-gold">
                    Buat Undangan Sekarang
                </a>

                <p class="mt-3 text-xs leading-relaxed text-ink/60">
                    Sekali bayar · aktif s.d. H+30 acara · verifikasi ≤ 1×24 jam · opsi dibantu tim.
                </p>
            </div>
        </div>

    </div>
</section>

{{-- Lightbox: <dialog> native + JS vanilla — tanpa library (docs/05 §5) --}}
<dialog id="lightboxDialog" class="max-h-[90vh] max-w-[90vw] rounded-2xl bg-transparent p-0 backdrop:bg-black/60" aria-label="Pratinjau besar {{ $template->name }}">
    <img src="{{ $template->thumbnailUrl() }}" alt="Pratinjau besar template {{ $template->name }}"
         width="600" height="800" class="max-h-[85vh] w-auto rounded-2xl">
    <button type="button" id="lightboxClose"
            class="absolute right-3 top-3 inline-flex h-11 w-11 items-center justify-center rounded-full bg-white/95 text-ink shadow-md hover:bg-white focus-visible:outline-2 focus-visible:outline-gold"
            aria-label="Tutup pratinjau besar">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
        </svg>
    </button>
</dialog>

<script>
    (function () {
        // 1. Iframe preview lazy: src disetel saat container mendekati viewport.
        var frame = document.querySelector('iframe[data-src]');
        if (frame && 'IntersectionObserver' in window) {
            new IntersectionObserver(function (entries, observer) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        frame.src = frame.getAttribute('data-src');
                        observer.disconnect();
                    }
                });
            }, { rootMargin: '200px' }).observe(frame);
        } else if (frame) {
            frame.src = frame.getAttribute('data-src');
        }

        // 2. Lightbox gambar.
        var dialog = document.getElementById('lightboxDialog');
        var trigger = document.getElementById('lightboxTrigger');
        var close = document.getElementById('lightboxClose');

        if (dialog && trigger) {
            trigger.addEventListener('click', function () {
                dialog.showModal();
            });
            if (close) close.addEventListener('click', function () { dialog.close(); });
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) dialog.close();
            });
        }
    })();
</script>
@endsection


