<x-admin-layout>
    @section('title', 'Verifikasi Order')

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="text-sm font-medium text-brand hover:underline">← Semua order</a>
                <h1 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">Order {{ $order->order_code }}</h1>
                <x-badge :status="$order->status" class="mt-2"/>
            </div>

            <!-- Nominal unik dicetak besar untuk pencocokan m-banking (docs/04 §5) -->
            <section class="rounded-2xl border border-brand/30 bg-white p-6 shadow-sm" aria-labelledby="amount-heading">
                <h2 id="amount-heading" class="text-sm font-medium text-gray-500">Total yang harus dicocokkan</h2>
                <p class="mt-1 text-3xl font-bold text-brand">Rp {{ number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.') }}</p>
                @if (filled($order->unique_amount))
                    <p class="mt-1 text-sm text-gray-500">Nominal unik transfer: <strong class="font-mono">Rp {{ number_format((float) $order->unique_amount, 2, ',', '.') }}</strong></p>
                @endif
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-700">Customer</h2>
                    <p class="mt-2 text-sm">{{ $order->user?->name ?? '—' }}</p>
                    <p class="text-xs text-gray-500">{{ $order->user?->email ?? '' }}</p>
                    <p class="text-xs text-gray-500">WA: {{ $order->user?->phone ?? '—' }}</p>
                </div>
                <div class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-700">Order</h2>
                    <p class="mt-2 text-sm">{{ $order->template?->name ?? '—' }}</p>
                    <p class="text-xs text-gray-500">{{ $order->setup_mode === 'assisted' ? 'Layanan dibantu tim (+'.$order->assisted_fee.' fee)' : 'Self-service' }}</p>
                    <p class="text-xs text-gray-500">Dibuat: {{ $order->created_at?->format('d M Y H:i') }}</p>
                    @if ($order->expires_at)<p class="text-xs text-gray-500">Batas bayar: {{ $order->expires_at->format('d M Y H:i') }}</p>@endif
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Bukti Transfer</h2>
                @if (filled($order->payment_proof))
                    @if (str_ends_with(strtolower($order->payment_proof), '.pdf'))
                        <a href="{{ asset($order->payment_proof) }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-medium text-brand hover:underline">Buka PDF bukti transfer ↗</a>
                    @else
                        <img src="{{ asset($order->payment_proof) }}" alt="Bukti transfer order {{ $order->order_code }}" class="mt-2 max-h-80 rounded-xl border border-border object-contain">
                    @endif
                @else
                    <p class="mt-2 text-sm text-gray-500">Belum ada bukti transfer.</p>
                @endif
            </section>

            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Catatan Customer</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $order->notes ?? '—' }}</p>
                @if (filled($order->admin_note))
                    <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">
                        Catatan admin: {{ $order->admin_note }}
                    </div>
                @endif
            </section>
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Rekening Tujuan</h2>
                <dl class="mt-3 space-y-1 text-sm text-gray-600">
                    <div class="flex justify-between gap-2"><dt>Bank</dt><dd class="font-medium text-gray-800">{{ $bank['name'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt>No. Rekening</dt><dd class="font-mono text-gray-800">{{ $bank['account'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt>Atas Nama</dt><dd class="font-medium text-gray-800">{{ $bank['holder'] }}</dd></div>
                </dl>
                @if (filled($bank['instruction']))<p class="mt-2 whitespace-pre-line text-xs text-gray-400">{{ $bank['instruction'] }}</p>@endif
            </section>

            @if ($order->status === 'waiting_verification')
                <section class="space-y-3 rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-700">Aksi Verifikasi</h2>

                    <x-confirm-form action="{{ route('admin.orders.verify', $order) }}" label="Verifikasi & Aktifkan" variant="primary"
                                    title="Pastikan nominal & pengirim cocok dengan mutasi"
                                    description="Order jadi dibayar (paid_at + admin tercatat) dan undangan bisa disetel/dipakai customer."
                                    confirmLabel="Ya, verifikasi"/>

                    <div class="border-t border-border pt-3">
                        <label for="admin_note" class="block text-sm font-medium text-gray-700">Tolak — alasan wajib <span class="text-red-500">*</span></label>
                        @error('admin_note')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        <x-confirm-form action="{{ route('admin.orders.reject', $order) }}" label="Tolak order" variant="danger"
                                        title="Tolak order ini?"
                                        description="Alasan yang Anda tulis tampil ke customer di halaman ordernya."
                                        confirmLabel="Ya, tolak">
                            <textarea id="admin_note" name="admin_note" rows="3" required maxlength="500" placeholder="mis. Bukti tidak jelas / nominal tidak cocok"
                                      class="mb-4 block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"></textarea>
                        </x-confirm-form>
                    </div>
                </section>
            @elseif ($order->verified_at)
                <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-700">Audit</h2>
                    <p class="mt-2 text-sm text-gray-600">Diverifikasi oleh <strong>{{ $order->verifier?->name ?? '—' }}</strong></p>
                    <p class="text-xs text-gray-400">{{ $order->verified_at?->format('d M Y H:i') }}{{ $order->paid_at ? ' · dibayar '.$order->paid_at->format('d M Y H:i') : '' }}</p>
                </section>
            @endif

            @if ($order->invitation)
                <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-700">Undangan</h2>
                    <p class="mt-2 text-sm">{{ $order->invitation->title }}</p>
                    <a href="{{ route('admin.invitations.show', $order->invitation) }}" class="mt-2 block text-sm font-medium text-brand hover:underline">Buka undangan</a>
                </section>
            @endif

            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Chat Pelanggan</h2>
                <p class="mt-1 text-xs text-gray-500">Percakapan live chat pesanan ini.</p>
                <a href="{{ route('admin.chat.show', $chatConversation) }}" class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline">
                    Buka chat pesanan
                </a>
            </section>
        </aside>
    </div>
</x-admin-layout>
