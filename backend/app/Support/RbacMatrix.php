<?php

namespace App\Support;

/**
 * Satu sumber kebenaran matriks Peran x Fitur (RBAC)
 * Disusun PERSIS mengikuti Gambar 1 (Use Case Diagram LI-ASIM) pada Dokumen Desain.
 */
final class RbacMatrix
{
    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_PEMOHON = 'PEMOHON';
    public const ROLE_PEMERIKSA = 'PEMERIKSA';
    public const ROLE_PENYETUJU_L1 = 'PENYETUJU_L1';
    public const ROLE_PENYETUJU_L2 = 'PENYETUJU_L2';
    public const ROLE_AUDITOR = 'AUDITOR';

    public const ALL_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_PEMOHON,
        self::ROLE_PEMERIKSA,
        self::ROLE_PENYETUJU_L1,
        self::ROLE_PENYETUJU_L2,
        self::ROLE_AUDITOR,
    ];

    /**
     * Pemetaan peran ke izin aksi (berdasarkan UC-01 s.d. UC-12 pada Gambar 1).
     *
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        return [
            self::ROLE_ADMIN => [
                'uc01.login_mfa',
                'uc02.kelola_pengguna',
                'uc12.dashboard_laporan',
                'dashboard.lihat',
            ],
            self::ROLE_PEMOHON => [
                'uc01.login_mfa',
                'uc03.buat_ubah_permohonan',
                'uc04.unggah_dokumen',
                'uc05.ajukan_permohonan',
                'uc09.lacak_status',
                'dokumen.unduh',
                'dashboard.lihat',
            ],
            self::ROLE_PEMERIKSA => [
                'uc01.login_mfa',
                'uc06.periksa_dokumen',
                'uc09.lacak_status',
                'uc11.riwayat_perubahan',
                'dokumen.unduh',
                'dashboard.lihat',
            ],
            self::ROLE_PENYETUJU_L1 => [
                'uc01.login_mfa',
                'uc07.persetujuan_l1',
                'uc09.lacak_status',
                'uc11.riwayat_perubahan',
                'dokumen.unduh',
                'dashboard.lihat',
            ],
            self::ROLE_PENYETUJU_L2 => [
                'uc01.login_mfa',
                'uc08.persetujuan_l2',
                'uc09.lacak_status',
                'uc11.riwayat_perubahan',
                'uc12.dashboard_laporan',
                'dokumen.unduh',
                'dashboard.lihat',
            ],
            self::ROLE_AUDITOR => [
                'uc01.login_mfa',
                'uc09.lacak_status',
                'uc10.audit_trail',
                'uc11.riwayat_perubahan',
                'uc12.dashboard_laporan',
                'dokumen.unduh',
                'dashboard.lihat',
            ],
        ];
    }

    public static function permissionsForRole(string $namaPeran): array
    {
        return self::matrix()[$namaPeran] ?? [];
    }

    public static function roleHasPermission(string $namaPeran, string $permission): bool
    {
        return in_array($permission, self::permissionsForRole($namaPeran), true);
    }
}
