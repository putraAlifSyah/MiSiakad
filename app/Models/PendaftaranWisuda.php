<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendaftaranWisuda extends Model
{
    protected $table = 'pendaftaran_wisuda';

    protected $fillable = ['mahasiswa_id', 'wisuda_id', 'status', 'dokumen'];

    protected $casts = ['dokumen' => 'array'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function wisuda(): BelongsTo
    {
        return $this->belongsTo(Wisuda::class);
    }
}
