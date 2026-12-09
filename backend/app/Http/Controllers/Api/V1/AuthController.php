<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:50'],
            'kata_sandi' => ['required', 'string', 'max:128'],
        ]);

        $result = $this->authService->login(
            trim($validated['nama_pengguna']),
            $validated['kata_sandi'],
            $request->ip()
        );

        return response()->json([
            'sukses' => true,
            'pesan' => $result['mfa_setup_required']
                ? 'Kredensial valid. Silakan aktifkan MFA terlebih dahulu.'
                : 'Kredensial valid. Masukkan kode MFA (TOTP atau kode cadangan).',
            'data' => $result,
        ]);
    }

    public function verifikasiMfa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20'],
        ]);

        $user = $request->user();
        if (! $user || ! $user->tokenCan('mfa:pending')) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Token verifikasi MFA tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        $result = $this->authService->verifikasiMfa($user, $validated['kode'], $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Login berhasil.',
            'data' => $result,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'sukses' => true,
            'data' => $this->authService->formatUserProfile($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user(), $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'Logout berhasil.',
        ]);
    }

    public function setupMfa(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->tokenCan('session:active') && ! $user->tokenCan('mfa:setup')) {
            return response()->json(['sukses' => false, 'pesan' => 'Akses ditolak.'], 403);
        }

        $data = $this->authService->siapkanMfa($user);

        return response()->json([
            'sukses' => true,
            'pesan' => 'Pindai QR code menggunakan aplikasi Authenticator lalu masukkan kode 6 digit.',
            'data' => $data,
        ]);
    }

    public function aktifkanMfa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        if (! $user->tokenCan('session:active') && ! $user->tokenCan('mfa:setup')) {
            return response()->json(['sukses' => false, 'pesan' => 'Akses ditolak.'], 403);
        }

        $data = $this->authService->aktifkanMfa($user, $validated['kode'], $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'MFA berhasil diaktifkan. Simpan kode cadangan Anda dengan aman.',
            'data' => $data,
        ]);
    }

    public function nonaktifkanMfa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kata_sandi' => ['required', 'string'],
        ]);

        $this->authService->nonaktifkanMfa($request->user(), $validated['kata_sandi'], $request->ip());

        return response()->json([
            'sukses' => true,
            'pesan' => 'MFA berhasil dinonaktifkan. Anda perlu mengaktifkan MFA kembali saat login berikutnya.',
        ]);
    }
}
