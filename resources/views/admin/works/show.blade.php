<x-admin-layout>
    @section('title', 'Pengerjaan '.$order->order_code)

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.works.index') }}" class="text-sm font-medium text-brand hover:underline">← Antrean pengerjaan</a>
                <h1 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">Pengerjaan {{ $order->order_code }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $order->user?->name ?? '—' }} · {{ $order->template?->name ?? '—' }} · dibayar {{ $order->paid_at?->format('d M Y H:i') ?? '—' }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <x-badge :status="$order->workStatusBadge()"/>
                @if ($order->work_status === 'todo')
                    <x-confirm-form action="{{ route('admin.works.start', $order) }}" label="Mulai Kerjakan" variant="primary"
                                    title="Mulai kerjakan order ini?"
                                    description="Brief customer terkunci dari edit setelah pengerjaan dimulai." confirmLabel="Ya, mulai"/>
                @elseif ($order->work_status === 'in_progress')
                    <x-confirm-form action="{{ route('admin.works.complete', $order) }}" label="Selesai & Minta Review" variant="primary"
                                    title="Selesai menyetel undangan?"
                                    description="Customer menerima banner untuk mereview hasil di /app sebelum mempublikasikan." confirmLabel="Ya, minta review"/>
                @endif
            </div>
        </div>

        @if ($invitation === null)
            <x-empty-state title="Order ini belum punya undangan" description="Undangan dibuat saat customer memesan — cek kembali datanya."/>
        @else
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <!-- Kiri: brief customer -->
                <aside class="space-y-4" aria-labelledby="brief-heading">
                    <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                        <h2 id="brief-heading" class="text-sm font-semibold text-gray-700">Brief Customer</h2>
                        @if ($briefLocked)
                            <p class="mt-1 text-xs text-amber-600">Terkunci — pengerjaan sudah dimulai.</p>
                        @endif

                        @if ($brief === null)
                            <p class="mt-3 text-sm text-gray-500">Brief belum diisi customer.</p>
                        @else
                            <dl class="mt-3 space-y-2 text-sm">
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Nama Anak</dt><dd class="text-right font-medium text-gray-800">{{ $brief->child_name }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Nama Panggilan</dt><dd class="text-right text-gray-700">{{ $brief->child_nickname ?? '—' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Ayah / Ibu</dt><dd class="text-right text-gray-700">{{ ($brief->father_name ?? '—').' / '.($brief->mother_name ?? '—') }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Tanggal Acara</dt><dd class="text-right text-gray-700">{{ $brief->event_date?->format('d M Y H:i') ?? '—' }}</dd></div>
                                <div><dt class="text-gray-500">Alamat</dt><dd class="text-gray-700">{{ $brief->address ?? '—' }} {{ $brief->address_detail }}</dd></div>
                                @if (filled($brief->maps_url))<div><dt class="text-gray-500">Maps</dt><dd><a href="{{ $brief->maps_url }}" target="_blank" rel="noopener" class="text-brand hover:underline">Lokasi ↗</a></dd></div>@endif
                                @if (filled($brief->quote))<div><dt class="text-gray-500">Doa/Kutipan</dt><dd class="whitespace-pre-line text-gray-700">{{ $brief->quote }}</dd></div>@endif
                                @if (is_array($brief->agenda) && $brief->agenda !== [])
                                    <div><dt class="text-gray-500">Susunan Acara</dt>
                                        <dd><ul class="mt-1 list-disc space-y-0.5 ps-5 text-gray-700">
                                            @foreach ($brief->agenda as $item)
                                                <li>{{ $item['time'] ?? '' }} — {{ $item['title'] ?? '' }}</li>
                                            @endforeach
                                        </ul></dd>
                                    </div>
                                @endif
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">WA RSVP</dt><dd class="font-mono text-gray-700">{{ $brief->wa_number ?? '—' }}</dd></div>
                            </dl>
                        @endif
                    </section>
                    <section class="rounded-2xl border border-border bg-white p-5 shadow-sm">
                        <h2 class="text-sm font-semibold text-gray-700">Hubungi Customer</h2>
                        <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener"
                           class="mt-2 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                            Hubungi via WhatsApp ↗
                        </a>
                    </section>
                </aside>

                <!-- Kanan: editor undangan (sama seperti customer — docs/04 §5b) -->
                <div class="xl:col-span-2">
                    @include('admin.partials.invitation-editor', [
                        'action' => route('admin.works.update-invitation', $order),
                        'invitation' => $invitation,
                        'groups' => $groups,
                    ])
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
