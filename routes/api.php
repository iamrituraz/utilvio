<?php

use App\Http\Controllers\Api\V1\ToolApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware(['api.key:optional', 'api.fair_use'])->group(function () {
        Route::get('/tools', [ToolApiController::class, 'tools']);
        Route::get('/tools/{slug}', [ToolApiController::class, 'show']);
        Route::post('/tools/{slug}/execute', [ToolApiController::class, 'execute']);
        Route::get('/categories', [ToolApiController::class, 'categories']);
        Route::get('/usage', [ToolApiController::class, 'usage']);
    });

    Route::middleware(['api.key:required', 'api.fair_use'])->group(function () {
        Route::get('/user/history', [ToolApiController::class, 'userHistory']);
        Route::get('/user/favorites', [ToolApiController::class, 'userFavorites']);
    });
});
