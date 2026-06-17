<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiKomponen extends Model
{
    protected $table = 'nilai_komponen';

    protected $fillable = ['nilai_id', 'komponen', 'bobot', 'nilai_angka'];

    public function nilai(): BelongsTo
    {
        return $this->belongsTo(Nilai::class);
    }
}
