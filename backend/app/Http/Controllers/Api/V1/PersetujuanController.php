<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permohonan;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PersetujuanController extends Controller
{
    public function __construct(private readonly WorkflowService $workflowService) {}

    public function putuskanLevel1(Request $request, int $permohonanId): JsonResponse
    {
        return $this->prosesKeputusan($request, $permohonanId, 1);
    }

    public function putuskanLevel2(Request $request, int $permohonanId): JsonResponse
    {
        return $this->prosesKeputusan($request, $permohonanId, 2);
    }

    private function prosesKeputusan(Request $request, int $permohonanId, int $level): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($permohonanId);
        $validated = $request->validate([
            'keputusan' => ['required', Rule::in(['SETUJU', 'TOLAK'])],
            'alasan' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'alasan.required' => 'Alasan keputusan wajib diisi (BR-04).',
        ]);

        $updated = $this->workflowService->putuskanPersetujuan(
            $permohonan,
            $level,
            $validated['keputusan'],
            $validated['alasan'],
            $request->user(),
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => "Keputusan Level {$level} ({$validated['keputusan']}) berhasil dicatat. Status baru: {$updated->status->value}.",
            'data' => $updated,
        ]);
    }
}
