<?php

use App\Http\Controllers\Api\AduanController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('aduan')->group(function () {
    Route::post('/', [AduanController::class, 'store'])->middleware('throttle:aduan');

    Route::middleware(['auth:sanctum', 'role:SEKRETARIS,ADMIN', EnsureUserIsActive::class])->group(function () {
        Route::get('/', [AduanController::class, 'index']);
        Route::get('/{id}', [AduanController::class, 'show'])->whereNumber('id');
        Route::patch('/{id}', [AduanController::class, 'update'])->whereNumber('id');
    });
});
