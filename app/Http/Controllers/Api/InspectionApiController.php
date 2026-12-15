<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class InspectionApiController extends Controller
{
    public function __construct(private readonly InspectionService $inspectionService)
    {
    }

    public function health(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json([
                'ok' => true,
                'database' => config('database.connections.mysql.database'),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function index(): JsonResponse
    {
        return response()
            ->json($this->inspectionService->getInspectionState())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function simulate(Request $request): JsonResponse
    {
        $payload = $request->all();
        $result = $this->inspectionService->recordInspection(count($payload) > 0 ? $payload : null);

        return response()->json($result, 201);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operatorName' => ['required', 'string', 'max:100'],
            'operatorRole' => ['required', 'string', 'max:100'],
            'activeShift' => ['required', 'string', 'max:60'],
            'notifyOnFail' => ['required', 'boolean'],
            'notifySound' => ['required', 'boolean'],
            'notifyStorageLow' => ['required', 'boolean'],
            'storageWarnThreshold' => ['required', 'integer', 'min:50', 'max:99'],
            'storageTotalGb' => ['required', 'numeric', 'min:1'],
            'storageUsedGb' => ['required', 'numeric', 'min:0'],
        ]);

        $settingLogs = $this->inspectionService->updateSettings(
            $validated,
            $request->user()?->name
        );

        return response()->json([
            'ok' => true,
            'settingLogs' => $settingLogs,
        ]);
    }
}
