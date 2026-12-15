<?php

use App\Http\Controllers\Api\PengumumanController;
use Illuminate\Support\Facades\Route;

Route::prefix('pengumuman')->group(function () {
    Route::get('/', [PengumumanController::class, 'index']);
    Route::get('/{id}', [PengumumanController::class, 'show'])->whereNumber('id');
    Route::post('/', [PengumumanController::class, 'store']);
    Route::match(['patch', 'put', 'post'], '/{id}', [PengumumanController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [PengumumanController::class, 'destroy'])->whereNumber('id');
});