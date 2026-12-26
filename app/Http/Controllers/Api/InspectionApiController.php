<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateInspectionSettingsRequest;
use App\Services\InspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => config('app.debug') ? $e->getMessage() : 'Database unavailable',
            ], 500);
        }
    }

    public function index(): JsonResponse
    {
        return response()
            ->json($this->inspectionService->getInspectionState())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $request->all();
        $result = $this->inspectionService->recordInspection(count($payload) > 0 ? $payload : null);

        return response()->json($result, 201);
    }

    public function simulate(Request $request): JsonResponse
    {
        if (app()->isProduction()) {
            return response()->json([
                'message' => 'Endpoint simulasi dinonaktifkan di environment produksi.',
            ], 403);
        }

        return $this->store($request);
    }

    public function updateSettings(UpdateInspectionSettingsRequest $request): JsonResponse
    {
        $user = $request->user();

        $settingLogs = $this->inspectionService->updateSettings(
            $request->validated(),
            $user?->name,
            $user?->position
        );

        Log::channel('security')->info('settings.updated', [
            'actor_id' => $user?->id,
            'actor_nik' => $user?->nik,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'settingLogs' => $settingLogs,
        ]);
    }
}
