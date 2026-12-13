<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\TenantApprovalService;
use Symfony\Component\HttpFoundation\Response;

class TenantManagementController extends Controller
{
    public function __construct(
        protected TenantApprovalService $tenantApprovalService
    ) {}

    /**
     * Export tenants to CSV / XLSX download
     */
    public function export(): Response
    {
        $csvData = $this->tenantApprovalService->exportTenantsCsv();
        $fileName = 'rekap_mitra_tenant_'.date('Ymd_His').'.csv';

        return response($csvData, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
