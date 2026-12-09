<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * AuditService sesuai Class Diagram (Gambar 6 Dokumen Desain).
 * Mencatat audit_log append-only dengan hash berantai SHA-256 (FR-06.4)
 * dan menyediakan verifikasi integritas rantai untuk Auditor (UC-10).
 */
class AuditService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    private const ADVISORY_LOCK_KEY = 71251067;

    public function catat(
        ?User $user,
        string $aksi,
        ?string $objek = null,
        ?int $objekId = null,
        string $hasil = 'BERHASIL',
        ?string $ip = null,
        ?string $peranOverride = null,
        ?Carbon $waktu = null
    ): AuditLog {
        $hasil = strtoupper($hasil) === 'GAGAL' ? 'GAGAL' : 'BERHASIL';
        $ipAddress = $ip ?? request()?->ip() ?? '127.0.0.1';
        $peran = $peranOverride ?? $user?->role?->nama_peran ?? ($user ? 'UNKNOWN' : 'ANONIM');
        $timestamp = ($waktu ?? Carbon::now('UTC'))->copy()->utc()->startOfSecond();

        return DB::transaction(function () use ($user, $peran, $aksi, $objek, $objekId, $hasil, $ipAddress, $timestamp): AuditLog {
            // Kunci transaksi PostgreSQL untuk mencegah race condition rantai hash
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SELECT pg_advisory_xact_lock(?)', [self::ADVISORY_LOCK_KEY]);
            }

            $terakhir = AuditLog::query()->orderByDesc('id')->first();
            $hashSebelumnya = $terakhir ? $terakhir->hash : self::GENESIS_HASH;

            $payload = [
                'user_id' => $user?->id,
                'peran' => $peran,
                'aksi' => $aksi,
                'objek' => $objek,
                'objek_id' => $objekId,
                'hasil' => $hasil,
                'ip' => $ipAddress,
                'waktu' => $timestamp->format('Y-m-d\TH:i:s\Z'),
            ];

            $hash = $this->hitungHash($payload, $hashSebelumnya);

            $id = DB::table('audit_log')->insertGetId([
                'user_id' => $payload['user_id'],
                'peran' => $payload['peran'],
                'aksi' => $payload['aksi'],
                'objek' => $payload['objek'],
                'objek_id' => $payload['objek_id'],
                'hasil' => $payload['hasil'],
                'ip' => $payload['ip'],
                'waktu' => $payload['waktu'],
                'hash_sebelumnya' => $hashSebelumnya,
                'hash' => $hash,
            ]);

            return AuditLog::query()->findOrFail($id);
        });
    }

    public function hitungHash(array $payload, string $hashSebelumnya): string
    {
        $canonical = implode('|', [
            (string) ($payload['user_id'] ?? ''),
            (string) ($payload['peran'] ?? ''),
            (string) ($payload['aksi'] ?? ''),
            (string) ($payload['objek'] ?? ''),
            (string) ($payload['objek_id'] ?? ''),
            (string) ($payload['hasil'] ?? ''),
            (string) ($payload['ip'] ?? ''),
            (string) ($payload['waktu'] ?? ''),
            $hashSebelumnya,
        ]);

        return hash('sha256', $canonical);
    }

    /**
     * Verifikasi seluruh rantai hash pada tabel audit_log (FR-06.4, UC-10).
     */
    public function verifikasiRantai(): array
    {
        $logs = AuditLog::query()->orderBy('id')->get();
        $total = $logs->count();
        $expectedPrev = self::GENESIS_HASH;
        $terverifikasi = 0;
        $barisRusak = [];

        foreach ($logs as $log) {
            $waktuIso = Carbon::parse($log->waktu)->utc()->format('Y-m-d\TH:i:s\Z');
            $payload = [
                'user_id' => $log->user_id,
                'peran' => $log->peran,
                'aksi' => $log->aksi,
                'objek' => $log->objek,
                'objek_id' => $log->objek_id,
                'hasil' => $log->hasil,
                'ip' => $log->ip,
                'waktu' => $waktuIso,
            ];

            $expectedHash = $this->hitungHash($payload, $log->hash_sebelumnya);
            $prevCocok = hash_equals($expectedPrev, (string) $log->hash_sebelumnya);
            $hashCocok = hash_equals($expectedHash, (string) $log->hash);

            if ($prevCocok && $hashCocok) {
                $terverifikasi++;
            } else {
                $barisRusak[] = [
                    'id' => $log->id,
                    'alasan' => ! $prevCocok
                        ? 'hash_sebelumnya tidak cocok dengan hash baris sebelumnya'
                        : 'hash tidak cocok dengan isi catatan (indikasi manipulasi data)',
                ];
            }

            $expectedPrev = (string) $log->hash;
        }

        $valid = count($barisRusak) === 0;

        return [
            'valid' => $valid,
            'total' => $total,
            'terverifikasi' => $terverifikasi,
            'baris_rusak' => $barisRusak,
            'pesan' => $valid
                ? "Seluruh {$total} catatan audit terverifikasi utuh tanpa indikasi manipulasi."
                : 'Terdeteksi ketidakkonsistenan rantai hash pada ' . count($barisRusak) . ' catatan audit!',
        ];
    }
}
