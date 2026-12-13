<?php

namespace App\Livewire\SuperAdmin;

use App\Services\SuperAdmin\TenantApprovalService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TenantManagement extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'all';

    #[Url(as: 'search')]
    public string $search = '';

    #[Url(as: 'city')]
    public string $city = '';

    public bool $suspendModalOpen = false;

    public ?int $suspendTenantId = null;

    public string $suspendTenantName = '';

    public string $suspendReason = '';

    /**
     * @return array<string, mixed>
     */
    public function kpi(): array
    {
        return app(TenantApprovalService::class)->getKpiMetrics();
    }

    /**
     * @return array<string, mixed>
     */
    public function tenantData(): array
    {
        return app(TenantApprovalService::class)->getTenants([
            'tab' => $this->tab,
            'search' => $this->search,
            'city' => $this->city,
        ], 10, $this->getPage());
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['all', 'menunggu_validasi', 'mitra_aktif', 'ditangguhkan'], true)) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCity(): void
    {
        $this->resetPage();
    }

    public function approve(int $id): void
    {
        $tenant = app(TenantApprovalService::class)->approveTenant($id);
        $this->refreshData();

        session()->flash('status', "Mitra #TNT-{$tenant->id_tenant} ({$tenant->nama_toko}) berhasil disetujui dan berstatus aktif.");
    }

    public function openSuspend(int $id, string $name): void
    {
        $this->resetValidation();
        $this->suspendTenantId = $id;
        $this->suspendTenantName = $name;
        $this->suspendReason = '';
        $this->suspendModalOpen = true;
    }

    public function closeSuspend(): void
    {
        $this->suspendModalOpen = false;
        $this->resetValidation();
    }

    public function suspend(): void
    {
        $validated = $this->validate([
            'suspendTenantId' => ['required', 'integer'],
            'suspendReason' => ['nullable', 'string', 'max:1000'],
        ]);

        $tenant = app(TenantApprovalService::class)->suspendTenant(
            (int) $validated['suspendTenantId'],
            $validated['suspendReason'] ?: null
        );

        $this->suspendModalOpen = false;
        $this->suspendTenantId = null;
        $this->suspendTenantName = '';
        $this->suspendReason = '';
        $this->resetValidation();
        $this->refreshData();

        session()->flash('status', "Mitra #TNT-{$tenant->id_tenant} ({$tenant->nama_toko}) telah ditangguhkan.");
    }

    protected function refreshData(): void {}

    public function render(): View
    {
        $tenantData = $this->tenantData();

        return view('superadmin.tenant.index', [
            'kpi' => $this->kpi(),
            'tenants' => $tenantData['tenants'],
            'activeTab' => $tenantData['activeTab'],
            'search' => $tenantData['search'],
            'selectedCity' => $tenantData['selectedCity'],
            'counts' => $tenantData['counts'],
            'cities' => $tenantData['cities'],
        ])->extends('superadmin.layouts.app')
            ->title('Manajemen Tenant Mitra — SuperAdmin MirrorCam');
    }
}
