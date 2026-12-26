<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Inspection Vision - Riwayat Inspeksi {{ $periodLabel }}</title>
    <style>
        @font-face {
            font-family: 'Calibri';
            font-style: normal;
            font-weight: 400;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/calibri.ttf')) }}') format('truetype');
        }
        @font-face {
            font-family: 'Calibri';
            font-style: normal;
            font-weight: 700;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/calibrib.ttf')) }}') format('truetype');
        }
        @font-face {
            font-family: 'Calibri';
            font-style: italic;
            font-weight: 400;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/calibrii.ttf')) }}') format('truetype');
        }
        @font-face {
            font-family: 'Calibri';
            font-style: italic;
            font-weight: 700;
            src: url('{{ str_replace('\\', '/', storage_path('fonts/calibriz.ttf')) }}') format('truetype');
        }

        @page {
            size: A4 portrait;
            margin: 10mm 10mm 14mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Calibri', 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #111827;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }

        .mpdr-header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .mpdr-header td {
            border: 1px solid #1F2937;
            vertical-align: middle;
        }

        .brand-cell {
            width: 20%;
            padding: 7px 8px;
            text-align: center;
            background-color: #111827;
            color: #FFFFFF;
        }

        .brand-mark {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }

        .brand-mark .accent {
            color: #FF6A1F;
        }

        .brand-sub {
            font-size: 6.5px;
            letter-spacing: 0.5px;
            color: #D1D5DB;
            text-transform: uppercase;
        }

        .title-cell {
            width: 46%;
            padding: 7px 10px;
            text-align: center;
            background-color: #FFFFFF;
        }

        .doc-category {
            font-size: 8px;
            font-weight: 700;
            color: #FF5A1F;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .doc-title {
            font-size: 12px;
            font-weight: 700;
            color: #111827;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            margin: 0;
        }

        .doc-subtitle {
            font-size: 7.5px;
            color: #4B5563;
            margin-top: 2px;
        }

        .meta-cell {
            width: 34%;
            padding: 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            border: none;
            border-bottom: 1px solid #D1D5DB;
            padding: 3.5px 7px;
            font-size: 8px;
        }

        .meta-table tr:last-child td {
            border-bottom: none;
        }

        .meta-label {
            width: 38%;
            font-weight: 700;
            color: #4B5563;
            background-color: #F9FAFB;
            border-right: 1px solid #D1D5DB;
        }

        .meta-value {
            width: 62%;
            color: #111827;
            font-weight: 600;
        }

        .info-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .info-bar td {
            border: 1px solid #1F2937;
            padding: 6px 10px;
            width: 33.33%;
            background-color: #FAFAFB;
            vertical-align: top;
        }

        .dist-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .dist-table th {
            border: 1px solid #1F2937;
            background-color: #F3F4F6;
            color: #111827;
            font-size: 7.5pt;
            font-weight: 700;
            text-align: center;
            padding: 4.5px 6px;
        }

        .dist-table td {
            border: 1px solid #1F2937;
            background-color: #FFFFFF;
            color: #111827;
            font-size: 9pt;
            font-weight: 700;
            text-align: center;
            padding: 5px 6px;
        }

        .kpi-label {
            font-size: 7.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #6B7280;
            letter-spacing: 0.3px;
        }

        .kpi-value {
            font-size: 13px;
            font-weight: 700;
            color: #111827;
            margin-top: 2px;
        }

        .kpi-value.pass {
            color: #059669;
        }

        .kpi-value.fail {
            color: #EA4D14;
        }

        .kpi-sub {
            font-size: 7.5px;
            color: #6B7280;
            margin-top: 1px;
        }

        .section-heading {
            font-size: 8.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #111827;
            padding: 0 0 4px 0;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table th {
            background-color: #1F2937;
            color: #FFFFFF;
            font-size: 7px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            padding: 5px 3.5px;
            border: 1px solid #1F2937;
            text-align: center;
        }

        .data-table th.left {
            text-align: left;
        }

        .data-table th.right {
            text-align: right;
        }

        .data-table td {
            border: 1px solid #D1D5DB;
            padding: 4px 3.5px;
            font-size: 7.2px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #FAFAFB;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .mono {
            font-family: 'Calibri', 'DejaVu Sans', Arial, sans-serif;
            font-weight: 700;
        }

        .cell-fail {
            background-color: #FFF0EA !important;
            color: #EA4D14;
            font-weight: 700;
        }

        .cell-pass {
            background-color: #ECFDF5 !important;
            color: #047857;
            font-weight: 700;
        }

        .cell-none {
            color: #6B7280;
        }

        .empty-row {
            text-align: center;
            padding: 18px;
            color: #6B7280;
            font-style: italic;
        }

        .signature-wrap {
            width: 100%;
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .signature-block {
            width: 210px;
            margin-left: auto;
            text-align: center;
            font-size: 9pt;
            color: #111827;
        }

        .sig-heading {
            font-size: 8.5pt;
            color: #374151;
            margin-bottom: 46px;
        }

        .sig-name {
            font-size: 9pt;
            font-weight: 700;
            color: #111827;
            border-bottom: 1px solid #1F2937;
            padding-bottom: 2px;
            display: inline-block;
            min-width: 160px;
        }

        .sig-role {
            font-size: 8pt;
            color: #4B5563;
            margin-top: 3px;
        }

        .page-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            border-top: 0.75px solid #D1D5DB;
            padding-top: 3px;
            font-size: 7.5px;
            color: #6B7280;
        }

        .page-footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .page-number:after {
            content: counter(page);
        }
    </style>
</head>
<body>
    <div class="page-footer">
        <table class="page-footer-table">
            <tr>
                <td>Inspection Vision System - Riwayat Inspeksi ({{ $periodLabel }})</td>
                <td class="text-right"><span class="page-number"></span></td>
            </tr>
        </table>
    </div>

    <table class="mpdr-header">
        <tr>
            <td class="brand-cell">
                <div class="brand-mark">I<span class="accent">V</span></div>
                <div class="brand-sub">Inspection Vision</div>
                <div class="brand-sub" style="margin-top: 2px; color: #9CA3AF;">Sinar Meadow</div>
            </td>
            <td class="title-cell">
                <div class="doc-category">IV - Inspection Vision Report</div>
                <h1 class="doc-title">Laporan Riwayat Inspeksi Kardus</h1>
                <div class="doc-subtitle">Rekapitulasi Temuan FAIL Vision Line ({{ $reportModeLabel }})</div>
            </td>
            <td class="meta-cell">
                <table class="meta-table">
                    <tr>
                        <td class="meta-label">No. Dokumen</td>
                        <td class="meta-value">FM-IV-{{ $docCode }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Periode</td>
                        <td class="meta-value">{{ $periodLabel }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Operator</td>
                        <td class="meta-value">{{ $operatorName }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Dicetak</td>
                        <td class="meta-value">{{ $printedAt }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="info-bar">
        <tr>
            <td>
                <div class="kpi-label">Total Kardus Diinspeksi</div>
                <div class="kpi-value">{{ $summary['totalCartons'] }} <span style="font-size: 8.5px; font-weight: 500; color: #6B7280;">kardus</span></div>
                <div class="kpi-sub">Periode {{ $periodLabel }}</div>
            </td>
            <td>
                <div class="kpi-label">Kardus PASS</div>
                <div class="kpi-value pass">{{ $summary['passCartons'] }} <span style="font-size: 8.5px; font-weight: 500; color: #059669;">({{ $summary['passRate'] }}%)</span></div>
                <div class="kpi-sub">Lolos seluruh stasiun</div>
            </td>
            <td>
                <div class="kpi-label">Kardus FAIL</div>
                <div class="kpi-value fail">{{ $summary['failCartons'] }} <span style="font-size: 8.5px; font-weight: 500; color: #EA4D14;">({{ $summary['failRate'] }}%)</span></div>
                <div class="kpi-sub">Tercatat pada tabel riwayat</div>
            </td>
        </tr>
    </table>

    <div class="section-heading">Ringkasan Distribusi FAIL per Stasiun</div>
    <table class="dist-table">
        <thead>
            <tr>
                <th style="width: 17%;">Biru Anomali (ST 1)</th>
                <th style="width: 17%;">Segel Cacat (ST 2)</th>
                <th style="width: 15%;">Sobek (ST 3)</th>
                <th style="width: 15%;">Bocor (ST 4)</th>
                <th style="width: 18%;">Total Temuan</th>
                <th style="width: 18%;">Rata-rata Inferensi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $summary['stationFails'][1] }}</td>
                <td>{{ $summary['stationFails'][2] }}</td>
                <td>{{ $summary['stationFails'][3] }}</td>
                <td>{{ $summary['stationFails'][4] }}</td>
                <td style="color: #EA4D14;">{{ $summary['totalDefects'] }}</td>
                <td>{{ $summary['avgInferenceMs'] }} ms</td>
            </tr>
        </tbody>
    </table>

    <div class="section-heading">Tabel Riwayat Inspeksi Kardus (FAIL) - {{ $periodLabel }}</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4.5%;">No</th>
                <th class="left" style="width: 20%;">ID Kardus</th>
                <th class="left" style="width: 17.5%;">Waktu Inspeksi</th>
                <th style="width: 10%;">Biru Anomali</th>
                <th style="width: 10%;">Segel Cacat</th>
                <th style="width: 8.5%;">Sobek</th>
                <th style="width: 8.5%;">Bocor</th>
                <th style="width: 10.5%;">Temuan</th>
                <th class="right" style="width: 10.5%;">Inferensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($cartons as $index => $carton)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="mono">{{ $carton['id'] }}</td>
                    <td>
                        <span style="font-weight: 600; color: #111827;">{{ $carton['date_label'] }}</span>
                        <span style="font-size: 7.2px; color: #6B7280; margin-left: 3px;">{{ $carton['timestamp'] }}</span>
                    </td>
                    @foreach ([1, 2, 3, 4] as $stNo)
                        @php $stVal = $carton["station_{$stNo}"] ?? null; @endphp
                        <td class="text-center {{ $stVal === 'FAIL' ? 'cell-fail' : ($stVal === 'PASS' ? 'cell-pass' : 'cell-none') }}">
                            {{ $stVal ?: '-' }}
                        </td>
                    @endforeach
                    <td class="text-center cell-fail">
                        {{ count($carton['defects']) }} FAIL
                    </td>
                    <td class="text-right mono">{{ $carton['inference_ms'] }} ms</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-row">
                        Tidak ada data kardus FAIL yang tercatat pada periode {{ $periodLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-wrap">
        <div class="signature-block">
            <div class="sig-heading">Dibuat oleh,</div>
            <div class="sig-name">{{ $operatorName }}</div>
            <div class="sig-role">{{ $operatorRole }}</div>
        </div>
    </div>
</body>
</html>
