{{-- Pembuka: salam + kutipan/doa. --}}
<section class="section section--salam" id="salam" data-dot="Pembuka" aria-labelledby="salam-title">
    <div class="ornament ornament--top" aria-hidden="true">
        <svg class="flourish" viewBox="0 0 120 24"><use href="#ico-flourish"></use></svg>
    </div>

    <p class="eyebrow" data-reveal>Assalamualaikum Warahmatullahi Wabarakatuh</p>
    <h2 class="section__title" id="salam-title" data-reveal>Kabar Bahagia</h2>
    <p class="section__lead" data-reveal>
        Atas karunia Allah SWT, kami bermaksud menggelar syukuran pernikahan
        putra-putri kami, dan dengan senang hati kami mengharap kehadiran Anda.
    </p>

    @if (! empty($config['quote']))
        <blockquote class="quote" data-reveal>
            <svg class="quote__mark" aria-hidden="true"><use href="#ico-flourish"></use></svg>
            <p class="quote__text">{{ $config['quote'] }}</p>
        </blockquote>
    @endif

    <div class="ornament ornament--bottom" aria-hidden="true">
        <svg class="flourish" viewBox="0 0 120 24"><use href="#ico-flourish"></use></svg>
    </div>
</section>
