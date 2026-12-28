{{-- Cover: amplop baroque dengan flap emas & segel lilin monogram. --}}
<div id="cover" class="cover" role="dialog" aria-modal="true" aria-labelledby="cover-name">
    <div class="cover__glow" aria-hidden="true"></div>
    <div class="cover__pattern" aria-hidden="true"></div>

    <div class="cover__inner">
        <p class="cover__eyebrow">Sepucuk Kabar Bahagia</p>

        <div class="envelope" aria-hidden="true">
            <div class="envelope__letter"></div>
            <div class="envelope__flap"></div>
            <div class="envelope__seal">
                <svg class="envelope__seal-svg" viewBox="0 0 120 120" aria-hidden="true"><use href="#ico-seal"></use></svg>
                <span class="envelope__seal-text">
                    @if (filled($config['couple']['groom']['nickname'] ?? null) || filled($config['couple']['bride']['nickname'] ?? null))
                        {{ mb_strtoupper(mb_substr((string) ($config['couple']['groom']['nickname'] ?? ''), 0, 1)) }}&amp;{{ mb_strtoupper(mb_substr((string) ($config['couple']['bride']['nickname'] ?? ''), 0, 1)) }}
                    @else
                        &#10084;
                    @endif
                </span>
            </div>
        </div>

        <h1 class="cover__name" id="cover-name">{{ $config['child']['name'] ?? 'Mempelai' }}</h1>
        <p class="cover__date">{{ $config['event']['dayLabel'] ?? '' }}</p>

        <p class="cover__guest {{ empty($config['guest']['name']) ? 'is-hidden' : '' }}" data-cover-guest>
            <span class="cover__guest-label">Dipersembahkan untuk</span>
            <strong class="cover__guest-name" data-guest-name>{{ $config['guest']['name'] ?? '' }}</strong>
        </p>

        <button type="button" id="cover-open" class="btn btn--gold cover__open">
            <svg class="ico" aria-hidden="true"><use href="#ico-envelope"></use></svg>
            <span>Buka Surat</span>
        </button>

        <p class="cover__hint">Mohon maaf bila ada penulisan nama atau gelar yang belum tepat.</p>
    </div>
</div>
