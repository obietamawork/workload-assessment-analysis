<?php

return [

    /*
    | Lokasi file view Blade.
    */

    'paths' => [
        resource_path('views'),
    ],

    /*
    | Lokasi view hasil kompilasi. Server di Docker (docker/php/serve.sh) memindahkannya ke folder
    | Linux (/tmp) karena folder kode yang di-mount dari Windows lambat diakses.
    */

    'compiled' => env(
        'VIEW_COMPILED_PATH',
        realpath(storage_path('framework/views'))
    ),

    /*
    | Cek stempel waktu: apakah view perlu dikompilasi ulang karena filenya berubah.
    | Server di Docker mematikannya karena view hasil kompilasi dikosongkan setiap server start.
    | Di luar server itu (tes, artisan), cek tetap berjalan seperti biasa.
    */

    'check_cache_timestamps' => (bool) env('VIEW_CHECK_CACHE_TIMESTAMPS', true),

];
