<?php

namespace App\Services;

use App\Models\InspectionCarton;
use App\Models\InspectionDailyStat;
use App\Models\InspectionDefect;
use App\Models\InspectionSetting;
use App\Models\User;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InspectionExportService
{
    private const MONTHS_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function buildReportPayload(string $period = 'daily', ?string $date = null, ?string $month = null, array $filters = [], ?User $actor = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz);
        $isAll = $period === 'all';
        $isMonthly = $period === 'monthly';

        $cartonQuery = InspectionCarton::query()->with(['defects', 'stations']);

        if ($isAll) {
            $periodLabel = 'Semua Periode';
            $reportModeLabel = 'Laporan Keseluruhan';
            $docCode = 'S-'.$now->format('Ymd');
            $fileSlug = 'semua_'.$now->format('Y-m-d');

            $passCartons = (int) InspectionDailyStat::query()->sum('pass_carton_count');
        } else {
            if ($isMonthly) {
                $parsedMonth = preg_match('/^\d{4}-\d{2}$/', (string) $month)
                    ? Carbon::createFromFormat('Y-m', (string) $month, $tz)->startOfMonth()
                    : $now->copy()->startOfMonth();

                $startAt = $parsedMonth->copy()->startOfMonth()->startOfDay();
                $endAt = $parsedMonth->copy()->endOfMonth()->endOfDay();

                $periodLabel = self::MONTHS_ID[(int) $parsedMonth->format('n')].' '.$parsedMonth->format('Y');
                $reportModeLabel = 'Laporan Bulanan';
                $docCode = 'B-'.$parsedMonth->format('Ym');
                $fileSlug = 'bulanan_'.$parsedMonth->format('Y-m');
            } else {
                $parsedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)
                    ? Carbon::createFromFormat('Y-m-d', (string) $date, $tz)
                    : $now->copy();

                $startAt = $parsedDate->copy()->startOfDay();
                $endAt = $parsedDate->copy()->endOfDay();

                $periodLabel = (int) $parsedDate->format('j').' '.self::MONTHS_ID[(int) $parsedDate->format('n')].' '.$parsedDate->format('Y');
                $reportModeLabel = 'Laporan Harian';
                $docCode = 'H-'.$parsedDate->format('Ymd');
                $fileSlug = 'harian_'.$parsedDate->format('Y-m-d');
            }

            $passCartons = (int) InspectionDailyStat::query()
                ->whereBetween('stat_date', [$startAt->toDateString(), $endAt->toDateString()])
                ->sum('pass_carton_count');

            $cartonQuery->whereBetween('inspected_at', [
                $startAt->format('Y-m-d H:i:s'),
                $endAt->format('Y-m-d H:i:s'),
            ]);
        }

        $hasStationFilter = false;
        foreach ([1, 2, 3, 4] as $stNo) {
            $stVal = $filters["station_{$stNo}"] ?? 'ALL';
            if ($stVal === 'FAIL' || $stVal === 'PASS') {
                $cartonQuery->where("station_{$stNo}", $stVal);
                $hasStationFilter = true;
            }
        }

        $cartonModels = $cartonQuery
            ->orderByDesc('inspected_at')
            ->orderByDesc('id')
            ->get();

        $searchRaw = trim((string) ($filters['search'] ?? ''));
        if ($searchRaw !== '') {
            $tokens = preg_split('/\s+/', mb_strtolower($searchRaw), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            $cartonModels = $cartonModels->filter(function (InspectionCarton $carton) use ($tokens) {
                $inspectedAt = Carbon::parse($carton->inspected_at);
                $dateLabel = (int) $inspectedAt->format('j').' '.self::MONTHS_ID[(int) $inspectedAt->format('n')].' '.$inspectedAt->format('Y');

                $failStationLabels = collect([1, 2, 3, 4])
                    ->filter(fn ($stNo) => $carton->{"station_{$stNo}"} === 'FAIL')
                    ->map(fn ($stNo) => "st{$stNo} st {$stNo} station {$stNo} stasiun {$stNo}")
                    ->implode(' ');

                $defectText = $carton->defects
                    ->map(fn (InspectionDefect $d) => trim(($d->defect_class ?? '').' '.($d->camera ?? '')." st{$d->station_no} station {$d->station_no}"))
                    ->implode(' ');

                $imagePaths = $carton->stations
                    ->map(fn ($st) => (string) ($st->cam1_image_path ?? ''))
                    ->implode(' ');

                $searchable = mb_strtolower(implode(' ', [
                    (string) $carton->id,
                    $dateLabel,
                    $inspectedAt->format('H:i:s'),
                    (string) $carton->getRawOriginal('inspected_at'),
                    "{$carton->inference_ms} ms",
                    "{$carton->inference_ms}ms",
                    $carton->defects->count().' fail',
                    $failStationLabels,
                    $defectText,
                    $imagePaths,
                ]));

                foreach ($tokens as $token) {
                    if (! str_contains($searchable, $token)) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        $sortKey = $filters['sort_key'] ?? 'inspected_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 1 : -1;

        $cartonModels = $cartonModels->sort(function (InspectionCarton $a, InspectionCarton $b) use ($sortKey, $sortDir) {
            if ($sortKey === 'id') {
                return strcmp((string) $a->id, (string) $b->id) * $sortDir;
            }
            if ($sortKey === 'defects') {
                return ($a->defects->count() <=> $b->defects->count()) * $sortDir;
            }
            if ($sortKey === 'inference_ms') {
                return ((int) $a->inference_ms <=> (int) $b->inference_ms) * $sortDir;
            }
            $timeA = Carbon::parse($a->inspected_at)->getTimestamp();
            $timeB = Carbon::parse($b->inspected_at)->getTimestamp();

            return ($timeA <=> $timeB) * $sortDir;
        })->values();

        if ($searchRaw !== '' || $hasStationFilter) {
            $passCartons = 0;
        }

        $stationFails = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $totalDefects = 0;
        $totalInference = 0;

        $cartons = $cartonModels->map(function (InspectionCarton $carton) use (&$stationFails, &$totalDefects, &$totalInference) {
            $inspectedAt = Carbon::parse($carton->inspected_at);

            $defects = $carton->defects
                ->map(fn (InspectionDefect $d) => [
                    'station_no' => (int) $d->station_no,
                    'defect_class' => $d->defect_class,
                    'camera' => $d->camera,
                    'confidence' => (float) $d->confidence,
                ])
                ->values()
                ->all();

            $totalDefects += count($defects);
            $totalInference += (int) $carton->inference_ms;

            foreach ([1, 2, 3, 4] as $stNo) {
                if ($carton->{"station_{$stNo}"} === 'FAIL') {
                    $stationFails[$stNo] += 1;
                }
            }

            return [
                'id' => $carton->id,
                'status' => $carton->status,
                'inference_ms' => (int) $carton->inference_ms,
                'station_1' => $carton->station_1,
                'station_2' => $carton->station_2,
                'station_3' => $carton->station_3,
                'station_4' => $carton->station_4,
                'date_label' => (int) $inspectedAt->format('j').' '.self::MONTHS_ID[(int) $inspectedAt->format('n')].' '.$inspectedAt->format('Y'),
                'timestamp' => $inspectedAt->format('H:i:s'),
                'defects' => $defects,
            ];
        })->values()->all();

        $failCartons = count($cartons);
        $totalCartons = $passCartons + $failCartons;
        $passRate = $totalCartons > 0 ? (int) round(($passCartons / $totalCartons) * 100) : 0;
        $failRate = $totalCartons > 0 ? 100 - $passRate : 0;
        $avgInferenceMs = $failCartons > 0 ? (int) round($totalInference / $failCartons) : 0;

        $settings = InspectionSetting::query()->find(1);
        $currentUser = $actor ?? auth()->user();

        return [
            'period' => $isAll ? 'all' : ($isMonthly ? 'monthly' : 'daily'),
            'periodLabel' => $periodLabel,
            'reportModeLabel' => $reportModeLabel,
            'docCode' => $docCode,
            'fileSlug' => $fileSlug,
            'printedAt' => $now->format('d/m/Y H:i'),
            'operatorName' => $currentUser?->name ?: ($settings?->operator_name ?: 'Operator'),
            'operatorRole' => $currentUser?->position ?: ($settings?->operator_role ?: 'Carton Vision Line'),
            'summary' => [
                'totalCartons' => $totalCartons,
                'passCartons' => $passCartons,
                'failCartons' => $failCartons,
                'passRate' => $passRate,
                'failRate' => $failRate,
                'totalDefects' => $totalDefects,
                'stationFails' => $stationFails,
                'avgInferenceMs' => $avgInferenceMs,
            ],
            'cartons' => $cartons,
        ];
    }

    public function generatePdf(array $report): array
    {
        $html = view('reports.inspection-mpdr-pdf', $report)->render();

        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            @mkdir($fontDir, 0755, true);
        }

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('fontDir', $fontDir);
        $options->set('fontCache', $fontDir);
        $options->set('chroot', base_path());
        $options->set('defaultFont', 'Calibri');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return [
            'content' => $dompdf->output(),
            'filename' => "IV_Riwayat_Inspeksi_{$report['fileSlug']}.pdf",
        ];
    }

    public function generateExcel(array $report): array
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Inspeksi');

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'IV - LAPORAN RIWAYAT INSPEKSI KARDUS (INSPECTION VISION)');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '111827']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', "Periode: {$report['periodLabel']} ({$report['reportModeLabel']})");
        $sheet->mergeCells('F2:I2');
        $sheet->setCellValue('F2', "No. Dokumen: FM-IV-{$report['docCode']}  |  Dicetak: {$report['printedAt']}");
        $sheet->getStyle('A2:I2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => '1F2937']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('F2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $s = $report['summary'];
        $sheet->mergeCells('A3:E3');
        $sheet->setCellValue(
            'A3',
            "Operator: {$report['operatorName']} ({$report['operatorRole']})"
        );
        $sheet->mergeCells('F3:I3');
        $sheet->setCellValue(
            'F3',
            "Total: {$s['totalCartons']}  |  PASS: {$s['passCartons']} ({$s['passRate']}%)  |  FAIL: {$s['failCartons']} ({$s['failRate']}%)  |  Temuan: {$s['totalDefects']}"
        );
        $sheet->getStyle('A3:I3')->applyFromArray([
            'font' => ['size' => 9, 'color' => ['rgb' => '374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FAFAFB']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('F3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(3)->setRowHeight(19);

        $headers = [
            'No',
            'ID Kardus',
            'Waktu Inspeksi',
            'Biru Anomali',
            'Segel Cacat',
            'Sobek',
            'Bocor',
            'Temuan',
            'Inferensi (ms)',
        ];

        $headerRow = 5;
        foreach ($headers as $colIdx => $title) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $title);
        }

        $sheet->getStyle("A{$headerRow}:I{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1F2937']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $rowNum = $headerRow + 1;
        if (count($report['cartons']) === 0) {
            $sheet->mergeCells("A{$rowNum}:I{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", "Tidak ada data kardus FAIL pada periode {$report['periodLabel']}.");
            $sheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '6B7280']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                ],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);
        } else {
            foreach ($report['cartons'] as $idx => $carton) {
                $sheet->setCellValue("A{$rowNum}", $idx + 1);
                $sheet->setCellValue("B{$rowNum}", $carton['id']);
                $sheet->setCellValue("C{$rowNum}", "{$carton['date_label']} {$carton['timestamp']}");
                $sheet->setCellValue("D{$rowNum}", $carton['station_1'] ?: '-');
                $sheet->setCellValue("E{$rowNum}", $carton['station_2'] ?: '-');
                $sheet->setCellValue("F{$rowNum}", $carton['station_3'] ?: '-');
                $sheet->setCellValue("G{$rowNum}", $carton['station_4'] ?: '-');
                $sheet->setCellValue("H{$rowNum}", count($carton['defects']).' FAIL');
                $sheet->setCellValue("I{$rowNum}", "{$carton['inference_ms']} ms");

                $rowFill = $idx % 2 === 1 ? 'FAFAFB' : 'FFFFFF';
                $sheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray([
                    'font' => ['size' => 9, 'color' => ['rgb' => '111827']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowFill]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                    ],
                ]);

                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$rowNum}:H{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                foreach (['D' => 'station_1', 'E' => 'station_2', 'F' => 'station_3', 'G' => 'station_4'] as $col => $key) {
                    if ($carton[$key] === 'FAIL') {
                        $sheet->getStyle("{$col}{$rowNum}")->applyFromArray([
                            'font' => ['bold' => true, 'color' => ['rgb' => 'EA4D14']],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF0EA']],
                        ]);
                    } elseif ($carton[$key] === 'PASS') {
                        $sheet->getStyle("{$col}{$rowNum}")->applyFromArray([
                            'font' => ['bold' => true, 'color' => ['rgb' => '047857']],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
                        ]);
                    }
                }

                $sheet->getStyle("H{$rowNum}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'EA4D14']],
                ]);

                $rowNum += 1;
            }
        }

        $widths = [
            'A' => 6,
            'B' => 24,
            'C' => 24,
            'D' => 14,
            'E' => 14,
            'F' => 12,
            'G' => 12,
            'H' => 12,
            'I' => 15,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A6');

        $writer = new Xlsx($spreadsheet);
        $stream = fopen('php://temp', 'r+');
        $writer->save($stream);
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return [
            'content' => $content,
            'filename' => "IV_Riwayat_Inspeksi_{$report['fileSlug']}.xlsx",
        ];
    }
}
