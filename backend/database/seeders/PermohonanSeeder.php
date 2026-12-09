<?php

namespace Database\Seeders;

use App\Enums\StatusPermohonan;
use App\Models\ChecklistItem;
use App\Models\Dokumen;
use App\Models\Permohonan;
use App\Models\Persetujuan;
use App\Models\RiwayatPerubahan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Services\AuditService;
use App\Support\ChecklistMaster;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Mengisi 20 permohonan sintetis dalam seluruh 9 status beserta dokumen simulasi,
 * checklist, persetujuan, riwayat status, riwayat perubahan, dan audit_log berantai valid.
 */
class PermohonanSeeder extends Seeder
{
    public function run(): void
    {
        if (Permohonan::query()->count() > 0) {
            return;
        }

        $auditService = app(AuditService::class);
        $users = User::query()->with('role')->get()->keyBy('nama_pengguna');

        $pemohon1 = $users['pemohon1'];
        $pemohon2 = $users['pemohon2'];
        $pemeriksa1 = $users['pemeriksa1'];
        $pemeriksa2 = $users['pemeriksa2'];
        $l1a = $users['penyetuju_l1_a'];
        $l1b = $users['penyetuju_l1_b'];
        $l2a = $users['penyetuju_l2_a'];
        $l2b = $users['penyetuju_l2_b'];

        // Siapkan 1 berkas PDF sintetis minimal di storage non-publik
        $samplePdfContent = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] >>endobj\nxref\n0 4\n0000000000 65535 f \ntrailer<< /Root 1 0 R /Size 4 >>\nstartxref\n190\n%%EOF\n";

        $skenario = [
            // 2 DRAFT
            ['status' => StatusPermohonan::DRAFT, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Tindak Pidana Siber (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 1],
            ['status' => StatusPermohonan::DRAFT, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Narkotika B', 'jenis' => 'Peredaran Gelap (Simulasi)', 'urgensi' => 'RENDAH', 'hari_lalu' => 2],
            // 2 DIAJUKAN
            ['status' => StatusPermohonan::DIAJUKAN, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Penipuan Daring (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 2],
            ['status' => StatusPermohonan::DIAJUKAN, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Tipikor C', 'jenis' => 'Korupsi Pengadaan (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 3],
            // 2 PEMERIKSAAN_DOKUMEN
            ['status' => StatusPermohonan::PEMERIKSAAN_DOKUMEN, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Akses Ilegal Sistem (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 3],
            ['status' => StatusPermohonan::PEMERIKSAAN_DOKUMEN, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Terorisme D', 'jenis' => 'Ancaman Keamanan (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 4],
            // 2 DIKEMBALIKAN
            ['status' => StatusPermohonan::DIKEMBALIKAN, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Narkotika B', 'jenis' => 'Distribusi Terlarang (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 5],
            ['status' => StatusPermohonan::DIKEMBALIKAN, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Tipikor C', 'jenis' => 'Gratifikasi (Simulasi)', 'urgensi' => 'RENDAH', 'hari_lalu' => 6],
            // 3 MENUNGGU_L1
            ['status' => StatusPermohonan::MENUNGGU_L1, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Ransomware Infrastruktur (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 2],
            ['status' => StatusPermohonan::MENUNGGU_L1, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Narkotika B', 'jenis' => 'Jaringan Lintas Wilayah (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 3],
            ['status' => StatusPermohonan::MENUNGGU_L1, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Tipikor C', 'jenis' => 'Suap Perizinan (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 4],
            // 2 MENUNGGU_L2
            ['status' => StatusPermohonan::MENUNGGU_L2, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Terorisme D', 'jenis' => 'Pendanaan Ilegal (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 3],
            ['status' => StatusPermohonan::MENUNGGU_L2, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Pencurian Data Sintetis (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 5],
            // 4 DISETUJUI
            ['status' => StatusPermohonan::DISETUJUI, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Tindak Pidana Siber (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 12],
            ['status' => StatusPermohonan::DISETUJUI, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Narkotika B', 'jenis' => 'Peredaran Gelap (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 15],
            ['status' => StatusPermohonan::DISETUJUI, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Tipikor C', 'jenis' => 'Korupsi Pengadaan (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 18],
            ['status' => StatusPermohonan::DISETUJUI, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Terorisme D', 'jenis' => 'Ancaman Keamanan (Simulasi)', 'urgensi' => 'TINGGI', 'hari_lalu' => 22],
            // 2 DITOLAK
            ['status' => StatusPermohonan::DITOLAK, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Tipikor C', 'jenis' => 'Dugaan Pelanggaran Administratif (Simulasi)', 'urgensi' => 'RENDAH', 'hari_lalu' => 14],
            ['status' => StatusPermohonan::DITOLAK, 'pemohon' => $pemohon2, 'instansi' => 'Unit Simulasi Siber A', 'jenis' => 'Sengketa Perdata Daring (Simulasi)', 'urgensi' => 'RENDAH', 'hari_lalu' => 20],
            // 1 KEDALUWARSA
            ['status' => StatusPermohonan::KEDALUWARSA, 'pemohon' => $pemohon1, 'instansi' => 'Unit Simulasi Narkotika B', 'jenis' => 'Investigasi Awal (Simulasi)', 'urgensi' => 'SEDANG', 'hari_lalu' => 16],
        ];

        $firstApprovedId = null;

        foreach ($skenario as $idx => $s) {
            $num = $idx + 1;
            $baseTime = Carbon::now('UTC')->subDays($s['hari_lalu'])->startOfSecond();
            $pemohon = $s['pemohon'];
            $pemeriksa = $idx % 2 === 0 ? $pemeriksa1 : $pemeriksa2;
            $penyetujuL1 = $idx % 2 === 0 ? $l1a : $l1b;
            $penyetujuL2 = $idx % 2 === 0 ? $l2a : $l2b;

            $p = Permohonan::create([
                'pemohon_id' => $pemohon->id,
                'instansi' => $s['instansi'],
                'jenis_perkara' => $s['jenis'],
                'nomor_perkara' => sprintf('SIM-PKR-2026/%04d', 100 + $num),
                'pengenal_sasaran' => sprintf('SIM-TARGET-%04d', 500 + $num),
                'alasan' => "Permohonan simulasi pembelajaran nomor urut {$num} untuk pengujian prosedur administrasi dan audit LI-ASIM (seluruh data fiktif).",
                'tgl_mulai' => $baseTime->copy()->addDays(1)->format('Y-m-d'),
                'tgl_selesai' => $baseTime->copy()->addDays(15)->format('Y-m-d'),
                'urgensi' => $s['urgensi'],
                'status' => $s['status']->value,
                'dirujuk_dari_id' => ($idx === 15 && $firstApprovedId) ? $firstApprovedId : null,
                'dibuat_pada' => $baseTime,
                'diubah_pada' => $baseTime->copy()->addHours(6),
            ]);

            if ($s['status'] === StatusPermohonan::DISETUJUI && $firstApprovedId === null) {
                $firstApprovedId = $p->id;
            }

            // Simpan 1 dokumen sintetis per permohonan
            $relPath = "dokumen/simulasi_{$p->id}_surat.pdf";
            Storage::disk('local')->put($relPath, $samplePdfContent);

            Dokumen::create([
                'permohonan_id' => $p->id,
                'nama_berkas' => "Surat_Permohonan_Simulasi_{$num}.pdf",
                'tipe' => 'pdf',
                'ukuran' => strlen($samplePdfContent),
                'path' => $relPath,
                'diunggah_oleh' => $pemohon->id,
                'diunggah_pada' => $baseTime->copy()->addMinutes(15),
            ]);

            $auditService->catat($pemohon, 'BUAT_PERMOHONAN', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $baseTime);

            // Buat riwayat_status, checklist_item, persetujuan, dan audit_log sesuai status akhir
            $target = $s['status'];
            if ($target === StatusPermohonan::DRAFT) {
                continue;
            }

            // DRAFT -> DIAJUKAN
            $t1 = $baseTime->copy()->addHours(1);
            RiwayatStatus::create([
                'permohonan_id' => $p->id,
                'status_lama' => StatusPermohonan::DRAFT->value,
                'status_baru' => StatusPermohonan::DIAJUKAN->value,
                'pelaku_id' => $pemohon->id,
                'alasan' => 'Permohonan diajukan untuk pemeriksaan dokumen',
                'waktu' => $t1,
            ]);
            RiwayatPerubahan::create([
                'tabel' => 'permohonan',
                'record_id' => $p->id,
                'kolom' => 'status',
                'nilai_lama' => 'DRAFT',
                'nilai_baru' => 'DIAJUKAN',
                'pelaku_id' => $pemohon->id,
                'waktu' => $t1,
            ]);
            $auditService->catat($pemohon, 'AJUKAN_PERMOHONAN', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t1);

            // Salin checklist items
            $checklistStatus = match ($target) {
                StatusPermohonan::DIAJUKAN => null,
                StatusPermohonan::PEMERIKSAAN_DOKUMEN => null,
                StatusPermohonan::DIKEMBALIKAN => false,
                default => true,
            };

            foreach (ChecklistMaster::ITEMS as $itemIdx => $namaItem) {
                $lengkapVal = $checklistStatus;
                if ($target === StatusPermohonan::PEMERIKSAAN_DOKUMEN && $itemIdx < 2) {
                    $lengkapVal = true;
                } elseif ($target === StatusPermohonan::DIKEMBALIKAN && $itemIdx < 3) {
                    $lengkapVal = true;
                }

                ChecklistItem::create([
                    'permohonan_id' => $p->id,
                    'nama_item' => $namaItem,
                    'lengkap' => $lengkapVal,
                    'catatan' => $lengkapVal === false ? 'Lampiran simulasi belum mencantumkan nomor rujukan.' : null,
                    'diperiksa_oleh' => $lengkapVal !== null ? $pemeriksa->id : null,
                    'diperiksa_pada' => $lengkapVal !== null ? $baseTime->copy()->addHours(2) : null,
                ]);
            }

            if ($target === StatusPermohonan::DIAJUKAN) {
                continue;
            }

            // DIAJUKAN -> PEMERIKSAAN_DOKUMEN
            $t2 = $baseTime->copy()->addHours(2);
            RiwayatStatus::create([
                'permohonan_id' => $p->id,
                'status_lama' => StatusPermohonan::DIAJUKAN->value,
                'status_baru' => StatusPermohonan::PEMERIKSAAN_DOKUMEN->value,
                'pelaku_id' => $pemeriksa->id,
                'alasan' => 'Pemeriksaan kelengkapan dimulai',
                'waktu' => $t2,
            ]);
            $auditService->catat($pemeriksa, 'MULAI_PEMERIKSAAN', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t2);

            if ($target === StatusPermohonan::PEMERIKSAAN_DOKUMEN) {
                continue;
            }

            if ($target === StatusPermohonan::DIKEMBALIKAN) {
                $t3 = $baseTime->copy()->addHours(3);
                RiwayatStatus::create([
                    'permohonan_id' => $p->id,
                    'status_lama' => StatusPermohonan::PEMERIKSAAN_DOKUMEN->value,
                    'status_baru' => StatusPermohonan::DIKEMBALIKAN->value,
                    'pelaku_id' => $pemeriksa->id,
                    'alasan' => 'Dokumen dasar hukum dan uraian perkara perlu dilengkapi kembali.',
                    'waktu' => $t3,
                ]);
                $auditService->catat($pemeriksa, 'PEMERIKSAAN_DIKEMBALIKAN', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t3);
                continue;
            }

            // PEMERIKSAAN_DOKUMEN -> MENUNGGU_L1
            $t3 = $baseTime->copy()->addHours(3);
            RiwayatStatus::create([
                'permohonan_id' => $p->id,
                'status_lama' => StatusPermohonan::PEMERIKSAAN_DOKUMEN->value,
                'status_baru' => StatusPermohonan::MENUNGGU_L1->value,
                'pelaku_id' => $pemeriksa->id,
                'alasan' => 'Seluruh item checklist dinyatakan lengkap',
                'waktu' => $t3,
            ]);
            $auditService->catat($pemeriksa, 'PEMERIKSAAN_LENGKAP', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t3);

            if ($target === StatusPermohonan::MENUNGGU_L1) {
                continue;
            }

            if ($target === StatusPermohonan::KEDALUWARSA) {
                $tExp = $baseTime->copy()->addDays(8);
                RiwayatStatus::create([
                    'permohonan_id' => $p->id,
                    'status_lama' => StatusPermohonan::MENUNGGU_L1->value,
                    'status_baru' => StatusPermohonan::KEDALUWARSA->value,
                    'pelaku_id' => null,
                    'alasan' => 'Kedaluwarsa otomatis sistem: tidak diproses lebih dari 7 hari (FR-04.5)',
                    'waktu' => $tExp,
                ]);
                $auditService->catat(null, 'KEDALUWARSA_OTOMATIS', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', 'SISTEM', $tExp);
                continue;
            }

            if ($target === StatusPermohonan::DITOLAK && $idx % 2 === 1) {
                // Ditolak di Level 1
                $t4 = $baseTime->copy()->addHours(4);
                Persetujuan::create([
                    'permohonan_id' => $p->id,
                    'level' => 1,
                    'penyetuju_id' => $penyetujuL1->id,
                    'keputusan' => 'TOLAK',
                    'alasan' => 'Lingkup perkara simulasi tidak memenuhi kriteria urgensi dan proporsionalitas.',
                    'waktu' => $t4,
                ]);
                RiwayatStatus::create([
                    'permohonan_id' => $p->id,
                    'status_lama' => StatusPermohonan::MENUNGGU_L1->value,
                    'status_baru' => StatusPermohonan::DITOLAK->value,
                    'pelaku_id' => $penyetujuL1->id,
                    'alasan' => '[L1 TOLAK] Lingkup perkara simulasi tidak memenuhi kriteria urgensi dan proporsionalitas.',
                    'waktu' => $t4,
                ]);
                $auditService->catat($penyetujuL1, 'KEPUTUSAN_L1', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t4);
                continue;
            }

            // L1 SETUJU -> MENUNGGU_L2
            $t4 = $baseTime->copy()->addHours(4);
            Persetujuan::create([
                'permohonan_id' => $p->id,
                'level' => 1,
                'penyetuju_id' => $penyetujuL1->id,
                'keputusan' => 'SETUJU',
                'alasan' => 'Substansi dan kelengkapan dokumen simulasi memenuhi syarat untuk dilanjutkan ke Level 2.',
                'waktu' => $t4,
            ]);
            RiwayatStatus::create([
                'permohonan_id' => $p->id,
                'status_lama' => StatusPermohonan::MENUNGGU_L1->value,
                'status_baru' => StatusPermohonan::MENUNGGU_L2->value,
                'pelaku_id' => $penyetujuL1->id,
                'alasan' => '[L1 SETUJU] Substansi dan kelengkapan dokumen simulasi memenuhi syarat.',
                'waktu' => $t4,
            ]);
            $auditService->catat($penyetujuL1, 'KEPUTUSAN_L1', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t4);

            if ($target === StatusPermohonan::MENUNGGU_L2) {
                continue;
            }

            // Keputusan Level 2 (DISETUJUI atau DITOLAK)
            $t5 = $baseTime->copy()->addHours(5);
            $kepL2 = $target === StatusPermohonan::DISETUJUI ? 'SETUJU' : 'TOLAK';
            $alasanL2 = $kepL2 === 'SETUJU'
                ? 'Disetujui pada tahap akhir simulasi Level 2 sesuai batas waktu yang ditetapkan.'
                : 'Ditolak pada peninjauan akhir Level 2 karena durasi simulasi dinilai terlalu panjang.';

            Persetujuan::create([
                'permohonan_id' => $p->id,
                'level' => 2,
                'penyetuju_id' => $penyetujuL2->id,
                'keputusan' => $kepL2,
                'alasan' => $alasanL2,
                'waktu' => $t5,
            ]);
            RiwayatStatus::create([
                'permohonan_id' => $p->id,
                'status_lama' => StatusPermohonan::MENUNGGU_L2->value,
                'status_baru' => $target->value,
                'pelaku_id' => $penyetujuL2->id,
                'alasan' => "[L2 {$kepL2}] {$alasanL2}",
                'waktu' => $t5,
            ]);
            $auditService->catat($penyetujuL2, 'KEPUTUSAN_L2', 'permohonan', $p->id, 'BERHASIL', '127.0.0.1', null, $t5);
        }
    }
}
