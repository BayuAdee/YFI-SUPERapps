<?php

// Daftar sistem yang bisa dimasuki lewat SSO. Menambah sistem = tambah baris di sini + kunci baru di .env
// (kunci yang sama dipasang di .env sistem tujuan sebagai SSO_SECRET). Kode = nilai kolom akses.sistem.
// ponytail: kode "safety" = Safety Patrol (nama lama), dibiarkan agar data akses & .env lama tidak perlu diubah.
return [
    'safety' => [
        'nama' => 'Safety Patrol',
        'ket' => 'Lapor temuan safety dan 5S, tugas perbaikan, rekap.',
        'url' => env('URL_SAFETY', 'http://localhost:5173'),
        'secret' => env('SSO_SECRET_SAFETY'),
    ],
    'security' => [
        'nama' => 'Safety Security',
        'ket' => 'Patroli titik keamanan dengan scan barcode.',
        'url' => env('URL_SECURITY', 'http://localhost:3000'),
        'secret' => env('SSO_SECRET_SECURITY'),
    ],
];
