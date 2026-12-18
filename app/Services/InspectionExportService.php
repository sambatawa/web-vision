<?php

namespace App\Services;

use App\Models\InspectionCarton;
use App\Models\InspectionDailyStat;
use App\Models\InspectionDefect;
use App\Models\InspectionSetting;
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

    public function buildReportPayload(string $period = 'daily', ?string $date = null, ?string $month = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz);
        $isMonthly = $period === 'monthly';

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

        $cartonModels = InspectionCarton::query()
            ->with(['defects'])
            ->whereBetween('inspected_at', [$startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s')])
            ->orderByDesc('inspected_at')
            ->orderByDesc('id')
            ->get();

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

        return [
            'period' => $isMonthly ? 'monthly' : 'daily',
            'periodLabel' => $periodLabel,
            'reportModeLabel' => $reportModeLabel,
            'docCode' => $docCode,
            'fileSlug' => $fileSlug,
            'printedAt' => $now->format('d/m/Y H:i'),
            'operatorName' => $settings?->operator_name ?: 'Inas Samara',
            'operatorRole' => $settings?->operator_role ?: 'Carton Vision Line',
            'shift' => $settings?->active_shift ?: 'Shift 1 (07:00 - 15:00)',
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

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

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
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Riwayat Inspeksi');

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'IV - LAPORAN RIWAYAT INSPEKSI KARDUS (INSPECTION VISION)');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '111827']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', "Periode: {$report['periodLabel']} ({$report['reportModeLabel']})");
        $sheet->mergeCells('G2:K2');
        $sheet->setCellValue('G2', "No. Dokumen: FM-IV-{$report['docCode']}  |  Dicetak: {$report['printedAt']}");
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => '1F2937']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('G2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $s = $report['summary'];
        $sheet->mergeCells('A3:F3');
        $sheet->setCellValue(
            'A3',
            "Operator: {$report['operatorName']} ({$report['operatorRole']})  |  Shift: {$report['shift']}"
        );
        $sheet->mergeCells('G3:K3');
        $sheet->setCellValue(
            'G3',
            "Total: {$s['totalCartons']}  |  PASS: {$s['passCartons']} ({$s['passRate']}%)  |  FAIL: {$s['failCartons']} ({$s['failRate']}%)  |  Temuan: {$s['totalDefects']}"
        );
        $sheet->getStyle('A3:K3')->applyFromArray([
            'font' => ['size' => 9, 'color' => ['rgb' => '374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FAFAFB']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('G3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(3)->setRowHeight(19);

        $headers = [
            'No',
            'ID Kardus',
            'Tanggal',
            'Waktu',
            'ST 1',
            'ST 2',
            'ST 3',
            'ST 4',
            'Temuan',
            'Detail Temuan Defect',
            'Inferensi (ms)',
        ];

        $headerRow = 5;
        foreach ($headers as $colIdx => $title) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $title);
        }

        $sheet->getStyle("A{$headerRow}:K{$headerRow}")->applyFromArray([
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
            $sheet->mergeCells("A{$rowNum}:K{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", "Tidak ada data kardus FAIL pada periode {$report['periodLabel']}.");
            $sheet->getStyle("A{$rowNum}:K{$rowNum}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '6B7280']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                ],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);
        } else {
            foreach ($report['cartons'] as $idx => $carton) {
                $defectDetail = count($carton['defects']) > 0
                    ? collect($carton['defects'])
                        ->map(fn ($d) => 'ST'.$d['station_no'].': '.$d['defect_class'].' ('.round($d['confidence'] * 100).'%)')
                        ->implode(', ')
                    : '-';

                $sheet->setCellValue("A{$rowNum}", $idx + 1);
                $sheet->setCellValue("B{$rowNum}", $carton['id']);
                $sheet->setCellValue("C{$rowNum}", $carton['date_label']);
                $sheet->setCellValue("D{$rowNum}", $carton['timestamp']);
                $sheet->setCellValue("E{$rowNum}", $carton['station_1'] ?: '-');
                $sheet->setCellValue("F{$rowNum}", $carton['station_2'] ?: '-');
                $sheet->setCellValue("G{$rowNum}", $carton['station_3'] ?: '-');
                $sheet->setCellValue("H{$rowNum}", $carton['station_4'] ?: '-');
                $sheet->setCellValue("I{$rowNum}", count($carton['defects']).' FAIL');
                $sheet->setCellValue("J{$rowNum}", $defectDetail);
                $sheet->setCellValue("K{$rowNum}", $carton['inference_ms']);

                $rowFill = $idx % 2 === 1 ? 'FAFAFB' : 'FFFFFF';
                $sheet->getStyle("A{$rowNum}:K{$rowNum}")->applyFromArray([
                    'font' => ['size' => 9, 'color' => ['rgb' => '111827']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowFill]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                    ],
                ]);

                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$rowNum}:I{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("J{$rowNum}")->getAlignment()->setWrapText(true);

                foreach (['E' => 'station_1', 'F' => 'station_2', 'G' => 'station_3', 'H' => 'station_4'] as $col => $key) {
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

                $sheet->getStyle("I{$rowNum}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'EA4D14']],
                ]);

                $rowNum += 1;
            }
        }

        $widths = [
            'A' => 6,
            'B' => 22,
            'C' => 18,
            'D' => 12,
            'E' => 9,
            'F' => 9,
            'G' => 9,
            'H' => 9,
            'I' => 11,
            'J' => 42,
            'K' => 15,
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
