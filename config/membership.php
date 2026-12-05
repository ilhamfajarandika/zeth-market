<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Membership Tiers
    |--------------------------------------------------------------------------
    |
    | Level ditentukan dari total belanja sukses (lifetime spend). Urutkan dari
    | ambang terendah ke tertinggi. `min_spend` dalam Rupiah penuh.
    |
    */

    'tiers' => [
        [
            'key' => 'basic',
            'label' => 'Basic',
            'min_spend' => 0,
            'accent' => 'neutral',
            'benefits' => [
                'Akses seluruh katalog',
                'Riwayat transaksi tersimpan',
                'Dukungan admin via WhatsApp',
            ],
        ],
        [
            'key' => 'pro',
            'label' => 'Pro',
            'min_spend' => 500_000,
            'accent' => 'brand',
            'benefits' => [
                'Semua keuntungan Basic',
                'Badge Pro di halaman membership',
            ],
        ],
        [
            'key' => 'elite',
            'label' => 'Elite',
            'min_spend' => 2_000_000,
            'accent' => 'warning',
            'benefits' => [
                'Semua keuntungan Pro',
                'Badge Elite di halaman membership',
                'Level tertinggi',
            ],
        ],
    ],

];
