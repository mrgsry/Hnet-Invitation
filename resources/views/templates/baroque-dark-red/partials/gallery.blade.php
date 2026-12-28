{{-- Galeri pinned horizontal: track bergeser mengikuti gulir (data-pin-horizontal). --}}
<section class="pin pin--gallery" id="galeri" data-pin data-pin-horizontal data-dot="Galeri" aria-labelledby="galeri-title">
    <div class="pin__stage gallery-stage">
        <header class="gallery-stage__head">
            <p class="eyebrow">Lembar Kenangan</p>
            <h2 class="section__title" id="galeri-title">Galeri</h2>
        </header>

        <div class="gallery__viewport" data-gallery-viewport>
            <div class="gallery__track" data-gallery-track>
                @foreach ($config['gallery']['photos'] as $photo)
                    <figure class="gallery__item">
                        <span class="gallery__frame">
                            <img src="{{ \Illuminate\Support\Str::startsWith($photo, ['http://', 'https://', '/']) ? $photo : ($config['gallery']['folder'] ?? '').$photo }}"
                                 alt="Kenangan ke-{{ $loop->iteration }}"
                                 loading="{{ ! empty($config['gallery']['lazy']) ? 'lazy' : 'eager' }}"
                                 decoding="async"
                                 data-lightbox
                                 data-caption="Kenangan {{ $loop->iteration }} / {{ $loop->count }}">
                        </span>
                    </figure>
                @endforeach
            </div>
        </div>

        <p class="gallery-stage__hint" aria-hidden="true">Geser untuk melihat semuanya</p>
    </div>
</section>
