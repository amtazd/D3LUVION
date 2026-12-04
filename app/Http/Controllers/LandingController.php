<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index(DashboardController $dashboardController)
    {
        // Memanfaatkan langsung logic read-only dari DashboardController@monitoring
        // sehingga semua variabel ($nodeHulu, $nodeHilir, $latestHulu, $latestHilir,
        // $huluHistory, $otherLocations) otomatis terisi dengan benar.
        return $dashboardController->monitoring();
    }

    public function monitoringData(DashboardController $dashboardController)
    {
        // Memanfaatkan langsung endpoint JSON read-only dari DashboardController@monitoringData
        // yang mengembalikan ['hulu' => ..., 'hilir' => ..., 'huluHistory' => ...]
        return $dashboardController->monitoringData();
    }
}