<?php

/*
|--------------------------------------------------------------------------
| Default Tema — KhitanClassic
|--------------------------------------------------------------------------
|
| Nilai default struktur `window.INVITATION` tema khitan-classic, disalin
| dari `template-source/khitan-classic/data/config.js`. Renderer
| (App\Services\InvitationRenderer) memakai nilai ini sebagai dasar:
| JSON rusak/kosong dari database tidak pernah membuat tamu melihat error.
|
| Path galeri/musik relatif ke folder aset tema
| (di-serve dari /templates/khitan-classic/…).
|
*/

return [

    'child' => [
        'name' => 'Addar Quthni Poldi',
        'nickname' => 'Addar',
    ],

    'parents' => [
        'father' => 'Alm. Nurhadi',
        'mother' => 'Nina Gustiana',
    ],

    'event' => [
        'type' => 'khitanan',
        'dateISO' => '2027-01-02T08:00:00+07:00',
        'dayLabel' => 'Sabtu, 02 Januari 2027',
        'timeLabel' => '08.00 – Selesai',
        'address' => 'di kediaman Ibu Nursinah',
        'addressDetail' => '',
        'mapsUrl' => 'https://maps.app.goo.gl/K1fCsVuHx1nuasoU6',
        'agenda' => [
            ['time' => '07.00', 'title' => 'Prosesi Khitan'],
            ['time' => '08.00 - Selesai', 'title' => 'Maulid & Tasyakuran'],
        ],
        'dressCode' => '',
    ],

    'quote' => "اَللَّهُمَّ هَذِهِ سُنَّتُكَ وَسُنَّةُ نَبِيِّكَ، صَلَوَاتُكَ عَلَيْهِ وَآلِهِ، وَاتِّبَاعٌ مِنَّا لِنَبِيِّكَ، بِمَشِيْئَتِكَ وَإِرَادَتِكَ وَقَضَائِكَ لِأَمْرٍ أَرَدْتَهُ وَقَضَاءٍ حَتَمْتَهُ، وَأَمْرٍ أَنْفَذْتَهُ، وَأَذَقْتَهُ حَرَّ اْلحَدِيْدِ فِيْ خِتَانِهِ وَحِجَامَتِهِ بِأْمْرٍ أَنْتَ أَعْرَفُ بِهِ مِنِّيْ\n\nArtinya, “Ya Allah, ini adalah sunnah-Mu dan sunnah nabi-Mu. Semoga rahmat tercurah padanya dan keluarganya. Dan kami mengikuti nabi-Mu dengan kehendak-Mu dan qadha-Mu. Karena suatu hal yang Engkau inginkan. Karena suatu hal ketentuan yang Engkau tetapkan. Karena suatu perkara yang Engkau laksanakan, dan Engkau merasakan padanya panasnya besi dalam khitan dan bekamnya karena suatu perkara yang Engkau lebih tahu dari aku.”",

    'features' => [
        'countdown' => true,
        'music' => true,
        'amplop' => true,
        'rsvp' => true,
        'gallery' => true,
        'coverLock' => true,
        'autoScroll' => false,
    ],

    'amplop' => [
        'bank' => 'Bank Central Asia (BCA)',
        'account' => '8420708964',
        'holder' => 'Nina Gustiana',
    ],

    'gallery' => [
        'folder' => 'assets/img/gallery/',
        'photos' => ['1.jpg', '2.jpg', '3.jpg', '4.jpg', '5.jpg', '6.jpg'],
        'lazy' => true,
    ],

    'backgrounds' => [
        'photos' => ['3.jpg', '1.jpg'],
    ],

    'music' => [
        'src' => 'assets/audio/wadimor.mp3',
        'autoplayBlockedNote' => 'Ikon start saat dibuka',
    ],

    'rsvp' => [
        'waNumber' => '6282213943355',
        'message' => 'Assalamualaikum, saya hadir insya Allah…',
    ],

    'sender' => [
        'host' => 'Keluarga Alm. Nurhadi & Nina Gustiana',
        'whatsappShare' => true,
    ],

];
