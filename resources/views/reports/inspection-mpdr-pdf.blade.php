<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Inspection Vision - Riwayat Inspeksi {{ $periodLabel }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 10mm 14mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #111827;
            margin: 0;
            padding: 0;
            line-height: 1.3;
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
            margin-bottom: 10px;
        }

        .info-bar td {
            border: 1px solid #D1D5DB;
            padding: 6px 9px;
            width: 25%;
            background-color: #F9FAFB;
            vertical-align: top;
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
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111827;
            background-color: #F3F4F6;
            border: 1px solid #1F2937;
            border-bottom: none;
            padding: 5px 8px;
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
            font-family: DejaVu Sans Mono, monospace;
            font-weight: 700;
        }

        .badge {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 8px;
            font-size: 6.5px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-fail {
            background-color: #FFF0EA;
            color: #EA4D14;
            border: 0.5px solid #FDBA9B;
        }

        .badge-pass {
            background-color: #ECFDF5;
            color: #047857;
            border: 0.5px solid #A7F3D0;
        }

        .badge-none {
            background-color: #F3F4F6;
            color: #6B7280;
        }

        .empty-row {
            text-align: center;
            padding: 18px;
            color: #6B7280;
            font-style: italic;
        }

        .approval-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
            margin-top: 6px;
        }

        .approval-table th {
            border: 1px solid #1F2937;
            background-color: #F3F4F6;
            color: #111827;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 5px;
            width: 33.33%;
            text-align: center;
        }

        .approval-table td {
            border: 1px solid #1F2937;
            text-align: center;
            vertical-align: bottom;
            height: 52px;
            padding: 6px 8px;
            font-size: 8px;
        }

        .sig-name {
            font-weight: 700;
            color: #111827;
            border-top: 1px solid #9CA3AF;
            padding-top: 3px;
            display: inline-block;
            min-width: 130px;
        }

        .sig-role {
            font-size: 7px;
            color: #6B7280;
            margin-top: 1px;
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
            content: "Halaman " counter(page);
        }
    </style>
</head>
<body>
    <div class="page-footer">
        <table class="page-footer-table">
            <tr>
                <td>Inspection Vision System • Riwayat Inspeksi ({{ $periodLabel }})</td>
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
                        <td class="meta-label">Shift / Line</td>
                        <td class="meta-value">{{ $shift }}</td>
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
                <div class="kpi-sub">Lolos seluruh station</div>
            </td>
            <td>
                <div class="kpi-label">Kardus FAIL</div>
                <div class="kpi-value fail">{{ $summary['failCartons'] }} <span style="font-size: 8.5px; font-weight: 500; color: #EA4D14;">({{ $summary['failRate'] }}%)</span></div>
                <div class="kpi-sub">Tercatat pada tabel riwayat</div>
            </td>
            <td>
                <div class="kpi-label">Distribusi FAIL per Station</div>
                <div class="kpi-value" style="font-size: 10px; margin-top: 4px;">
                    ST1: {{ $summary['stationFails'][1] }} &nbsp;|&nbsp;
                    ST2: {{ $summary['stationFails'][2] }} &nbsp;|&nbsp;
                    ST3: {{ $summary['stationFails'][3] }} &nbsp;|&nbsp;
                    ST4: {{ $summary['stationFails'][4] }}
                </div>
                <div class="kpi-sub">Total {{ $summary['totalDefects'] }} temuan • Rata-rata {{ $summary['avgInferenceMs'] }} ms</div>
            </td>
        </tr>
    </table>

    <div class="section-heading">Tabel Riwayat Inspeksi Kardus (FAIL) - {{ $periodLabel }}</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3.5%;">No</th>
                <th class="left" style="width: 15.5%;">ID Kardus</th>
                <th class="left" style="width: 12.5%;">Waktu</th>
                <th style="width: 6%;">ST 1</th>
                <th style="width: 6%;">ST 2</th>
                <th style="width: 6%;">ST 3</th>
                <th style="width: 6%;">ST 4</th>
                <th style="width: 7.5%;">Temuan</th>
                <th class="left" style="width: 29.5%;">Detail Temuan Defect</th>
                <th class="right" style="width: 7.5%;">Inferensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($cartons as $index => $carton)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="mono">{{ $carton['id'] }}</td>
                    <td>
                        <div style="font-weight: 600; color: #111827;">{{ $carton['date_label'] }}</div>
                        <div style="font-size: 7.2px; color: #6B7280;">{{ $carton['timestamp'] }}</div>
                    </td>
                    @foreach ([1, 2, 3, 4] as $stNo)
                        @php $stVal = $carton["station_{$stNo}"] ?? null; @endphp
                        <td class="text-center">
                            @if ($stVal === 'FAIL')
                                <span class="badge badge-fail">FAIL</span>
                            @elseif ($stVal === 'PASS')
                                <span class="badge badge-pass">PASS</span>
                            @else
                                <span class="badge badge-none">-</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="text-center">
                        <span class="badge badge-fail">{{ count($carton['defects']) }} FAIL</span>
                    </td>
                    <td>
                        @if (count($carton['defects']) > 0)
                            {{ collect($carton['defects'])->map(fn ($d) => 'ST'.$d['station_no'].': '.$d['defect_class'].' ('.round($d['confidence'] * 100).'%)')->implode(', ') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-right mono">{{ $carton['inference_ms'] }} ms</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="empty-row">
                        Tidak ada data kardus FAIL yang tercatat pada periode {{ $periodLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="approval-table">
        <thead>
            <tr>
                <th>Dibuat Oleh</th>
                <th>Diperiksa Oleh</th>
                <th>Disetujui Oleh</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="sig-name">{{ $operatorName }}</div>
                    <div class="sig-role">{{ $operatorRole }}</div>
                </td>
                <td>
                    <div class="sig-name">QC / Line Leader</div>
                    <div class="sig-role">Quality Control</div>
                </td>
                <td>
                    <div class="sig-name">Production Supervisor</div>
                    <div class="sig-role">Plant Operations</div>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>
