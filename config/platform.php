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

];
