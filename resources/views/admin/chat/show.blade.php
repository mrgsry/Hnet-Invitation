<x-admin-layout>
    @section('title', 'Chat #'.$conversation->order?->order_code)

    <a href="{{ route('admin.chat.index') }}" class="text-sm font-medium text-brand hover:underline">← Semua chat</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-gray-800 sm:text-2xl">Chat Pesanan #{{ $conversation->order?->order_code ?? '—' }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $conversation->user?->name ?? '—' }} · {{ $conversation->user?->phone ?? '—' }}
                @if ($conversation->status === 'live')
                    <span class="ml-1 inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Langsung</span>
                @else
                    <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">Asisten</span>
                @endif
            </p>
        </div>
        <a href="{{ route('admin.orders.show', $conversation->order) }}"
           class="rounded-lg border border-border bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Detail pesanan
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-4 lg:col-span-2">
            <div id="chat-messages" class="flex max-h-[28rem] flex-col gap-2.5 overflow-y-auto rounded-2xl border border-border bg-gray-50 p-4"
                 role="log" aria-live="polite" aria-label="Percakapan"
                 data-last-id="{{ $messages->max('id') ?? 0 }}"
                 data-fetch-url="{{ route('admin.chat.fetch', $conversation) }}">
                @foreach ($messages as $message)
                    @include('admin.partials.chat-bubble', [
                        'role' => $message->sender_role,
                        'author' => $message->authorName(),
                        'body' => $message->body,
                        'time' => $message->created_at?->format('H:i'),
                    ])
                @endforeach
            </div>

            <form method="POST" action="{{ route('admin.chat.store', $conversation) }}">
                @csrf
                <label for="body" class="block text-sm font-medium text-gray-700">Balas customer</label>
                <textarea id="body" name="body" rows="2" maxlength="1000" required placeholder="Tulis balasan…"
                          class="mt-1 block w-full resize-none rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">{{ old('body') }}</textarea>
                @error('body') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <button type="submit" class="mt-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                    Kirim Balasan
                </button>
            </form>
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Konteks Pesanan</h2>
                <dl class="mt-3 space-y-2 text-sm text-gray-600">
                    <div class="flex justify-between gap-2"><dt>Template</dt><dd class="text-right font-medium text-gray-800">{{ $conversation->order?->template?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt>Mode</dt><dd class="text-right font-medium text-gray-800">{{ $conversation->order?->setup_mode === 'assisted' ? 'Dibantu Tim' : 'Kerjakan Sendiri' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt>Status</dt><dd class="text-right font-medium text-gray-800">{{ $conversation->order?->status }}</dd></div>
                    @if ($conversation->order?->status === 'pending' && filled($conversation->order?->unique_amount))
                        <div class="flex justify-between gap-2">
                            <dt>Nominal unik</dt>
                            <dd class="font-mono text-gray-800">Rp {{ number_format((float) $conversation->order->unique_amount, 0, ',', '.') }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($conversation->admin)
                    <p class="mt-3 text-xs text-gray-400">Ditangani oleh: {{ $conversation->admin->name }}</p>
                @endif
            </section>

            <section class="rounded-2xl border border-border bg-white p-5 text-sm text-gray-600 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Catatan</h2>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-xs">
                    <li>Pesan customer yang dibaca di halaman ini otomatis ditandai terbaca (badge hilang).</li>
                    <li>Membalas di sini mengubah percakapan menjadi fase "Langsung" — asisten berhenti membalas.</li>
                </ul>
            </section>
        </aside>
    </div>

    <script>
        (function () {
            var list = document.getElementById('chat-messages');
            if (!list || list.dataset.chatBound) return;
            list.dataset.chatBound = '1';

            var lastId = parseInt(list.dataset.lastId, 10) || 0;

            function bubble(message) {
                var mine = message.sender_role === 'admin';
                var wrap = document.createElement('div');
                wrap.className = (mine ? 'self-end bg-emerald-600 text-white rounded-br-sm' : 'self-start bg-white border border-border text-gray-700 rounded-bl-sm')
                    + ' max-w-[85%] rounded-2xl px-3.5 py-2 text-sm shadow-sm';

                var meta = document.createElement('p');
                meta.className = 'text-[11px] font-semibold '
                    + (mine ? 'text-emerald-100' : (message.sender_role === 'bot' ? 'text-brand' : 'text-gray-500'));
                meta.textContent = mine ? 'Anda' : (message.author || 'Asisten');
                wrap.appendChild(meta);

                var body = document.createElement('p');
                body.className = 'mt-0.5 whitespace-pre-line break-words';
                body.textContent = message.body;
                wrap.appendChild(body);

                var time = document.createElement('p');
                time.className = 'mt-1 text-right text-[10px] ' + (mine ? 'text-emerald-100/80' : 'text-gray-400');
                time.textContent = message.time || '';
                wrap.appendChild(time);

                return wrap;
            }

            setInterval(function () {
                fetch(list.dataset.fetchUrl + '?after=' + lastId, { headers: { 'Accept': 'application/json' } })
                    .then(function (response) { return response.ok ? response.json() : null; })
                    .then(function (data) {
                        if (!data || !data.messages) return;
                        data.messages.forEach(function (message) {
                            if (message.id <= lastId) return;
                            list.appendChild(bubble(message));
                            lastId = message.id;
                        });
                        list.scrollTop = list.scrollHeight;
                    })
                    .catch(function () {});
            }, 5000);

            list.scrollTop = list.scrollHeight;
        })();
    </script>
</x-admin-layout>