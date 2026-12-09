<?php

namespace App\Services;

use App\Models\RiwayatPerubahan;
use App\Models\User;
use BackedEnum;
use Carbon\Carbon;

/**
 * Mencatat perubahan nilai sebelum dan sesudah per kolom (FR-08, UC-11).
 */
class RiwayatPerubahanService
{
    private const EXCLUDED_COLUMNS = [
        'password_hash',
        'totp_secret',
        'mfa_backup_codes',
        'percobaan_gagal',
        'terkunci_hingga',
        'diubah_pada',
        'dibuat_pada',
    ];

    public function catatPerubahan(
        string $tabel,
        int $recordId,
        array $sebelum,
        array $sesudah,
        ?User $pelaku
    ): void {
        $waktu = Carbon::now('UTC');

        foreach ($sesudah as $kolom => $nilaiBaru) {
            if (in_array($kolom, self::EXCLUDED_COLUMNS, true)) {
                continue;
            }

            $nilaiLama = $sebelum[$kolom] ?? null;
            $strLama = $this->formatValue($nilaiLama);
            $strBaru = $this->formatValue($nilaiBaru);

            if ($strLama === $strBaru) {
                continue;
            }

            RiwayatPerubahan::create([
                'tabel' => $tabel,
                'record_id' => $recordId,
                'kolom' => $kolom,
                'nilai_lama' => $strLama,
                'nilai_baru' => $strBaru,
                'pelaku_id' => $pelaku?->id,
                'waktu' => $waktu,
            ]);
        }
    }

    private function formatValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
