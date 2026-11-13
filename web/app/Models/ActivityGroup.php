<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kelompok aktivitas serupa lintas karyawan dan departemen, hasil grouping AI. */
class ActivityGroup extends Model
{
    protected $fillable = ['code', 'name', 'description'];

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }
}
