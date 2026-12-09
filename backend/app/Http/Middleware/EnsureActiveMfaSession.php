<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna aktif dan telah melewati verifikasi MFA (UC-01 -> token session:active).
 */
class EnsureActiveMfaSession
{
    public function __construct(private readonly AuditService $auditService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Autentikasi diperlukan.',
            ], 401);
        }

        if (! $user->status_aktif) {
            $user->currentAccessToken()?->delete();
            return response()->json([
                'sukses' => false,
                'pesan' => 'Akun Anda dinonaktifkan.',
            ], 403);
        }

        // Token sementara mfa:pending atau mfa:setup tidak boleh mengakses endpoint utama
        if (! $user->tokenCan('session:active')) {
            $this->auditService->catat($user, 'AKSES_DITOLAK', 'session', $user->id, 'GAGAL', $request->ip());
            return response()->json([
                'sukses' => false,
                'pesan' => 'Verifikasi MFA (UC-01) wajib diselesaikan sebelum mengakses fitur ini.',
            ], 403);
        }

        return $next($request);
    }
}
