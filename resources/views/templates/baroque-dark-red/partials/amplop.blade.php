{{-- Amplop digital: amplop interaktif (flap terbuka saat diklik) + salin rekening. --}}
<section class="section section--amplop" id="amplop" data-dot="Tanda Kasih" aria-labelledby="amplop-title">
    <p class="eyebrow" data-reveal>Amplop Digital</p>
    <h2 class="section__title" id="amplop-title" data-reveal>Tanda Kasih untuk Kami</h2>
    <p class="section__lead" data-reveal>
        Bila Anda hendak menyertakan tanda kasih, kami sediakan rekening berikut.
        Doa dan restu Anda tetap yang paling kami harapkan.
    </p>

    <div class="gifts">
        @foreach ([$config['amplop'] ?? [], $config['amplop2'] ?? []] as $wallet)
            @if (! empty($wallet['account']))
                <div class="gift" data-gift data-reveal>
                    <div class="gift__envelope">
                        <button type="button" class="gift__toggle" data-gift-toggle aria-expanded="false">
                            <span class="gift__icon" aria-hidden="true">
                                <svg class="ico"><use href="#ico-gift"></use></svg>
                            </span>
                            <span class="gift__toggle-text" data-gift-text>Buka Sampul</span>
                        </button>
                        <span class="gift__flap" aria-hidden="true"></span>
                    </div>

                    <div class="gift__card">
                        <p class="gift__bank">{{ $wallet['bank'] ?? '' }}</p>
                        <p class="gift__account" data-account>{{ $wallet['account'] }}</p>
                        <p class="gift__holder">a.n. {{ $wallet['holder'] ?? '' }}</p>
                        <button type="button" class="btn btn--gold gift__copy" data-copy="{{ $wallet['account'] }}">
                            <svg class="ico" aria-hidden="true"><use href="#ico-copy"></use></svg>
                            <span>Salin Rekening</span>
                        </button>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</section>
