<?php

namespace Tests\Feature;

use App\Enums\StatusPermohonan;
use App\Models\AuditLog;
use App\Models\Permohonan;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(UserSeeder::class);
    }

    private function actAs(string $username): User
    {
        $user = User::query()->with('role')->where('nama_pengguna', $username)->firstOrFail();
        Sanctum::actingAs($user, ['session:active']);

        return $user;
    }

    public function test_rbac_admin_tidak_boleh_membuat_atau_menyetujui_permohonan(): void
    {
        $pemohon = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $p = Permohonan::create([
            'pemohon_id' => $pemohon->id,
            'instansi' => 'Unit Simulasi Siber A',
            'jenis_perkara' => 'Uji RBAC',
            'nomor_perkara' => 'SIM-RBAC-001',
            'pengenal_sasaran' => 'SIM-TGT-001',
            'alasan' => 'Pengujian pembatasan hak akses admin pada persetujuan.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'SEDANG',
            'status' => StatusPermohonan::MENUNGGU_L1->value,
        ]);

        $this->actAs('admin');

        $this->postJson("/api/v1/permohonan/{$p->id}/persetujuan-l1", [
            'keputusan' => 'SETUJU',
            'alasan' => 'Admin mencoba menyetujui',
        ])->assertStatus(403);

        $this->postJson('/api/v1/permohonan', [
            'instansi' => 'Unit X',
            'jenis_perkara' => 'Perkara X',
            'nomor_perkara' => 'SIM-01',
            'pengenal_sasaran' => 'TGT-01',
            'alasan' => 'Admin tidak boleh membuat permohonan',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-15',
            'urgensi' => 'RENDAH',
        ])->assertStatus(403);

        // Admin boleh mengelola pengguna (UC-02) dan laporan (UC-12)
        $this->getJson('/api/v1/users')->assertOk();
        $this->getJson('/api/v1/laporan')->assertOk();

        $this->assertTrue(AuditLog::query()->where('aksi', 'AKSES_DITOLAK')->where('hasil', 'GAGAL')->exists());
    }

    public function test_rbac_auditor_hanya_baca(): void
    {
        $this->actAs('auditor1');

        $this->getJson('/api/v1/audit-log')->assertOk();
        $this->getJson('/api/v1/riwayat-perubahan')->assertOk();
        $this->getJson('/api/v1/laporan')->assertOk();

        // Auditor ditolak membuat user atau permohonan
        $this->postJson('/api/v1/users', [
            'nama_pengguna' => 'baru',
            'nama_lengkap' => 'Baru',
            'email' => 'baru@liasim.sim',
            'kata_sandi' => 'Password123!',
            'role_id' => 2,
        ])->assertStatus(403);
    }

    public function test_idor_pemohon_tidak_boleh_mengakses_permohonan_pemohon_lain(): void
    {
        $pemohon1 = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $p = Permohonan::create([
            'pemohon_id' => $pemohon1->id,
            'instansi' => 'Unit Simulasi A',
            'jenis_perkara' => 'Uji IDOR',
            'nomor_perkara' => 'SIM-IDOR-001',
            'pengenal_sasaran' => 'SIM-TGT-IDOR',
            'alasan' => 'Pengujian proteksi IDOR antar pemohon.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'TINGGI',
            'status' => StatusPermohonan::DRAFT->value,
        ]);

        $this->actAs('pemohon2');
        $this->getJson("/api/v1/permohonan/{$p->id}")->assertStatus(403);
        $this->putJson("/api/v1/permohonan/{$p->id}", ['urgensi' => 'RENDAH'])->assertStatus(403);
    }

    public function test_validasi_unggah_dokumen_aman_tipe_dan_ukuran(): void
    {
        Storage::fake('local');
        $pemohon1 = $this->actAs('pemohon1');

        $p = Permohonan::create([
            'pemohon_id' => $pemohon1->id,
            'instansi' => 'Unit Simulasi A',
            'jenis_perkara' => 'Uji Upload',
            'nomor_perkara' => 'SIM-UPL-001',
            'pengenal_sasaran' => 'SIM-TGT-UPL',
            'alasan' => 'Pengujian validasi unggah dokumen aman.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'SEDANG',
            'status' => StatusPermohonan::DRAFT->value,
        ]);

        // File berbahaya (.php) ditolak 422
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');
        $this->postJson("/api/v1/permohonan/{$p->id}/dokumen", ['berkas' => $badFile])
            ->assertStatus(422);

        // File terlalu besar (> 5 MB) ditolak 422
        $tooBig = UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf');
        $this->postJson("/api/v1/permohonan/{$p->id}/dokumen", ['berkas' => $tooBig])
            ->assertStatus(422);

        // File PDF valid diterima dan disimpan dengan nama acak di storage lokal non-publik
        $validPdf = UploadedFile::fake()->create('surat_simulasi.pdf', 100, 'application/pdf');
        $res = $this->postJson("/api/v1/permohonan/{$p->id}/dokumen", ['berkas' => $validPdf]);
        $res->assertStatus(201);
        $storedPath = $res->json('data.path');
        $this->assertStringStartsWith('dokumen/', $storedPath);
        Storage::disk('local')->assertExists($storedPath);
    }

    public function test_sql_injection_payload_aman_dan_security_headers_terpasang(): void
    {
        $this->actAs('auditor1');
        $res = $this->getJson("/api/v1/permohonan?q=' OR '1'='1; DROP TABLE permohonan;--");
        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }
}
