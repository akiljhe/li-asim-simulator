<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPermohonan;
use App\Http\Controllers\Controller;
use App\Models\Permohonan;
use App\Services\AuditService;
use App\Services\RiwayatPerubahanService;
use App\Services\WorkflowService;
use App\Support\RbacMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermohonanController extends Controller
{
    public function __construct(
        private readonly WorkflowService $workflowService,
        private readonly AuditService $auditService,
        private readonly RiwayatPerubahanService $riwayatPerubahanService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('role');
        $peran = $user->role->nama_peran;

        $query = Permohonan::query()
            ->with(['pemohon:id,nama_pengguna,nama_lengkap', 'persetujuan.penyetuju:id,nama_lengkap'])
            ->withCount('dokumen')
            ->orderByDesc('dibuat_pada');

        // PEMOHON hanya melihat permohonan miliknya sendiri (proteksi IDOR)
        if ($peran === RbacMatrix::ROLE_PEMOHON) {
            $query->where('pemohon_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($urgensi = $request->query('urgensi')) {
            $query->where('urgensi', $urgensi);
        }
        if ($instansi = $request->query('instansi')) {
            $query->where('instansi', 'ILIKE', "%{$instansi}%");
        }
        if ($q = $request->query('q')) {
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor', 'ILIKE', "%{$q}%")
                    ->orWhere('nomor_perkara', 'ILIKE', "%{$q}%")
                    ->orWhere('jenis_perkara', 'ILIKE', "%{$q}%")
                    ->orWhere('instansi', 'ILIKE', "%{$q}%")
                    ->orWhere('pengenal_sasaran', 'ILIKE', "%{$q}%");
            });
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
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

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user()->loadMissing('role');
        $permohonan = Permohonan::query()
            ->with([
                'pemohon:id,nama_pengguna,nama_lengkap,email',
                'dirujukDari:id,nomor,status',
                'dokumen.pengunggah:id,nama_lengkap',
                'checklistItems.pemeriksa:id,nama_lengkap',
                'persetujuan.penyetuju:id,nama_lengkap',
                'riwayatStatus.pelaku:id,nama_lengkap,role_id',
                'riwayatStatus.pelaku.role:id,nama_peran',
            ])
            ->findOrFail($id);

        if ($user->role->nama_peran === RbacMatrix::ROLE_PEMOHON && (int) $permohonan->pemohon_id !== (int) $user->id) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $request->ip());
            return response()->json([
                'sukses' => false,
                'pesan' => 'Akses ditolak: Anda tidak berwenang melihat permohonan milik pemohon lain.',
            ], 403);
        }

        return response()->json([
            'sukses' => true,
            'data' => $permohonan,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'instansi' => ['required', 'string', 'min:3', 'max:100'],
            'jenis_perkara' => ['required', 'string', 'min:3', 'max:60'],
            'nomor_perkara' => ['required', 'string', 'min:3', 'max:40'],
            'pengenal_sasaran' => ['required', 'string', 'min:3', 'max:60'],
            'alasan' => ['required', 'string', 'min:10'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'urgensi' => ['required', Rule::in(['RENDAH', 'SEDANG', 'TINGGI'])],
            'dirujuk_dari_id' => ['nullable', 'integer', 'exists:permohonan,id'],
        ]);

        $permohonan = Permohonan::create([
            'pemohon_id' => $request->user()->id,
            'instansi' => trim($validated['instansi']),
            'jenis_perkara' => trim($validated['jenis_perkara']),
            'nomor_perkara' => trim($validated['nomor_perkara']),
            'pengenal_sasaran' => trim($validated['pengenal_sasaran']),
            'alasan' => trim($validated['alasan']),
            'tgl_mulai' => $validated['tgl_mulai'],
            'tgl_selesai' => $validated['tgl_selesai'],
            'urgensi' => $validated['urgensi'],
            'status' => StatusPermohonan::DRAFT->value,
            'dirujuk_dari_id' => $validated['dirujuk_dari_id'] ?? null,
        ]);

        $permohonan->refresh();

        $this->auditService->catat($request->user(), 'BUAT_PERMOHONAN', 'permohonan', $permohonan->id, 'BERHASIL', $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => "Permohonan simulasi {$permohonan->nomor} berhasil dibuat sebagai DRAFT.",
            'data' => $permohonan->load('pemohon:id,nama_pengguna,nama_lengkap'),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($id);
        $user = $request->user();

        if ((int) $permohonan->pemohon_id !== (int) $user->id) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $request->ip());
            return response()->json([
                'sukses' => false,
                'pesan' => 'Anda hanya dapat mengubah permohonan milik Anda sendiri.',
            ], 403);
        }

        if (! in_array($permohonan->status, [StatusPermohonan::DRAFT, StatusPermohonan::DIKEMBALIKAN], true)) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'permohonan', $permohonan->id, 'GAGAL', $request->ip());
            return response()->json([
                'sukses' => false,
                'pesan' => 'Permohonan hanya dapat diubah saat berstatus DRAFT atau DIKEMBALIKAN.',
            ], 422);
        }

        $validated = $request->validate([
            'instansi' => ['sometimes', 'required', 'string', 'min:3', 'max:100'],
            'jenis_perkara' => ['sometimes', 'required', 'string', 'min:3', 'max:60'],
            'nomor_perkara' => ['sometimes', 'required', 'string', 'min:3', 'max:40'],
            'pengenal_sasaran' => ['sometimes', 'required', 'string', 'min:3', 'max:60'],
            'alasan' => ['sometimes', 'required', 'string', 'min:10'],
            'tgl_mulai' => ['sometimes', 'required', 'date'],
            'tgl_selesai' => ['sometimes', 'required', 'date'],
            'urgensi' => ['sometimes', 'required', Rule::in(['RENDAH', 'SEDANG', 'TINGGI'])],
            'dirujuk_dari_id' => ['nullable', 'integer', 'exists:permohonan,id'],
        ]);

        $tglMulai = $validated['tgl_mulai'] ?? $permohonan->tgl_mulai->format('Y-m-d');
        $tglSelesai = $validated['tgl_selesai'] ?? $permohonan->tgl_selesai->format('Y-m-d');
        if ($tglSelesai < $tglMulai) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai (FR-02.6).',
                'errors' => ['tgl_selesai' => ['Tanggal selesai tidak boleh lebih awal dari tanggal mulai.']],
            ], 422);
        }

        $kolomPantau = ['instansi', 'jenis_perkara', 'nomor_perkara', 'pengenal_sasaran', 'alasan', 'tgl_mulai', 'tgl_selesai', 'urgensi', 'dirujuk_dari_id'];
        $sebelum = [];
        foreach ($kolomPantau as $k) {
            $sebelum[$k] = $permohonan->{$k};
        }

        $permohonan->fill($validated);
        $permohonan->save();

        $sesudah = [];
        foreach ($kolomPantau as $k) {
            $sesudah[$k] = $permohonan->{$k};
        }

        $this->riwayatPerubahanService->catatPerubahan('permohonan', $permohonan->id, $sebelum, $sesudah, $user);
        $this->auditService->catat($user, 'UBAH_PERMOHONAN', 'permohonan', $permohonan->id, 'BERHASIL', $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Permohonan berhasil diperbarui.',
            'data' => $permohonan->fresh(),
        ]);
    }

    public function ajukan(Request $request, int $id): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($id);
        $validated = $request->validate([
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->workflowService->ajukan($permohonan, $request->user(), $validated['alasan'] ?? null, $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => "Permohonan {$updated->nomor} berhasil diajukan.",
            'data' => $updated,
        ]);
    }

    public function riwayatStatus(Request $request, int $id): JsonResponse
    {
        $permohonan = Permohonan::query()->findOrFail($id);
        $user = $request->user()->loadMissing('role');

        if ($user->role->nama_peran === RbacMatrix::ROLE_PEMOHON && (int) $permohonan->pemohon_id !== (int) $user->id) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'riwayat_status', $permohonan->id, 'GAGAL', $request->ip());
            return response()->json(['sukses' => false, 'pesan' => 'Akses ditolak.'], 403);
        }

        return response()->json([
            'sukses' => true,
            'data' => $permohonan->getLinimasa(),
        ]);
    }
}
