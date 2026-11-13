<?php

namespace App\Models;

use App\Enums\RunPhase;
use App\Enums\RunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat satu kali menjalankan analisis AI, termasuk progres dan pemakaian API. */
class AnalysisRun extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'phase',
        'total_steps',
        'done_steps',
        'api_calls',
        'cache_hits',
        'failed_steps',
        'message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'phase' => RunPhase::class,
            'total_steps' => 'integer',
            'done_steps' => 'integer',
            'api_calls' => 'integer',
            'cache_hits' => 'integer',
            'failed_steps' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function progressPercent(): int
    {
        if ($this->total_steps === 0) {
            return 0;
        }

        return (int) min(100, floor($this->done_steps * 100 / $this->total_steps));
    }
}
