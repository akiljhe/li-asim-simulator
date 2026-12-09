<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPerubahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatPerubahanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = RiwayatPerubahan::query()
            ->with('pelaku:id,nama_pengguna,nama_lengkap,role_id', 'pelaku.role:id,nama_peran')
            ->orderByDesc('waktu')
            ->orderByDesc('id');

        if ($tabel = $request->query('tabel')) {
            $query->where('tabel', $tabel);
        }
        if ($recordId = $request->query('record_id')) {
            $query->where('record_id', (int) $recordId);
        }
        if ($pelakuId = $request->query('pelaku_id')) {
            $query->where('pelaku_id', (int) $pelakuId);
        }
        if ($kolom = $request->query('kolom')) {
            $query->where('kolom', 'ILIKE', "%{$kolom}%");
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
}
