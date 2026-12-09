<?php

namespace App\Services;

use App\Enums\StatusPermohonan;
use App\Models\ChecklistItem;
use App\Models\Permohonan;
use App\Models\Persetujuan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Support\ChecklistMaster;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * WorkflowService sesuai Class Diagram (Gambar 6) & Sequence Diagram Persetujuan L1 (Gambar 4).
 * Memusatkan seluruh aturan bisnis: state machine (FR-05.1), Separation of Duties (BR-01, BR-02),
 * pemeriksaan checklist (FR-03), persetujuan berjenjang L1/L2 (FR-04), dan kedaluwarsa 7 hari (FR-04.5).
 */
class WorkflowService
{
    public const BATAS_KEDALUWARSA_HARI = 7;

    public function __construct(
        private readonly AuditService $auditService,
        private readonly RiwayatPerubahanService $riwayatPerubahanService
    ) {}

    /**
     * Pemeriksaan Separation of Duties (BR-01, BR-02) di sisi server.
     * Menolak dan mencatat pelanggaran di audit_log dengan hasil GAGAL.
     */
    public function cekSoD(Permohonan $permohonan, User $pelaku, string $tahap, ?string $ip = null): void
    {
        $pelanggar = false;
        $pesan = 'Pelanggaran Separation of Duties (SoD).';

        if ($tahap === 'PEMERIKSAAN') {
            if ((int) $permohonan->pemohon_id === (int) $pelaku->id) {
                $pelanggar = true;
                $pesan = 'Pelanggaran SoD (BR-01): Pemohon tidak boleh memeriksa permohonannya sendiri.';
            }
        } elseif ($tahap === 'PERSETUJUAN_L1') {
            $pernahMemeriksa = ChecklistItem::query()
                ->where('permohonan_id', $permohonan->id)
                ->where('diperiksa_oleh', $pelaku->id)
                ->exists();

            if ((int) $permohonan->pemohon_id === (int) $pelaku->id) {
                $pelanggar = true;
                $pesan = 'Pelanggaran SoD (BR-01): Pemohon tidak boleh menyetujui permohonannya sendiri.';
            } elseif ($pernahMemeriksa) {
                $pelanggar = true;
                $pesan = 'Pelanggaran SoD (BR-01): Pemeriksa dokumen tidak boleh menjadi Penyetuju Level 1 pada permohonan yang sama.';
            }
        } elseif ($tahap === 'PERSETUJUAN_L2') {
            $pernahMemeriksa = ChecklistItem::query()
                ->where('permohonan_id', $permohonan->id)
                ->where('diperiksa_oleh', $pelaku->id)
                ->exists();

            $penyetujuL1 = Persetujuan::query()
                ->where('permohonan_id', $permohonan->id)
                ->where('level', 1)
                ->first();

            if ((int) $permohonan->pemohon_id === (int) $pelaku->id) {
                $pelanggar = true;
                $pesan = 'Pelanggaran SoD (BR-01): Pemohon tidak boleh menyetujui permohonannya sendiri.';
            } elseif ($pernahMemeriksa) {
                $pelanggar = true;
                $pesan = 'Pelanggaran SoD (BR-01): Pemeriksa dokumen tidak boleh menjadi Penyetuju Level 2 pada permohonan yang sama.';
            } elseif ($penyetujuL1 && (int) $penyetujuL1->penyetuju_id === (int) $pelaku->id) {
                $pelanggar = true;
                $pesan = 'Pelanggaran SoD (BR-02): Penyetuju Level 2 harus berbeda dari Penyetuju Level 1.';
            }
        }

        if ($pelanggar) {
            $this->auditService->catat(
                $pelaku,
                'AKSES_DITOLAK',
                'permohonan',
                $permohonan->id,
                'GAGAL',
                $ip
            );
            throw new HttpException(403, $pesan);
        }
    }

    /**
     * Transisi status ketat sesuai State Diagram (Gambar 3, FR-05.1).
     */
    public function transisi(
        Permohonan $permohonan,
        StatusPermohonan $statusBaru,
        ?User $pelaku,
        ?string $alasan = null,
        string $aksiAudit = 'PERPINDAHAN_STATUS',
        ?string $ip = null
    ): Permohonan {
        $statusLama = $permohonan->status instanceof StatusPermohonan
            ? $permohonan->status
            : StatusPermohonan::from((string) $permohonan->status);

        if (! $statusLama->canTransitionTo($statusBaru)) {
            $this->auditService->catat(
                $pelaku,
                'TRANSISI_ILEGAL',
                'permohonan',
                $permohonan->id,
                'GAGAL',
                $ip,
                $pelaku ? null : 'SISTEM'
            );
            throw new HttpException(
                422,
                "Transisi status dari {$statusLama->value} ke {$statusBaru->value} tidak diizinkan (FR-05.1)."
            );
        }

        return DB::transaction(function () use ($permohonan, $statusLama, $statusBaru, $pelaku, $alasan, $aksiAudit, $ip): Permohonan {
            $waktu = Carbon::now('UTC');

            $permohonan->status = $statusBaru;
            $permohonan->diubah_pada = $waktu;
            $permohonan->save();

            RiwayatStatus::create([
                'permohonan_id' => $permohonan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => $statusBaru->value,
                'pelaku_id' => $pelaku?->id,
                'alasan' => $alasan,
                'waktu' => $waktu,
            ]);

            $this->riwayatPerubahanService->catatPerubahan(
                'permohonan',
                $permohonan->id,
                ['status' => $statusLama->value],
                ['status' => $statusBaru->value],
                $pelaku
            );

            $this->auditService->catat(
                $pelaku,
                $aksiAudit,
                'permohonan',
                $permohonan->id,
                'BERHASIL',
                $ip,
                $pelaku ? null : 'SISTEM'
            );

            return $permohonan->fresh();
        });
    }

    /**
     * UC-05: Pemohon mengajukan permohonan (DRAFT -> DIAJUKAN) atau mengajukan ulang (DIKEMBALIKAN -> DIAJUKAN).
     */
    public function ajukan(Permohonan $permohonan, User $pemohon, ?string $alasan = null, ?string $ip = null): Permohonan
    {
        if ((int) $permohonan->pemohon_id !== (int) $pemohon->id) {
            $this->auditService->catat($pemohon, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $ip);
            throw new HttpException(403, 'Anda hanya dapat mengajukan permohonan milik Anda sendiri.');
        }

        $isAjukanUlang = $permohonan->status === StatusPermohonan::DIKEMBALIKAN;

        return DB::transaction(function () use ($permohonan, $pemohon, $alasan, $isAjukanUlang, $ip): Permohonan {
            $updated = $this->transisi(
                $permohonan,
                StatusPermohonan::DIAJUKAN,
                $pemohon,
                $alasan ?: ($isAjukanUlang ? 'Pengajuan ulang setelah perbaikan dokumen' : 'Permohonan diajukan oleh pemohon'),
                $isAjukanUlang ? 'AJUKAN_ULANG_PERMOHONAN' : 'AJUKAN_PERMOHONAN',
                $ip
            );

            // Salin master item checklist jika belum ada; jika ajukan ulang, reset status item yang belum lengkap
            if ($updated->checklistItems()->count() === 0) {
                foreach (ChecklistMaster::ITEMS as $namaItem) {
                    ChecklistItem::create([
                        'permohonan_id' => $updated->id,
                        'nama_item' => $namaItem,
                        'lengkap' => null,
                        'catatan' => null,
                        'diperiksa_oleh' => null,
                        'diperiksa_pada' => null,
                    ]);
                }
            }

            return $updated;
        });
    }

    /**
     * UC-06: Pemeriksa mulai memproses pemeriksaan dokumen (DIAJUKAN -> PEMERIKSAAN_DOKUMEN).
     */
    public function mulaiPemeriksaan(Permohonan $permohonan, User $pemeriksa, ?string $ip = null): Permohonan
    {
        $this->cekSoD($permohonan, $pemeriksa, 'PEMERIKSAAN', $ip);

        return $this->transisi(
            $permohonan,
            StatusPermohonan::PEMERIKSAAN_DOKUMEN,
            $pemeriksa,
            'Pemeriksaan kelengkapan dokumen dimulai',
            'MULAI_PEMERIKSAAN',
            $ip
        );
    }

    /**
     * UC-06: Pemeriksa memperbarui hasil item checklist.
     */
    public function perbaruiChecklist(Permohonan $permohonan, array $items, User $pemeriksa, ?string $ip = null): Permohonan
    {
        $this->cekSoD($permohonan, $pemeriksa, 'PEMERIKSAAN', $ip);

        if ($permohonan->status !== StatusPermohonan::PEMERIKSAAN_DOKUMEN) {
            $this->auditService->catat($pemeriksa, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $ip);
            throw new HttpException(422, 'Checklist hanya dapat diisi saat status PEMERIKSAAN_DOKUMEN.');
        }

        return DB::transaction(function () use ($permohonan, $items, $pemeriksa, $ip): Permohonan {
            $waktu = Carbon::now('UTC');
            foreach ($items as $entry) {
                $item = ChecklistItem::query()
                    ->where('permohonan_id', $permohonan->id)
                    ->where('id', $entry['id'])
                    ->first();

                if (! $item) {
                    continue;
                }

                $item->lengkap = $entry['lengkap'];
                $item->catatan = $entry['catatan'] ?? null;
                $item->diperiksa_oleh = $pemeriksa->id;
                $item->diperiksa_pada = $waktu;
                $item->save();
            }

            $this->auditService->catat($pemeriksa, 'PERIKSA_CHECKLIST', 'permohonan', $permohonan->id, 'BERHASIL', $ip);

            return $permohonan->fresh(['checklistItems.pemeriksa']);
        });
    }

    /**
     * UC-06: Selesaikan pemeriksaan -> MENUNGGU_L1 (semua lengkap) atau DIKEMBALIKAN (wajib catatan).
     */
    public function selesaikanPemeriksaan(
        Permohonan $permohonan,
        string $keputusan,
        ?string $catatan,
        User $pemeriksa,
        ?string $ip = null
    ): Permohonan {
        $this->cekSoD($permohonan, $pemeriksa, 'PEMERIKSAAN', $ip);

        if ($permohonan->status !== StatusPermohonan::PEMERIKSAAN_DOKUMEN) {
            $this->auditService->catat($pemeriksa, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $ip);
            throw new HttpException(422, 'Permohonan tidak sedang berada pada tahap PEMERIKSAAN_DOKUMEN.');
        }

        $items = $permohonan->checklistItems()->get();
        if ($keputusan === 'LENGKAP') {
            $belumLengkap = $items->filter(fn (ChecklistItem $i) => $i->lengkap !== true);
            if ($items->isEmpty() || $belumLengkap->isNotEmpty()) {
                throw new HttpException(422, 'Semua item checklist harus ditandai lengkap sebelum diteruskan ke Level 1.');
            }

            return $this->transisi(
                $permohonan,
                StatusPermohonan::MENUNGGU_L1,
                $pemeriksa,
                $catatan ?: 'Seluruh dokumen pendukung dinyatakan lengkap',
                'PEMERIKSAAN_LENGKAP',
                $ip
            );
        }

        if (trim((string) $catatan) === '') {
            throw new HttpException(422, 'Catatan pengembalian wajib diisi saat mengembalikan permohonan.');
        }

        return $this->transisi(
            $permohonan,
            StatusPermohonan::DIKEMBALIKAN,
            $pemeriksa,
            trim((string) $catatan),
            'PEMERIKSAAN_DIKEMBALIKAN',
            $ip
        );
    }

    /**
     * UC-07 & UC-08: Persetujuan/penolakan Level 1 & Level 2 dalam SATU transaksi database
     * (mengikuti Sequence Diagram Gambar 4).
     */
    public function putuskanPersetujuan(
        Permohonan $permohonan,
        int $level,
        string $keputusan,
        string $alasan,
        User $pelaku,
        ?string $ip = null
    ): Permohonan {
        $expectedStatus = $level === 1 ? StatusPermohonan::MENUNGGU_L1 : StatusPermohonan::MENUNGGU_L2;
        $tahapSoD = $level === 1 ? 'PERSETUJUAN_L1' : 'PERSETUJUAN_L2';

        if ($permohonan->status !== $expectedStatus) {
            $this->auditService->catat($pelaku, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $ip);
            throw new HttpException(403, "Status permohonan harus {$expectedStatus->value} untuk keputusan Level {$level}.");
        }

        $this->cekSoD($permohonan, $pelaku, $tahapSoD, $ip);

        if (trim($alasan) === '') {
            throw new HttpException(422, 'Alasan keputusan wajib diisi (BR-04).');
        }

        $keputusanUpper = strtoupper($keputusan);
        if (! in_array($keputusanUpper, ['SETUJU', 'TOLAK'], true)) {
            throw new HttpException(422, 'Keputusan harus SETUJU atau TOLAK.');
        }

        $statusBaru = match (true) {
            $level === 1 && $keputusanUpper === 'SETUJU' => StatusPermohonan::MENUNGGU_L2,
            $level === 2 && $keputusanUpper === 'SETUJU' => StatusPermohonan::DISETUJUI,
            default => StatusPermohonan::DITOLAK,
        };

        return DB::transaction(function () use ($permohonan, $level, $keputusanUpper, $alasan, $pelaku, $statusBaru, $ip): Permohonan {
            $waktu = Carbon::now('UTC');
            $statusLama = $permohonan->status;

            Persetujuan::create([
                'permohonan_id' => $permohonan->id,
                'level' => $level,
                'penyetuju_id' => $pelaku->id,
                'keputusan' => $keputusanUpper,
                'alasan' => trim($alasan),
                'waktu' => $waktu,
            ]);

            $permohonan->status = $statusBaru;
            $permohonan->diubah_pada = $waktu;
            $permohonan->save();

            RiwayatStatus::create([
                'permohonan_id' => $permohonan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => $statusBaru->value,
                'pelaku_id' => $pelaku->id,
                'alasan' => "[L{$level} {$keputusanUpper}] " . trim($alasan),
                'waktu' => $waktu,
            ]);

            $this->riwayatPerubahanService->catatPerubahan(
                'permohonan',
                $permohonan->id,
                ['status' => $statusLama->value],
                ['status' => $statusBaru->value],
                $pelaku
            );

            $this->auditService->catat(
                $pelaku,
                "KEPUTUSAN_L{$level}",
                'permohonan',
                $permohonan->id,
                'BERHASIL',
                $ip
            );

            return $permohonan->fresh(['persetujuan.penyetuju', 'riwayatStatus.pelaku']);
        });
    }

    /**
     * FR-04.5: Kedaluwarsa otomatis jika menunggu keputusan L1/L2 lebih dari 7 hari.
     * Dipanggil oleh Artisan command terjadwal (pelaku = null / SISTEM).
     */
    public function kedaluwarsakan(?Carbon $sekarang = null): int
    {
        $now = ($sekarang ?? Carbon::now('UTC'))->copy()->utc();
        $batas = $now->copy()->subDays(self::BATAS_KEDALUWARSA_HARI);

        $kandidat = Permohonan::query()
            ->whereIn('status', [StatusPermohonan::MENUNGGU_L1->value, StatusPermohonan::MENUNGGU_L2->value])
            ->where('diubah_pada', '<=', $batas)
            ->get();

        $jumlah = 0;
        foreach ($kandidat as $permohonan) {
            $this->transisi(
                $permohonan,
                StatusPermohonan::KEDALUWARSA,
                null,
                'Kedaluwarsa otomatis sistem: tidak diproses lebih dari 7 hari (FR-04.5)',
                'KEDALUWARSA_OTOMATIS',
                '127.0.0.1'
            );
            $jumlah++;
        }

        return $jumlah;
    }
}
