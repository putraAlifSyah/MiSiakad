<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nilai extends Model
{
    protected $table = 'nilai';

    protected $fillable = [
        'mahasiswa_id', 'jadwal_id', 'semester', 'tahun',
        'nilai_akhir', 'nilai_huruf', 'bobot', 'locked',
    ];

    protected $casts = ['locked' => 'boolean'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class);
    }

    public function komponen(): HasMany
    {
        return $this->hasMany(NilaiKomponen::class);
    }
}
