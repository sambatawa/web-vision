<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateInspectionSettingsRequest;
use App\Services\InspectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class InspectionPageController extends Controller
{
    public function __construct(private readonly InspectionService $inspectionService)
    {
    }

    public function dashboard(): Response
    {
        return Inertia::render('Inspection/Dashboard');
    }

    public function history(): Response
    {
        return Inertia::render('Inspection/History');
    }

    public function settings(): Response
    {
        return Inertia::render('Inspection/Settings');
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
