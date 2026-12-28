{{-- Reservasi kehadiran: ringkasan jumlah tamu + form kirim ke buku tamu. --}}
<section class="section section--reservasi" id="reservasi" data-dot="Reservasi" aria-labelledby="reservasi-title">
    <p class="eyebrow" data-reveal>Reservasi</p>
    <h2 class="section__title" id="reservasi-title" data-reveal>Konfirmasi Kehadiran</h2>
    <p class="section__lead" data-reveal>
        Bantu kami memperkirakan jumlah tamu dengan membubuhkan kehadiran Anda di bawah ini.
    </p>

    <div class="summary" data-reveal>
        <span class="summary__box">
            <strong data-summary-hadir>{{ (int) ($config['messagesSummary']['hadir'] ?? 0) }}</strong>
            <small>Hadir</small>
        </span>
        <span class="summary__box">
            <strong data-summary-ragu>{{ (int) ($config['messagesSummary']['ragu'] ?? 0) }}</strong>
            <small>Belum Pasti</small>
        </span>
        <span class="summary__box">
            <strong data-summary-tidak>{{ (int) ($config['messagesSummary']['tidak_hadir'] ?? 0) }}</strong>
            <small>Tidak Hadir</small>
        </span>
    </div>

    <form class="guest-form" data-guest-form data-form-kind="reservasi" method="POST"
          action="{{ route('invitation.message.store', ['slug' => $invitation->slug]) }}">
        @csrf
        <div class="field field--hp" aria-hidden="true">
            <label for="rsvp-website">Jangan diisi</label>
            <input type="text" id="rsvp-website" name="website" tabindex="-1" autocomplete="off" value="">
        </div>
        <div class="field">
            <label for="rsvp-name">Nama Anda</label>
            <input type="text" id="rsvp-name" name="guest_name" maxlength="80" required autocomplete="name" placeholder="Tulis nama Anda">
        </div>
        <fieldset class="field field--choice">
            <legend>Kehadiran</legend>
            <label class="choice"><input type="radio" name="attendance" value="hadir" required> <span>Hadir</span></label>
            <label class="choice"><input type="radio" name="attendance" value="tidak_hadir"> <span>Tidak Hadir</span></label>
            <label class="choice"><input type="radio" name="attendance" value="ragu"> <span>Belum Pasti</span></label>
        </fieldset>
        <div class="field">
            <label for="rsvp-message">Pesan untuk Mempelai <span class="field__opt">(opsional)</span></label>
            <textarea id="rsvp-message" name="message" rows="3" maxlength="1000" placeholder="Titipkan doa atau pesan singkat…"></textarea>
        </div>
        <p class="form__error" data-form-error role="alert" hidden></p>
        <p class="form__ok" data-form-ok role="status" hidden>Siap, kehadiran Anda sudah kami catat. Terima kasih!</p>
        <button type="submit" class="btn btn--gold" data-form-submit>Kirim Konfirmasi</button>
    </form>

    @if (! empty($config['features']['rsvp']) && ! empty($config['rsvp']['waNumber']))
        <p class="wa-fallback" data-reveal>
            <a class="btn btn--ghost" target="_blank" rel="noopener"
               href="https://wa.me/{{ $config['rsvp']['waNumber'] }}?text={{ urlencode($config['rsvp']['message'] ?? '') }}">
                <svg class="ico" aria-hidden="true"><use href="#ico-wa"></use></svg>
                <span>Kabari lewat WhatsApp</span>
            </a>
        </p>
    @endif
</section>
