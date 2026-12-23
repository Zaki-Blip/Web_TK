<?php

return [
    /*
     * Menampilkan banner "Versi demo, bukan website resmi" di halaman publik.
     * Diaktifkan saat situs masih berisi data contoh (lihat PROJECT_SPEC.md bagian 8).
     */
    'demo_mode' => env('DEMO_MODE', false),

    /*
     * Nilai sementara sebelum tabel site_settings diisi lewat dashboard admin.
     * Akan diganti SiteSetting::current() pada Fase 3/4.
     */
    'fallback' => [
        'school_name' => 'Nama TK',
        'subtitle' => 'Profil Sekolah',
        'address' => '[ALAMAT BELUM DIKONFIRMASI]',
        'phone' => '[BELUM DIKONFIRMASI]',
        'email' => '[BELUM DIKONFIRMASI]',
        'opening_hours' => '[BELUM DIKONFIRMASI]',
        'whatsapp_number' => null,
        'maps_url' => null,
    ],
];
