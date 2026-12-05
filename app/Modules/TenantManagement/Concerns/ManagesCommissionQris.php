<?php

namespace App\Modules\TenantManagement\Concerns;

use App\Models\DetailPemesananTenant;
use App\Models\KomisiPlatform;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * @mixin \Livewire\Component
 */
trait ManagesCommissionQris
{
    abstract protected function tenant(): ?Tenant;

    public function confirmCommissionPayment(): void
    {
        $tenant = $this->tenant();

        if (! $tenant) {
            return;
        }

        $bookingIds = DetailPemesananTenant::query()
            ->where('id_tenant', $tenant->id_tenant)
            ->pluck('id_pemesanan');

        $unpaidCommissions = KomisiPlatform::query()
            ->whereIn('id_pemesanan', $bookingIds)
            ->where(function ($query): void {
                $query->whereNull('status_komisi')
                    ->orWhereRaw('LOWER(status_komisi) != ?', ['lunas']);
            })
            ->get();

        if ($unpaidCommissions->isEmpty()) {
            session()->flash('status', 'Tidak ada tagihan komisi yang perlu dibayar.');

            return;
        }

        $reference = 'TRF-KOM-'.$tenant->id_tenant.'-'.now()->format('YmdHis');

        DB::transaction(function () use ($unpaidCommissions, $reference): void {
            foreach ($unpaidCommissions as $komisi) {
                $komisi->update([
                    'status_komisi' => 'Lunas',
                    'metode_pembayaran' => 'Transfer Bank',
                    'referensi_pembayaran' => $reference,
                    'paid_at' => now(),
                ]);
            }
        });

        unset($this->dashboard);

        session()->flash('status', 'Setoran komisi melalui Transfer Bank berhasil dikonfirmasi (Ref: '.$reference.').');
    }
}
