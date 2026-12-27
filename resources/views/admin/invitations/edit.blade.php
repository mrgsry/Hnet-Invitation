<x-admin-layout>
    @section('title', 'Edit Undangan')

    <div class="mb-6">
        <a href="{{ route('admin.invitations.show', $invitation) }}" class="text-sm font-medium text-brand hover:underline">← Kembali ke ringkasan</a>
        <h1 class="mt-2 text-xl font-bold text-gray-800 sm:text-2xl">Setel Data: {{ $invitation->title }}</h1>
    </div>

    @include('admin.partials.invitation-editor', [
        'action' => route('admin.invitations.update', $invitation),
        'invitation' => $invitation,
        'groups' => $groups,
    ])
</x-admin-layout>
