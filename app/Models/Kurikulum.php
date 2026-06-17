<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Kurikulum extends Model
{
    protected $table = 'kurikulum';

    protected $fillable = ['nama', 'prodi_id', 'tahun_berlaku', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function mataKuliah(): BelongsToMany
    {
        return $this->belongsToMany(MataKuliah::class, 'kurikulum_mk')
            ->withPivot('semester')
            ->withTimestamps();
    }
}
