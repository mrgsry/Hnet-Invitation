{{-- Penutup: terima kasih, nama keluarga, bagikan undangan. --}}
<section class="section section--closing" id="penutup" data-dot="Penutup" aria-labelledby="closing-title">
    <div class="ornament ornament--top" aria-hidden="true">
        <svg class="flourish" viewBox="0 0 120 24"><use href="#ico-flourish"></use></svg>
    </div>

    <p class="eyebrow" data-reveal>Sampai Jumpa di Hari H</p>
    <h2 class="section__title" id="closing-title" data-reveal>Terima Kasih</h2>

    <p class="closing__text" data-reveal>{{ $config['closing']['text'] ?? '' }}</p>
    <p class="closing__host" data-reveal>{{ $config['sender']['host'] ?? '' }}</p>

    <div class="closing__actions" data-reveal>
        @if (! empty($config['sender']['whatsappShare']))
            <a class="btn btn--gold" target="_blank" rel="noopener"
               href="https://wa.me/?text={{ urlencode('Kabar bahagia dari '.($config['child']['name'] ?? '').' — '.$meta['ogUrl']) }}">
                <svg class="ico" aria-hidden="true"><use href="#ico-share"></use></svg>
                <span>Bagikan lewat WhatsApp</span>
            </a>
        @endif
        <button type="button" class="btn btn--ghost" data-share-copy="{{ $meta['ogUrl'] }}">
            <svg class="ico" aria-hidden="true"><use href="#ico-copy"></use></svg>
            <span>Salin Tautan</span>
        </button>
    </div>

    <p class="closing__thanks" data-reveal>{{ $config['closing']['thanks'] ?? '' }}</p>
    <p class="closing__credit">Dirangkai dengan <span class="heart" aria-hidden="true">&hearts;</span> sepenuh hati</p>

    <div class="ornament ornament--bottom" aria-hidden="true">
        <svg class="flourish" viewBox="0 0 120 24"><use href="#ico-flourish"></use></svg>
    </div>
</section>
