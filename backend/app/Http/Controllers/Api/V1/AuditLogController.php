<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(Request $request): JsonResponse
    {
        // Catat akses auditor ke audit trail bila diminta pada muatan awal halaman
        if ($request->boolean('catat_akses')) {
            $this->auditService->catat($request->user(), 'AKSES_AUDIT_TRAIL', 'audit_log', null, 'BERHASIL', $request->ip());
        }

        $query = AuditLog::query()
            ->with('user:id,nama_pengguna,nama_lengkap')
            ->orderByDesc('id');

        if ($userId = $request->query('user_id')) {
            $query->where('user_id', (int) $userId);
        }
        if ($aksi = $request->query('aksi')) {
            $query->where('aksi', 'ILIKE', "%{$aksi}%");
        }
        if ($objek = $request->query('objek')) {
            $query->where('objek', 'ILIKE', "%{$objek}%");
        }
        if ($hasil = $request->query('hasil')) {
            $query->where('hasil', strtoupper($hasil));
        }
        if ($dari = $request->query('dari')) {
            $query->whereDate('waktu', '>=', $dari);
        }
        if ($sampai = $request->query('sampai')) {
            $query->whereDate('waktu', '<=', $sampai);
        }
        if ($q = $request->query('q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('aksi', 'ILIKE', "%{$q}%")
                    ->orWhere('objek', 'ILIKE', "%{$q}%")
                    ->orWhere('peran', 'ILIKE', "%{$q}%")
                    ->orWhere('ip', 'ILIKE', "%{$q}%")
                    ->orWhere('hash', 'ILIKE', "%{$q}%");
            });
        }

        $perPage = min(100, max(10, (int) $request->query('per_page', 20)));
        $paginated = $query->paginate($perPage);

        return response()->json([
            'sukses' => true,
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function verifikasiRantai(Request $request): JsonResponse
    {
        $hasil = $this->auditService->verifikasiRantai();

        $this->auditService->catat(
            $request->user(),
            'VERIFIKASI_RANTAI_AUDIT',
            'audit_log',
            null,
            $hasil['valid'] ? 'BERHASIL' : 'GAGAL',
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'data' => $hasil,
        ]);
    }
}
