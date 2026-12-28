@extends('layouts.public')

@section('title', 'Katalog Template Undangan — HnetInvitation')

@section('meta_description', 'Telusuri template undangan digital: filter kategori, cari nama, dan urutkan berdasarkan harga atau kepopuleran.')

@section('content')


{{-- 2. KATALOG PUBLIK (docs/05 §2): hero ringkas → sorotan → filter sticky → grid → pagination --}}
<section class="relative overflow-hidden border-b border-border bg-gradient-to-br from-brand-soft via-paper to-gold-soft/80">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-gold">Katalog desain</p>
        <h1 id="katalogHeading" class="mt-2 text-3xl font-bold tracking-tight text-ink sm:text-4xl">Katalog Template</h1>
        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-ink/75 sm:text-base">
            {{ $totalActive }} desain siap pakai — pilih, isi data lewat editor, lalu bagikan link personal ke tamu. Coba pratinjau demo sebelum memutuskan.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="#semua-desain"
               class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-6 text-sm font-semibold text-white transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Lihat Semua Desain
            </a>
            <a href="{{ route('public.landing') }}#cara-kerja"
               class="inline-flex h-11 items-center justify-center rounded-full border border-border bg-white px-6 text-sm font-semibold text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Cara Kerja
            </a>
        </div>
    </div>
</section>

{{-- Sorotan hanya dirender di tampilan default halaman pertama (lihat controller). --}}
@if($spotlights->isNotEmpty())
    <x-catalog-spotlight :templates="$spotlights" :demo-template-ids="$demoTemplateIds"/>
@endif

<section id="semua-desain" class="mx-auto max-w-7xl scroll-mt-20 px-4 py-10 sm:px-6 lg:px-8" aria-labelledby="daftarHeading">
    <h2 id="daftarHeading" class="text-2xl font-bold tracking-tight text-ink">Semua Desain</h2>
    <p class="mt-1 text-sm text-ink/70">
        @if($templates->total() > 0)
            Menampilkan {{ $templates->firstItem() }}–{{ $templates->lastItem() }} dari {{ $templates->total() }} template.
        @else
            Tidak ada template yang cocok dengan filter saat ini.
        @endif
    </p>

    {{-- Filter bar sticky: chip kategori + pencarian + urutan --}}
    <div class="sticky top-16 z-30 mt-6 rounded-2xl border border-border bg-white/95 p-4 shadow-sm backdrop-blur">
        <nav class="flex flex-wrap gap-2" aria-label="Filter kategori">
            <a href="{{ route('public.catalog', array_filter(['q' => $searchTerm, 'urut' => $sortOption !== 'terbaru' ? $sortOption : null])) }}"
               @class(['inline-flex h-11 items-center rounded-full px-4 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-gold',
                    'bg-brand text-white' => $activeCategory === '',
                    'bg-white text-ink ring-1 ring-border hover:ring-gold' => $activeCategory !== ''])
               @if($activeCategory === '') aria-current="page" @endif>
                Semua
            </a>
            @foreach($categories as $category)
                <a href="{{ route('public.catalog', array_filter(['kategori' => $category->slug, 'q' => $searchTerm, 'urut' => $sortOption !== 'terbaru' ? $sortOption : null])) }}"
                   @class(['inline-flex h-11 items-center rounded-full px-4 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-gold',
                        'bg-brand text-white' => $activeCategory === $category->slug,
                        'bg-white text-ink ring-1 ring-border hover:ring-gold' => $activeCategory !== $category->slug])
                   @if($activeCategory === $category->slug) aria-current="page" @endif>
                    {{ $category->name }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('public.catalog') }}" id="catalogFilterForm" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            @if($activeCategory !== '')
                <input type="hidden" name="kategori" value="{{ $activeCategory }}">
            @endif

            <div class="flex-1">
                <label for="catalogSearch" class="block text-xs font-medium text-ink/70">Cari nama template</label>
                <input id="catalogSearch" type="search" name="q" value="{{ $searchTerm }}"
                       placeholder="mis. KhitanClassic"
                       class="mt-1 h-11 w-full rounded-full border border-border bg-white px-4 text-sm text-ink placeholder:text-ink/60 focus:border-gold focus:outline-2 focus:outline-gold/40">
            </div>

            <div class="sm:w-52">
                <label for="catalogSort" class="block text-xs font-medium text-ink/70">Urutkan</label>
                <select id="catalogSort" name="urut"
                        class="mt-1 h-11 w-full rounded-full border border-border bg-white px-4 text-sm text-ink focus:border-gold focus:outline-2 focus:outline-gold/40">
                    <option value="terbaru" @selected($sortOption === 'terbaru')>Terbaru</option>
                    <option value="populer" @selected($sortOption === 'populer')>Terpopuler</option>
                    <option value="termurah" @selected($sortOption === 'termurah')>Harga terendah</option>
                    <option value="termahal" @selected($sortOption === 'termahal')>Harga tertinggi</option>
                </select>
            </div>

            <button type="submit"
                    class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-6 text-sm font-semibold text-white transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Terapkan
            </button>
        </form>
    </div>

    @if($templates->isNotEmpty())
        <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($templates as $template)
                <x-template-card :template="$template" :has-demo="in_array($template->id, $demoTemplateIds)"/>
            @endforeach
        </div>

        @if($templates->hasPages())
            <nav class="mt-12 flex flex-wrap items-center justify-center gap-1" aria-label="Navigasi halaman katalog">
                @if($templates->onFirstPage())
                    <span class="inline-flex h-11 items-center rounded-full px-4 text-sm text-ink/50" aria-disabled="true">← Sebelumnya</span>
                @else
                    <a href="{{ $templates->previousPageUrl() }}"
                       class="inline-flex h-11 items-center rounded-full px-4 text-sm font-medium text-brand transition hover:bg-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                        ← Sebelumnya
                    </a>
                @endif

                @foreach($templates->linkCollection()['links'] as $link)
                    @continue(! is_numeric($link['label']) && str_contains($link['label'], '...'))
                    @if($link['active'])
                        <span class="inline-flex h-11 min-w-11 items-center justify-center rounded-full bg-brand px-3 text-sm font-semibold text-white" aria-current="page">
                            {{ $link['label'] }}
                        </span>
                    @else
                        <a href="{{ $link['url'] }}"
                           class="inline-flex h-11 min-w-11 items-center justify-center rounded-full px-3 text-sm font-medium text-ink transition hover:bg-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                            {{ $link['label'] }}
                        </a>
                    @endif
                @endforeach

                @if($templates->hasMorePages())
                    <a href="{{ $templates->nextPageUrl() }}"
                       class="inline-flex h-11 items-center rounded-full px-4 text-sm font-medium text-brand transition hover:bg-brand-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                        Selanjutnya →
                    </a>
                @else
                    <span class="inline-flex h-11 items-center rounded-full px-4 text-sm text-ink/50" aria-disabled="true">Selanjutnya →</span>
                @endif
            </nav>
        @endif
    @else
        {{-- Empty state sesuai docs/05 §2 --}}
        <div class="mt-8 rounded-2xl border border-border bg-white p-10 text-center shadow-sm">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gold-soft">
                <svg class="h-7 w-7 text-accent-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2M16 10.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0Z"/>
                </svg>
            </span>
            <p class="mt-4 text-base font-semibold text-ink">Belum ada template di kategori ini.</p>
            <p class="mt-1 text-sm text-ink/70">Coba kata kunci lain atau lihat semua template yang tersedia.</p>

            @if(isset($categories) && $categories->isNotEmpty())
                <div class="mt-6 flex flex-wrap justify-center gap-2">
                    @foreach($categories as $category)
                        <a href="{{ route('public.catalog', ['kategori' => $category->slug]) }}"
                           class="inline-flex h-11 items-center rounded-full border border-border bg-white px-4 text-sm font-medium text-ink transition hover:border-gold hover:text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            @endif

            <a href="{{ route('public.catalog') }}"
               class="mt-6 inline-flex h-11 items-center justify-center rounded-full bg-brand px-6 text-sm font-semibold text-white transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Lihat Semua
            </a>
        </div>
    @endif
</section>
@endsection

