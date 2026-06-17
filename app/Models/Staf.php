<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Staf extends Model
{
    protected $table = 'staf';

    protected $fillable = ['user_id', 'nip', 'nama', 'unit', 'jabatan'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
