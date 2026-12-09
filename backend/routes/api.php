<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChecklistController;
use App\Http\Controllers\Api\V1\DashboardLaporanController;
use App\Http\Controllers\Api\V1\DokumenController;
use App\Http\Controllers\Api\V1\PermohonanController;
use App\Http\Controllers\Api\V1\PersetujuanController;
use App\Http\Controllers\Api\V1\RiwayatPerubahanController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Health check publik
    Route::get('/health', fn () => response()->json([
        'sukses' => true,
        'aplikasi' => 'LI-ASIM API v1',
        'disclaimer' => 'SIMULATOR PEMBELAJARAN – Data sintetis. Bukan pengganti prosedur hukum yang sebenarnya.',
    ]));

    // UC-01 Autentikasi langkah 1 (rate limit ketat anti brute force)
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

    // Endpoint dengan token Sanctum sementara (mfa:pending atau mfa:setup) maupun aktif
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/mfa/verifikasi', [AuthController::class, 'verifikasiMfa'])->middleware('throttle:20,1');
        Route::post('/auth/mfa/setup', [AuthController::class, 'setupMfa']);
        Route::post('/auth/mfa/aktifkan', [AuthController::class, 'aktifkanMfa']);
    });

    // Endpoint terproteksi: wajib login + MFA selesai (session:active)
    Route::middleware(['auth:sanctum', 'mfa.active', 'throttle:120,1'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/mfa/nonaktifkan', [AuthController::class, 'nonaktifkanMfa']);

        // Dashboard per peran
        Route::get('/dashboard', [DashboardLaporanController::class, 'dashboard'])
            ->middleware('perm:dashboard.lihat');

        // UC-02 Manajemen Pengguna & Peran (ADMIN saja)
        Route::middleware('perm:uc02.kelola_pengguna')->group(function () {
            Route::get('/roles', [UserController::class, 'roles']);
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/users', [UserController::class, 'store']);
            Route::put('/users/{id}', [UserController::class, 'update']);
            Route::patch('/users/{id}/status', [UserController::class, 'toggleStatus']);
        });

        // UC-09 Lacak status permohonan (daftar, detail, linimasa)
        Route::middleware('perm:uc09.lacak_status')->group(function () {
            Route::get('/permohonan', [PermohonanController::class, 'index']);
            Route::get('/permohonan/{id}', [PermohonanController::class, 'show']);
            Route::get('/permohonan/{id}/riwayat-status', [PermohonanController::class, 'riwayatStatus']);
        });

        // UC-03 Buat & ubah permohonan (PEMOHON)
        Route::middleware('perm:uc03.buat_ubah_permohonan')->group(function () {
            Route::post('/permohonan', [PermohonanController::class, 'store']);
            Route::put('/permohonan/{id}', [PermohonanController::class, 'update']);
        });

        // UC-04 Unggah dokumen pendukung (PEMOHON)
        Route::post('/permohonan/{id}/dokumen', [DokumenController::class, 'store'])
            ->middleware('perm:uc04.unggah_dokumen');

        // Unduh dokumen (peran yang berwenang)
        Route::get('/dokumen/{id}/unduh', [DokumenController::class, 'download'])
            ->middleware('perm:dokumen.unduh');

        // UC-05 Ajukan & ajukan ulang permohonan (PEMOHON)
        Route::middleware('perm:uc05.ajukan_permohonan')->group(function () {
            Route::post('/permohonan/{id}/ajukan', [PermohonanController::class, 'ajukan']);
            Route::post('/permohonan/{id}/ajukan-ulang', [PermohonanController::class, 'ajukan']);
        });

        // UC-06 Pemeriksaan kelengkapan dokumen (PEMERIKSA)
        Route::middleware('perm:uc06.periksa_dokumen')->group(function () {
            Route::post('/permohonan/{id}/pemeriksaan/mulai', [ChecklistController::class, 'mulai']);
            Route::put('/permohonan/{id}/checklist', [ChecklistController::class, 'updateChecklist']);
            Route::post('/permohonan/{id}/pemeriksaan/lengkap', [ChecklistController::class, 'lengkap']);
            Route::post('/permohonan/{id}/pemeriksaan/kembalikan', [ChecklistController::class, 'kembalikan']);
        });

        // UC-07 Persetujuan / Penolakan Level 1 (PENYETUJU_L1)
        Route::post('/permohonan/{id}/persetujuan-l1', [PersetujuanController::class, 'putuskanLevel1'])
            ->middleware('perm:uc07.persetujuan_l1');

        // UC-08 Persetujuan / Penolakan Level 2 (PENYETUJU_L2)
        Route::post('/permohonan/{id}/persetujuan-l2', [PersetujuanController::class, 'putuskanLevel2'])
            ->middleware('perm:uc08.persetujuan_l2');

        // UC-10 Audit Trail read-only + verifikasi rantai (AUDITOR)
        Route::middleware('perm:uc10.audit_trail')->group(function () {
            Route::get('/audit-log', [AuditLogController::class, 'index']);
            Route::post('/audit-log/verifikasi-rantai', [AuditLogController::class, 'verifikasiRantai']);
        });

        // UC-11 Riwayat Perubahan Data (PEMERIKSA, PENYETUJU_L1, PENYETUJU_L2, AUDITOR)
        Route::get('/riwayat-perubahan', [RiwayatPerubahanController::class, 'index'])
            ->middleware('perm:uc11.riwayat_perubahan');

        // UC-12 Laporan & Ekspor CSV/PDF (ADMIN, PENYETUJU_L2, AUDITOR)
        Route::middleware('perm:uc12.dashboard_laporan')->group(function () {
            Route::get('/laporan', [DashboardLaporanController::class, 'laporan']);
            Route::get('/laporan/ekspor', [DashboardLaporanController::class, 'ekspor']);
        });
    });
});
