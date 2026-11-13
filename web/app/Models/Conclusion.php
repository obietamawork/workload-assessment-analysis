<?php

namespace App\Models;

use App\Enums\ConclusionScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Kesimpulan AI untuk perusahaan, satu departemen, atau satu karyawan.
 * Ringkasan dan prioritas dari AI; angkanya selalu dihitung program saat ditampilkan.
 */
class Conclusion extends Model
{
    protected $fillable = [
        'scope_key',
        'scope_type',
        'scope_id',
        'summary',
        'priorities',
        'facts_hash',
        'source',
        'model',
        'prompt_version',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'scope_type' => ConclusionScope::class,
            'scope_id' => 'integer',
            'priorities' => 'array',
            'generated_at' => 'datetime',
        ];
    }
}
