<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaporanExportAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ekspor_laporan_csv_dan_pdf_berhasil(): void
    {
        $auditor = User::query()->with('role')->where('nama_pengguna', 'auditor1')->firstOrFail();
        Sanctum::actingAs($auditor, ['session:active']);

        $csv = $this->get('/api/v1/laporan/ekspor?format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));

        $pdf = $this->get('/api/v1/laporan/ekspor?format=pdf');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
    }

    public function test_kinerja_endpoint_utama_di_bawah_3_detik(): void
    {
        $auditor = User::query()->with('role')->where('nama_pengguna', 'auditor1')->firstOrFail();
        Sanctum::actingAs($auditor, ['session:active']);

        $endpoints = [
            '/api/v1/dashboard',
            '/api/v1/permohonan',
            '/api/v1/audit-log',
            '/api/v1/riwayat-perubahan',
            '/api/v1/laporan',
        ];

        foreach ($endpoints as $ep) {
            $start = microtime(true);
            $this->getJson($ep)->assertOk();
            $elapsedMs = (microtime(true) - $start) * 1000;
            $this->assertLessThan(3000, $elapsedMs, "Endpoint {$ep} melebihi batas 3000 ms ({$elapsedMs} ms)");
        }
    }
}
