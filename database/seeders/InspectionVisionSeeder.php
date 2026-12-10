<?php

namespace Database\Seeders;

use App\Models\InspectionCarton;
use App\Models\InspectionCounter;
use App\Models\InspectionDailyStat;
use App\Models\InspectionDefect;
use App\Models\InspectionSetting;
use App\Models\InspectionStation;
use Illuminate\Database\Seeder;

class InspectionVisionSeeder extends Seeder
{
    public function run(): void
    {
        if (! InspectionCounter::query()->exists()) {
            InspectionCounter::query()->create([
                'id' => 1,
                'pass_carton_count' => 125,
            ]);
        }

        if (! InspectionDailyStat::query()->exists()) {
            $daily = [
                ['stat_date' => '2026-12-01', 'pass_carton_count' => 14],
                ['stat_date' => '2026-12-02', 'pass_carton_count' => 18],
                ['stat_date' => '2026-12-03', 'pass_carton_count' => 16],
                ['stat_date' => '2026-12-04', 'pass_carton_count' => 21],
                ['stat_date' => '2026-12-05', 'pass_carton_count' => 17],
                ['stat_date' => '2026-12-06', 'pass_carton_count' => 19],
                ['stat_date' => '2026-12-07', 'pass_carton_count' => 20],
            ];
            foreach ($daily as $row) {
                InspectionDailyStat::query()->create($row);
            }
        }

        if (! InspectionSetting::query()->exists()) {
            InspectionSetting::query()->create([
                'id' => 1,
                'operator_name' => 'Inas Samara',
                'operator_role' => 'Carton Vision Line',
                'active_shift' => 'Shift 1 (07:00 - 15:00)',
                'notify_on_fail' => true,
                'notify_sound' => true,
                'notify_storage_low' => true,
                'storage_warn_threshold' => 85,
                'storage_total_gb' => 32.00,
                'storage_used_gb' => 28.40,
            ]);
        }

        if (! InspectionCarton::query()->exists()) {
            $seedCartons = [
                [
                    'id' => 'KRD-20261207-001',
                    'product' => 'Gold Bullion BOS',
                    'inference_ms' => 42,
                    'station_1' => 'FAIL', 'station_2' => 'FAIL', 'station_3' => 'PASS', 'station_4' => 'PASS',
                    'inspected_at' => '2026-12-07 14:56:14',
                    'defects' => [
                        ['station_no' => 1, 'defect_class' => 'Kemasan Biru_FAIL', 'camera' => 'CAM 1', 'confidence' => 0.89],
                        ['station_no' => 2, 'defect_class' => 'Segel Cacat_FAIL', 'camera' => 'CAM 1', 'confidence' => 0.95],
                    ],
                ],
                [
                    'id' => 'KRD-20261207-002',
                    'product' => 'Gold Bullion Bread-O',
                    'inference_ms' => 39,
                    'station_1' => 'FAIL', 'station_2' => 'PASS', 'station_3' => 'PASS', 'station_4' => 'PASS',
                    'inspected_at' => '2026-12-07 14:54:40',
                    'defects' => [
                        ['station_no' => 1, 'defect_class' => 'Kemasan Biru_FAIL', 'camera' => 'CAM 1', 'confidence' => 0.92],
                    ],
                ],
                [
                    'id' => 'KRD-20261207-003',
                    'product' => "Mother's Choice",
                    'inference_ms' => 44,
                    'station_1' => 'PASS', 'station_2' => 'FAIL', 'station_3' => 'FAIL', 'station_4' => 'PASS',
                    'inspected_at' => '2026-12-07 14:49:05',
                    'defects' => [
                        ['station_no' => 2, 'defect_class' => 'Segel Cacat_FAIL', 'camera' => 'CAM 1', 'confidence' => 0.91],
                        ['station_no' => 3, 'defect_class' => 'Kemasan Robek_FAIL', 'camera' => 'CAM 2', 'confidence' => 0.87],
                    ],
                ],
                [
                    'id' => 'KRD-20261207-004',
                    'product' => 'Gold Bullion Frymasta',
                    'inference_ms' => 41,
                    'station_1' => 'PASS', 'station_2' => 'PASS', 'station_3' => 'PASS', 'station_4' => 'FAIL',
                    'inspected_at' => '2026-12-07 14:43:22',
                    'defects' => [
                        ['station_no' => 4, 'defect_class' => 'Kemasan Bocor_FAIL', 'camera' => 'CAM 1', 'confidence' => 0.94],
                    ],
                ],
                [
                    'id' => 'KRD-20261207-005',
                    'product' => 'Gold Bullion Grand',
                    'inference_ms' => 38,
                    'station_1' => 'PASS', 'station_2' => 'FAIL', 'station_3' => 'PASS', 'station_4' => 'PASS',
                    'inspected_at' => '2026-12-07 14:35:18',
                    'defects' => [
                        ['station_no' => 2, 'defect_class' => 'Segel Cacat_FAIL', 'camera' => 'CAM 1', 'confidence' => 0.96],
                    ],
                ],
            ];

            foreach ($seedCartons as $idx => $item) {
                $num = str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
                $carton = InspectionCarton::query()->create([
                    'id' => $item['id'],
                    'product' => $item['product'],
                    'status' => 'FAIL',
                    'inference_ms' => $item['inference_ms'],
                    'station_1' => $item['station_1'],
                    'station_2' => $item['station_2'],
                    'station_3' => $item['station_3'],
                    'station_4' => $item['station_4'],
                    'inspected_at' => $item['inspected_at'],
                ]);

                $stationMap = [];
                for ($stNo = 1; $stNo <= 4; $stNo++) {
                    $st = InspectionStation::query()->create([
                        'carton_id' => $carton->id,
                        'station_no' => $stNo,
                        'station_name' => "Station {$stNo}",
                        'status' => $item["station_{$stNo}"],
                        'cam1_image_path' => "/captures/2026-12-07/krd_{$num}_st{$stNo}_cam1.jpg",
                        'cam2_image_path' => $stNo >= 3 ? "/captures/2026-12-07/krd_{$num}_st{$stNo}_cam2.jpg" : null,
                        'captured_at' => $item['inspected_at'],
                    ]);
                    $stationMap[$stNo] = $st->id;
                }

                foreach ($item['defects'] as $d) {
                    InspectionDefect::query()->create([
                        'carton_id' => $carton->id,
                        'station_id' => $stationMap[$d['station_no']],
                        'station_no' => $d['station_no'],
                        'defect_class' => $d['defect_class'],
                        'camera' => $d['camera'],
                        'confidence' => $d['confidence'],
                    ]);
                }
            }
        }
    }
}
