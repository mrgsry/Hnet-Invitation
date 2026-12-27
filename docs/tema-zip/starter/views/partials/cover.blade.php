{{-- Partial contoh — dipanggil dengan @include('templates.contoh-khitan.partials.cover'). --}}
<div id="cover" class="cover">
    <div class="cover__inner">
        <p class="cover__eyebrow">Undangan Khitanan</p>
        <h1 class="cover__name">{{ $config['child']['name'] ?? 'Nama Anak' }}</h1>

        @if (! empty($config['guest']['name']))
            <p class="cover__guest">
                Kepada Yth. Bapak/Ibu/Saudara/i
                <br><strong>{{ $config['guest']['name'] }}</strong>
            </p>
        @endif

        <button type="button" id="cover-open" class="btn btn--primary">Buka Undangan</button>
    </div>
</div>
