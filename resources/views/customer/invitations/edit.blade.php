<x-customer-layout>
    @php
        $isLive = $invitation->status === 'published';
        $publicUrl = route('invitation.show', ['slug' => $invitation->slug]);
    @endphp

    <a href="{{ route('customer.invitation.show', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Ringkasan undangan</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Editor — {{ $invitation->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">Isi data undangan per bagian; simpan sesuai kebutuhan.</p>
        </div>
        <x-badge :status="$invitation->status" />
    </div>

    @if ($isLive)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700" role="status">
            Undangan sedang <strong>tayang</strong> — setiap perubahan yang disimpan langsung terlihat oleh tamu.
        </div>
    @endif

    @if (session('status'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif

    {{-- Kolom pratinjau melar setinggi baris (tanpa items-start) agar panel xl:sticky
         punya ruang mengikuti scroll saat form editor panjang ke bawah. --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,540px)]">
        <div class="min-w-0 space-y-6">
            <aside class="grid gap-4 sm:grid-cols-2">
                <nav class="rounded-2xl border border-border bg-white p-4 shadow-sm" aria-label="Navigasi bagian editor">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Bagian Data</h2>
                    <ol class="mt-2 space-y-1 text-sm">
                        @foreach ($groups as $index => $group)
                            <li><a href="#grup-{{ $loop->iteration }}" class="block rounded-lg px-2 py-1 text-gray-600 hover:bg-gray-50 hover:text-brand">{{ $loop->iteration }}. {{ $group['label'] }}</a></li>
                        @endforeach
                        <li><a href="{{ route('customer.gallery.index', $invitation) }}" class="block rounded-lg px-2 py-1 text-gray-600 hover:bg-gray-50 hover:text-brand">+ Galeri & Latar</a></li>
                        <li><a href="{{ route('customer.gallery.index', $invitation) }}" class="block rounded-lg px-2 py-1 text-gray-600 hover:bg-gray-50 hover:text-brand">+ Musik</a></li>
                    </ol>
                </nav>

                <section class="rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Pratinjau & Publish</h2>
                    <div class="mt-2 space-y-2 text-sm">
                        <a href="{{ route('customer.invitation.preview', $invitation) }}" target="_blank" rel="noopener" class="block rounded-lg border border-border bg-white px-3 py-2 text-center font-medium text-gray-700 hover:bg-gray-50">Pratinjau (tab baru)</a>
                        <a href="{{ route('customer.invitation.publish.show', $invitation) }}" class="block rounded-lg bg-emerald-600 px-3 py-2 text-center font-semibold text-white hover:bg-emerald-700">{{ $isLive ? 'Kelola Publikasi' : 'Publikasikan' }}</a>
                    </div>
                </section>
            </aside>

            @include('admin.partials.invitation-editor', [
                'action' => route('customer.invitation.update', $invitation),
                'invitation' => $invitation,
                'groups' => $groups,
            ])
        </div>

        <div class="min-w-0">
            @include('admin.partials.live-preview', [
                'previewUrl' => route('customer.invitation.preview', $invitation),
            ])
        </div>
    </div>
</x-customer-layout>
