<?php

namespace App\Models;

use App\Enums\StatusPermohonan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permohonan extends Model
{
    use HasFactory;

    protected $table = 'permohonan';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diubah_pada';

    protected $fillable = [
        'nomor',
        'pemohon_id',
        'instansi',
        'jenis_perkara',
        'nomor_perkara',
        'pengenal_sasaran',
        'alasan',
        'tgl_mulai',
        'tgl_selesai',
        'urgensi',
        'status',
        'dirujuk_dari_id',
        'dibuat_pada',
        'diubah_pada',
    ];

    protected function casts(): array
    {
        return [
            'tgl_mulai' => 'date:Y-m-d',
            'tgl_selesai' => 'date:Y-m-d',
            'status' => StatusPermohonan::class,
            'dibuat_pada' => 'datetime',
            'diubah_pada' => 'datetime',
        ];
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function dirujukDari(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dirujuk_dari_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'permohonan_id')->orderByDesc('diunggah_pada');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class, 'permohonan_id')->orderBy('id');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'permohonan_id')->orderBy('level');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'permohonan_id')->orderBy('waktu')->orderBy('id');
    }

    /**
     * Sesuai Class Diagram: Permohonan.getLinimasa(): List
     */
    public function getLinimasa()
    {
        return $this->riwayatStatus()->with('pelaku.role')->get();
    }
}
