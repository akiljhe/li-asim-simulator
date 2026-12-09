<?php

namespace App\Support;

/**
 * Daftar master item checklist kelengkapan dokumen simulasi.
 * Disalin ke tabel checklist_item saat permohonan diajukan (UC-05 -> UC-06).
 */
final class ChecklistMaster
{
    public const ITEMS = [
        'Surat Permohonan Tertulis Resmi (Simulasi)',
        'Surat Penetapan / Izin Otoritas Berwenang (Simulasi)',
        'Identitas dan Surat Tugas Pemohon (Sintetis)',
        'Uraian Singkat Perkara dan Dasar Urgensi',
        'Rujukan Dasar Hukum dan Lingkup Waktu',
    ];
}
