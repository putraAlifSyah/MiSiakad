<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wisuda extends Model
{
    protected $table = 'wisuda';

    protected $fillable = ['periode', 'tanggal', 'kuota', 'biaya'];

    protected $casts = ['tanggal' => 'date'];

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranWisuda::class);
    }
}
