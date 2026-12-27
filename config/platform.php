<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Slug Terlarang
    |--------------------------------------------------------------------------
    |
    | Slug slug ini tidak boleh dipakai sebagai slug undangan karena bentrok
    | dengan rute internal aplikasi (admin panel, auth, aset, dll).
    |
    */
    'reserved_slugs' => [
        'admin',
        'app',
        'api',
        'login',
        'logout',
        'register',
        'password',
        'dashboard',
        'profile',
        'storage',
        'build',
        'assets',
        'vendor',
        'generate',
        'up',
        'katalog',
        'template',
        'preview',
        'undangan-tidak-tersedia',
    ],

    /*
    |--------------------------------------------------------------------------
    | Prefix Kode Pesanan
    |--------------------------------------------------------------------------
    |
    | Setiap pesanan diberi kode unik dengan prefix ini, mis. KR-7GK2XA.
    |
    */
    'order_code_prefix' => 'KR',

    /*
    |--------------------------------------------------------------------------
    | Pemasang Tema dari ZIP (docs/04 §3, docs/06 §7)
    |--------------------------------------------------------------------------
    |
    | Batas aman arsip tema + folder tema bawaan yang tidak boleh ditimpa
    | ataupun dihapus lewat fitur pasang/update/hapus tema ZIP.
    |
    */
    'theme_zip' => [
        'max_kb' => 20480,              // ukuran ZIP maksimal (KB) — 20 MB
        'max_uncompressed_mb' => 40,    // total hasil ekstrak maksimal (MB)
        'max_files' => 500,             // jumlah entri arsip maksimal
        'protected_folders' => ['khitan-classic'],
    ],

];
