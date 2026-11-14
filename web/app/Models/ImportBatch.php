<?php

namespace App\Models;

use App\Enums\ImportMode;
use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'source',
        'mode',
        'original_name',
        'status',
        'total_rows',
        'created_count',
        'updated_count',
        'unchanged_count',
        'errors',
        'warnings',
    ];

    protected function casts(): array
    {
        return [
            'source' => ImportSource::class,
            'mode' => ImportMode::class,
            'status' => ImportStatus::class,
            'total_rows' => 'integer',
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'unchanged_count' => 'integer',
            'errors' => 'array',
            'warnings' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
