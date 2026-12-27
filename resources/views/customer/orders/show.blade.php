<x-customer-layout>
    <a href="{{ route('customer.order.index') }}" class="text-sm font-medium text-brand hover:underline">← Semua pesanan</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Pesanan #{{ $order->order_code }}</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $order->template?->name ?? '—' }} · {{ $order->setup_mode === 'assisted' ? 'Dibantu Tim' : 'Kerjakan Sendiri' }}</p>
        </div>
        <x-badge :status="$order->status" />
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-700">Pembayaran</h2>

            @if ($order->status === 'pending')
                <p class="mt-4 text-sm text-gray-600">Transfer <strong>tepat</strong> sebesar:</p>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <p class="text-3xl font-bold tracking-tight text-brand">Rp {{ number_format((float) $order->unique_amount, 0, ',', '.') }}</p>
                    <button type="button" onclick="navigator.clipboard.writeText('{{ number_format((float) $order->unique_amount, 0, '', '.') }}').then(() => { this.textContent = 'Tersalin ✓' })"
                            class="rounded-lg border border-border bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Salin</button>
                </div>

                <dl class="mt-4 space-y-2 rounded-xl bg-gray-50 p-4 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Bank</dt><dd class="font-medium text-ink">{{ $bank['name'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">No. Rekening</dt><dd class="font-mono font-medium text-ink">{{ $bank['account'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Atas Nama</dt><dd class="font-medium text-ink">{{ $bank['holder'] }}</dd></div>
                </dl>
                @if (filled($bank['instruction']))<p class="mt-3 text-xs leading-relaxed text-gray-500">{{ $bank['instruction'] }}</p>@endif
                @if ($order->expires_at)
                    <p class="mt-3 text-xs text-amber-700">Batas bayar: {{ $order->expires_at->translatedFormat('d F Y H:i') }}</p>
                @endif

                <form method="POST" action="{{ route('customer.order.proof', $order) }}" enctype="multipart/form-data" class="mt-5 space-y-3">
                    @csrf
                    <label for="proof" class="block text-sm font-medium text-gray-700">Unggah bukti transfer (JPG/PNG/PDF, maks 2 MB)</label>
                    <input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required
                           class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper hover:file:bg-brand-dark">
                    @error('proof') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Saya Sudah Bayar</button>
                </form>
            @elseif ($order->status === 'waiting_verification')
                <p class="mt-4 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-700">
                    Bukti transfer sudah terkirim. Verifikasi maksimal 1×24 jam — tim mengecek mutasi rekening sesuai nominal unik Anda.
                </p>
            @elseif (in_array($order->status, ['active', 'review', 'in_progress']))
                <p class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">Pembayaran terverifikasi — undangan Anda aktif!</p>
            @elseif ($order->status === 'cancelled')
                <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    Pesanan ditolak admin.@if (filled($order->admin_note)) Alasan: “{{ $order->admin_note }}”.@endif
                </p>
            @elseif ($order->status === 'expired')
                <p class="mt-4 rounded-lg bg-gray-100 px-4 py-3 text-sm text-gray-600">Pesanan kadaluarsa. Silakan buat pesanan baru dari katalog.</p>
            @endif
        </section>

        <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-gray-700">Status Pesanan</h2>

            {{-- Timeline sederhana sesuai alur aktual (docs/07 §2) --}}
            <ol class="mt-4 space-y-4 text-sm">
                @php
                    $steps = [
                        ['label' => 'Pesanan dibuat', 'done' => true],
                        ['label' => 'Bukti pembayaran diunggah', 'done' => in_array($order->status, ['waiting_verification', 'in_progress', 'review', 'active'])],
                        ['label' => 'Verifikasi admin (≤1×24 jam)', 'done' => $order->isPaid()],
                        ['label' => 'Undangan aktif — isi editor & publish', 'done' => in_array($order->status, ['active', 'review'])],
                    ];
                @endphp
                @foreach ($steps as $step)
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-5 w-5 flex-none items-center justify-center rounded-full text-xs {{ $step['done'] ? 'bg-emerald-500 text-white' : 'bg-gray-200 text-gray-500' }}">
                            {{ $step['done'] ? '✓' : '' }}
                        </span>
                        <span class="{{ $step['done'] ? 'font-medium text-ink' : 'text-gray-500' }}">{{ $step['label'] }}</span>
                    </li>
                @endforeach
            </ol>

            <div class="mt-5 flex flex-wrap gap-3 text-sm">
                @if ($order->invitation)
                    <a href="{{ route('customer.invitation.edit', $order->invitation) }}" class="rounded-lg bg-brand px-4 py-2 font-medium text-paper hover:bg-brand-dark">Buka Editor</a>
                @endif
                @if ($order->setup_mode === 'assisted' && ! $order->isPaid())
                    <a href="{{ route('customer.order.brief.show', $order) }}" class="rounded-lg border border-border bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50">Isi Brief</a>
                @elseif ($order->setup_mode === 'assisted' && $order->isPaid() && $order->work_status === 'todo')
                    <a href="{{ route('customer.order.brief.show', $order) }}" class="rounded-lg bg-amber-500 px-4 py-2 font-semibold text-white hover:bg-amber-600">Tim menunggu jawaban brief Anda</a>
                @endif
            </div>
        </section>
    </div>

    @include('customer.partials.chat-widget')
</x-customer-layout>
