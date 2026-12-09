<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware RBAC berbasis satu sumber kebenaran RbacMatrix (Use Case Diagram Gambar 1).
 */
class CheckPermission
{
    public function __construct(private readonly AuditService $auditService) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Autentikasi diperlukan.',
            ], 401);
        }

        $user->loadMissing('role');

        if (! $user->punyaHak($permission)) {
            $this->auditService->catat(
                $user,
                'AKSES_DITOLAK',
                $permission,
                null,
                'GAGAL',
                $request->ip()
            );

            return response()->json([
                'sukses' => false,
                'pesan' => 'Akses ditolak: peran Anda tidak memiliki kewenangan untuk aksi ini.',
            ], 403);
        }

        return $next($request);
    }
}
