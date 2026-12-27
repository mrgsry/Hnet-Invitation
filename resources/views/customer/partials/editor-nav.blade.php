{{-- Navigasi bagian editor customer — dirender DI DALAM card form
     (invitation-editor @topView) agar seluruh input menjadi satu card. --}}
<div class="grid gap-4 sm:grid-cols-2">
    <nav class="rounded-xl border border-border bg-gray-50 p-4" aria-label="Navigasi bagian editor">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Bagian Data</h2>
        <ol class="mt-2 space-y-1 text-sm">
            @foreach ($groups as $index => $group)
                <li><a href="#grup-{{ $loop->iteration }}" class="block rounded-lg px-2 py-1 text-gray-600 hover:bg-gray-50 hover:text-brand">{{ $loop->iteration }}. {{ $group['label'] }}</a></li>
            @endforeach
            <li><a href="{{ route('customer.gallery.index', $invitation) }}" class="block rounded-lg px-2 py-1 text-gray-600 hover:bg-gray-50 hover:text-brand">+ Galeri & Latar</a></li>
            <li><a href="{{ route('customer.gallery.index', $invitation) }}" class="block rounded-lg px-2 py-1 text-gray-600 hover:bg-gray-50 hover:text-brand">+ Musik</a></li>
        </ol>
    </nav>

    <section class="rounded-xl border border-border bg-gray-50 p-4">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-400">Pratinjau & Publish</h2>
        <div class="mt-2 space-y-2 text-sm">
            <a href="{{ route('customer.invitation.preview', $invitation) }}" target="_blank" rel="noopener" class="block rounded-lg border border-border bg-white px-3 py-2 text-center font-medium text-gray-700 hover:bg-gray-50">Pratinjau (tab baru)</a>
            <a href="{{ route('customer.invitation.publish.show', $invitation) }}" class="block rounded-lg bg-emerald-600 px-3 py-2 text-center font-semibold text-white hover:bg-emerald-700">{{ $isLive ? 'Kelola Publikasi' : 'Publikasikan' }}</a>
        </div>
    </section>
</div>