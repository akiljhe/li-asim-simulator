<?php

namespace App\Models;

use App\Support\RbacMatrix;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $table = 'users';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $fillable = [
        'nama_pengguna',
        'nama_lengkap',
        'email',
        'password_hash',
        'role_id',
        'totp_secret',
        'totp_enabled',
        'mfa_backup_codes',
        'status_aktif',
        'percobaan_gagal',
        'terkunci_hingga',
        'dibuat_pada',
    ];

    protected $hidden = [
        'password_hash',
        'totp_secret',
        'mfa_backup_codes',
    ];

    protected function casts(): array
    {
        return [
            'totp_secret' => 'encrypted',
            'mfa_backup_codes' => 'encrypted:array',
            'totp_enabled' => 'boolean',
            'status_aktif' => 'boolean',
            'percobaan_gagal' => 'integer',
            'terkunci_hingga' => 'datetime',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'pemohon_id');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'penyetuju_id');
    }

    public function riwayatPerubahan(): HasMany
    {
        return $this->hasMany(RiwayatPerubahan::class, 'pelaku_id');
    }

    public function getNamaPeranAttribute(): ?string
    {
        return $this->role?->nama_peran;
    }

    /**
     * Sesuai Class Diagram: User.punyaHak(aksi): boolean
     */
    public function punyaHak(string $aksi): bool
    {
        $peran = $this->role?->nama_peran;
        if (! $peran) {
            return false;
        }

        return RbacMatrix::roleHasPermission($peran, $aksi);
    }

    public function sedangTerkunci(): bool
    {
        return $this->terkunci_hingga !== null && $this->terkunci_hingga->isFuture();
    }
}
