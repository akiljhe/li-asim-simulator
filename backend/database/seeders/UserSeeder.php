<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo sintetis untuk 6 peran (khusus simulasi pembelajaran LI-ASIM).
 * Disediakan 2 akun penyetuju per level untuk demonstrasi Separation of Duties (BR-01, BR-02).
 */
class UserSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Password123!';
    public const DEMO_TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
    public const DEMO_BACKUP_CODES = ['DEMO-1001', 'DEMO-1002', 'DEMO-1003', 'DEMO-1004'];

    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'nama_peran');

        $accounts = [
            ['nama_pengguna' => 'admin', 'nama_lengkap' => 'Raka Pratama (Admin Simulasi)', 'email' => 'admin@liasim.sim', 'peran' => 'ADMIN'],
            ['nama_pengguna' => 'pemohon1', 'nama_lengkap' => 'Dina Lestari (Pemohon Simulasi)', 'email' => 'pemohon1@liasim.sim', 'peran' => 'PEMOHON'],
            ['nama_pengguna' => 'pemohon2', 'nama_lengkap' => 'Bagas Saputra (Pemohon Simulasi)', 'email' => 'pemohon2@liasim.sim', 'peran' => 'PEMOHON'],
            ['nama_pengguna' => 'pemeriksa1', 'nama_lengkap' => 'Nadia Kusuma (Pemeriksa Simulasi)', 'email' => 'pemeriksa1@liasim.sim', 'peran' => 'PEMERIKSA'],
            ['nama_pengguna' => 'pemeriksa2', 'nama_lengkap' => 'Fajar Hidayat (Pemeriksa Simulasi)', 'email' => 'pemeriksa2@liasim.sim', 'peran' => 'PEMERIKSA'],
            ['nama_pengguna' => 'penyetuju_l1_a', 'nama_lengkap' => 'Hendra Wijaya (Penyetuju L1-A)', 'email' => 'l1a@liasim.sim', 'peran' => 'PENYETUJU_L1'],
            ['nama_pengguna' => 'penyetuju_l1_b', 'nama_lengkap' => 'Sinta Maharani (Penyetuju L1-B)', 'email' => 'l1b@liasim.sim', 'peran' => 'PENYETUJU_L1'],
            ['nama_pengguna' => 'penyetuju_l2_a', 'nama_lengkap' => 'Bambang Sutrisno (Penyetuju L2-A)', 'email' => 'l2a@liasim.sim', 'peran' => 'PENYETUJU_L2'],
            ['nama_pengguna' => 'penyetuju_l2_b', 'nama_lengkap' => 'Ratna Dewi (Penyetuju L2-B)', 'email' => 'l2b@liasim.sim', 'peran' => 'PENYETUJU_L2'],
            ['nama_pengguna' => 'auditor1', 'nama_lengkap' => 'Arif Nugroho (Auditor Simulasi)', 'email' => 'auditor1@liasim.sim', 'peran' => 'AUDITOR'],
        ];

        $hashedBackups = array_map(fn (string $code) => Hash::make($code), self::DEMO_BACKUP_CODES);

        foreach ($accounts as $acc) {
            User::query()->updateOrCreate(
                ['nama_pengguna' => $acc['nama_pengguna']],
                [
                    'nama_lengkap' => $acc['nama_lengkap'],
                    'email' => $acc['email'],
                    'password_hash' => Hash::make(self::DEMO_PASSWORD),
                    'role_id' => $roles[$acc['peran']],
                    'totp_secret' => self::DEMO_TOTP_SECRET,
                    'totp_enabled' => true,
                    'mfa_backup_codes' => $hashedBackups,
                    'status_aktif' => true,
                    'percobaan_gagal' => 0,
                    'terkunci_hingga' => null,
                ]
            );
        }
    }
}
