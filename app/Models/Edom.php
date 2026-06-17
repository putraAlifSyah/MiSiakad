<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Edom extends Model
{
    protected $table = 'edom';

    protected $fillable = ['mahasiswa_id', 'jadwal_id', 'jawaban', 'komentar'];

    protected $casts = ['jawaban' => 'array'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class);
    }
}
