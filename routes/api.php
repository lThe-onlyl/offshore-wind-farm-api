<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TurbineController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['status' => 'healthy']);
});

Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/turbines', [TurbineController::class, 'index']);
Route::get('/turbines/{id}/status', [TurbineController::class, 'status']);
Route::get('/turbines/{id}/actions', [TurbineController::class, 'actions']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/assign-role', [AuthController::class, 'assignRole']);

    Route::post('/turbines/{id}/control', [TurbineController::class, 'control']);
    Route::post('/turbines/{id}/{action}', [TurbineController::class, 'changeState'])->whereIn('action', ['start', 'maintenance', 'shutdown']);
    Route::get('/turbines/{id}/logs', [TurbineController::class, 'logs']);

    Route::get('/alerts', [AlertController::class, 'index']);
    Route::post('/alerts/{id}/ack', [AlertController::class, 'ack']);
});
