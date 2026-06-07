<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DeployerController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [DeployerController::class, 'index'])
        ->name('dashboard');
    Route::get('/branches', [DeployerController::class, 'branches'])
        ->name('deployer.branches');
    Route::get('/logs', [DeployerController::class, 'log'])
        ->name('deployer.log');
    Route::post('/deploy', [DeployerController::class, 'deploy'])
        ->name('deployer.deploy');
    Route::post('/root-users', [DeployerController::class, 'createRoot'])
        ->name('deployer.create-root');
    Route::post('/clear', [DeployerController::class, 'clear'])
        ->name('deployer.clear');
    Route::post('/unlock', [DeployerController::class, 'unlock'])
        ->name('deployer.unlock');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
