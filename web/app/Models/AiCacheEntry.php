<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** "Buku catatan" jawaban AI yang sudah lolos validasi, dicari berdasarkan hash input. */
class AiCacheEntry extends Model
{
    protected $table = 'ai_cache';

    protected $fillable = [
        'cache_key',
        'stage',
        'model',
        'prompt_version',
        'response',
        'prompt_tokens',
        'completion_tokens',
    ];
}
