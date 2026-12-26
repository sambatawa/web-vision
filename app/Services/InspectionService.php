<?php

namespace App\Services;

use App\Models\InspectionCarton;
use App\Models\InspectionCounter;
use App\Models\InspectionDailyStat;
use App\Models\InspectionDefect;
use App\Models\InspectionSetting;
use App\Models\InspectionSettingLog;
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
                    'camera' => 'CAM 1',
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
                    'camera' => 'CAM 1',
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

        $latestStationPasses = collect([1, 2, 3, 4])
            ->map(function (int $stationNo) {
                $st = InspectionStation::query()
                    ->where('station_no', $stationNo)
                    ->orderByDesc('captured_at')
                    ->orderByDesc('id')
                    ->first();

                if (! $st) {
                    return null;
                }

                $capturedAt = $st->captured_at ? Carbon::parse($st->captured_at) : null;
                $topDefect = InspectionDefect::query()
                    ->where('carton_id', $st->carton_id)
                    ->where('station_no', $stationNo)
                    ->orderByDesc('confidence')
                    ->first();

                return [
                    'station_no' => $stationNo,
                    'station_name' => $st->station_name ?: "Station {$stationNo}",
                    'carton_id' => $st->carton_id,
                    'status' => $st->status ?: 'PASS',
                    'confidence' => $topDefect ? round((float) $topDefect->confidence * 100) : null,
                    'captured_at' => $capturedAt?->toIso8601String(),
                    'timestamp' => $capturedAt ? $capturedAt->format('H:i:s') : '-',
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'passCartonCount' => (int) ($counter?->pass_carton_count ?? 0),
            'dailyPassStats' => $dailyStats,
            'failCartons' => $failCartons,
            'latestStationPasses' => $latestStationPasses,
            'settings' => $settings,
            'settingLogs' => $this->getSettingLogs(),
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

                DB::statement(
                    'INSERT INTO inspection_counters (id, pass_carton_count, updated_at)
                     VALUES (1, 1, NOW())
                     ON DUPLICATE KEY UPDATE pass_carton_count = COALESCE(pass_carton_count, 0) + 1, updated_at = NOW()'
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

            for ($stNo = 1; $stNo <= 4; $stNo++) {
                $custom = $customStations->first(fn ($s) => (int) ($s['station_no'] ?? 0) === $stNo);
                $incomingStatus = $resolveIncomingStatus($stNo);

                $cam1Path = $custom !== null ? ($custom['cam1_image_path'] ?? null) : null;
                $hasActivity = $incomingStatus !== null || $cam1Path !== null;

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
                        'captured_at' => $hasActivity ? $stationCapturedAt : null,
                    ]);
                }

                $stationIdByNo[$stNo] = $station->id;
            }

            $bestDefectByStation = [];
            foreach ($defects as $d) {
                $stNo = max(1, min(4, (int) ($d['station_no'] ?? 1)));
                $conf = (float) ($d['confidence'] ?? 0.90);
                if (! isset($bestDefectByStation[$stNo]) || $conf > $bestDefectByStation[$stNo]['confidence']) {
                    $bestDefectByStation[$stNo] = [
                        'station_no' => $stNo,
                        'defect_class' => $d['defect_class'] ?? 'Defect_FAIL',
                        'confidence' => $conf,
                    ];
                }
            }

            foreach ($bestDefectByStation as $stNo => $d) {
                $existingDefect = InspectionDefect::query()
                    ->where('carton_id', $carton->id)
                    ->where('station_no', $stNo)
                    ->orderByDesc('confidence')
                    ->first();

                if ($existingDefect) {
                    if ($d['confidence'] >= (float) $existingDefect->confidence) {
                        $existingDefect->station_id = $stationIdByNo[$stNo];
                        $existingDefect->defect_class = $d['defect_class'];
                        $existingDefect->camera = 'CAM 1';
                        $existingDefect->confidence = $d['confidence'];
                        $existingDefect->save();
                    }
                    InspectionDefect::query()
                        ->where('carton_id', $carton->id)
                        ->where('station_no', $stNo)
                        ->where('id', '!=', $existingDefect->id)
                        ->delete();
                } else {
                    InspectionDefect::query()->create([
                        'carton_id' => $carton->id,
                        'station_id' => $stationIdByNo[$stNo],
                        'station_no' => $stNo,
                        'defect_class' => $d['defect_class'],
                        'camera' => 'CAM 1',
                        'confidence' => $d['confidence'],
                    ]);
                }
            }

            $carton->load(['stations', 'defects']);

            return [
                'status' => 'FAIL',
                'carton' => $this->formatCarton($carton),
            ];
        });
    }

    public function updateSettings(array $data, ?string $authUserName = null, ?string $authUserRole = null): array
    {
        $previous = InspectionSetting::query()->find(1);

        $nextValues = [
            'operator_name' => $previous?->operator_name ?? ($data['operatorName'] ?? 'Inas Samara'),
            'operator_role' => $previous?->operator_role ?? ($data['operatorRole'] ?? 'Carton Vision Line'),
            'active_shift' => $previous?->active_shift ?? ($data['activeShift'] ?? 'Shift 1 (07:00 - 15:00)'),
            'notify_on_fail' => (bool) ($data['notifyOnFail'] ?? true),
            'notify_sound' => (bool) ($data['notifySound'] ?? true),
            'notify_storage_low' => (bool) ($data['notifyStorageLow'] ?? true),
            'storage_warn_threshold' => (int) ($data['storageWarnThreshold'] ?? 85),
            'storage_total_gb' => round((float) ($data['storageTotalGb'] ?? 32.0), 2),
            'storage_used_gb' => round((float) ($data['storageUsedGb'] ?? 28.4), 2),
        ];

        $changes = [];
        $hasNotifChange = false;
        $hasStorageChange = false;

        if ($previous) {
            if ((bool) $previous->notify_storage_low !== $nextValues['notify_storage_low']) {
                $hasStorageChange = true;
                $changes[] = [
                    'field' => 'notify_storage_low',
                    'label' => 'Notifikasi Storage Lokal Raspi Habis',
                    'before' => (bool) $previous->notify_storage_low ? 'Aktif' : 'Nonaktif',
                    'after' => $nextValues['notify_storage_low'] ? 'Aktif' : 'Nonaktif',
                ];
            }

            if ((bool) $previous->notify_on_fail !== $nextValues['notify_on_fail']) {
                $hasNotifChange = true;
                $changes[] = [
                    'field' => 'notify_on_fail',
                    'label' => 'Notifikasi Kardus FAIL Baru',
                    'before' => (bool) $previous->notify_on_fail ? 'Aktif' : 'Nonaktif',
                    'after' => $nextValues['notify_on_fail'] ? 'Aktif' : 'Nonaktif',
                ];
            }

            if ((bool) $previous->notify_sound !== $nextValues['notify_sound']) {
                $hasNotifChange = true;
                $changes[] = [
                    'field' => 'notify_sound',
                    'label' => 'Banner dan Suara Peringatan',
                    'before' => (bool) $previous->notify_sound ? 'Aktif' : 'Nonaktif',
                    'after' => $nextValues['notify_sound'] ? 'Aktif' : 'Nonaktif',
                ];
            }

            if ((int) $previous->storage_warn_threshold !== $nextValues['storage_warn_threshold']) {
                $hasStorageChange = true;
                $changes[] = [
                    'field' => 'storage_warn_threshold',
                    'label' => 'Ambang Batas Peringatan Storage',
                    'before' => ((int) $previous->storage_warn_threshold).'%',
                    'after' => $nextValues['storage_warn_threshold'].'%',
                ];
            }

            $prevTotal = round((float) $previous->storage_total_gb, 2);
            $prevUsed = round((float) $previous->storage_used_gb, 2);

            if (abs($prevTotal - $nextValues['storage_total_gb']) >= 0.01) {
                $hasStorageChange = true;
                $changes[] = [
                    'field' => 'storage_total_gb',
                    'label' => 'Kapasitas Total Storage Raspi',
                    'before' => rtrim(rtrim(number_format($prevTotal, 1, '.', ''), '0'), '.').' GB',
                    'after' => rtrim(rtrim(number_format($nextValues['storage_total_gb'], 1, '.', ''), '0'), '.').' GB',
                ];
            }

            if (abs($prevUsed - $nextValues['storage_used_gb']) >= 0.01) {
                $hasStorageChange = true;
                $prevPercent = $prevTotal > 0 ? (int) round(($prevUsed / $prevTotal) * 100) : 0;
                $nextPercent = $nextValues['storage_total_gb'] > 0
                    ? (int) round(($nextValues['storage_used_gb'] / $nextValues['storage_total_gb']) * 100)
                    : 0;
                $changes[] = [
                    'field' => 'storage_used_gb',
                    'label' => 'Penggunaan Storage Raspi',
                    'before' => number_format($prevUsed, 1, '.', '')." GB ({$prevPercent}%)",
                    'after' => number_format($nextValues['storage_used_gb'], 1, '.', '')." GB ({$nextPercent}%)",
                ];
            }
        }

        InspectionSetting::query()->updateOrCreate(['id' => 1], $nextValues);

        if (count($changes) > 0) {
            $category = ($hasNotifChange && $hasStorageChange)
                ? 'Notifikasi'
                : ($hasNotifChange ? 'Notifikasi Kardus' : 'Notifikasi Penyimpanan');

            $actorName = trim((string) ($authUserName ?: $nextValues['operator_name'] ?: 'Admin'));
            $actorRole = trim((string) ($authUserRole ?: $nextValues['operator_role'] ?: 'Admin'));
            $tz = config('app.timezone', 'Asia/Jakarta');

            InspectionSettingLog::query()->create([
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'category' => $category,
                'changes' => $changes,
                'changed_at' => Carbon::now($tz),
            ]);
        }

        return $this->getSettingLogs();
    }

    public function getSettingLogs(int $limit = 50): array
    {
        return InspectionSettingLog::query()
            ->orderByDesc('changed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function (InspectionSettingLog $log) {
                $changedAt = Carbon::parse($log->changed_at);

                return [
                    'id' => (int) $log->id,
                    'actorName' => $log->actor_name,
                    'actorRole' => $log->actor_role,
                    'category' => $log->category,
                    'changes' => is_array($log->changes) ? $log->changes : [],
                    'dateLabel' => $changedAt->format('d M Y'),
                    'timestamp' => $changedAt->format('H:i:s'),
                    'changedAt' => $changedAt->toIso8601String(),
                ];
            })
            ->values()
            ->all();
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
                    'cam1_image_path' => $this->normalizeCapturePath($st->cam1_image_path, $capturedAt),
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
            'date_label' => $inspectedAt->format('j F Y'),
            'inspected_at' => $inspectedAt->toIso8601String(),
            'stations' => $stations,
            'defects' => $defects,
        ];
    }

    private function normalizeCapturePath(?string $path, ?Carbon $capturedAt = null): ?string
    {
        if (! $path) {
            return null;
        }

        if (preg_match('#^/captures/(station_\d+)/([^/]+)$#', $path, $m)) {
            $stFolder = $m[1];
            $file = $m[2];

            if (preg_match('/(\d{4})(\d{2})(\d{2})/', $file, $dm)) {
                $dateFolder = "{$dm[1]}-{$dm[2]}-{$dm[3]}";
            } elseif ($capturedAt) {
                $dateFolder = $capturedAt->format('Y-m-d');
            } else {
                return $path;
            }

            return "/captures/{$dateFolder}/{$stFolder}/{$file}";
        }

        return $path;
    }
}
