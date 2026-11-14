<?php

return [

    /*
    | Akun demo untuk mencoba aplikasi. Hanya dibuat di luar lingkungan production
    | (lihat DemoUserSeeder) dan hanya ditampilkan di halaman login saat lokal.
    */

    'name' => 'Demo PT ABC',
    'email' => env('DEMO_EMAIL', 'demo@ptabc.test'),
    'password' => env('DEMO_PASSWORD', 'Demo#2026!'),

];
