<?php

namespace App\Services;

use App\Models\InspectionCarton;
use App\Models\InspectionCounter;
use App\Models\InspectionDailyStat;
use App\Models\InspectionDefect;
use App\Models\InspectionSetting;
use App\Models\InspectionStation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InspectionService
{
    private const SAMPLE_CARTON_POOL = [
        [
            'status' => 'PASS',
            'defects' => [],
        ],
        [
            'status' => 'FAIL',
            'defects' => [
                [
                    'station_no' => 1,
                    'defect_class' => 'Kemasan Biru_FAIL',
                    'camera' => 'CAM 1',
                    'confidence' => 0.93,
                ],
                [
                    'station_no' => 3,
                    'defect_class' => 'Kemasan Robek_FAIL',
                    'camera' => 'CAM 2',
                    'confidence' => 0.91,
                ],
            ],
        ],
        [
            'status' => 'FAIL',
            'defects' => [
                [
                    'station_no' => 2,
                    'defect_class' => 'Segel Cacat_FAIL',
                    'camera' => 'CAM 1',
                    'confidence' => 0.96,
                ],
                [
                    'station_no' => 4,
                    'defect_class' => 'Kemasan Bocor_FAIL',
                    'camera' => 'CAM 2',
                    'confidence' => 0.94,
                ],
            ],
        ],
        [
            'status' => 'PASS',
            'defects' => [],
        ],
    ];

    public function getInspectionState(): array
    {
        $counter = InspectionCounter::query()->find(1);
        $dailyStats = InspectionDailyStat::query()
            ->orderBy('stat_date', 'asc')
            ->get()
            ->map(fn (InspectionDailyStat $row) => [
                'date' => Carbon::parse($row->stat_date)->format('Y-m-d'),
                'passCartons' => (int) $row->pass_carton_count,
            ])
            ->values()
            ->all();

        $failCartons = InspectionCarton::query()
            ->with(['stations', 'defects'])
            ->orderByDesc('inspected_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (InspectionCarton $carton) => $this->formatCarton($carton))
            ->values()
            ->all();

        $settingsRow = InspectionSetting::query()->find(1);

        $settings = $settingsRow
            ? [
                'operatorName' => $settingsRow->operator_name,
                'operatorRole' => $settingsRow->operator_role,
                'activeShift' => $settingsRow->active_shift,
                'notifyOnFail' => (bool) $settingsRow->notify_on_fail,
                'notifySound' => (bool) $settingsRow->notify_sound,
                'notifyStorageLow' => (bool) $settingsRow->notify_storage_low,
                'storageWarnThreshold' => (int) $settingsRow->storage_warn_threshold,
                'storageTotalGb' => (float) $settingsRow->storage_total_gb,
                'storageUsedGb' => (float) $settingsRow->storage_used_gb,
            ]
            : null;

        return [
            'passCartonCount' => (int) ($counter?->pass_carton_count ?? 0),
            'dailyPassStats' => $dailyStats,
            'failCartons' => $failCartons,
            'settings' => $settings,
        ];
    }

    public function recordInspection(?array $payload = null): array
    {
        $picked = ($payload && count($payload) > 0)
            ? $payload
            : self::SAMPLE_CARTON_POOL[array_rand(self::SAMPLE_CARTON_POOL)];

        return DB::transaction(function () use ($picked) {
            if (($picked['status'] ?? 'FAIL') === 'PASS') {
                $today = Carbon::now()->format('Y-m-d');

                InspectionCounter::query()->updateOrCreate(
                    ['id' => 1],
                    ['pass_carton_count' => DB::raw('COALESCE(pass_carton_count, 0) + 1')]
                );

                DB::statement(
                    'INSERT INTO inspection_daily_stats (stat_date, pass_carton_count)
                     VALUES (?, 1)
                     ON DUPLICATE KEY UPDATE pass_carton_count = pass_carton_count + 1',
                    [$today]
                );

                $counter = InspectionCounter::query()->find(1);
                $dailyStats = InspectionDailyStat::query()
                    ->orderBy('stat_date', 'asc')
                    ->get()
                    ->map(fn (InspectionDailyStat $row) => [
                        'date' => Carbon::parse($row->stat_date)->format('Y-m-d'),
                        'passCartons' => (int) $row->pass_carton_count,
                    ])
                    ->values()
                    ->all();

                return [
                    'status' => 'PASS',
                    'passCartonCount' => (int) ($counter?->pass_carton_count ?? 0),
                    'dailyPassStats' => $dailyStats,
                ];
            }

            $tz = config('app.timezone', 'Asia/Jakarta');
            $now = ! empty($picked['inspected_at'])
                ? Carbon::parse($picked['inspected_at'])->setTimezone($tz)
                : Carbon::now($tz);
            $dateCompact = $now->format('Ymd');
            $totalExisting = InspectionCarton::query()->count();
            $seq = $totalExisting + 1;
            $nextNum = str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $cartonId = ! empty($picked['id']) ? (string) $picked['id'] : "KRD-{$dateCompact}-{$nextNum}";

            $defects = is_array($picked['defects'] ?? null) ? $picked['defects'] : [];
            $failStations = collect($defects)->map(fn ($d) => (int) ($d['station_no'] ?? 1))->unique()->all();
            $customStations = collect($picked['stations'] ?? []);

            $normalizeNullableStatus = static function ($val): ?string {
                if ($val === null || $val === '') {
                    return null;
                }
                $u = strtoupper(trim((string) $val));
                return in_array($u, ['PASS', 'FAIL'], true) ? $u : null;
            };

            $resolveIncomingStatus = function (int $n) use ($picked, $customStations, $failStations, $normalizeNullableStatus): ?string {
                if (in_array($n, $failStations, true)) {
                    return 'FAIL';
                }
                if (array_key_exists("station_{$n}", $picked)) {
                    return $normalizeNullableStatus($picked["station_{$n}"]);
                }
                $custom = $customStations->first(fn ($s) => (int) ($s['station_no'] ?? 0) === $n);
                if ($custom !== null && array_key_exists('status', $custom)) {
                    return $normalizeNullableStatus($custom['status']);
                }
                return null;
            };

            $existingCarton = InspectionCarton::query()->find($cartonId);
            if ($existingCarton) {
                $carton = $existingCarton;
                $carton->inference_ms = (int) ($picked['inference_ms'] ?? $carton->inference_ms);
                for ($n = 1; $n <= 4; $n++) {
                    $col = "station_{$n}";
                    $incoming = $resolveIncomingStatus($n);
                    if ($incoming !== null) {
                        $carton->{$col} = ($carton->{$col} === 'FAIL' || $incoming === 'FAIL') ? 'FAIL' : 'PASS';
                    }
                }
                $carton->inspected_at = $now;
                $carton->save();
            } else {
                $carton = InspectionCarton::query()->create([
                    'id' => $cartonId,
                    'status' => 'FAIL',
                    'inference_ms' => (int) ($picked['inference_ms'] ?? 40),
                    'station_1' => $resolveIncomingStatus(1),
                    'station_2' => $resolveIncomingStatus(2),
                    'station_3' => $resolveIncomingStatus(3),
                    'station_4' => $resolveIncomingStatus(4),
                    'inspected_at' => $now,
                ]);
            }

            $stationIdByNo = [];

            // Station 1 & 2: 1 kamera (CAM 1); Station 3 & 4: 2 kamera (CAM 1 & CAM 2)
            for ($stNo = 1; $stNo <= 4; $stNo++) {
                $custom = $customStations->first(fn ($s) => (int) ($s['station_no'] ?? 0) === $stNo);
                $isDualCam = $stNo >= 3;
                $incomingStatus = $resolveIncomingStatus($stNo);

                $cam1Path = $custom !== null ? ($custom['cam1_image_path'] ?? null) : null;
                $cam2Path = ($custom !== null && $isDualCam) ? ($custom['cam2_image_path'] ?? null) : null;
                $hasActivity = $incomingStatus !== null || $cam1Path !== null || $cam2Path !== null;

                $existingStation = InspectionStation::query()
                    ->where('carton_id', $carton->id)
                    ->where('station_no', $stNo)
                    ->first();

                $stationCapturedAt = ($custom !== null && ! empty($custom['captured_at']))
                    ? Carbon::parse($custom['captured_at'])->setTimezone($tz)
                    : $now;

                if ($existingStation) {
                    if ($incomingStatus !== null) {
                        $existingStation->status = ($existingStation->status === 'FAIL' || $incomingStatus === 'FAIL') ? 'FAIL' : 'PASS';
                    }
                    if ($cam1Path !== null) {
                        $existingStation->cam1_image_path = $cam1Path;
                    }
                    if ($cam2Path !== null) {
                        $existingStation->cam2_image_path = $cam2Path;
                    }
                    if ($hasActivity) {
                        $existingStation->captured_at = $stationCapturedAt;
                    }
                    $existingStation->save();
                    $station = $existingStation;
                } else {
                    $station = InspectionStation::query()->create([
                        'carton_id' => $carton->id,
                        'station_no' => $stNo,
                        'station_name' => "Station {$stNo}",
                        'status' => $incomingStatus,
                        'cam1_image_path' => $cam1Path,
                        'cam2_image_path' => $cam2Path,
                        'captured_at' => $hasActivity ? $stationCapturedAt : null,
                    ]);
                }

                $stationIdByNo[$stNo] = $station->id;
            }

            foreach ($defects as $d) {
                $stNo = (int) ($d['station_no'] ?? 1);
                $cameraName = ($stNo >= 3 && ($d['camera'] ?? '') === 'CAM 2') ? 'CAM 2' : 'CAM 1';

                InspectionDefect::query()->create([
                    'carton_id' => $carton->id,
                    'station_id' => $stationIdByNo[$stNo],
                    'station_no' => $stNo,
                    'defect_class' => $d['defect_class'] ?? 'Defect_FAIL',
                    'camera' => $cameraName,
                    'confidence' => (float) ($d['confidence'] ?? 0.90),
                ]);
            }

            $carton->load(['stations', 'defects']);

            return [
                'status' => 'FAIL',
                'carton' => $this->formatCarton($carton),
            ];
        });
    }

    public function updateSettings(array $data): void
    {
        InspectionSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'operator_name' => $data['operatorName'] ?? 'Inas Samara',
                'operator_role' => $data['operatorRole'] ?? 'Carton Vision Line',
                'active_shift' => $data['activeShift'] ?? 'Shift 1 (07:00 - 15:00)',
                'notify_on_fail' => (bool) ($data['notifyOnFail'] ?? true),
                'notify_sound' => (bool) ($data['notifySound'] ?? true),
                'notify_storage_low' => (bool) ($data['notifyStorageLow'] ?? true),
                'storage_warn_threshold' => (int) ($data['storageWarnThreshold'] ?? 85),
                'storage_total_gb' => (float) ($data['storageTotalGb'] ?? 32.0),
                'storage_used_gb' => (float) ($data['storageUsedGb'] ?? 28.4),
            ]
        );
    }

    private function formatCarton(InspectionCarton $carton): array
    {
        $inspectedAt = Carbon::parse($carton->inspected_at);

        $defects = $carton->defects
            ->map(fn (InspectionDefect $d) => [
                'id' => (int) $d->id,
                'station_id' => (int) $d->station_id,
                'station_no' => (int) $d->station_no,
                'defect_class' => $d->defect_class,
                'camera' => $d->camera,
                'confidence' => (float) $d->confidence,
            ])
            ->values()
            ->all();

        $stations = $carton->stations
            ->sortBy('station_no')
            ->map(function (InspectionStation $st) use ($defects) {
                $capturedAt = $st->captured_at ? Carbon::parse($st->captured_at) : null;
                $stDefects = array_values(array_filter(
                    $defects,
                    fn (array $d) => $d['station_no'] === (int) $st->station_no
                ));

                return [
                    'id' => (int) $st->id,
                    'carton_id' => $st->carton_id,
                    'station_no' => (int) $st->station_no,
                    'station_name' => $st->station_name,
                    'status' => $st->status,
                    'cam1_image_path' => $st->cam1_image_path ?: null,
                    'cam2_image_path' => $st->cam2_image_path ?: null,
                    'captured_at' => $capturedAt?->toIso8601String(),
                    'timestamp' => $capturedAt ? $capturedAt->format('H:i:s') : '-',
                    'defects' => $stDefects,
                ];
            })
            ->values()
            ->all();

        return [
            'id' => $carton->id,
            'status' => $carton->status,
            'inference_ms' => (int) $carton->inference_ms,
            'station_1' => $carton->station_1,
            'station_2' => $carton->station_2,
            'station_3' => $carton->station_3,
            'station_4' => $carton->station_4,
            'timestamp' => $inspectedAt->format('H:i:s'),
            'date_label' => $inspectedAt->format('F j, Y'),
            'inspected_at' => $inspectedAt->toIso8601String(),
            'stations' => $stations,
            'defects' => $defects,
        ];
    }
}
