<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * AuthService sesuai Class Diagram (Gambar 6) & Sequence Diagram Login MFA (Gambar 5).
 */
class AuthService
{
    public const MAX_PERCOBAAN_GAGAL = 5;
    public const DURASI_KUNCI_MENIT = 15;

    private Google2FA $google2fa;

    public function __construct(
        private readonly AuditService $auditService
    ) {
        $this->google2fa = new Google2FA();
    }

    /**
     * Langkah 1 Login: verifikasi nama_pengguna & kata sandi (UC-01).
     */
    public function login(string $namaPengguna, string $kataSandi, ?string $ip = null): array
    {
        $user = User::query()->with('role')->where('nama_pengguna', $namaPengguna)->first();

        if (! $user) {
            $this->auditService->catat(null, 'LOGIN_GAGAL', 'users', null, 'GAGAL', $ip, 'ANONIM');
            throw new HttpException(401, 'Nama pengguna atau kata sandi tidak valid.');
        }

        if (! $user->status_aktif) {
            $this->auditService->catat($user, 'LOGIN_GAGAL', 'users', $user->id, 'GAGAL', $ip);
            throw new HttpException(403, 'Akun Anda telah dinonaktifkan. Hubungi Administrator.');
        }

        if ($user->sedangTerkunci()) {
            $this->auditService->catat($user, 'LOGIN_GAGAL', 'users', $user->id, 'GAGAL', $ip);
            $sisaMenit = max(1, (int) ceil(Carbon::now()->diffInSeconds($user->terkunci_hingga, false) / 60));
            throw new HttpException(423, "Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam {$sisaMenit} menit.");
        }

        if (! Hash::check($kataSandi, $user->password_hash)) {
            $this->catatKegagalanDanKunciJikaPerlu($user, 'LOGIN_GAGAL', $ip);
            if ($user->sedangTerkunci()) {
                throw new HttpException(423, 'Akun dikunci selama 15 menit setelah 5 kali percobaan login gagal.');
            }
            throw new HttpException(401, 'Nama pengguna atau kata sandi tidak valid.');
        }

        // Kredensial benar -> terbitkan token sementara menunggu MFA
        $abilities = $user->totp_enabled && $user->totp_secret
            ? ['mfa:pending']
            : ['mfa:setup'];

        $tempToken = $user->createToken(
            'mfa-temp-token',
            $abilities,
            Carbon::now()->addMinutes(10)
        )->plainTextToken;

        return [
            'butuh_mfa' => true,
            'mfa_setup_required' => ! ($user->totp_enabled && $user->totp_secret),
            'temp_token' => $tempToken,
            'user' => [
                'id' => $user->id,
                'nama_pengguna' => $user->nama_pengguna,
                'nama_lengkap' => $user->nama_lengkap,
                'peran' => $user->role?->nama_peran,
            ],
        ];
    }

    /**
     * Langkah 2 Login: verifikasi kode TOTP atau kode cadangan (UC-01).
     */
    public function verifikasiMfa(User $user, string $kode, ?string $ip = null): array
    {
        $user->loadMissing('role');

        if (! $user->status_aktif) {
            $this->auditService->catat($user, 'MFA_GAGAL', 'users', $user->id, 'GAGAL', $ip);
            throw new HttpException(403, 'Akun dinonaktifkan.');
        }

        if ($user->sedangTerkunci()) {
            $this->auditService->catat($user, 'MFA_GAGAL', 'users', $user->id, 'GAGAL', $ip);
            throw new HttpException(423, 'Akun sedang terkunci sementara.');
        }

        $kodeBersih = trim(str_replace([' ', '-'], '', $kode));
        $valid = false;
        $pakaiBackupCode = false;

        if ($user->totp_secret && preg_match('/^\d{6}$/', $kodeBersih)) {
            $valid = (bool) $this->google2fa->verifyKey($user->totp_secret, $kodeBersih, 1);
        }

        if (! $valid) {
            $pakaiBackupCode = $this->verifikasiDanHapusBackupCode($user, trim($kode));
            $valid = $pakaiBackupCode;
        }

        if (! $valid) {
            $this->catatKegagalanDanKunciJikaPerlu($user, 'MFA_GAGAL', $ip);
            if ($user->sedangTerkunci()) {
                $user->tokens()->delete();
                throw new HttpException(423, 'Akun dikunci selama 15 menit setelah 5 kali percobaan gagal.');
            }
            throw new HttpException(401, 'Kode MFA (TOTP / kode cadangan) tidak valid.');
        }

        // Berhasil -> reset hitungan gagal, hapus token sementara, buat token sesi aktif
        $user->percobaan_gagal = 0;
        $user->terkunci_hingga = null;
        $user->save();

        $user->currentAccessToken()?->delete();

        $expirationMinutes = (int) config('sanctum.expiration', 120);
        $expiresAt = $expirationMinutes > 0 ? Carbon::now()->addMinutes($expirationMinutes) : null;

        $token = $user->createToken('liasim-session', ['session:active'], $expiresAt)->plainTextToken;

        $this->auditService->catat(
            $user,
            $pakaiBackupCode ? 'LOGIN_BERHASIL_BACKUP' : 'LOGIN_BERHASIL',
            'users',
            $user->id,
            'BERHASIL',
            $ip
        );

        return [
            'token' => $token,
            'expires_at' => $expiresAt?->toIso8601String(),
            'user' => $this->formatUserProfile($user),
        ];
    }

    /**
     * Kunci akun selama 15 menit (FR-01.6, Sequence Diagram Gambar 5).
     */
    public function kunciAkun(User $user, ?string $ip = null): void
    {
        $user->terkunci_hingga = Carbon::now()->addMinutes(self::DURASI_KUNCI_MENIT);
        $user->save();

        $this->auditService->catat($user, 'AKUN_DIKUNCI', 'users', $user->id, 'GAGAL', $ip);
    }

    /**
     * Siapkan rahasia TOTP & QR code SVG untuk aktivasi MFA.
     */
    public function siapkanMfa(User $user): array
    {
        $secret = $this->google2fa->generateSecretKey(32);
        $user->totp_secret = $secret;
        $user->save();

        $otpauthUrl = $this->google2fa->getQRCodeUrl(
            'LI-ASIM',
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(220),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($otpauthUrl);

        return [
            'secret' => $secret,
            'otpauth_url' => $otpauthUrl,
            'qr_svg' => $qrSvg,
        ];
    }

    /**
     * Konfirmasi aktivasi MFA dengan kode TOTP pertama dan hasilkan 8 kode cadangan.
     */
    public function aktifkanMfa(User $user, string $kode, ?string $ip = null): array
    {
        if (! $user->totp_secret) {
            throw new HttpException(422, 'Rahasia TOTP belum disiapkan. Jalankan setup MFA terlebih dahulu.');
        }

        $kodeBersih = trim(str_replace(' ', '', $kode));
        if (! $this->google2fa->verifyKey($user->totp_secret, $kodeBersih, 1)) {
            $this->auditService->catat($user, 'MFA_AKTIVASI_GAGAL', 'users', $user->id, 'GAGAL', $ip);
            throw new HttpException(422, 'Kode TOTP tidak cocok. Pastikan waktu perangkat Anda sinkron.');
        }

        $plainCodes = [];
        $hashedCodes = [];
        for ($i = 0; $i < 8; $i++) {
            $code = strtoupper(Str::random(4) . '-' . Str::random(4));
            $plainCodes[] = $code;
            $hashedCodes[] = Hash::make($code);
        }

        $user->totp_enabled = true;
        $user->mfa_backup_codes = $hashedCodes;
        $user->percobaan_gagal = 0;
        $user->terkunci_hingga = null;
        $user->save();

        $this->auditService->catat($user, 'MFA_DIAKTIFKAN', 'users', $user->id, 'BERHASIL', $ip);

        // Jika masih memakai token mfa:setup, naikkan ke token sesi aktif
        $token = null;
        if ($user->currentAccessToken()?->can('mfa:setup')) {
            $user->currentAccessToken()->delete();
            $expirationMinutes = (int) config('sanctum.expiration', 120);
            $expiresAt = $expirationMinutes > 0 ? Carbon::now()->addMinutes($expirationMinutes) : null;
            $token = $user->createToken('liasim-session', ['session:active'], $expiresAt)->plainTextToken;
        }

        return [
            'mfa_aktif' => true,
            'backup_codes' => $plainCodes,
            'token' => $token,
            'user' => $this->formatUserProfile($user->load('role')),
        ];
    }

    /**
     * Nonaktifkan MFA (memerlukan verifikasi kata sandi saat ini).
     */
    public function nonaktifkanMfa(User $user, string $kataSandi, ?string $ip = null): void
    {
        if (! Hash::check($kataSandi, $user->password_hash)) {
            $this->auditService->catat($user, 'MFA_NONAKTIF_GAGAL', 'users', $user->id, 'GAGAL', $ip);
            throw new HttpException(401, 'Kata sandi saat ini tidak sesuai.');
        }

        $user->totp_enabled = false;
        $user->totp_secret = null;
        $user->mfa_backup_codes = null;
        $user->save();

        $this->auditService->catat($user, 'MFA_DINONAKTIFKAN', 'users', $user->id, 'BERHASIL', $ip);
    }

    public function logout(User $user, ?string $ip = null): void
    {
        $this->auditService->catat($user, 'LOGOUT', 'users', $user->id, 'BERHASIL', $ip);
        $user->currentAccessToken()?->delete();
    }

    public function formatUserProfile(User $user): array
    {
        $user->loadMissing('role');

        return [
            'id' => $user->id,
            'nama_pengguna' => $user->nama_pengguna,
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'peran' => $user->role?->nama_peran,
            'deskripsi_peran' => $user->role?->deskripsi,
            'hak_akses' => $user->role?->getHakAkses() ?? [],
            'totp_enabled' => (bool) $user->totp_enabled,
            'status_aktif' => (bool) $user->status_aktif,
            'dibuat_pada' => $user->dibuat_pada?->toIso8601String(),
        ];
    }

    private function catatKegagalanDanKunciJikaPerlu(User $user, string $aksi, ?string $ip): void
    {
        $user->percobaan_gagal = (int) $user->percobaan_gagal + 1;
        $user->save();

        $this->auditService->catat($user, $aksi, 'users', $user->id, 'GAGAL', $ip);

        if ($user->percobaan_gagal >= self::MAX_PERCOBAAN_GAGAL) {
            $this->kunciAkun($user, $ip);
        }
    }

    private function verifikasiDanHapusBackupCode(User $user, string $kode): bool
    {
        $codes = $user->mfa_backup_codes ?? [];
        if (! is_array($codes) || empty($codes)) {
            return false;
        }

        $normalized = strtoupper($kode);
        foreach ($codes as $idx => $hashed) {
            if (Hash::check($normalized, $hashed)) {
                unset($codes[$idx]);
                $user->mfa_backup_codes = array_values($codes);
                $user->save();

                return true;
            }
        }

        return false;
    }
}
