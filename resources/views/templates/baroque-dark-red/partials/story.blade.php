{{-- Jejak kisah: satu baris satu momen dengan format "Tahun | Judul | Cerita". --}}
@if (! empty($config['story']['text']))
    <section class="section section--story" id="cerita" data-dot="Cerita" aria-labelledby="story-title">
        <p class="eyebrow" data-reveal>Jejak Kisah</p>
        <h2 class="section__title" id="story-title" data-reveal>Cerita Kami</h2>

        <div class="story">
            <span class="story__line" aria-hidden="true">
                <span class="story__line-fill" data-story-progress></span>
            </span>

            @foreach (preg_split('/\r\n|\n|\r/', (string) $config['story']['text']) as $line)
                @if (filled($line))
                    <div class="story__item" data-reveal>
                        <span class="story__dot" aria-hidden="true"></span>
                        <p class="story__year">{{ trim((string) (explode('|', $line)[0] ?? '')) }}</p>
                        <h3 class="story__title">{{ trim((string) (explode('|', $line)[1] ?? '')) }}</h3>
                        <p class="story__text">{{ trim((string) (explode('|', $line)[2] ?? '')) }}</p>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
