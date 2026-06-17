<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Beasiswa extends Model
{
    protected $table = 'beasiswa';

    protected $fillable = ['mahasiswa_id', 'nama', 'jumlah', 'semester', 'tahun'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
