{{-- Akad & resepsi: kartu acara, peta, unduh kalender (.ics), susunan acara, dress code. --}}
<section class="section section--event" id="acara" data-dot="Acara" aria-labelledby="acara-title">
    <div class="section__backdrop" data-parallax="0.18" aria-hidden="true"></div>

    <p class="eyebrow" data-reveal>Rencana Hari H</p>
    <h2 class="section__title" id="acara-title" data-reveal>{{ $config['event']['dayLabel'] ?? 'Hari Istimewa' }}</h2>

    <div class="events">
        @if (! empty($config['akad']['address']) || ! empty($config['akad']['timeLabel']))
            <article class="event-card" data-reveal>
                <span class="event-card__icon" aria-hidden="true">
                    <svg class="ico"><use href="#ico-rings"></use></svg>
                </span>
                <h3 class="event-card__title">Akad Nikah</h3>
                <p class="event-card__day">{{ $config['akad']['dateLabel'] ?? $config['event']['dayLabel'] ?? '' }}</p>
                <p class="event-card__time">{{ $config['akad']['timeLabel'] ?? '' }}</p>
                <p class="event-card__place">{{ $config['akad']['address'] ?? '' }}</p>
                @if (! empty($config['akad']['mapsUrl']))
                    <div class="event-card__actions">
                        <a class="btn btn--ghost" href="{{ $config['akad']['mapsUrl'] }}" target="_blank" rel="noopener">
                            <svg class="ico" aria-hidden="true"><use href="#ico-pin"></use></svg>
                            <span>Petunjuk Arah</span>
                        </a>
                    </div>
                @endif
            </article>
        @endif

        <article class="event-card event-card--main" data-reveal>
            <span class="event-card__icon" aria-hidden="true">
                <svg class="ico"><use href="#ico-crown"></use></svg>
            </span>
            <h3 class="event-card__title">Resepsi</h3>
            <p class="event-card__day">{{ $config['event']['dayLabel'] ?? '' }}</p>
            <p class="event-card__time">{{ $config['event']['timeLabel'] ?? '' }}</p>
            <p class="event-card__place">{{ $config['event']['address'] ?? '' }}</p>
            @if (! empty($config['event']['addressDetail']))
                <p class="event-card__detail">{{ $config['event']['addressDetail'] }}</p>
            @endif
            <div class="event-card__actions">
                @if (! empty($config['event']['mapsUrl']))
                    <a class="btn btn--gold" href="{{ $config['event']['mapsUrl'] }}" target="_blank" rel="noopener">
                        <svg class="ico" aria-hidden="true"><use href="#ico-pin"></use></svg>
                        <span>Petunjuk Arah</span>
                    </a>
                @endif
                <button type="button" class="btn btn--ghost" data-ics
                        data-ics-title="Hari Bahagia {{ $config['child']['name'] ?? '' }}"
                        data-ics-location="{{ $config['event']['address'] ?? '' }}"
                        data-ics-start="{{ $config['event']['dateISO'] ?? '' }}"
                        data-ics-file="undangan-{{ $invitation->slug }}.ics">
                    <svg class="ico" aria-hidden="true"><use href="#ico-calendar"></use></svg>
                    <span>Tandai di Kalender</span>
                </button>
            </div>
        </article>
    </div>

    @if (! empty($config['event']['agenda']))
        <div class="agenda" data-reveal>
            <h3 class="agenda__heading">Urutan Acara</h3>
            <ol class="agenda__list">
                @foreach ($config['event']['agenda'] as $item)
                    <li class="agenda__row">
                        <span class="agenda__time">{{ $item['time'] ?? '' }}</span>
                        <span class="agenda__name">{{ $item['title'] ?? '' }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @if (! empty($config['event']['dressCode']))
        <p class="dresscode" data-reveal>
            <span class="dresscode__label">Kode Berpakaian</span>
            <span class="dresscode__value">{{ $config['event']['dressCode'] }}</span>
        </p>
    @endif
</section>
