<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permohonan;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChecklistController extends Controller
{
    public function __construct(private readonly WorkflowService $workflowService) {}

    public function mulai(Request $request, int $permohonanId): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($permohonanId);
        $updated = $this->workflowService->mulaiPemeriksaan($permohonan, $request->user(), $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Pemeriksaan kelengkapan dokumen dimulai.',
            'data' => $updated->load('checklistItems.pemeriksa:id,nama_lengkap'),
        ]);
    }

    public function updateChecklist(Request $request, int $permohonanId): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($permohonanId);
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:checklist_item,id'],
            'items.*.lengkap' => ['nullable', 'boolean'],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->workflowService->perbaruiChecklist(
            $permohonan,
            $validated['items'],
            $request->user(),
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => 'Checklist pemeriksaan berhasil disimpan.',
            'data' => $updated,
        ]);
    }

    public function lengkap(Request $request, int $permohonanId): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($permohonanId);
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->workflowService->selesaikanPemeriksaan(
            $permohonan,
            'LENGKAP',
            $validated['catatan'] ?? null,
            $request->user(),
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => 'Pemeriksaan dinyatakan lengkap dan diteruskan ke Penyetuju Level 1.',
            'data' => $updated,
        ]);
    }

    public function kembalikan(Request $request, int $permohonanId): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($permohonanId);
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'catatan.required' => 'Catatan pengembalian wajib diisi.',
        ]);

        $updated = $this->workflowService->selesaikanPemeriksaan(
            $permohonan,
            'DIKEMBALIKAN',
            $validated['catatan'],
            $request->user(),
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => 'Permohonan dikembalikan kepada Pemohon untuk perbaikan.',
            'data' => $updated,
        ]);
    }
}
