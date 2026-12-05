<?php

namespace App\Modules\TenantManagement\Services;

use App\Models\DetailPemesananTenant;
use App\Models\KomisiPlatform;
use App\Models\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TenantCommissionSuspensionService
{
    /**
     * Terapkan aturan penangguhan per tanggal 1 setiap bulan:
     * Semua tenant aktif ('verified') ditangguhkan ('ditangguhkan') sampai menyetor komisi,
     * KECUALI tenant yang tidak memiliki data komisi yang harus disetor.
     */
    public function enforceFirstOfMonthPolicy(?CarbonInterface $date = null, bool $force = false): array
    {
        $now = $date ?? now();

        if (! $force && $now->day !== 1) {
            return ['executed' => false, 'suspended_count' => 0, 'exempted_count' => 0];
        }

        $lockKey = 'mirrorcam:monthly-commission-suspension:'.$now->format('Y-m');

        if (! $force && ! Cache::add($lockKey, true, now()->endOfMonth())) {
            return ['executed' => false, 'suspended_count' => 0, 'exempted_count' => 0];
        }

        $suspendedCount = 0;
        $exemptedCount = 0;

        $activeTenants = Tenant::query()
            ->whereIn(DB::raw('LOWER(status_mitra)'), ['verified', 'aktif', 'official'])
            ->get();

        foreach ($activeTenants as $tenant) {
            if ($this->hasUnpaidCommission($tenant)) {
                $tenant->update(['status_mitra' => 'ditangguhkan']);
                $suspendedCount++;
            } else {
                $exemptedCount++;
            }
        }

        return [
            'executed' => true,
            'suspended_count' => $suspendedCount,
            'exempted_count' => $exemptedCount,
        ];
    }

    /**
     * Cek apakah tenant memiliki tanggungan komisi yang belum disetor/lunas.
     */
    public function hasUnpaidCommission(Tenant $tenant): bool
    {
        $bookingIds = DetailPemesananTenant::query()
            ->where('id_tenant', $tenant->id_tenant)
            ->pluck('id_pemesanan');

        if ($bookingIds->isEmpty()) {
            return false;
        }

        return KomisiPlatform::query()
            ->whereIn('id_pemesanan', $bookingIds)
            ->where('total_komisi', '>', 0)
            ->where(function ($query): void {
                $query->whereNull('status_komisi')
                    ->orWhereRaw('LOWER(status_komisi) NOT IN (?, ?)', ['lunas', 'selesai']);
            })
            ->exists();
    }

    /**
     * Aktifkan kembali tenant yang ditangguhkan setelah seluruh tanggungan komisi disetor.
     */
    public function restoreTenantIfCommissionSettled(Tenant $tenant): bool
    {
        if (strtolower((string) $tenant->status_mitra) !== 'ditangguhkan') {
            return false;
        }

        if ($this->hasUnpaidCommission($tenant)) {
            return false;
        }

        $tenant->update(['status_mitra' => 'verified']);

        return true;
    }
}
