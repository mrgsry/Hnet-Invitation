<x-admin-layout>
    @section('title', 'Edit Undangan')

    <div class="mb-6">
        <a href="{{ route('admin.invitations.show', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Kembali ke ringkasan</a>
        <h1 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">Setel Data: {{ $invitation->title }}</h1>
    </div>

    {{-- Kolom pratinjau melar setinggi baris (tanpa items-start) agar panel xl:sticky
         punya ruang mengikuti scroll saat form editor panjang ke bawah. --}}
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,540px)]">
        <div class="min-w-0">
            @include('admin.partials.invitation-editor', [
                'action' => route('admin.invitations.update', $invitation),
                'invitation' => $invitation,
                'groups' => $groups,
            ])
        </div>

        <div class="min-w-0">
            @include('admin.partials.live-preview', [
                'previewUrl' => route('admin.invitations.preview', $invitation),
            ])
        </div>
    </div>
</x-admin-layout>
