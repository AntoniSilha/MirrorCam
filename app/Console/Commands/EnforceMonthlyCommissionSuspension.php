<?php

namespace App\Console\Commands;

use App\Modules\TenantManagement\Services\TenantCommissionSuspensionService;
use Illuminate\Console\Command;

class EnforceMonthlyCommissionSuspension extends Command
{
    protected $signature = 'tenant:enforce-monthly-commission-suspension {--force : Jalankan simulasi pengecekan tanpa menunggu tanggal 1}';

    protected $description = 'Tangguhkan tenant per tanggal 1 sampai menyetor komisi (kecuali tenant tanpa tanggungan komisi)';

    public function handle(TenantCommissionSuspensionService $service): int
    {
        $result = $service->enforceFirstOfMonthPolicy(force: (bool) $this->option('force'));

        if (! $result['executed']) {
            $this->info('Bukan tanggal 1 atau kebijakan bulan ini sudah dijalankan.');

            return self::SUCCESS;
        }

        $this->info("Selesai: {$result['suspended_count']} tenant ditangguhkan, {$result['exempted_count']} tenant dikecualikan (tanpa tanggungan komisi).");

        return self::SUCCESS;
    }
}
