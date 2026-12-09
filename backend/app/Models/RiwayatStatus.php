<?php

namespace App\Models;

use App\Enums\StatusPermohonan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'status_lama',
        'status_baru',
        'pelaku_id',
        'alasan',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'status_lama' => StatusPermohonan::class,
            'status_baru' => StatusPermohonan::class,
            'waktu' => 'datetime',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
