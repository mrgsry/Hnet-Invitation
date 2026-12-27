<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'KhitanInvitation') }} — Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper font-sans text-ink antialiased">
    <header class="bg-brand text-paper shadow">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('admin.dashboard') }}" class="text-lg font-bold tracking-tight">
                Khitan<span class="text-gold">Invitation</span>
                <span class="ms-2 rounded-full bg-brand-dark px-2 py-0.5 text-xs font-medium">Admin</span>
            </a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-gold">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="hover:text-gold">Profil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full bg-brand-dark px-4 py-1.5 font-medium hover:bg-black/20">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-border bg-white py-4 text-center text-xs text-gray-500">
        © {{ date('Y') }} HNET Solution — KhitanInvitation
    </footer>
</body>
</html>
