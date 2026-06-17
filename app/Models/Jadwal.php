<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = [
        'mata_kuliah_id', 'dosen_id', 'ruang_id', 'kelas', 'hari',
        'jam_mulai', 'jam_selesai', 'semester', 'tahun', 'kuota',
    ];

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class);
    }

    public function pertemuan(): HasMany
    {
        return $this->hasMany(Pertemuan::class);
    }

    public function krsDetail(): HasMany
    {
        return $this->hasMany(KrsDetail::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
