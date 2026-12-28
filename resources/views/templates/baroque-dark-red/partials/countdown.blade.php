{{-- Hitung mundur pinned: latar ber-parallax, angka mengecil mengikuti gulir (--p). --}}
@if (! empty($config['event']['dateISO']))
    <section class="pin pin--countdown" id="hitung-mundur" data-pin data-dot="Hitung Mundur" aria-labelledby="countdown-title">
        <div class="pin__stage countdown-stage" data-countdown data-date="{{ $config['event']['dateISO'] }}">
            <div class="countdown-stage__bg" data-parallax="0.25" aria-hidden="true"></div>
            <div class="countdown-stage__inner">
                <p class="eyebrow">Menghitung Hari</p>
                <h2 class="section__title" id="countdown-title">{{ $config['event']['dayLabel'] ?? '' }}</h2>

                <div class="countdown" role="timer" aria-label="Sisa waktu menuju hari acara">
                    <span class="countdown__box">
                        <strong data-countdown-days>00</strong>
                        <small>Hari</small>
                    </span>
                    <span class="countdown__box">
                        <strong data-countdown-hours>00</strong>
                        <small>Jam</small>
                    </span>
                    <span class="countdown__box">
                        <strong data-countdown-minutes>00</strong>
                        <small>Menit</small>
                    </span>
                    <span class="countdown__box">
                        <strong data-countdown-seconds>00</strong>
                        <small>Detik</small>
                    </span>
                </div>

                <p class="countdown__done" data-countdown-done hidden>
                    Hari yang kami nanti sudah tiba. Terima kasih telah menyertai kami dengan doa.
                </p>
            </div>
        </div>
    </section>
@endif
