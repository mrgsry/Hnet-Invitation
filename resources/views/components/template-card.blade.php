{{-- Kartu template katalog (docs/05 §2, docs/11 x-card): thumbnail 3:4,
     badge trial/promo, harga + coret, kartu utuh klikable (tap ≥44px). --}}
<a href="{{ route('public.template.show', ['template' => $template->slug]) }}"
   class="group block rounded-xl border border-border bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md focus-visible:outline-2 focus-visible:outline-gold">
    <div class="relative overflow-hidden rounded-t-xl">
        <img src="{{ $template->thumbnailUrl() }}"
             alt="Pratinjau template {{ $template->name }}"
             width="600" height="800"
             loading="lazy" decoding="async"
             class="aspect-[3/4] w-full object-cover">

        <div class="absolute left-3 top-3 flex flex-col gap-2">
            @if($template->is_free_trial)
                <span class="rounded-full bg-gold-soft px-3 py-1 text-xs font-semibold text-accent-ink ring-1 ring-gold">
                    Trial Gratis
                </span>
            @endif
            @if($template->hasPromo())
                <span class="rounded-full bg-brand px-3 py-1 text-xs font-semibold text-paper">
                    Promo
                </span>
            @endif
        </div>
    </div>

    <div class="p-4">
        @if(($showCategory ?? true) && $template->category)
            <p class="text-xs uppercase tracking-wide text-ink/60">{{ $template->category->name }}</p>
        @endif
        <h3 class="mt-1 text-lg font-semibold text-ink group-hover:text-brand">{{ $template->name }}</h3>

        <p class="mt-2">
            @if($template->hasPromo())
                <span class="text-base text-ink/50 line-through">{{ $template->originalPriceLabel() }}</span>
                <span class="ml-1 text-xl font-bold text-brand">{{ $template->priceLabel() }}</span>
            @else
                <span class="text-xl font-bold text-brand">{{ $template->priceLabel() }}</span>
            @endif
        </p>

        <span class="mt-3 inline-flex h-11 w-full items-center justify-center rounded-lg bg-brand px-4 text-sm font-medium text-paper transition group-hover:bg-brand-dark">
            Lihat Detail
        </span>
    </div>
</a>
