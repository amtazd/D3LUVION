<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PhotoUploadController;

Route::post(
    '/nodes/{nodeId}/photos',
    [PhotoUploadController::class, 'upload']
)->where('nodeId', '[0-9]+');
