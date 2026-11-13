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
    | Batas unggahan berkas Excel.
    */

    'import' => [
        'max_file_kb' => 2048,
        'max_rows' => 2000,
    ],

];
