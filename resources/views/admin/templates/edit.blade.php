<x-admin-layout>
    @section('title', 'Ubah Template')

    <h1 class="mb-6 text-xl font-bold text-gray-800 sm:text-2xl">Ubah Template: {{ $template->name }}</h1>

    <form method="POST" action="{{ route('admin.templates.update', $template) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        @include('admin.partials.template-fields')
        @include('admin.partials.schema-editor')
        <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-paper hover:bg-brand-dark">Simpan Perubahan</button>
    </form>
</x-admin-layout>
