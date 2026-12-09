<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusPermohonan;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permohonan;
use App\Models\User;
use App\Services\AuditService;
use App\Support\RbacMatrix;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardLaporanController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing('role');
        $peran = $user->role->nama_peran;

        $baseQuery = Permohonan::query();
        if ($peran === RbacMatrix::ROLE_PEMOHON) {
            $baseQuery->where('pemohon_id', $user->id);
        }

        $perStatusRaw = (clone $baseQuery)
            ->select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->toArray();

        $jumlahPerStatus = [];
        foreach (StatusPermohonan::values() as $st) {
            $jumlahPerStatus[$st] = (int) ($perStatusRaw[$st] ?? 0);
        }

        // Tren 30 hari terakhir
        $tren = (clone $baseQuery)
            ->select(DB::raw("TO_CHAR(dibuat_pada, 'YYYY-MM-DD') as tanggal"), DB::raw('COUNT(*) as jumlah'))
            ->where('dibuat_pada', '>=', Carbon::now()->subDays(30))
            ->groupBy(DB::raw("TO_CHAR(dibuat_pada, 'YYYY-MM-DD')"))
            ->orderBy('tanggal')
            ->get();

        // Antrean kerja sesuai peran
        $antreanQuery = Permohonan::query()
            ->with('pemohon:id,nama_lengkap')
            ->orderByDesc('dibuat_pada')
            ->limit(8);

        match ($peran) {
            RbacMatrix::ROLE_PEMOHON => $antreanQuery->where('pemohon_id', $user->id)
                ->whereIn('status', [StatusPermohonan::DRAFT->value, StatusPermohonan::DIKEMBALIKAN->value]),
            RbacMatrix::ROLE_PEMERIKSA => $antreanQuery->whereIn('status', [
                StatusPermohonan::DIAJUKAN->value,
                StatusPermohonan::PEMERIKSAAN_DOKUMEN->value,
            ]),
            RbacMatrix::ROLE_PENYETUJU_L1 => $antreanQuery->where('status', StatusPermohonan::MENUNGGU_L1->value),
            RbacMatrix::ROLE_PENYETUJU_L2 => $antreanQuery->where('status', StatusPermohonan::MENUNGGU_L2->value),
            default => $antreanQuery->limit(8),
        };

        $aktivitasQuery = AuditLog::query()
            ->with('user:id,nama_pengguna,nama_lengkap')
            ->orderByDesc('id')
            ->limit(10);

        if (! in_array($peran, [RbacMatrix::ROLE_ADMIN, RbacMatrix::ROLE_AUDITOR], true)) {
            $aktivitasQuery->where('user_id', $user->id);
        }

        return response()->json([
            'sukses' => true,
            'data' => [
                'peran' => $peran,
                'total_permohonan' => array_sum($jumlahPerStatus),
                'total_pengguna_aktif' => in_array($peran, [RbacMatrix::ROLE_ADMIN, RbacMatrix::ROLE_AUDITOR], true)
                    ? User::query()->where('status_aktif', true)->count()
                    : null,
                'jumlah_per_status' => $jumlahPerStatus,
                'tren_30_hari' => $tren,
                'antrean_kerja' => $antreanQuery->get(),
                'aktivitas_terbaru' => $aktivitasQuery->get(),
            ],
        ]);
    }

    public function laporan(Request $request): JsonResponse
    {
        $query = $this->buildLaporanQuery($request);
        $items = $query->with('pemohon:id,nama_lengkap')->orderByDesc('dibuat_pada')->get();

        $ringkasanStatus = [];
        foreach (StatusPermohonan::values() as $st) {
            $ringkasanStatus[$st] = 0;
        }
        $ringkasanInstansi = [];

        foreach ($items as $p) {
            $stVal = $p->status instanceof StatusPermohonan ? $p->status->value : (string) $p->status;
            $ringkasanStatus[$stVal] = ($ringkasanStatus[$stVal] ?? 0) + 1;
            $ringkasanInstansi[$p->instansi] = ($ringkasanInstansi[$p->instansi] ?? 0) + 1;
        }

        $this->auditService->catat($request->user(), 'LIHAT_LAPORAN', 'laporan', null, 'BERHASIL', $request->ip());

        return response()->json([
            'sukses' => true,
            'data' => [
                'total' => $items->count(),
                'ringkasan_status' => $ringkasanStatus,
                'ringkasan_instansi' => $ringkasanInstansi,
                'items' => $items,
            ],
        ]);
    }

    public function ekspor(Request $request): StreamedResponse|Response
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        $items = $this->buildLaporanQuery($request)
            ->with(['pemohon:id,nama_lengkap', 'persetujuan.penyetuju:id,nama_lengkap'])
            ->orderByDesc('dibuat_pada')
            ->get();

        $this->auditService->catat(
            $request->user(),
            'EKSPOR_LAPORAN',
            "laporan_{$format}",
            null,
            'BERHASIL',
            $request->ip()
        );

        $timestamp = Carbon::now()->format('Ymd_His');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('laporan.pdf', [
                'items' => $items,
                'dicetakOleh' => $request->user()->nama_lengkap,
                'waktuCetak' => Carbon::now('Asia/Makassar')->format('d/m/Y H:i:s') . ' WITA',
                'filter' => $request->only(['dari', 'sampai', 'status', 'instansi', 'urgensi']),
            ])->setPaper('a4', 'landscape');

            return $pdf->download("laporan_liasim_{$timestamp}.pdf");
        }

        // Default CSV dengan UTF-8 BOM
        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Nomor',
                'Pemohon',
                'Instansi',
                'Jenis Perkara',
                'Nomor Perkara',
                'Pengenal Sasaran (Sintetis)',
                'Tgl Mulai',
                'Tgl Selesai',
                'Urgensi',
                'Status',
                'Dibuat Pada',
            ]);

            foreach ($items as $p) {
                $statusVal = $p->status instanceof StatusPermohonan ? $p->status->value : (string) $p->status;
                fputcsv($out, [
                    $p->nomor,
                    $p->pemohon?->nama_lengkap ?? '-',
                    $p->instansi,
                    $p->jenis_perkara,
                    $p->nomor_perkara,
                    $p->pengenal_sasaran,
                    $p->tgl_mulai?->format('Y-m-d'),
                    $p->tgl_selesai?->format('Y-m-d'),
                    $p->urgensi,
                    $statusVal,
                    $p->dibuat_pada?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, "laporan_liasim_{$timestamp}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function buildLaporanQuery(Request $request)
    {
        $query = Permohonan::query();

        if ($dari = $request->query('dari')) {
            $query->whereDate('dibuat_pada', '>=', $dari);
        }
        if ($sampai = $request->query('sampai')) {
            $query->whereDate('dibuat_pada', '<=', $sampai);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($instansi = $request->query('instansi')) {
            $query->where('instansi', 'ILIKE', "%{$instansi}%");
        }
        if ($urgensi = $request->query('urgensi')) {
            $query->where('urgensi', $urgensi);
        }

        return $query;
    }
}
