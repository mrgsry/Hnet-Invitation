@extends('layouts.public')

@section('title', 'Halaman Tidak Ditemukan — KhitanInvitation')

@section('meta_description', 'Halaman atau undangan yang Anda cari tidak tersedia. Telusuri katalog template undangan khitanan kami.')

@section('content')


<section class="mx-auto flex max-w-3xl flex-col items-center px-4 py-20 text-center sm:px-6 lg:px-8">
    <svg class="h-16 w-16 text-ink/30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
    </svg>

    <p class="mt-6 text-4xl font-bold tracking-tight text-ink">404</p>
    <h1 class="mt-2 text-xl font-semibold text-ink">Halaman tidak ditemukan</h1>
    <p class="mt-3 max-w-md text-sm leading-relaxed text-ink/70">
        Tautan mungkin salah ketik, atau undangan yang Anda buka sudah kedaluwarsa / belum dipublikasikan.
    </p>

    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
        <a href="{{ route('public.catalog') }}"
           class="inline-flex h-12 items-center justify-center rounded-lg bg-brand px-6 text-base font-semibold text-paper transition hover:bg-brand-dark focus-visible:outline-2 focus-visible:outline-gold">
            Lihat Katalog Template
        </a>
        <a href="{{ route('public.landing') }}"
           class="inline-flex h-12 items-center justify-center rounded-lg border border-border bg-white px-6 text-base font-medium text-ink transition hover:bg-brand-soft focus-visible:outline-2 focus-visible:outline-gold">
            Kembali ke Beranda
        </a>
    </div>
</section>
@endsection

