
<?php

return [
    'program_year'  => 2027,
    'default_tenor' => 7,
    'rounding'      => 5000,

    // Perkiraan tanggal Idul Adha 2027, dipakai selama admin belum mengisi tanggal resmi
    'idul_adha_estimate' => '2027-05-17',

    // Harga masih DRAFT, menunggu persetujuan Direktur (Brief V1.1).
    // Bobot adalah target spesifikasi, bukan jaminan.
    'price_status' => 'draft',

    // Dipakai panel admin & laporan. API tetap memakai kode standar/medium/premium.
    'grade_labels' => [
        'A' => 'Grade A',
        'B' => 'Grade B',
        'C' => 'Grade C',
    ],

    // Minimal setoran biasa (#16). Setoran penutup sisa boleh lebih kecil.
    'min_deposit' => 100000,

    // Saklar manual pendaftaran (#19, versi cepat sebelum ada pengaturan di panel)
    'registration_enabled' => (bool) env('QURMA_REGISTRATION_ENABLED', true),

    'packages' => [
        'standar' => [
            'name' => 'Domba Standar',
            'grade' => 'A',
            'price' => 1600000,
            'weight_min' => 20,
            'weight_max' => 25,
        ],

        'medium' => [
            'name' => 'Domba Medium',
            'grade' => 'B',
            'price' => 2200000,
            'weight_min' => 26,
            'weight_max' => 29,
        ],

        'premium' => [
            'name' => 'Domba Premium',
            'grade' => 'C',
            'price' => 2990000,
            'weight_min' => 30,
            'weight_max' => 35,
        ],
    ],
];
