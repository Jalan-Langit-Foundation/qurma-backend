<?php

return [
    'program_year'  => 2027,
    'default_tenor' => 7,
    'rounding'      => 5000,

    // Perkiraan tanggal Idul Adha 2027, dipakai selama admin belum mengisi tanggal resmi
    'idul_adha_estimate' => '2027-05-17',

    // Bulan pembukaan tabungan (YYYY-MM). API tidak pernah mengembalikan bulan lebih awal dari bulan ini.
    'opening_month' => env('QURMA_OPENING_MONTH', '2026-10'),

    // Harga sudah fix sampai Iduladha 2027. Bobot adalah target spesifikasi, bukan jaminan.
    'price_status' => 'final',

    // Versi S&K yang berlaku. Kosong = versi apa pun yang dikirim frontend diterima.
    'terms_version' => env('QURMA_TERMS_VERSION'),

    // Alamat frontend (dipakai di tautan email reset kata sandi)
    'frontend_url' => env('FRONTEND_URL', 'https://qurma.jalanlangitfoundation.id'),

    // Email admin yang dikabari saat ada tabungan baru (pisahkan dengan koma). Kosong = tidak kirim email.
    'admin_notify_emails' => array_values(array_filter(array_map('trim', explode(
        ',',
        (string) env('QURMA_ADMIN_NOTIFY_EMAILS', '')
    )))),

    // Dipakai panel admin & laporan. API tetap memakai kode standar/medium/premium.
    'grade_labels' => [
        'A' => 'Grade A',
        'B' => 'Grade B',
        'C' => 'Grade C',
    ],

    // Minimal setoran biasa. Setoran penutup sisa boleh lebih kecil.
    'min_deposit' => 100000,

    // Saklar manual pendaftaran (selain saklar di Pengaturan Program)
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