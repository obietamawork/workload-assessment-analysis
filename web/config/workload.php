<?php

return [

    /*
    | Asumsi rumus FTE (Full Time Equivalent).
    | 1 FTE = hari kerja per tahun x menit per hari = 250 x 480 = 120.000 menit.
    */

    'minutes_per_day' => 480,
    'work_days_per_year' => 250,
    'work_weeks_per_year' => 50,
    'months_per_year' => 12,

    /*
    | Asumsi penghematan per level otomasi: bagian FTE yang bisa dihemat.
    | Diselaraskan dengan rubrik high/medium/low di resources/prompts/analysis.md.
    */

    'saving_rates' => [
        'high' => 0.70,
        'medium' => 0.40,
        'low' => 0.10,
    ],

    /*
    | Export. Lampiran aktivitas di PDF dibatasi supaya pembuat PDF tidak kehabisan memori
    | pada dataset besar (2000 baris). Daftar lengkap selalu ada di export Excel dan results.json.
    */

    'export' => [
        'pdf_max_activities' => 300,
    ],

    /*
    | Jumlah baris per halaman di daftar aktivitas, grup, karyawan, dan log keamanan.
    */

    'lists' => [
        'per_page' => 25,
    ],

    /*
    | Batas unggahan berkas Excel. Aturan validasi, pesan galat, dan teks halaman membaca angka ini.
    | Kalau max_file_kb dinaikkan, naikkan juga upload_max_filesize di docker/php/php.ini (sekarang 2M),
    | karena PHP menolak file yang lebih besar sebelum Laravel sempat memeriksanya.
    */

    'import' => [
        'max_file_kb' => 2048,
        'max_rows' => 2000,
    ],

];
