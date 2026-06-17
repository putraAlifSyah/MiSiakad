<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kelulusan extends Model
{
    protected $table = 'kelulusan';

    protected $fillable = [
        'mahasiswa_id', 'tanggal_lulus', 'ipk_akhir',
        'total_sks', 'predikat', 'no_ijazah',
    ];

    protected $casts = ['tanggal_lulus' => 'date'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
