<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class InspectionPageController extends Controller
{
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
}
