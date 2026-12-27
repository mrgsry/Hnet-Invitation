<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Admin {{ config('app.name', 'HnetInvitation') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper font-sans text-ink antialiased">
<div class="min-h-screen lg:flex">
    <!-- Sidebar (desktop) -->
    <aside class="hidden w-64 shrink-0 border-e border-border bg-white lg:block">
        <div class="flex h-16 items-center gap-2 border-b border-border px-5">
            <a href="{{ route('admin.dashboard') }}" class="text-lg font-bold tracking-tight text-brand">
                Hnet<span class="text-gold">Invitation</span>
            </a>
            <span class="rounded-full bg-brand-dark px-2 py-0.5 text-xs font-medium text-paper">Admin</span>
        </div>

        @include('layouts.partials.admin-nav')

        <p class="px-5 py-4 text-xs text-gray-400">© {{ date('Y') }} HNET Solution</p>
    </aside>

    <div class="flex min-h-screen min-w-0 flex-1 flex-col">
        <!-- Topbar -->
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border bg-white px-4 shadow-sm sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button"
                        onclick="document.getElementById('admin-mobile-nav').showModal()"
                        class="rounded-lg border border-border p-2 text-gray-600 hover:bg-gray-50 lg:hidden"
                        aria-label="Buka menu navigasi">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <span class="truncate text-sm font-semibold text-gray-700 lg:text-base">@yield('title', 'Dashboard Admin')</span>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden text-sm text-gray-600 sm:inline">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full bg-brand px-4 py-1.5 text-sm font-medium text-paper hover:bg-brand-dark">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <!-- Toast (ARIA status) -->
        <div class="pointer-events-none fixed inset-x-0 top-20 z-50 flex flex-col items-center gap-2 px-4"
             role="status" aria-live="polite">
            @if (session('status'))
                <div class="pointer-events-auto rounded-full bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white shadow-lg"
                     x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                     x-transition.opacity>{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="pointer-events-auto max-w-md rounded-xl bg-red-600 px-5 py-2.5 text-sm font-medium text-white shadow-lg"
                     x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
                     x-transition.opacity>{{ $errors->first() }}</div>
            @endif
        </div>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="sticky bottom-0 z-30 border-t border-border bg-white py-4 text-center text-xs text-gray-500 lg:hidden">
            © {{ date('Y') }} HNET Solution — HnetInvitation
        </footer>
    </div>
</div>

<!-- Navigasi mobile: bottom sheet (docs/04 pembuka) -->
<dialog id="admin-mobile-nav"
        class="fixed inset-x-0 bottom-0 m-0 w-full max-w-none overflow-hidden backdrop:bg-black/50">
    <div class="rounded-t-2xl border-t-2 border-brand bg-white p-4 pt-6">
        <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-gray-300" aria-hidden="true"></div>
        <h2 class="mb-3 text-sm font-semibold text-gray-500">Menu Admin</h2>
        @include('layouts.partials.admin-nav', ['mobile' => true])
        <form method="dialog">
            <button class="mt-3 w-full rounded-lg border border-border py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">
                Tutup
            </button>
        </form>
    </div>
</dialog>
</body>
</html>
