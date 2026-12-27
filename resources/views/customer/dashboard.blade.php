<x-customer-layout>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Assalamu'alaikum, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola undangan khitan digital Anda di sini.</p>
        </div>
        <a href="{{ route('public.catalog') }}"
           class="rounded-full bg-gold px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-ink">
            + Buat Undangan Baru
        </a>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <section class="mt-8">
        <h2 class="text-lg font-semibold text-ink">Undangan Saya</h2>
        <div class="mt-3 grid gap-4 lg:grid-cols-2">
            @forelse ($invitations as $invitation)
                @php
                    $order = $invitation->order;
                    $percent = app(\App\Services\InvitationCompleteness::class)->percent($invitation);
                    $modeLabel = $order?->setup_mode === 'assisted' ? 'Dibantu Tim' : 'Kerjakan Sendiri';
                    $publicUrl = route('invitation.show', ['slug' => $invitation->slug]);
                @endphp
                <article class="flex gap-4 rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <img src="{{ $invitation->template?->thumbnail ? \Illuminate\Support\Facades\Storage::disk('public')->url($invitation->template->thumbnail) : asset('templates/khitan-classic/assets/img/cover-link-og.jpg') }}"
                         alt="Thumbnail {{ $invitation->template?->name }}" class="h-24 w-16 flex-none rounded-lg object-cover ring-1 ring-border">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="truncate font-semibold text-ink">{{ $invitation->title }}</h3>
                            <x-badge :status="$invitation->status" />
                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">{{ $modeLabel }}</span>
                        </div>
                        <p class="mt-0.5 truncate text-sm text-gray-500">{{ $invitation->template?->name ?? 'Template terhapus' }}</p>

                        {{-- Progres kelengkapan (docs/07 §1) --}}
                        <div class="mt-3">
                            <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Kelengkapan data: {{ $percent }}%</p>
                        </div>

                        {{-- Banner per status (docs/07 §1) --}}
                        @if ($order && $order->status === 'pending')
                            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">
                                Pesanan menunggu pembayaran.
                                <a href="{{ route('customer.order.show', $order) }}" class="font-medium underline">Lihat pesanan →</a>
                            </p>
                        @elseif ($order && $order->status === 'waiting_verification')
                            <p class="mt-3 rounded-lg bg-sky-50 px-3 py-2 text-xs text-sky-700">
                                Bukti terkirim — menunggu verifikasi admin (≤1×24 jam).
                                <a href="{{ route('customer.order.show', $order) }}" class="font-medium underline">Lihat pesanan →</a>
                            </p>
                        @elseif ($order?->status === 'review')
                            <p class="mt-3 rounded-lg bg-purple-50 px-3 py-2 text-xs text-purple-700">
                                Silakan review — tim selesai menyetel undangan Anda.
                                <a href="{{ route('customer.invitation.preview', $invitation) }}" target="_blank" rel="noopener" class="font-medium underline">Pratinjau →</a>
                            </p>
                        @elseif ($order?->isPaid() && $order?->setup_mode === 'assisted' && in_array($order?->work_status, ['todo', 'in_progress']))
                            <p class="mt-3 rounded-lg bg-indigo-50 px-3 py-2 text-xs text-indigo-700">Dikerjakan tim…</p>
                        @elseif ($invitation->status === 'published')
                            <p class="mt-3 truncate rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">{{ $publicUrl }}</p>
                        @elseif ($invitation->status === 'expired')
                            <p class="mt-3 rounded-lg bg-gray-100 px-3 py-2 text-xs text-gray-600">Masa aktif berakhir — hubungi admin untuk perpanjangan.</p>
                        @endif

                        {{-- Aksi kartu --}}
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                            <a href="{{ route('customer.invitation.edit', $invitation) }}" class="rounded-lg bg-brand px-3 py-1.5 font-medium text-paper hover:bg-brand-dark">Editor</a>
                            <a href="{{ route('customer.guest.index', $invitation) }}" class="rounded-lg border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">Tamu</a>
                            <a href="{{ route('customer.invitation.preview', $invitation) }}" target="_blank" rel="noopener" class="rounded-lg border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">Pratinjau</a>
                            @if ($invitation->status === 'published')
                                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="rounded-lg border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">Lihat</a>
                                <button type="button" onclick="navigator.clipboard.writeText('{{ $publicUrl }}').then(() => { this.textContent = 'Link tersalin ✓' })" class="rounded-lg border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">Bagikan</button>
                            @else
                                <a href="{{ route('customer.invitation.publish.show', $invitation) }}" class="rounded-lg border border-border bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">Publish</a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-border bg-white p-8 text-center lg:col-span-2">
                    <p class="text-sm text-gray-500">Belum ada undangan. Pilih template di katalog untuk memulai.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="mt-8">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-ink">Pesanan Terbaru</h2>
            <a href="{{ route('customer.order.index') }}" class="text-sm font-medium text-brand hover:underline">Semua pesanan →</a>
        </div>
        <div class="mt-3 space-y-3">
            @forelse ($orders->take(3) as $order)
                <a href="{{ route('customer.order.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-white p-4 shadow-sm hover:border-brand/40">
                    <div>
                        <p class="font-semibold text-ink">#{{ $order->order_code }}</p>
                        <p class="text-sm text-gray-500">{{ $order->template?->name ?? '—' }}</p>
                    </div>
                    <x-badge :status="$order->status" />
                </a>
            @empty
                <p class="rounded-2xl border border-dashed border-border bg-white p-5 text-center text-sm text-gray-500">Belum ada pesanan.</p>
            @endforelse
        </div>
    </section>
</x-customer-layout>
