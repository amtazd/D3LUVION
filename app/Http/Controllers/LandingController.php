<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index(
        Request $request,
        DashboardController $dashboardController
    ) {
        return $dashboardController->monitoring($request);
    }

    public function monitoringData(
        Request $request,
        DashboardController $dashboardController
    ) {
        return $dashboardController->monitoringData($request);
    }
}
