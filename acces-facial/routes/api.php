<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PersonneApiController;
use App\Http\Controllers\Api\AccesApiController;
use App\Http\Controllers\Api\InconnuApiController;
use App\Http\Controllers\Api\StatutApiController;

Route::middleware('local.network')->group(function () {

    // Ping et statut système
    Route::get('ping',          [StatutApiController::class, 'ping']);
    Route::get('statut',        [StatutApiController::class, 'index']);
    Route::get('camera/status', [StatutApiController::class, 'index']);

    Route::post('esp32/statut', function (\Illuminate\Http\Request $request) {
        cache([
            'esp32_statut'    => $request->statut,
            'esp32_last_seen' => now()->toIso8601String()
        ], 60);
        return response()->json(['success' => true]);
    });

    Route::get('esp32/statut', function () {
        return response()->json([
            'statut'    => cache('esp32_statut', 'offline'),
            'last_seen' => cache('esp32_last_seen', null),
        ]);
    });

    // Élèves
    Route::prefix('personnes')->group(function () {
        Route::get('encodings',             [PersonneApiController::class, 'encodings']);
        Route::get('/',                     [PersonneApiController::class, 'index']);
        Route::post('/',                    [PersonneApiController::class, 'store']);
        Route::delete('{personne}',         [PersonneApiController::class, 'destroy']);
        Route::patch('{personne}/encoding', [PersonneApiController::class, 'updateEncoding']);
    });

    // Accès / passages
    Route::prefix('acces')->group(function () {
        Route::get('stats', [AccesApiController::class, 'stats']);
        Route::get('/',     [AccesApiController::class, 'index']);
        Route::post('/',    [AccesApiController::class, 'store']);
    });

    // Visages inconnus
    Route::prefix('inconnus')->group(function () {
        Route::get('/',            [InconnuApiController::class, 'index']);
        Route::post('/',           [InconnuApiController::class, 'store']);
        Route::delete('{inconnu}', [InconnuApiController::class, 'destroy']);
    });
});
