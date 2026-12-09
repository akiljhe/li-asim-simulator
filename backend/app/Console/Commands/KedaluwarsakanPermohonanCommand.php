<?php

namespace App\Console\Commands;

use App\Services\WorkflowService;
use Illuminate\Console\Command;

class KedaluwarsakanPermohonanCommand extends Command
{
    protected $signature = 'liasim:kedaluwarsakan';

    protected $description = 'Menandai permohonan MENUNGGU_L1/MENUNGGU_L2 lebih dari 7 hari menjadi KEDALUWARSA (FR-04.5)';

    public function handle(WorkflowService $workflowService): int
    {
        $jumlah = $workflowService->kedaluwarsakan();
        $this->info("Proses kedaluwarsa selesai. Jumlah permohonan dikedaluwarsakan: {$jumlah}.");

        return self::SUCCESS;
    }
}
