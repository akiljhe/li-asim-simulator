<?php

namespace App\Enums;

enum StatusPermohonan: string
{
    case DRAFT = 'DRAFT';
    case DIAJUKAN = 'DIAJUKAN';
    case PEMERIKSAAN_DOKUMEN = 'PEMERIKSAAN_DOKUMEN';
    case DIKEMBALIKAN = 'DIKEMBALIKAN';
    case MENUNGGU_L1 = 'MENUNGGU_L1';
    case MENUNGGU_L2 = 'MENUNGGU_L2';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';
    case KEDALUWARSA = 'KEDALUWARSA';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function finalStatuses(): array
    {
        return [
            self::DISETUJUI->value,
            self::DITOLAK->value,
            self::KEDALUWARSA->value,
        ];
    }

    public function isFinal(): bool
    {
        return in_array($this->value, self::finalStatuses(), true);
    }

    /**
     * Transisi sah sesuai State Diagram (Gambar 3 Dokumen Desain, FR-05.1).
     *
     * @return array<string, list<string>>
     */
    public static function allowedTransitions(): array
    {
        return [
            self::DRAFT->value => [self::DIAJUKAN->value],
            self::DIAJUKAN->value => [self::PEMERIKSAAN_DOKUMEN->value],
            self::PEMERIKSAAN_DOKUMEN->value => [self::MENUNGGU_L1->value, self::DIKEMBALIKAN->value],
            self::DIKEMBALIKAN->value => [self::DIAJUKAN->value],
            self::MENUNGGU_L1->value => [self::MENUNGGU_L2->value, self::DITOLAK->value, self::KEDALUWARSA->value],
            self::MENUNGGU_L2->value => [self::DISETUJUI->value, self::DITOLAK->value, self::KEDALUWARSA->value],
            self::DISETUJUI->value => [],
            self::DITOLAK->value => [],
            self::KEDALUWARSA->value => [],
        ];
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target->value, self::allowedTransitions()[$this->value] ?? [], true);
    }
}
