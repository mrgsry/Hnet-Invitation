{{--
    Sorotan desain (docs/05 §2, docs/11 §4) — tata letak ala referensi: panel
    info di kiri (badge, judul display + aksen script, harga, CTA) dan panggung
    tiga ponsel miring di kanan (kiri = slide sebelumnya, tengah = aktif, kanan =
    slide berikutnya). Carousel tanpa library: auto-advance 9 dtk, ganti template
    lewat ponsel samping, titik, pil kategori, panah, atau swipe
    (resources/js/public-carousel.js). Kontrol disembunyikan sampai JS siap agar
    pengunjung tanpa JS tetap bisa membaca slide pertama. Tombol "Coba Langsung"
    hanya tampil bila template punya undangan demo published (preview tanpa demo
    = 404).
--}}
@props(['templates', 'demoTemplateIds' => []])

@php
    $slides = collect($templates)->values();
    $demoIds = collect($demoTemplateIds)->map(fn ($id) => (int) $id)->all();
    $total = $slides->count();
    $isCatalogPage = request()->routeIs('public.catalog');
    $categories = $slides->pluck('category')->filter()->unique('id')->values();
@endphp

@if($slides->isNotEmpty())
    @once
        @push('meta')
            <link rel="preload" as="image" href="{{ $slides->first()->thumbnailUrl() }}">
        @endpush
    @endonce

    <section id="sorotan" aria-roledescription="carousel" aria-label="Sorotan desain unggulan"
             class="ds-spotlight relative overflow-hidden border-b border-border py-12 sm:py-16 lg:py-20"
             data-carousel>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="sr-only">Sorotan Desain</h2>

            @foreach($slides as $template)
                @php
                    $prev = $total > 1 ? $slides->get(($loop->index - 1 + $total) % $total) : null;
                    // Butuh ≥3 slide agar ponsel kanan tidak menduplikasi ponsel kiri.
                    $next = $total > 2 ? $slides->get(($loop->index + 1) % $total) : null;
                    $isNew = $template->created_at && $template->created_at->gte(now()->subDays(30));
                    $badgeLabel = $template->is_featured ? 'Desain Unggulan' : ($isNew ? 'Baru Rilis' : 'Desain Pilihan');
                    $features = array_slice($template->featureList(), 0, 3);
                    $hasDemo = in_array((int) $template->id, $demoIds, true);
                    $categoryName = $template->category?->name;
                @endphp

                <article data-slide
                         data-category="{{ $template->category?->slug }}"
                         @if(! $loop->first) hidden @endif
                         aria-roledescription="slide"
                         aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                         aria-label="{{ $loop->iteration }} dari {{ $total }} — {{ $template->name }}">
                    <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-10">
                        {{-- Panel info kiri --}}
                        <div class="text-center lg:text-left">
                            <div class="flex flex-wrap items-center justify-center gap-2 lg:justify-start">
                                <span class="inline-flex items-center gap-2 rounded-full bg-brand px-3 py-1 text-xs font-semibold text-white">
                                    <span class="h-1.5 w-1.5 rounded-full bg-paper" aria-hidden="true"></span>
                                    {{ $badgeLabel }}
                                </span>
                                @if($categoryName)
                                    <span class="text-sm font-medium text-ink/70">{{ $categoryName }}</span>
                                @endif
                                @if($template->is_free_trial)
                                    <span class="inline-flex items-center rounded-full bg-gold-soft px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-gold">
                                        Trial Gratis
                                    </span>
                                @endif
                                @if($template->hasPromo())
                                    <span class="inline-flex items-center rounded-full bg-coral px-3 py-1 text-xs font-semibold text-ink">
                                        Promo
                                    </span>
                                @endif
                            </div>

                            <h3 class="mt-5 font-display text-4xl leading-[1.05] tracking-tight text-balance text-ink sm:text-5xl lg:text-6xl">
                                {{ $template->name }}
                            </h3>
                            @if($categoryName)
                                <p class="mt-1 font-script text-3xl leading-tight text-coral sm:text-4xl">{{ $categoryName }}</p>
                            @endif

                            @if(filled($template->description))
                                <p class="mx-auto mt-4 max-w-prose text-base leading-relaxed text-ink/75 lg:mx-0">
                                    {{ \Illuminate\Support\Str::limit($template->description, 180) }}
                                </p>
                            @endif

                            @if($features !== [])
                                <p class="mt-3 text-sm font-medium text-ink/70">{{ implode(' · ', $features) }}</p>
                            @endif
                            <p class="mt-6 flex flex-wrap items-baseline justify-center gap-x-3 gap-y-1 lg:justify-start">
                                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-gold">Paket Eksklusif</span>
                                @if($template->hasPromo())
                                    <span class="text-sm text-ink/60 line-through">{{ $template->originalPriceLabel() }}</span>
                                @endif
                                <span class="text-2xl font-bold text-brand">{{ $template->priceLabel() }}</span>
                            </p>

                            <div class="mt-6 flex flex-col items-stretch justify-center gap-3 sm:flex-row lg:justify-start">
                                @if($hasDemo)
                                    <a href="{{ route('public.template.preview', ['template' => $template->slug]) }}"
                                       target="_blank" rel="noopener"
                                       class="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-brand pl-6 pr-2 text-base font-semibold text-white transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                                        Coba Langsung
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-paper text-brand" aria-hidden="true">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                                            </svg>
                                        </span>
                                    </a>
                                @else
                                    <a href="{{ route('public.template.show', ['template' => $template->slug]) }}"
                                       class="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-brand pl-6 pr-2 text-base font-semibold text-white transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                                        Lihat Detail
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-paper text-brand" aria-hidden="true">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                                            </svg>
                                        </span>
                                    </a>
                                @endif
                                <a href="{{ $isCatalogPage ? '#semua-desain' : route('public.catalog') }}"
                                   class="inline-flex h-12 items-center justify-center rounded-full border border-border bg-white px-6 text-base font-semibold text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                                    Semua Desain
                                </a>
                            </div>

                        </div>
                        {{-- Panggung tiga ponsel (kiri/kanan hanya tampil di lg ke atas) --}}
                        <div class="ds-stage" data-carousel-stage>
                            @if($prev)
                                <button type="button" data-carousel-goto="prev"
                                        aria-label="Tampilkan {{ $prev->name }}"
                                        class="ds-stage__side ds-stage__side--prev ds-phone p-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold">
                                    <img src="{{ $prev->thumbnailUrl() }}" alt="" width="600" height="800"
                                         loading="lazy" decoding="async" class="aspect-[3/4] w-full object-cover">
                                </button>
                            @endif

                            <a href="{{ route('public.template.show', ['template' => $template->slug]) }}"
                               aria-label="Lihat detail {{ $template->name }}"
                               class="ds-stage__active ds-phone focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold">
                                <img src="{{ $template->thumbnailUrl() }}"
                                     alt="Pratinjau desain {{ $template->name }}"
                                     width="600" height="800"
                                     loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                     decoding="async"
                                     class="aspect-[3/4] w-full object-cover">
                            </a>

                            @if($next)
                                <button type="button" data-carousel-goto="next"
                                        aria-label="Tampilkan {{ $next->name }}"
                                        class="ds-stage__side ds-stage__side--next ds-phone p-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold">
                                    <img src="{{ $next->thumbnailUrl() }}" alt="" width="600" height="800"
                                         loading="lazy" decoding="async" class="aspect-[3/4] w-full object-cover">
                                </button>
                            @endif
                        </div>

                    </div>

                </article>
            @endforeach
            @if($total > 1)
                {{-- Kontrol baru dibuka JS setelah carousel siap; tanpa JS tetap tersembunyi. --}}
                <div data-carousel-controls class="hidden">
                    <div class="mt-8 flex items-center justify-center gap-1 lg:justify-start" role="group" aria-label="Pilih desain sorotan">
                        @foreach($slides as $template)
                            <button type="button"
                                    data-carousel-dot="{{ $loop->index }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                    aria-label="Tampilkan {{ $template->name }}"
                                    class="inline-flex h-11 w-16 items-center rounded-full px-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                                <span class="relative flex h-1.5 w-full items-center overflow-hidden rounded-full bg-ink/15">
                                    <span class="ds-dot__fill"></span>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    @if($categories->isNotEmpty())
                        <div class="mt-3 flex flex-wrap justify-center gap-2 lg:justify-start" role="group" aria-label="Saring desain sorotan per kategori">
                            <button type="button" data-carousel-filter="semua" aria-pressed="true"
                                    class="inline-flex h-11 items-center rounded-full border border-border bg-white px-5 text-sm font-medium text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-white">
                                Semua
                            </button>
                            @foreach($categories as $category)
                                <button type="button" data-carousel-filter="{{ $category->slug }}" aria-pressed="false"
                                        class="inline-flex h-11 items-center rounded-full border border-border bg-white px-5 text-sm font-medium text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-white">
                                    {{ $category->name }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </section>
@endif
