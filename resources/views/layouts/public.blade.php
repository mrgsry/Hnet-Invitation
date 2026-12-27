<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', SettingService::get('site.meta_title', 'HnetInvitation — Undangan Digital untuk Momen Berkesan'))</title>
    <meta name="description" content="@yield('meta_description', SettingService::get('site.meta_description', 'Undangan digital elegan untuk khitanan, aqiqah, pernikahan, dan ulang tahun: pilih template, isi editor tanpa kode, bagikan link personal per tamu.'))">
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper font-sans text-ink antialiased">
    <header class="sticky top-0 z-40 border-b border-border bg-white shadow-sm">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('public.landing') }}" class="text-lg font-bold tracking-tight text-brand">
                Hnet<span class="text-accent-ink">Invitation</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm md:flex" aria-label="Menu utama">
                <a href="{{ route('public.catalog') }}" class="py-3 hover:text-accent-ink">Katalog</a>
                <a href="{{ route('public.landing') }}#cara-kerja" class="py-3 hover:text-accent-ink">Cara Kerja</a>
                <a href="{{ route('public.landing') }}#portofolio" class="py-3 hover:text-accent-ink">Portofolio</a>
                <a href="{{ route('public.landing') }}#faq" class="py-3 hover:text-accent-ink">FAQ</a>
            </nav>

            <div class="hidden items-center gap-3 text-sm md:flex">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.dashboard') }}"
                       class="rounded-full bg-brand px-4 py-2 font-medium text-paper hover:bg-brand-dark">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="py-3 hover:text-accent-ink">Masuk</a>
                    <a href="{{ route('register') }}"
                       class="rounded-full bg-brand px-4 py-2 font-medium text-paper hover:bg-brand-dark">Daftar</a>
                @endauth
            </div>

            <button id="mobileMenuButton" type="button"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-ink hover:bg-brand-soft focus-visible:outline-2 focus-visible:outline-gold md:hidden"
                    aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenuPanel">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>
        </div>

        <nav id="mobileMenuPanel" class="hidden border-t border-border bg-white px-4 py-3 text-sm md:hidden" aria-label="Menu seluler">
            <a href="{{ route('public.catalog') }}" class="block py-3 hover:text-accent-ink">Katalog</a>
            <a href="{{ route('public.landing') }}#cara-kerja" class="block py-3 hover:text-accent-ink">Cara Kerja</a>
            <a href="{{ route('public.landing') }}#portofolio" class="block py-3 hover:text-accent-ink">Portofolio</a>
            <a href="{{ route('public.landing') }}#faq" class="block py-3 hover:text-accent-ink">FAQ</a>
            <div class="mt-2 border-t border-border pt-3">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.dashboard') }}"
                       class="block rounded-full bg-brand px-4 py-3 text-center font-medium text-paper">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="block py-3 hover:text-accent-ink">Masuk</a>
                    <a href="{{ route('register') }}"
                       class="mt-1 block rounded-full bg-brand px-4 py-3 text-center font-medium text-paper">Daftar</a>
                @endauth
            </div>
        </nav>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-border bg-white">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-base font-bold tracking-tight text-brand">
                        Hnet<span class="text-accent-ink">Invitation</span>
                    </p>
                    <p class="mt-1 max-w-sm text-xs text-ink/70">
                        Undangan digital untuk momen spesial keluarga — tayang cepat, dibagikan lewat WhatsApp dengan link personal per tamu.
                    </p>
                </div>
                <nav class="flex flex-col gap-2 text-sm" aria-label="Menu footer">
                    <a href="{{ route('public.catalog') }}" class="py-1 hover:text-accent-ink">Katalog</a>
                    <a href="{{ route('public.landing') }}#cara-kerja" class="py-1 hover:text-accent-ink">Cara Kerja</a>
                    <a href="{{ route('public.landing') }}#faq" class="py-1 hover:text-accent-ink">FAQ</a>
                </nav>
                <div class="text-sm">
                    <p class="font-medium">Butuh bantuan?</p>
                    @php($waNumber = preg_replace('/[^0-9]/', '', (string) SettingService::get('admin.wa_number', '')))
                    @if($waNumber !== '')
                        <a href="https://wa.me/{{ $waNumber }}"
                           class="mt-1 inline-flex items-center gap-2 py-2 text-accent-ink hover:underline"
                           target="_blank" rel="noopener">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21c5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2Zm5.83 13.83c-.25.7-1.45 1.33-2 1.38-.55.05-1.06.24-3.6-.75-3.03-1.2-4.94-4.35-5.09-4.55-.15-.2-1.21-1.61-1.21-3.07s.77-2.18 1.04-2.48c.27-.3.59-.37.79-.37h.57c.18 0 .43-.07.67.5.25.6.85 2.06.92 2.21.07.15.12.32.02.52-.1.2-.15.32-.3.5l-.45.52c-.15.15-.3.31-.13.61.17.3.75 1.24 1.62 2.01 1.11.99 2.05 1.3 2.35 1.45.3.15.47.12.65-.07.17-.2.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.72.81 2.02.96.3.15.5.22.57.35.07.12.07.72-.18 1.42Z"/>
                            </svg>
                            WhatsApp {{ substr($waNumber, 0, 4) }}-{{ substr($waNumber, 4, 4) }}-{{ substr($waNumber, 8) }}
                        </a>
                    @endif
                </div>
            </div>
            <p class="mt-8 border-t border-border pt-4 text-center text-xs text-ink/60">
                © {{ date('Y') }} {{ SettingService::get('site.brand_name', 'HNET Solution') }} — Dibuat dengan ♥ untuk keluarga Indonesia.
            </p>
        </div>
    </footer>

    <script>
        (function () {
            var button = document.getElementById('mobileMenuButton');
            var panel = document.getElementById('mobileMenuPanel');
            if (!button || !panel) return;

            button.addEventListener('click', function () {
                var open = panel.classList.toggle('hidden') === false;
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
                button.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
            });
        })();
    </script>

</body>
</html>

