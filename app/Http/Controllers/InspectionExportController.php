<?php

namespace App\Http\Controllers;

use App\Services\InspectionExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InspectionExportController extends Controller
{
    public function __construct(private readonly InspectionExportService $exportService)
    {
    }

    private function validateExportParams(Request $request): array
    {
        return $request->validate([
            'period' => ['nullable', 'in:all,daily,monthly'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'search' => ['nullable', 'string', 'max:200'],
            'station_1' => ['nullable', 'in:ALL,FAIL,PASS'],
            'station_2' => ['nullable', 'in:ALL,FAIL,PASS'],
            'station_3' => ['nullable', 'in:ALL,FAIL,PASS'],
            'station_4' => ['nullable', 'in:ALL,FAIL,PASS'],
            'sort_key' => ['nullable', 'in:id,inspected_at,defects,inference_ms'],
            'sort_dir' => ['nullable', 'in:asc,desc'],
        ]);
    }

    public function pdf(Request $request): Response
    {
        $validated = $this->validateExportParams($request);

        $report = $this->exportService->buildReportPayload(
            $validated['period'] ?? 'daily',
            $validated['date'] ?? null,
            $validated['month'] ?? null,
            $validated,
            $request->user()
        );

        $pdf = $this->exportService->generatePdf($report);

        return response($pdf['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function excel(Request $request): Response
    {
        $validated = $this->validateExportParams($request);

        $report = $this->exportService->buildReportPayload(
            $validated['period'] ?? 'daily',
            $validated['date'] ?? null,
            $validated['month'] ?? null,
            $validated,
            $request->user()
        );

        $excel = $this->exportService->generateExcel($report);

        return response($excel['content'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$excel['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
