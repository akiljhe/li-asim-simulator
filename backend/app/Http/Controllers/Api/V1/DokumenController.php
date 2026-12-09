<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPermohonan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Permohonan;
use App\Services\AuditService;
use App\Support\RbacMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenController extends Controller
{
    private const MAX_BYTES = 5242880; // 5 MB (FR-02.3)

    private const ALLOWED_MIME_MAP = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(private readonly AuditService $auditService) {}

    public function store(Request $request, int $permohonanId): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($permohonanId);
        $user = $request->user();

        if ((int) $permohonan->pemohon_id !== (int) $user->id) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'dokumen', $permohonan->id, 'GAGAL', $request->ip());
            return response()->json([
                'sukses' => false,
                'pesan' => 'Anda hanya dapat mengunggah dokumen pada permohonan milik Anda sendiri.',
            ], 403);
        }

        if (! in_array($permohonan->status, [StatusPermohonan::DRAFT, StatusPermohonan::DIKEMBALIKAN], true)) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Dokumen hanya dapat diunggah saat permohonan berstatus DRAFT atau DIKEMBALIKAN.',
            ], 422);
        }

        $request->validate([
            'berkas' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'],
        ], [
            'berkas.max' => 'Ukuran berkas maksimal 5 MB (5.242.880 byte).',
            'berkas.mimes' => 'Tipe berkas harus PDF, JPG, atau PNG.',
        ]);

        $file = $request->file('berkas');
        $size = (int) $file->getSize();
        $mime = (string) $file->getMimeType();
        $tipe = self::ALLOWED_MIME_MAP[$mime] ?? null;

        if (! $tipe || $size <= 0 || $size > self::MAX_BYTES) {
            $this->auditService->catat($user, 'UNGGAH_DOKUMEN_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $request->ip());
            return response()->json([
                'sukses' => false,
                'pesan' => 'Berkas tidak memenuhi syarat keamanan (wajib PDF/JPG/PNG dan ukuran <= 5 MB).',
            ], 422);
        }

        // Nama berkas acak di penyimpanan non-publik (OWASP ASVS)
        $randomFilename = Str::uuid()->toString() . '.' . $tipe;
        $storedPath = $file->storeAs('dokumen', $randomFilename, 'local');

        $originalName = preg_replace('/[^A-Za-z0-9._\-\s]/', '_', (string) $file->getClientOriginalName());
        $originalName = Str::limit($originalName ?: "dokumen.{$tipe}", 150, '');

        $dokumen = Dokumen::create([
            'permohonan_id' => $permohonan->id,
            'nama_berkas' => $originalName,
            'tipe' => $tipe,
            'ukuran' => $size,
            'path' => $storedPath,
            'diunggah_oleh' => $user->id,
        ]);

        $this->auditService->catat($user, 'UNGGAH_DOKUMEN', 'dokumen', $dokumen->id, 'BERHASIL', $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Dokumen pendukung berhasil diunggah.',
            'data' => $dokumen->load('pengunggah:id,nama_lengkap'),
        ], 201);
    }

    public function download(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $dokumen = Dokumen::query()->with('permohonan')->findOrFail($id);
        $user = $request->user()->loadMissing('role');

        if (
            $user->role->nama_peran === RbacMatrix::ROLE_PEMOHON
            && (int) $dokumen->permohonan->pemohon_id !== (int) $user->id
        ) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'dokumen', $dokumen->id, 'GAGAL', $request->ip());
            return response()->json(['sukses' => false, 'pesan' => 'Akses ditolak.'], 403);
        }

        if (! Storage::disk('local')->exists($dokumen->path)) {
            return response()->json(['sukses' => false, 'pesan' => 'Berkas tidak ditemukan di penyimpanan.'], 404);
        }

        $this->auditService->catat($user, 'UNDUH_DOKUMEN', 'dokumen', $dokumen->id, 'BERHASIL', $request->ip());

        return Storage::disk('local')->download($dokumen->path, $dokumen->nama_berkas, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
