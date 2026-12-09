<?php

namespace Tests\Feature;

use App\Enums\StatusPermohonan;
use App\Models\Permohonan;
use App\Models\Persetujuan;
use App\Models\RiwayatPerubahan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DatabaseIntegrityAndAuditChainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(UserSeeder::class);
    }

    private function assertSqlRejected(callable $fn, string $expectedSubstring): void
    {
        $rejected = false;
        try {
            // Savepoint agar transaksi RefreshDatabase PostgreSQL tidak abort setelah error yang memang diharapkan
            DB::transaction($fn);
        } catch (QueryException $e) {
            $rejected = str_contains(strtolower($e->getMessage()), strtolower($expectedSubstring));
        }

        $this->assertTrue($rejected, "Query seharusnya ditolak trigger dengan pesan mengandung '{$expectedSubstring}'");
    }

    public function test_trigger_postgresql_menolak_update_delete_truncate_pada_audit_log(): void
    {
        $user = User::query()->with('role')->where('nama_pengguna', 'admin')->first();
        $audit = app(AuditService::class);
        $log = $audit->catat($user, 'UJI_TRIGGER', 'audit_log', null, 'BERHASIL', '127.0.0.1');

        $this->assertSqlRejected(
            fn () => DB::statement("UPDATE audit_log SET aksi = 'DIUBAH' WHERE id = ?", [$log->id]),
            'append-only'
        );

        $this->assertSqlRejected(
            fn () => DB::statement('DELETE FROM audit_log WHERE id = ?', [$log->id]),
            'append-only'
        );

        $this->assertSqlRejected(
            fn () => DB::statement('TRUNCATE TABLE audit_log'),
            'append-only'
        );
    }

    public function test_trigger_postgresql_menolak_hapus_permohonan_dan_ubah_append_only(): void
    {
        $pemohon = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $l1 = User::query()->where('nama_pengguna', 'penyetuju_l1_a')->first();

        $p = Permohonan::create([
            'pemohon_id' => $pemohon->id,
            'instansi' => 'Unit Simulasi A',
            'jenis_perkara' => 'Uji Trigger',
            'nomor_perkara' => 'SIM-TRG-001',
            'pengenal_sasaran' => 'SIM-TGT-TRG',
            'alasan' => 'Pengujian trigger integritas basis data.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'SEDANG',
            'status' => StatusPermohonan::MENUNGGU_L1->value,
        ]);

        // 1. DELETE permohonan ditolak (BR-03)
        $this->assertSqlRejected(
            fn () => DB::statement('DELETE FROM permohonan WHERE id = ?', [$p->id]),
            'BR-03'
        );

        // 2. persetujuan append-only
        $per = Persetujuan::create([
            'permohonan_id' => $p->id,
            'level' => 1,
            'penyetuju_id' => $l1->id,
            'keputusan' => 'SETUJU',
            'alasan' => 'Alasan sah',
        ]);
        $this->assertSqlRejected(
            fn () => DB::statement("UPDATE persetujuan SET keputusan = 'TOLAK' WHERE id = ?", [$per->id]),
            'append-only'
        );

        // 3. riwayat_status append-only
        $rs = RiwayatStatus::create([
            'permohonan_id' => $p->id,
            'status_lama' => 'DRAFT',
            'status_baru' => 'DIAJUKAN',
            'pelaku_id' => $pemohon->id,
            'alasan' => 'Ajukan',
        ]);
        $this->assertSqlRejected(
            fn () => DB::statement('DELETE FROM riwayat_status WHERE id = ?', [$rs->id]),
            'append-only'
        );

        // 4. riwayat_perubahan append-only
        $rp = RiwayatPerubahan::create([
            'tabel' => 'permohonan',
            'record_id' => $p->id,
            'kolom' => 'urgensi',
            'nilai_lama' => 'RENDAH',
            'nilai_baru' => 'SEDANG',
            'pelaku_id' => $pemohon->id,
        ]);
        $this->assertSqlRejected(
            fn () => DB::statement("UPDATE riwayat_perubahan SET nilai_baru = 'TINGGI' WHERE id = ?", [$rp->id]),
            'append-only'
        );
    }

    public function test_verifikasi_rantai_hash_valid_dan_mendeteksi_manipulasi(): void
    {
        $auditor = User::query()->with('role')->where('nama_pengguna', 'auditor1')->first();
        $audit = app(AuditService::class);

        $audit->catat($auditor, 'AKSI_1', 'permohonan', 1, 'BERHASIL', '127.0.0.1');
        $log2 = $audit->catat($auditor, 'AKSI_2', 'permohonan', 1, 'BERHASIL', '127.0.0.1');
        $audit->catat($auditor, 'AKSI_3', 'permohonan', 1, 'BERHASIL', '127.0.0.1');

        // Normal -> valid 100%
        Sanctum::actingAs($auditor, ['session:active']);
        $this->postJson('/api/v1/audit-log/verifikasi-rantai')
            ->assertOk()
            ->assertJsonPath('data.valid', true);

        // Simulasi manipulasi langsung di DB (menonaktifkan trigger sementara untuk uji deteksi)
        DB::statement('ALTER TABLE audit_log DISABLE TRIGGER trg_audit_log_no_update_delete');
        DB::statement("UPDATE audit_log SET aksi = 'AKSI_DIMANIPULASI' WHERE id = ?", [$log2->id]);
        DB::statement('ALTER TABLE audit_log ENABLE TRIGGER trg_audit_log_no_update_delete');

        // Verifikasi WAJIB mendeteksi manipulasi!
        $res = $this->postJson('/api/v1/audit-log/verifikasi-rantai')->assertOk();
        $this->assertFalse($res->json('data.valid'));
        $this->assertNotEmpty($res->json('data.baris_rusak'));
        $this->assertEquals($log2->id, $res->json('data.baris_rusak.0.id'));
    }
}
