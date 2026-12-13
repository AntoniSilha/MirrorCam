<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\KomisiRekapService;
use Symfony\Component\HttpFoundation\Response;

class KomisiPlatformController extends Controller
{
    public function __construct(
        protected KomisiRekapService $komisiRekapService
    ) {}

    /**
     * Export commission report to CSV / XLSX
     */
    public function export(): Response
    {
        $csvData = $this->komisiRekapService->exportKomisiCsv();
        $fileName = 'rekap_komisi_platform_'.date('Ymd_His').'.csv';

        return response($csvData, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
