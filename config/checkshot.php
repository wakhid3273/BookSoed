<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Checkshot / JekSoed Delivery Simulation Configuration
    |--------------------------------------------------------------------------
    |
    | Kode metode internal pada database menggunakan 'checkshot', sedangkan nama
    | layanan yang ditampilkan ke pengguna adalah 'JekSoed'.
    | Saat integrasi API eksternal tersedia, set 'simulation' ke false dan
    | daftarkan implementasi CheckshotClient produksi pada AppServiceProvider.
    |
    */
    'service_name' => 'JekSoed',

    'simulation' => env('CHECKSHOT_SIMULATION', true),

    'base_fee' => (int) env('CHECKSHOT_BASE_FEE', 3000),

    'inter_faculty_fee' => (int) env('CHECKSHOT_INTER_FACULTY_FEE', 5000),

    'faculties' => [
        'FEB' => 'Fakultas Ekonomi dan Bisnis (FEB)',
        'FH' => 'Fakultas Hukum (FH)',
        'FISIP' => 'Fakultas Ilmu Sosial dan Ilmu Politik (FISIP)',
        'FIB' => 'Fakultas Ilmu Budaya (FIB)',
        'FAPERTA' => 'Fakultas Pertanian (Faperta)',
        'FAPET' => 'Fakultas Peternakan (Fapet)',
        'FABIO' => 'Fakultas Biologi (Fabio)',
        'FMIPA' => 'Fakultas Matematika dan IPA (FMIPA)',
        'FT' => 'Fakultas Teknik (FT — Blater)',
        'FK' => 'Fakultas Kedokteran (FK)',
        'FIKES' => 'Fakultas Ilmu-Ilmu Kesehatan (FIKes)',
        'FPIK' => 'Fakultas Perikanan dan Ilmu Kelautan (FPIK)',
        'REKTORAT' => 'Gedung Rektorat / Perpustakaan Pusat Unsoed',
        'ASRAMA' => 'Asrama Mahasiswa Unsoed',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Zona Fakultas & Matriks Tarif Antar-Zona
    |--------------------------------------------------------------------------
    |
    | CATATAN: Nilai zona dan tarif di bawah adalah ESTIMASI AWAL dan dapat
    | disesuaikan sewaktu-waktu tanpa mengubah logika kode.
    | - PUSAT       : Kampus Pusat Karangwangkal, Purwokerto (termasuk Rektorat & Asrama)
    | - KEDOKTERAN  : Kampus Kedokteran, Purwokerto (FK)
    | - PURBALINGGA : Kampus Blater, Purbalingga (FT)
    |
    */
    'faculty_zones' => [
        'FEB' => 'PUSAT',
        'FH' => 'PUSAT',
        'FISIP' => 'PUSAT',
        'FIB' => 'PUSAT',
        'FAPERTA' => 'PUSAT',
        'FAPET' => 'PUSAT',
        'FABIO' => 'PUSAT',
        'FMIPA' => 'PUSAT',
        'FIKES' => 'PUSAT',
        'FPIK' => 'PUSAT',
        'REKTORAT' => 'PUSAT',
        'ASRAMA' => 'PUSAT',
        'FK' => 'KEDOKTERAN',
        'FT' => 'PURBALINGGA',
    ],

    // Matriks tarif simetris (ESTIMASI AWAL, dalam Rupiah)
    'zone_rates' => [
        'PUSAT' => [
            'PUSAT' => 3000,
            'KEDOKTERAN' => 8000,
            'PURBALINGGA' => 30000,
        ],
        'KEDOKTERAN' => [
            'PUSAT' => 8000,
            'KEDOKTERAN' => 3000,
            'PURBALINGGA' => 35000,
        ],
        'PURBALINGGA' => [
            'PUSAT' => 30000,
            'KEDOKTERAN' => 35000,
            'PURBALINGGA' => 3000,
        ],
    ],

    'mock_drivers' => [
        [
            'name' => 'Andi Pratama',
            'phone' => '0812-3400-0101',
        ],
        [
            'name' => 'Bagus Santoso',
            'phone' => '0812-3400-0202',
        ],
        [
            'name' => 'Citra Lestari',
            'phone' => '0812-3400-0303',
        ],
        [
            'name' => 'Dimas Wijaya',
            'phone' => '0812-3400-0404',
        ],
    ],
];
