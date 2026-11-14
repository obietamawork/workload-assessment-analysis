<?php

namespace App\Enums;

/**
 * Cara data dari file digabung dengan data yang sudah ada.
 *
 * Merge: activity_id baru ditambahkan dan yang sama diperbarui; data lain tetap. Bentrok identitas
 * dengan impor sebelumnya (activity_id milik karyawan lain, employee_id dengan nama/departemen lain)
 * ditolak supaya tidak ada data yang tertimpa diam-diam.
 * Replace: aktivitas, karyawan, departemen, dan hasil analisis lama dihapus lalu diganti isi file.
 */
enum ImportMode: string
{
    case Merge = 'merge';
    case Replace = 'replace';

    public function label(): string
    {
        return match ($this) {
            self::Merge => 'Gabungkan',
            self::Replace => 'Ganti semua data',
        };
    }
}
