<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// 1. Halaman Publik / Landing Page (Free to access, Read-Only, Tanpa Login)
Route::get('/', [LandingController::class, 'index'])->name('landing');
// Endpoint JSON khusus read-only jika landing page butuh grafik/data live (tanpa data sensitif)
Route::get('/public/monitoring-data', [LandingController::class, 'monitoringData'])->name('public.monitoring.data');

// 2. Auth Supa (Hanya untuk Staf: Admin, Teknisi, Operator)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// 3. Halaman Dashboard DL-VN (Terkunci penuh, Wajib Login Staf)
Route::middleware(['user.auth'])->group(function () {
    Route::get('/monitoring', [DashboardController::class, 'monitoring'])->name('monitoring');
    Route::get('/monitoring/data', [DashboardController::class, 'monitoringData'])->name('monitoring.data');
    Route::get('/location/{slug}', [DashboardController::class, 'locationDetail'])->name('location.detail');

    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::post('/maintenance/{maintenance}', [MaintenanceController::class, 'update'])->name('maintenance.update');
    Route::delete('/maintenance/{maintenance}', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');

    Route::get('/devices', [DashboardController::class, 'devices'])->name('devices');
    Route::get('/devices/data', [DashboardController::class, 'devicesData'])->name('devices.data');
    Route::post('/devices', [DashboardController::class, 'storeDevice'])->name('devices.store');
    Route::post('/devices/{nodeId}/sirene', [DashboardController::class, 'toggleSirene'])->name('devices.sirene');

    Route::get('/qos', [DashboardController::class, 'qos'])->name('qos');
    Route::get('/qos/data', [DashboardController::class, 'qosData'])->name('qos.data');

    Route::get('/logs', [DashboardController::class, 'logs'])->name('logs');
    Route::get('/logs/data', [DashboardController::class, 'logsData'])->name('logs.data');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::post('/settings/add-admin', [SettingsController::class, 'addAdmin'])->name('settings.add_admin');
});