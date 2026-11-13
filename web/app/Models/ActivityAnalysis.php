<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use App\Enums\AutomationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hasil penilaian AI terbaru untuk satu aktivitas. Angka penghematan tidak disimpan di sini. */
class ActivityAnalysis extends Model
{
    protected $fillable = [
        'activity_id',
        'status',
        'automation_level',
        'reason',
        'recommendation',
        'error',
        'model',
        'prompt_version',
        'source',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AnalysisStatus::class,
            'automation_level' => AutomationLevel::class,
            'analyzed_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}
