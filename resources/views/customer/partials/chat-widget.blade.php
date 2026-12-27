@php
    $chatConfig = [
        'fetchUrl' => route('customer.chat.fetch', $order),
        'sendUrl' => route('customer.chat.store', $order),
        'handoffUrl' => route('customer.chat.handoff', $order),
        'initialLastId' => $chatMessages->max('id') ?? 0,
    ];

    // Nominal pada kartu konteks: pending → nominal unik (dicocokkan m-banking),
    // selain itu total tagihan; 0 = pesanan trial gratis.
    $chatTotal = (float) $order->amount + (float) $order->assisted_fee;
    $chatAmount = $order->status === 'pending' && filled($order->unique_amount)
        ? 'Rp '.number_format((float) $order->unique_amount, 0, ',', '.')
        : ($chatTotal > 0 ? 'Rp '.number_format($chatTotal, 0, ',', '.') : 'Trial Gratis');
@endphp

<section id="chat-widget" data-config='@json($chatConfig)'
         class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3 print:hidden">

    {{-- Panel tinggi tetap — tetap memanjang ke bawah meski belum ada pesan. --}}
    <div id="chat-panel" class="hidden flex h-[28rem] max-h-[calc(100dvh-6.5rem)] w-96 max-w-[calc(100vw-2.5rem)] flex-col overflow-hidden rounded-2xl border border-border bg-white shadow-2xl">
        <header class="flex flex-none items-center justify-between gap-2 bg-brand px-4 py-3 text-paper">
            <div class="min-w-0">
                <p class="text-sm font-semibold">Chat Pesanan</p>
                <p class="truncate text-xs text-paper/80">{{ $order->order_code }} · {{ $order->template?->name ?? '—' }}</p>
            </div>
            <button type="button" id="chat-close" class="rounded-lg p-1.5 hover:bg-white/10" aria-label="Tutup chat">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </header>

        <div id="chat-context" class="flex-none border-b border-border bg-white px-4 py-3">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs text-gray-500">Kamu menanyakan tentang pesanan ini.</p>
                <button type="button" id="chat-context-toggle" class="rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-expanded="true" aria-controls="chat-context-card" aria-label="Sembunyikan kartu pesanan">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
            <div id="chat-context-card" class="mt-2 flex items-center gap-3 rounded-xl border border-border bg-gray-50 p-2.5">
                <img src="{{ $order->template?->thumbnailUrl() ?? asset('templates/khitan-classic/assets/img/cover-link-og.jpg') }}"
                     alt="Thumbnail {{ $order->template?->name ?? 'pesanan' }}"
                     class="h-14 w-11 flex-none rounded-lg object-cover ring-1 ring-border">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-gray-800">{{ $order->template?->name ?? 'Pesanan' }}</p>
                    <p class="text-xs text-gray-500">{{ $chatAmount }} · {{ $order->setup_mode === 'assisted' ? 'Dibantu Tim' : 'Kerjakan Sendiri' }}</p>
                    <x-badge :status="$order->status" class="mt-1"/>
                </div>
            </div>
        </div>

        <div id="chat-messages" class="flex min-h-0 flex-1 flex-col gap-2.5 overflow-y-auto overscroll-contain bg-gray-50 px-4 py-3"
             role="log" aria-live="polite" aria-label="Percakapan pesanan">
            @if ($chatMessages->isEmpty())
                <p id="chat-empty" class="m-auto max-w-60 text-center text-xs text-gray-400">
                    Belum ada pesan. Tanyakan apa saja tentang pesananmu — asisten siap membantu.
                </p>
            @endif
            @foreach ($chatMessages as $message)
                @include('customer.partials.chat-bubble', [
                    'role' => $message->sender_role,
                    'author' => $message->authorName(),
                    'body' => $message->body,
                    'time' => $message->created_at?->format('H:i'),
                ])
            @endforeach
        </div>

        <div id="chat-handoff" class="{{ $chatShowHandoff ? '' : 'hidden' }} flex-none border-t border-border bg-amber-50 px-4 py-3">
            <button type="button" id="chat-handoff-button"
                    class="w-full rounded-lg bg-amber-500 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-600">
                Chat langsung dengan Admin
            </button>
        </div>

        <form id="chat-form" class="flex flex-none items-end gap-2 border-t border-border bg-white p-3">
            <label class="sr-only" for="chat-body">Tulis pesan</label>
            <textarea id="chat-body" rows="1" maxlength="1000" required placeholder="Tulis pesan…" title="Enter untuk kirim · Alt+Enter untuk baris baru"
                      class="max-h-24 flex-1 resize-none rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"></textarea>
            <button type="submit" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Kirim</button>
        </form>
        <p id="chat-error" class="hidden flex-none px-3 pb-2 text-xs text-red-600" role="alert"></p>
    </div>

    <button type="button" id="chat-fab" aria-expanded="false" aria-controls="chat-panel"
            class="flex items-center gap-2 rounded-full bg-brand px-4 py-3 text-sm font-semibold text-paper shadow-lg hover:bg-brand-dark">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
        </svg>
        Chat
    </button>
</section>

<script>
    (function () {
        var root = document.getElementById('chat-widget');
        if (!root || root.dataset.chatBound) return;
        root.dataset.chatBound = '1';

        var config = JSON.parse(root.dataset.config || '{}');
        var fab = document.getElementById('chat-fab');
        var panel = document.getElementById('chat-panel');
        var list = document.getElementById('chat-messages');
        var form = document.getElementById('chat-form');
        var input = document.getElementById('chat-body');
        var error = document.getElementById('chat-error');
        var handoffBox = document.getElementById('chat-handoff');
        var handoffButton = document.getElementById('chat-handoff-button');
        var contextToggle = document.getElementById('chat-context-toggle');
        var contextCard = document.getElementById('chat-context-card');
        var lastId = config.initialLastId || 0;
        var timer = null;

        if (contextToggle && contextCard) {
            contextToggle.addEventListener('click', function () {
                var collapsed = contextCard.classList.toggle('hidden');
                contextToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                contextToggle.setAttribute('aria-label', collapsed ? 'Tampilkan kartu pesanan' : 'Sembunyikan kartu pesanan');
            });
        }

        function csrf() {
            var meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.content : '';
        }

        function bubble(message) {
            var mine = message.sender_role === 'customer';
            var wrap = document.createElement('div');
            wrap.className = (mine ? 'self-end bg-brand text-paper rounded-br-sm' : 'self-start bg-white border border-border text-gray-700 rounded-bl-sm')
                + ' max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm';

            var meta = document.createElement('p');
            meta.className = 'text-[11px] font-semibold '
                + (mine ? 'text-paper/75' : (message.sender_role === 'admin' ? 'text-emerald-600' : 'text-brand'));
            meta.textContent = mine ? 'Anda' : (message.author || 'Asisten');
            wrap.appendChild(meta);

            var body = document.createElement('p');
            body.className = 'mt-0.5 whitespace-pre-line break-words';
            body.textContent = message.body;
            wrap.appendChild(body);

            var time = document.createElement('p');
            time.className = 'mt-1 text-right text-[10px] ' + (mine ? 'text-paper/70' : 'text-gray-400');
            time.textContent = message.time || '';
            wrap.appendChild(time);

            return wrap;
        }

        function appendMessages(messages) {
            var empty = document.getElementById('chat-empty');
            if (empty && (messages || []).length) empty.remove();

            (messages || []).forEach(function (message) {
                if (message.id <= lastId) return;
                list.appendChild(bubble(message));
                lastId = message.id;
            });
            list.scrollTop = list.scrollHeight;
        }

        function showError(text) {
            if (!error) return;
            error.textContent = text || '';
            error.classList.toggle('hidden', !text);
        }

        function poll() {
            fetch(config.fetchUrl + '?after=' + lastId, { headers: { 'Accept': 'application/json' } })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    appendMessages(data.messages);
                    if (handoffBox) handoffBox.classList.toggle('hidden', !data.show_handoff);
                })
                .catch(function () {});
        }

        function openPanel() {
            panel.classList.remove('hidden');
            fab.setAttribute('aria-expanded', 'true');
            list.scrollTop = list.scrollHeight;
            if (!timer) timer = setInterval(poll, 5000);
            poll();
        }

        function closePanel() {
            panel.classList.add('hidden');
            fab.setAttribute('aria-expanded', 'false');
            if (timer) { clearInterval(timer); timer = null; }
        }

        fab.addEventListener('click', function () {
            if (panel.classList.contains('hidden')) { openPanel(); return; }
            closePanel();
        });

        var close = document.getElementById('chat-close');
        if (close) close.addEventListener('click', closePanel);

        {{-- Enter = kirim; Alt/Shift+Enter = baris baru. --}}
        input.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.isComposing) return;
            if (event.altKey || event.shiftKey) return;
            event.preventDefault();
            if (form.requestSubmit) { form.requestSubmit(); return; }
            form.dispatchEvent(new Event('submit', { cancelable: true }));
        });

        function autogrow() {
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 96) + 'px';
        }

        input.addEventListener('input', autogrow);

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var body = input.value.trim();
            if (!body) return;

            showError('');
            input.disabled = true;

            fetch(config.sendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                },
                body: JSON.stringify({ body: body }),
            })
                .then(function (response) {
                    if (response.status === 422) {
                        return response.json().then(function (data) {
                            showError(data.message || 'Pesan tidak bisa dikirim.');
                            throw new Error('validation');
                        });
                    }
                    if (!response.ok) throw new Error('failed');
                    return response.json();
                })
                .then(function () {
                    input.value = '';
                    autogrow();
                    poll();
                })
                .catch(function (err) {
                    if (err.message !== 'validation') showError('Koneksi bermasalah — coba lagi.');
                })
                .finally(function () {
                    input.disabled = false;
                    input.focus();
                });
        });

        if (handoffButton) {
            handoffButton.addEventListener('click', function () {
                handoffButton.disabled = true;

                fetch(config.handoffUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
                })
                    .then(function (response) { return response.ok ? response.json() : null; })
                    .then(function (data) {
                        if (!data) {
                            handoffButton.disabled = false;
                            showError('Gagal menghubungkan — coba lagi.');
                            return;
                        }
                        handoffBox.classList.add('hidden');
                        poll();
                    })
                    .catch(function () {
                        handoffButton.disabled = false;
                    });
            });
        }
    })();
</script>