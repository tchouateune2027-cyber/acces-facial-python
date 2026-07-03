<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EleveController;
use App\Http\Controllers\HistoriqueController;
use App\Http\Controllers\InconnuController;
use App\Http\Controllers\CameraController;

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.alt');

// Élèves
Route::get('/eleves', [EleveController::class, 'index'])->name('eleves.index');
Route::post('/eleves', [EleveController::class, 'store'])->name('eleves.store');
Route::put('/eleves/{personne}', [EleveController::class, 'update'])->name('eleves.update');
Route::patch('/eleves/{personne}/toggle', [EleveController::class, 'toggleStatut'])->name('eleves.toggle');
Route::delete('/eleves/{personne}', [EleveController::class, 'destroy'])->name('eleves.destroy');

// Historique
Route::get('/historique', [HistoriqueController::class, 'index'])->name('historique.index');
Route::get('/historique/export', [HistoriqueController::class, 'export'])->name('historique.export');
Route::delete('/historique', [HistoriqueController::class, 'destroyAll'])->name('historique.destroyAll');

// Inconnus
Route::get('/inconnus', [InconnuController::class, 'index'])->name('inconnus.index');
Route::delete('/inconnus/{inconnu}', [InconnuController::class, 'destroy'])->name('inconnus.destroy');
Route::delete('/inconnus', [InconnuController::class, 'destroyAll'])->name('inconnus.destroyAll');
Route::post('/inconnus/{inconnu}/enregistrer', [InconnuController::class, 'enregistrerCommeEleve'])->name('inconnus.enregistrer');

// Caméra
Route::get('/camera', [CameraController::class, 'index'])->name('camera.index');

Route::post('/serveur/start', [App\Http\Controllers\ServeurController::class, 'start'])->name('serveur.start');
Route::post('/serveur/stop', [App\Http\Controllers\ServeurController::class, 'stop'])->name('serveur.stop');
Route::get('/serveur/statut', [App\Http\Controllers\ServeurController::class, 'statut'])->name('serveur.statut');

Route::post('/mqtt/start', [App\Http\Controllers\MqttController::class, 'start'])->name('mqtt.start');
Route::post('/mqtt/stop', [App\Http\Controllers\MqttController::class, 'stop'])->name('mqtt.stop');
Route::get('/mqtt/statut', [App\Http\Controllers\MqttController::class, 'statut'])->name('mqtt.statut');

Route::get('/mobile/camera', function () {
    return view('mobile.camera');
})->name('mobile.camera');


// ESP32 statut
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
