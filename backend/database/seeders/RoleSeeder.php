<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'nama_peran' => 'ADMIN',
                'deskripsi' => 'Administrator Sistem: mengelola pengguna dan peran (UC-02) serta melihat dashboard dan laporan (UC-12). Tidak berwenang menyetujui permohonan.',
            ],
            [
                'nama_peran' => 'PEMOHON',
                'deskripsi' => 'Pemohon Simulasi: membuat/mengubah permohonan (UC-03), mengunggah dokumen pendukung (UC-04), mengajukan permohonan (UC-05), dan melacak status (UC-09).',
            ],
            [
                'nama_peran' => 'PEMERIKSA',
                'deskripsi' => 'Pemeriksa Dokumen: memeriksa kelengkapan dokumen berbasis checklist (UC-06), melacak status (UC-09), dan melihat riwayat perubahan data (UC-11).',
            ],
            [
                'nama_peran' => 'PENYETUJU_L1',
                'deskripsi' => 'Penyetuju Level 1: meninjau dan menyetujui/menolak permohonan tahap pertama (UC-07), melacak status (UC-09), dan melihat riwayat perubahan (UC-11).',
            ],
            [
                'nama_peran' => 'PENYETUJU_L2',
                'deskripsi' => 'Penyetuju Level 2: meninjau dan memberikan keputusan akhir Level 2 (UC-08), melacak status (UC-09), melihat riwayat perubahan (UC-11), serta dashboard dan laporan (UC-12).',
            ],
            [
                'nama_peran' => 'AUDITOR',
                'deskripsi' => 'Auditor (Hanya Baca): menelusuri audit trail dan verifikasi integritas hash (UC-10), melihat riwayat perubahan (UC-11), serta dashboard dan laporan (UC-12).',
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['nama_peran' => $role['nama_peran']],
                ['deskripsi' => $role['deskripsi']]
            );
        }
    }
}
