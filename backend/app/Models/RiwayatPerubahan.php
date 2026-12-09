<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerubahan extends Model
{
    protected $table = 'riwayat_perubahan';

    public $timestamps = false;

    protected $fillable = [
        'tabel',
        'record_id',
        'kolom',
        'nilai_lama',
        'nilai_baru',
        'pelaku_id',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'record_id' => 'integer',
            'waktu' => 'datetime',
        ];
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
