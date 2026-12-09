<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dokumen extends Model
{
    protected $table = 'dokumen';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'nama_berkas',
        'tipe',
        'ukuran',
        'path',
        'diunggah_oleh',
        'diunggah_pada',
    ];

    protected function casts(): array
    {
        return [
            'ukuran' => 'integer',
            'diunggah_pada' => 'datetime',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
