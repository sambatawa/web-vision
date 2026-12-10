<?php

namespace App\Http\Controllers;

use App\Services\InspectionService;
use Inertia\Inertia;
use Inertia\Response;

class InspectionPageController extends Controller
{
    public function __construct(private readonly InspectionService $inspectionService)
    {
    }

    public function dashboard(): Response
    {
        return Inertia::render('Inspection/Dashboard', [
            'initialInspection' => $this->inspectionService->getInspectionState(),
        ]);
    }

    public function history(): Response
    {
        return Inertia::render('Inspection/History', [
            'initialInspection' => $this->inspectionService->getInspectionState(),
        ]);
    }

    public function settings(): Response
    {
        return Inertia::render('Inspection/Settings', [
            'initialInspection' => $this->inspectionService->getInspectionState(),
        ]);
    }
}
