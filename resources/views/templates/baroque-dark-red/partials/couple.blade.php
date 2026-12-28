{{-- Mempelai pria & wanita: foto (opsional) atau monogram, nama, orang tua. --}}
<section class="section section--couple" id="mempelai" data-dot="Mempelai" aria-labelledby="mempelai-title">
    <p class="eyebrow" data-reveal>Kedua Mempelai</p>
    <h2 class="section__title" id="mempelai-title" data-reveal>{{ $config['child']['name'] ?? 'Mempelai' }}</h2>

    <div class="couple">
        @foreach ([
            ['role' => 'Mempelai Pria', 'person' => $config['couple']['groom'] ?? []],
            ['role' => 'Mempelai Wanita', 'person' => $config['couple']['bride'] ?? []],
        ] as $card)
            @if (! empty($card['person']['name']) || ! empty($card['person']['nickname']))
                <article class="person" data-reveal>
                    <div class="person__photo">
                        @if (! empty($card['person']['photo']))
                            <img src="{{ $card['person']['photo'] }}"
                                 alt="Foto {{ $card['person']['name'] ?? $card['role'] }}"
                                 width="360" height="440" loading="lazy" decoding="async">
                        @else
                            <span class="person__initial" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr((string) ($card['person']['nickname'] ?? $card['person']['name'] ?? ''), 0, 1)) }}
                            </span>
                        @endif
                        <span class="person__frame" aria-hidden="true"></span>
                    </div>

                    <p class="person__role">{{ $card['role'] }}</p>
                    <h3 class="person__name">{{ $card['person']['name'] ?? '' }}</h3>
                    @if (! empty($card['person']['nickname']))
                        <p class="person__nick">Biasa dipanggil {{ $card['person']['nickname'] }}</p>
                    @endif
                    @if (! empty($card['person']['order']))
                        <p class="person__order">{{ $card['person']['order'] }}</p>
                    @endif
                    <p class="person__parents">
                        {{ $card['person']['father'] ?? '' }}
                        @if (! empty($card['person']['father']) && ! empty($card['person']['mother']))
                            <br><span class="amp">&amp;</span><br>
                        @endif
                        {{ $card['person']['mother'] ?? '' }}
                    </p>
                </article>
            @endif
        @endforeach

        <span class="couple__amp" aria-hidden="true">&amp;</span>
    </div>
</section>
