<x-admin-layout>
    @section('title', 'Undangan: '.$invitation->title)

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div>
                <a href="{{ route('admin.invitations.index') }}" class="text-sm font-medium text-brand hover:underline">← Semua undangan</a>
                <h1 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">{{ $invitation->title }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Pemilik: {{ $invitation->user?->name ?? '—' }} · Tema: {{ $invitation->template?->name ?? '—' }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <x-badge :status="$invitation->status"/>
                    <span class="text-xs text-gray-400">{{ number_format($invitation->view_count) }} views</span>
                    @if ($invitation->is_portfolio)
                        <span class="inline-flex h-5 items-center rounded-full bg-gold/20 px-2 text-xs font-medium text-amber-700">Portofolio</span>
                    @endif
                </div>
            </div>

            @include('admin.partials.invitation-editor', [
                'action' => route('admin.invitations.update', $invitation),
                'invitation' => $invitation,
                'groups' => $groups,
            ])
        </div>

        <!-- Panel kanan: keamanan & aksi (docs/04 §4) -->
        <aside class="space-y-4">
            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Tautan</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('invitation.show', ['slug' => $invitation->slug]) }}" target="_blank" rel="noopener" class="text-brand hover:underline">Lihat publik ↗</a> <span class="text-gray-400">({{ $invitation->status === 'published' ? 'tayang' : 'draft/expired → 404' }})</span></li>
                    @if ($invitation->status !== 'published')
                        <li><a href="{{ route('public.template.preview', ['template' => $invitation->template?->slug ?? 'khitan-classic']) }}" target="_blank" rel="noopener" class="text-brand hover:underline">Pratinjau tema ↗</a></li>
                    @endif
                </ul>
            </section>

            <section class="space-y-3 rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Kontrol Publikasi</h2>

                @if ($invitation->status === 'published')
                    <x-confirm-form action="{{ route('admin.invitations.unpublish', $invitation) }}" label="Tarik (unpublish)" variant="secondary"
                                    title="Tarik undangan dari publik?" description="Tamu yang membuka link akan melihat 404. Data tidak hilang." confirmLabel="Ya, unpublish"/>
                @else
                    <x-confirm-form action="{{ route('admin.invitations.force-publish', $invitation) }}" label="Force publish" variant="primary"
                                    title="Tayangkan undangan sekarang?"
                                    description="Undangan langsung tayang dan kadaluarsa otomatis di-set H+30 bila belum ada." confirmLabel="Ya, tayangkan"/>
                @endif

                <form method="POST" action="{{ route('admin.invitations.expiry', $invitation) }}" class="space-y-2 border-t border-border pt-3">
                    @csrf
                    <label for="expires_at" class="block text-sm font-medium text-gray-700">Set kadaluarsa</label>
                    <input id="expires_at" name="expires_at" type="datetime-local"
                           value="{{ $invitation->expires_at?->format('Y-m-d\\TH:i') }}"
                           class="block w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                    <button type="submit" class="w-full rounded-lg bg-brand px-3 py-2 text-sm font-medium text-paper hover:bg-brand-dark">Simpan kadaluarsa</button>
                    <p class="text-xs text-gray-400">Kosongkan lalu simpan = tanpa batas.</p>
                </form>
            </section>

            @if ($order)
                <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-700">Order Terkait</h2>
                    <p class="mt-2 font-mono text-xs text-gray-500">{{ $order->order_code }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ $order->setup_mode === 'assisted' ? 'Layanan dibantu tim' : 'Self-service' }}</p>
                    <x-badge :status="$order->status" class="mt-2"/>
                    <a href="{{ route('admin.orders.show', $order) }}" class="mt-3 block text-sm font-medium text-brand hover:underline">Detail order</a>
                </section>
            @endif

            <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-700">Zona Berbahaya</h2>
                <p class="mt-1 text-xs text-gray-500">Hapus permanen ditolak bila masih terikat order dibayar.</p>
                <x-confirm-form action="{{ route('admin.invitations.destroy', $invitation) }}" method="DELETE" label="Hapus undangan" variant="danger"
                                title="Hapus {{ $invitation->title }}?"
                                description="Undangan dihapus permanen dan link publik mati. Tidak bisa dibatalkan." confirmLabel="Ya, hapus" class="mt-3"/>
            </section>
        </aside>
    </div>
</x-admin-layout>
