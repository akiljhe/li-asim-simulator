<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthMfaLockoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(UserSeeder::class);
    }

    public function test_login_dua_langkah_mfa_totp_berhasil_dan_tercatat_audit(): void
    {
        $res1 = $this->postJson('/api/v1/auth/login', [
            'nama_pengguna' => 'pemohon1',
            'kata_sandi' => UserSeeder::DEMO_PASSWORD,
        ]);

        $res1->assertOk()->assertJsonPath('data.butuh_mfa', true);
        $tempToken = $res1->json('data.temp_token');

        // Token sementara tidak boleh dipakai mengakses endpoint utama sebelum MFA selesai
        $this->withHeader('Authorization', "Bearer {$tempToken}")
            ->getJson('/api/v1/dashboard')
            ->assertStatus(403);

        $totp = (new Google2FA())->getCurrentOtp(UserSeeder::DEMO_TOTP_SECRET);

        $res2 = $this->withHeader('Authorization', "Bearer {$tempToken}")
            ->postJson('/api/v1/auth/mfa/verifikasi', ['kode' => $totp]);

        $res2->assertOk()->assertJsonPath('data.user.peran', 'PEMOHON');
        $sessionToken = $res2->json('data.token');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$sessionToken}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.nama_pengguna', 'pemohon1');

        $this->assertTrue(
            AuditLog::query()->where('aksi', 'LOGIN_BERHASIL')->where('hasil', 'BERHASIL')->exists()
        );
    }

    public function test_login_gagal_5_kali_mengunci_akun_15_menit(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'nama_pengguna' => 'pemohon1',
                'kata_sandi' => 'SalahPassword!',
            ])->assertStatus(401);
        }

        // Percobaan ke-5 mengunci akun (HTTP 423)
        $this->postJson('/api/v1/auth/login', [
            'nama_pengguna' => 'pemohon1',
            'kata_sandi' => 'SalahPassword!',
        ])->assertStatus(423);

        $user = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $this->assertEquals(5, $user->percobaan_gagal);
        $this->assertNotNull($user->terkunci_hingga);
        $this->assertTrue($user->terkunci_hingga->isFuture());

        // Meskipun memasukkan password benar saat terkunci, tetap ditolak 423
        $this->postJson('/api/v1/auth/login', [
            'nama_pengguna' => 'pemohon1',
            'kata_sandi' => UserSeeder::DEMO_PASSWORD,
        ])->assertStatus(423);

        $this->assertTrue(
            AuditLog::query()->where('aksi', 'AKUN_DIKUNCI')->where('hasil', 'GAGAL')->exists()
        );
    }

    public function test_login_pengguna_tak_dikenal_dicatat_dengan_user_id_null(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'nama_pengguna' => 'tidak_ada_user',
            'kata_sandi' => 'Password123!',
        ])->assertStatus(401);

        $log = AuditLog::query()->where('aksi', 'LOGIN_GAGAL')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->user_id);
        $this->assertEquals('GAGAL', $log->hasil);
    }

    public function test_login_dengan_kode_cadangan_hanya_sekali_pakai(): void
    {
        $res1 = $this->postJson('/api/v1/auth/login', [
            'nama_pengguna' => 'auditor1',
            'kata_sandi' => UserSeeder::DEMO_PASSWORD,
        ]);
        $tempToken = $res1->json('data.temp_token');

        $this->withHeader('Authorization', "Bearer {$tempToken}")
            ->postJson('/api/v1/auth/mfa/verifikasi', ['kode' => 'DEMO-1001'])
            ->assertOk();

        // Login ulang dan coba pakai DEMO-1001 lagi -> harus gagal
        $res2 = $this->postJson('/api/v1/auth/login', [
            'nama_pengguna' => 'auditor1',
            'kata_sandi' => UserSeeder::DEMO_PASSWORD,
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $res2->json('data.temp_token'))
            ->postJson('/api/v1/auth/mfa/verifikasi', ['kode' => 'DEMO-1001'])
            ->assertStatus(401);
    }
}
