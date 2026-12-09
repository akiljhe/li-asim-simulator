<?php

namespace Tests\Feature;

use App\Enums\StatusPermohonan;
use App\Models\AuditLog;
use App\Models\Permohonan;
use App\Models\Persetujuan;
use App\Models\RiwayatPerubahan;
use App\Models\RiwayatStatus;
use App\Models\Role;
use App\Models\User;
use App\Services\WorkflowService;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class WorkflowStateMachineSoDTest extends TestCase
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

    public function test_alur_lengkap_draft_sampai_disetujui_dengan_pengembalian(): void
    {
        // 1. Pemohon buat DRAFT
        $this->actAs('pemohon1');
        $create = $this->postJson('/api/v1/permohonan', [
            'instansi' => 'Unit Simulasi Siber A',
            'jenis_perkara' => 'Tindak Pidana Siber (Simulasi)',
            'nomor_perkara' => 'SIM-E2E-001',
            'pengenal_sasaran' => 'SIM-TGT-E2E',
            'alasan' => 'Pengujian alur end-to-end LI-ASIM dari DRAFT sampai DISETUJUI.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-25',
            'urgensi' => 'TINGGI',
        ])->assertStatus(201);

        $id = $create->json('data.id');
        $this->assertMatchesRegularExpression('/^LI-\d{4}-\d{4}$/', $create->json('data.nomor'));

        // 2. Pemohon ubah -> cek riwayat_perubahan
        $this->putJson("/api/v1/permohonan/{$id}", ['urgensi' => 'SEDANG'])->assertOk();
        $this->assertTrue(
            RiwayatPerubahan::query()->where('tabel', 'permohonan')->where('record_id', $id)->where('kolom', 'urgensi')->exists()
        );

        // 3. Pemohon ajukan (DRAFT -> DIAJUKAN)
        $this->postJson("/api/v1/permohonan/{$id}/ajukan")->assertOk();

        // 4. Pemeriksa mulai pemeriksaan (DIAJUKAN -> PEMERIKSAAN_DOKUMEN) lalu kembalikan (DIKEMBALIKAN)
        $this->actAs('pemeriksa1');
        $this->postJson("/api/v1/permohonan/{$id}/pemeriksaan/mulai")->assertOk();
        $this->postJson("/api/v1/permohonan/{$id}/pemeriksaan/kembalikan", [
            'catatan' => 'Lampiran surat penetapan simulasi belum lengkap.',
        ])->assertOk()->assertJsonPath('data.status', 'DIKEMBALIKAN');

        // 5. Pemohon ajukan ulang (DIKEMBALIKAN -> DIAJUKAN)
        $this->actAs('pemohon1');
        $this->postJson("/api/v1/permohonan/{$id}/ajukan-ulang")->assertOk()->assertJsonPath('data.status', 'DIAJUKAN');

        // 6. Pemeriksa mulai lagi, lengkapi semua checklist -> MENUNGGU_L1
        $this->actAs('pemeriksa1');
        $mulai = $this->postJson("/api/v1/permohonan/{$id}/pemeriksaan/mulai")->assertOk();
        $items = collect($mulai->json('data.checklist_items'))
            ->map(fn ($i) => ['id' => $i['id'], 'lengkap' => true, 'catatan' => 'Sesuai'])
            ->all();

        $this->putJson("/api/v1/permohonan/{$id}/checklist", ['items' => $items])->assertOk();
        $this->postJson("/api/v1/permohonan/{$id}/pemeriksaan/lengkap")->assertOk()
            ->assertJsonPath('data.status', 'MENUNGGU_L1');

        // 7. Penyetuju L1 alasan kosong ditolak 422 (BR-04)
        $this->actAs('penyetuju_l1_a');
        $this->postJson("/api/v1/permohonan/{$id}/persetujuan-l1", [
            'keputusan' => 'SETUJU',
            'alasan' => '',
        ])->assertStatus(422);

        // Penyetuju L1 setuju -> MENUNGGU_L2
        $this->postJson("/api/v1/permohonan/{$id}/persetujuan-l1", [
            'keputusan' => 'SETUJU',
            'alasan' => 'Dokumen dan urgensi memenuhi syarat simulasi Level 1.',
        ])->assertOk()->assertJsonPath('data.status', 'MENUNGGU_L2');

        // 8. Penyetuju L2 setuju -> DISETUJUI
        $this->actAs('penyetuju_l2_a');
        $this->postJson("/api/v1/permohonan/{$id}/persetujuan-l2", [
            'keputusan' => 'SETUJU',
            'alasan' => 'Disetujui pada tahap akhir Level 2.',
        ])->assertOk()->assertJsonPath('data.status', 'DISETUJUI');

        $this->assertEquals(2, Persetujuan::query()->where('permohonan_id', $id)->count());
        $this->assertGreaterThanOrEqual(7, RiwayatStatus::query()->where('permohonan_id', $id)->count());
    }

    public function test_separation_of_duties_menolak_penyetuju_l1_merangkap_l2(): void
    {
        $pemohon = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $p = Permohonan::create([
            'pemohon_id' => $pemohon->id,
            'instansi' => 'Unit Simulasi Siber A',
            'jenis_perkara' => 'Uji SoD',
            'nomor_perkara' => 'SIM-SOD-001',
            'pengenal_sasaran' => 'SIM-TGT-SOD',
            'alasan' => 'Pengujian Separation of Duties antara L1 dan L2.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'TINGGI',
            'status' => StatusPermohonan::MENUNGGU_L1->value,
        ]);

        // penyetuju_l1_a menyetujui L1
        $l1 = $this->actAs('penyetuju_l1_a');
        $this->postJson("/api/v1/permohonan/{$p->id}/persetujuan-l1", [
            'keputusan' => 'SETUJU',
            'alasan' => 'Setuju tahap 1',
        ])->assertOk();

        // Simulasikan admin mengubah peran orang yang sama menjadi PENYETUJU_L2
        $roleL2 = Role::query()->where('nama_peran', 'PENYETUJU_L2')->first();
        $l1->role_id = $roleL2->id;
        $l1->save();
        $l1->refresh()->load('role');
        Sanctum::actingAs($l1, ['session:active']);

        // Orang yang sama mencoba menyetujui L2 -> WAJIB DITOLAK 403 (BR-02) dan dicatat di audit_log
        $this->postJson("/api/v1/permohonan/{$p->id}/persetujuan-l2", [
            'keputusan' => 'SETUJU',
            'alasan' => 'Mencoba merangkap L2',
        ])->assertStatus(403);

        $this->assertTrue(
            AuditLog::query()->where('user_id', $l1->id)->where('aksi', 'AKSES_DITOLAK')->where('hasil', 'GAGAL')->exists()
        );
    }

    public function test_transisi_status_ilegal_ditolak_dan_dicatat(): void
    {
        $pemohon = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $p = Permohonan::create([
            'pemohon_id' => $pemohon->id,
            'instansi' => 'Unit Simulasi A',
            'jenis_perkara' => 'Uji State Machine',
            'nomor_perkara' => 'SIM-SM-001',
            'pengenal_sasaran' => 'SIM-TGT-SM',
            'alasan' => 'Pengujian penolakan transisi ilegal.',
            'tgl_mulai' => '2026-12-10',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'SEDANG',
            'status' => StatusPermohonan::DRAFT->value,
        ]);

        $workflow = app(WorkflowService::class);
        try {
            $workflow->transisi($p, StatusPermohonan::DISETUJUI, $pemohon, 'Lompat ilegal');
            $this->fail('Seharusnya melempar HttpException 422');
        } catch (HttpException $e) {
            $this->assertEquals(422, $e->getStatusCode());
        }

        $this->assertTrue(
            AuditLog::query()->where('aksi', 'TRANSISI_ILEGAL')->where('hasil', 'GAGAL')->exists()
        );
    }

    public function test_kedaluwarsa_otomatis_7_hari_melalui_artisan_command(): void
    {
        $pemohon = User::query()->where('nama_pengguna', 'pemohon1')->first();
        $pLama = Permohonan::create([
            'pemohon_id' => $pemohon->id,
            'instansi' => 'Unit Simulasi B',
            'jenis_perkara' => 'Uji Kedaluwarsa',
            'nomor_perkara' => 'SIM-EXP-001',
            'pengenal_sasaran' => 'SIM-TGT-EXP',
            'alasan' => 'Pengujian kedaluwarsa otomatis lebih dari 7 hari.',
            'tgl_mulai' => '2026-12-01',
            'tgl_selesai' => '2026-12-20',
            'urgensi' => 'SEDANG',
            'status' => StatusPermohonan::MENUNGGU_L1->value,
        ]);
        // Set diubah_pada 8 hari yang lalu
        \Illuminate\Support\Facades\DB::table('permohonan')
            ->where('id', $pLama->id)
            ->update(['diubah_pada' => Carbon::now('UTC')->subDays(8)]);

        Artisan::call('liasim:kedaluwarsakan');

        $pLama->refresh();
        $this->assertEquals(StatusPermohonan::KEDALUWARSA, $pLama->status);

        $riwayat = RiwayatStatus::query()->where('permohonan_id', $pLama->id)->latest('id')->first();
        $this->assertNull($riwayat->pelaku_id);
        $this->assertEquals(StatusPermohonan::KEDALUWARSA, $riwayat->status_baru);
    }
}
