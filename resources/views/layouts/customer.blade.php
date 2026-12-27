<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'HnetInvitation') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    <header class="sticky top-0 z-30 border-b border-border bg-white shadow-sm">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('customer.dashboard') }}" class="text-lg font-bold tracking-tight text-brand">
                Hnet<span class="text-accent-ink">Invitation</span>
            </a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('customer.dashboard') }}" class="font-medium text-brand">Undangan Saya</a>
                <a href="{{ route('public.catalog') }}" class="hover:text-accent-ink">Katalog Template</a>
                <a href="{{ route('customer.order.index') }}" class="hover:text-accent-ink">Pesanan</a>
                <a href="{{ route('profile.edit') }}" class="hover:text-accent-ink">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full bg-brand px-4 py-1.5 font-medium text-paper hover:bg-brand-dark">Keluar</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>

    <footer class="sticky bottom-0 z-30 border-t border-border bg-white py-4 text-center text-xs text-gray-500">
        © {{ date('Y') }} HNET Solution — HnetInvitation
    </footer>
</body>
</html>
