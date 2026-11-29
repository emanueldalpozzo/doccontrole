<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EvidenceController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// Rotas públicas: quem chama ainda não tem token
Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');

// Rotas protegidas: exigem "Authorization: Bearer <token>"
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');

    Route::apiResource('reports', ReportController::class)->only(['index', 'store', 'show']);

    Route::post('/answers/{answer}/evidence', [EvidenceController::class, 'store'])->name('answers.evidence.store');
    Route::get('/evidence/{evidence}/download', [EvidenceController::class, 'download'])->name('evidence.download');
});
