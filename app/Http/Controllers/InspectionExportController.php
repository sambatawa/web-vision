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

    public function pdf(Request $request): Response
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,monthly'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $report = $this->exportService->buildReportPayload(
            $validated['period'] ?? 'daily',
            $validated['date'] ?? null,
            $validated['month'] ?? null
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
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,monthly'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $report = $this->exportService->buildReportPayload(
            $validated['period'] ?? 'daily',
            $validated['date'] ?? null,
            $validated['month'] ?? null
        );

        $excel = $this->exportService->generateExcel($report);

        return response($excel['content'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$excel['filename'].'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
