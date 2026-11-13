<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use App\Enums\Frequency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Activity extends Model
{
    protected $fillable = [
        'activity_code',
        'employee_id',
        'activity_group_id',
        'name',
        'description',
        'frequency',
        'volume',
        'duration_minutes',
        'annual_minutes',
        'fte',
        'content_hash',
        'last_import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'frequency' => Frequency::class,
            'volume' => 'integer',
            'duration_minutes' => 'integer',
            'annual_minutes' => 'integer',
            'fte' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ActivityGroup::class, 'activity_group_id');
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(ActivityAnalysis::class);
    }

    /**
     * Penghematan FTE = FTE terbaru x persentase level terbaru. Dihitung program saat dibaca,
     * tidak disimpan, jadi selalu mengikuti volume terbaru. Null kalau belum berhasil dianalisis.
     */
    public function estimatedFteSaving(): ?float
    {
        $analysis = $this->analysis;

        if ($analysis?->status !== AnalysisStatus::Success || $analysis->automation_level === null) {
            return null;
        }

        return $analysis->automation_level->saving($this->fte);
    }

    /** Sidik jari teks aktivitas; tidak peduli huruf besar/kecil dan spasi berlebih. */
    public static function contentHashFor(string $name, string $description): string
    {
        return hash('sha256', self::tidy($name).'|'.self::tidy($description));
    }

    private static function tidy(string $text): string
    {
        // Sama dengan WorkloadSheetValidator: spasi biasa, NBSP, dan karakter lebar-nol dianggap spasi.
        return trim(mb_strtolower(preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', ' ', $text)));
    }
}
