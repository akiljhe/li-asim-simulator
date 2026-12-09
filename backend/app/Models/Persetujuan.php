<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Persetujuan extends Model
{
    protected $table = 'persetujuan';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'level',
        'penyetuju_id',
        'keputusan',
        'alasan',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyetuju_id');
    }
}
