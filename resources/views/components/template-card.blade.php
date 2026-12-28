{{-- Kartu template (docs/05 §2, docs/11 §4): thumbnail 3:4, badge trial/promo,
     harga + coret, dua CTA 44px. <article> agar heading valid dan tidak ada
     <a> bersarang; judul tetap <h3> polos (dipakai tes katalog). --}}
@props(['template', 'hasDemo' => false, 'showCategory' => true])

<article class="group flex flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
    <div class="relative overflow-hidden">
        <a href="{{ route('public.template.show', ['template' => $template->slug]) }}"
           tabindex="-1" aria-hidden="true" class="block focus-visible:outline-none">
            <img src="{{ $template->thumbnailUrl() }}"
                 alt="Pratinjau template {{ $template->name }}"
                 width="600" height="800"
                 loading="lazy" decoding="async"
                 class="aspect-[3/4] w-full object-cover transition duration-500 group-hover:scale-[1.03]">
        </a>

        <div class="pointer-events-none absolute left-3 top-3 flex flex-col items-start gap-2">
            @if($template->is_free_trial)
                <span class="rounded-full bg-gold-soft px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-gold">
                    Trial Gratis
                </span>
            @endif
            @if($template->hasPromo())
                <span class="rounded-full bg-coral px-3 py-1 text-xs font-semibold text-ink">
                    Promo
                </span>
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col p-4">
        @if(($showCategory ?? true) && $template->category)
            <p class="text-xs font-semibold uppercase tracking-wide text-gold">{{ $template->category->name }}</p>
        @endif
        <h3 class="mt-1 text-lg font-semibold leading-snug text-ink">{{ $template->name }}</h3>

        <p class="mt-2">
            @if($template->hasPromo())
                <span class="text-sm text-ink/60 line-through">{{ $template->originalPriceLabel() }}</span>
                <span class="ml-1 text-xl font-bold text-brand">{{ $template->priceLabel() }}</span>
            @else
                <span class="text-xl font-bold text-brand">{{ $template->priceLabel() }}</span>
            @endif
        </p>

        <div class="mt-auto flex flex-col gap-2 pt-4">
            @if($hasDemo)
                <a href="{{ route('public.template.preview', ['template' => $template->slug]) }}"
                   target="_blank" rel="noopener"
                   class="inline-flex h-11 items-center justify-center gap-1.5 rounded-full border border-gold bg-gold-soft px-4 text-sm font-semibold text-accent-ink transition hover:bg-gold-soft/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                    Coba Langsung
                    <span aria-hidden="true">↗</span>
                </a>
            @endif
            <a href="{{ route('public.template.show', ['template' => $template->slug]) }}"
               class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-4 text-sm font-semibold text-white transition group-hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold">
                Lihat Detail
            </a>
        </div>
    </div>
</article>
