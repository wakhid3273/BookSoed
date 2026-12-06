<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Domain Email Kampus yang Diizinkan
    |--------------------------------------------------------------------------
    |
    | Hanya email dengan domain di bawah ini yang dapat mendaftar di BookSoed.
    |
    */
    'allowed_email_domains' => [
        'unsoed.ac.id',
        'mhs.unsoed.ac.id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Simulasi Pembayaran E-Wallet
    |--------------------------------------------------------------------------
    */
    'payment_simulation' => env('BOOKSOED_PAYMENT_SIMULATION', false),
];
