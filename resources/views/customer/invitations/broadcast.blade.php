<x-customer-layout>
    <a href="{{ route('customer.guest.index', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Kelola tamu</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Broadcast WhatsApp</h1>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-700">Pesan Broadcast</h2>

            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                @foreach ($presets as $key => $preset)
                    <button type="button" data-preset-key="{{ $key }}"
                            class="rounded-full border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">
                        Preset {{ $key === 'formal' ? 'Formal' : 'Santai' }}
                    </button>
                @endforeach
            </div>

            <label for="message" class="mt-4 block text-sm font-medium text-gray-700">Isi pesan</label>
            <textarea id="message" name="message" rows="12" maxlength="4000"
                      class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm leading-relaxed focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('message', $templateMessage) }}</textarea>

            <div class="mt-3">
                <p class="text-xs font-medium text-gray-500">Klik untuk menyisipkan placeholder:</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($placeholders as $placeholder)
                        <button type="button" data-placeholder="{{ '{'.$placeholder.'}' }}"
                                class="rounded-full bg-gray-100 px-3 py-1 font-mono text-xs text-gray-700 hover:bg-gray-200">{''.'{'.$placeholder.'}'}</button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 border-t border-border pt-4">
                <label for="preview-guest" class="block text-sm font-medium text-gray-700">Preview per tamu</label>
                <select id="preview-guest" class="mt-1 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none">
                    <option value="">— pilih tamu —</option>
                    @foreach ($guests as $guest)
                        <option value="{{ $guest->getKey() }}">{{ $guest->name }}</option>
                    @endforeach
                </select>
                <pre id="preview-output" class="mt-2 hidden whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-700"></pre>
            </div>

            <button type="button" id="start-send"
                    class="mt-4 w-full rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                Kirim Semua via WhatsApp
            </button>
            <p class="mt-2 text-xs text-gray-400">Pesan dan link disusun server — WhatsApp dibuka satu per satu dengan tombol “Buka Berikutnya” (aman dari blokir popup).</p>
        </section>

        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-gray-700">Daftar Kirim</h2>
                <fieldset class="flex gap-3 text-xs text-gray-600">
                    <legend class="sr-only">Filter kirim</legend>
                    <label class="flex items-center gap-1"><input type="radio" name="filter" value="all" checked class="h-3.5 w-3.5 text-brand"> Semua</label>
                    <label class="flex items-center gap-1"><input type="radio" name="filter" value="unsent" class="h-3.5 w-3.5 text-brand"> Belum terkirim</label>
                    <label class="flex items-center gap-1"><input type="radio" name="filter" value="sent" class="h-3.5 w-3.5 text-brand"> Sudah</label>
                </fieldset>
            </div>

            <div id="send-progress" class="mt-3 hidden rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
                Berjalan: <span id="send-current" class="font-semibold">—</span> · sisa <span id="send-remaining">0</span>
                <button type="button" id="open-next"
                        class="ms-2 rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700">Buka Berikutnya</button>
            </div>

            <ul id="guest-queue" class="mt-3 max-h-96 divide-y divide-border overflow-y-auto text-sm">
                @forelse ($guests as $guest)
                    <li class="flex items-center justify-between gap-3 py-2" data-guest-id="{{ $guest->getKey() }}">
                        <span class="min-w-0 truncate {{ $guest->is_sent ? 'text-gray-400' : 'text-gray-700' }}">{{ $guest->name }}</span>
                        <span class="flex flex-none items-center gap-2">
                            <span class="text-xs {{ $guest->is_sent ? 'text-emerald-600' : 'text-gray-400' }}" data-status>{{ $guest->is_sent ? 'Terkirim' : 'Belum' }}</span>
                            <form method="POST" action="{{ route('customer.guest.mark-sent', $invitation) }}" data-mark-form>
                                @csrf
                                <input type="hidden" name="ids[]" value="{{ $guest->getKey() }}">
                                <input type="hidden" name="unmark" value="{{ $guest->is_sent ? '1' : '0' }}">
                                <button type="submit" class="rounded border border-border px-2 py-0.5 text-xs text-gray-600 hover:bg-gray-50">{{ $guest->is_sent ? 'Batal' : 'Tandai' }}</button>
                            </form>
                        </span>
                    </li>
                @empty
                    <li class="py-6 text-center text-gray-500">Belum ada tamu — tambahkan dulu di halaman Kelola Tamu.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @php
        $guestData = $guests->map(fn ($guest): array => [
            'id' => $guest->getKey(),
            'name' => $guest->name,
        ])->values()->all();
    @endphp

    <script>
        (function () {
            'use strict';

            var messageEl = document.getElementById('message');
            var presets = @json($presets);
            var guests = @json($guestData);

            // Sisipkan placeholder di posisi kursor.
            document.querySelectorAll('[data-placeholder]').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    var start = messageEl.selectionStart ?? messageEl.value.length;
                    var value = messageEl.value;
                    messageEl.value = value.slice(0, start) + chip.dataset.placeholder + value.slice(messageEl.selectionEnd ?? start);
                    messageEl.focus();
                });
            });

            // Preset pesan bawaan.
            document.querySelectorAll('[data-preset-key]').forEach(function (button) {
                button.addEventListener('click', function () {
                    messageEl.value = presets[button.dataset.presetKey] || '';
                });
            });

            window.BROADCAST = { messageEl: messageEl, guests: guests };
        })();
    </script>

    <script>
        (function () {
            'use strict';

            var csrf = document.querySelector('meta[name="csrf-token"]').content;
            var messageEl = window.BROADCAST.messageEl;
            var guests = window.BROADCAST.guests;
            var guestBase = @json(route('invitation.show', ['slug' => $invitation->slug]));

            function fillTemplate(template, guestName) {
                return template
                    .replace(/\{nama\}/g, guestName || 'Bapak/Ibu/Saudara/i')
                    .replace(/\{anak\}/g, @json((string) ($invitation->child_name ?? '')))
                    .replace(/\{tanggal\}/g, @json((string) ($invitation->event_date?->translatedFormat('l, d F Y') ?? '')))
                    .replace(/\{waktu\}/g, @json((string) (data_get($invitation->data, 'event.timeLabel') ?? '')))
                    .replace(/\{lokasi\}/g, @json((string) ($invitation->address ?? '')))
                    .replace(/\{host\}/g, @json((string) ($invitation->host_name ?? '')))
                    .replace(/\{link\}/g, guestBase);
            }

            // Preview per tamu.
            var previewGuest = document.getElementById('preview-guest');
            var previewOut = document.getElementById('preview-output');
            previewGuest.addEventListener('change', function () {
                var guest = guests.find(function (g) { return g.id === parseInt(this.value, 10); }, this);
                if (! guest) { previewOut.classList.add('hidden'); return; }
                previewOut.textContent = fillTemplate(messageEl.value, guest.name);
                previewOut.classList.remove('hidden');
            });

            // Kirim semua: link wa.me dari server, dibuka satu per satu (docs/07 §5).
            var queue = [];
            var startBtn = document.getElementById('start-send');
            var progress = document.getElementById('send-progress');
            var currentEl = document.getElementById('send-current');
            var remainingEl = document.getElementById('send-remaining');

            function refreshProgress() {
                remainingEl.textContent = String(queue.length);
                currentEl.textContent = queue.length > 0 ? queue[0].name : 'selesai';
                if (queue.length === 0) {
                    startBtn.disabled = false;
                    startBtn.textContent = 'Kirim Semua via WhatsApp';
                }
            }

            function openNext() {
                if (queue.length === 0) { refreshProgress(); return; }
                var item = queue.shift();
                window.open(item.url, '_blank', 'noopener');
                refreshProgress();

                // Tandai terkirim otomatis (bisa dibatalkan manual dari tabel).
                var row = document.querySelector('li[data-guest-id="' + item.id + '"]');
                if (row) {
                    var status = row.querySelector('[data-status]');
                    if (status) { status.textContent = 'Terkirim'; status.classList.remove('text-gray-400'); status.classList.add('text-emerald-600'); }
                    var unmark = row.querySelector('[data-mark-form] input[name="unmark"]');
                    if (unmark) { unmark.value = '0'; }
                }

                fetch(@json(route('customer.guest.mark-sent', $invitation)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ ids: [item.id] })
                }).catch(function () {});
            }

            document.getElementById('open-next').addEventListener('click', openNext);

            startBtn.addEventListener('click', function () {
                startBtn.disabled = true;
                startBtn.textContent = 'Menyiapkan link…';
                progress.classList.remove('hidden');

                var checked = document.querySelector('input[name="filter"]:checked');

                fetch(@json(route('customer.broadcast.links', $invitation)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ message: messageEl.value, filter: checked ? checked.value : 'all' })
                }).then(function (response) {
                    if (! response.ok) { throw new Error('gagal'); }
                    return response.json();
                }).then(function (data) {
                    queue = data.links.slice();
                    refreshProgress();
                }).catch(function () {
                    startBtn.disabled = false;
                    startBtn.textContent = 'Kirim Semua via WhatsApp';
                    alert('Gagal menyiapkan link — coba lagi beberapa saat (batas 30 permintaan/menit).');
                });
            });
        })();
    </script>
</x-customer-layout>
