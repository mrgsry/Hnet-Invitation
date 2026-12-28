{{-- Buku tamu: daftar ucapan approved (server) + form kirim ucapan (fetch / fallback POST). --}}
<section class="section section--komentar" id="ucapan" data-dot="Ucapan" aria-labelledby="komentar-title">
    <p class="eyebrow" data-reveal>Titip Doa</p>
    <h2 class="section__title" id="komentar-title" data-reveal>Papan Ucapan</h2>
    <p class="section__lead" data-reveal>Tinggalkan sebaris doa dan kata hangat — kami akan membacanya satu per satu.</p>

    @if (session('message_status'))
        <p class="alert" role="status">{{ session('message_status') }}</p>
    @endif

    <form class="guest-form" data-guest-form data-form-kind="komentar" method="POST"
          action="{{ route('invitation.message.store', ['slug' => $invitation->slug]) }}">
        @csrf
        <div class="field field--hp" aria-hidden="true">
            <label for="msg-website">Jangan diisi</label>
            <input type="text" id="msg-website" name="website" tabindex="-1" autocomplete="off" value="">
        </div>
        <div class="field">
            <label for="msg-name">Nama Anda</label>
            <input type="text" id="msg-name" name="guest_name" maxlength="80" required placeholder="Tulis nama Anda">
        </div>
        <div class="field">
            <label for="msg-message">Doa &amp; Ucapan</label>
            <textarea id="msg-message" name="message" rows="3" maxlength="1000" required placeholder="Tulis doa atau ucapan hangat…"></textarea>
        </div>
        <p class="form__error" data-form-error role="alert" hidden></p>
        <p class="form__ok" data-form-ok role="status" hidden>Terima kasih, doa &amp; ucapan Anda sudah tampil.</p>
        <button type="submit" class="btn btn--gold" data-form-submit>Kirim Doa &amp; Ucapan</button>
    </form>

    <div class="messages" data-messages aria-live="polite">
        @forelse (($config['messages'] ?? []) as $entry)
            <article class="message">
                <header class="message__head">
                    <strong class="message__name">{{ $entry['name'] ?? '' }}</strong>
                    @if (! empty($entry['attendanceLabel']))
                        <span class="badge badge--{{ $entry['attendance'] ?? 'hadir' }}">{{ $entry['attendanceLabel'] }}</span>
                    @endif
                </header>
                @if (! empty($entry['message']))
                    <p class="message__text">{{ $entry['message'] }}</p>
                @endif
                <time class="message__time">{{ $entry['time'] ?? '' }}</time>
            </article>
        @empty
            <p class="messages__empty" data-messages-empty>
                Belum ada yang menulis. Kalau berkenan, mulailah dari Anda.
            </p>
        @endforelse
    </div>
</section>
