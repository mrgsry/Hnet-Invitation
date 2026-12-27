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

    {{-- Editor: kiri = SATU card form (isi scroll di dalam card, footer simpan tetap);
         kanan = card pratinjau sticky + tinggi viewport (tidak ikut scroll). --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,540px)]">
        <div class="min-w-0">
            @include('admin.partials.invitation-editor', [
                'action' => route('customer.invitation.update', $invitation),
                'invitation' => $invitation,
                'groups' => $groups,
                'tall' => true,
                'topView' => 'customer.partials.editor-nav',
            ])
        </div>

        <div class="min-w-0">
            @include('admin.partials.live-preview', [
                'previewUrl' => route('customer.invitation.preview', $invitation),
            ])
        </div>
    </div>
</x-customer-layout>
