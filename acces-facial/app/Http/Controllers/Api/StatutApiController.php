<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Acces;
use App\Models\Inconnu;

class StatutApiController extends Controller
{
    /** GET /api/statut — état système + lignes LCD pour l'ESP32 */
    public function index()
    {
        $d = Acces::with('personne')->latest()->first();

        $l1 = 'Controle Acces';
        $l2 = 'Approchez SVP';

        if ($d && $d->created_at->diffInSeconds(now()) < 8) {
            if ($d->statut === 'autorise' && $d->personne) {
                $l1 = 'Bonjour';
                $l2 = substr($d->personne->prenom . ' ' . $d->personne->nom, 0, 16);
            } else {
                $l1 = 'Acces Refuse';
                $l2 = $d->statut === 'inconnu'
                    ? 'Inconnu'
                    : substr($d->personne?->nom ?? '', 0, 16);
            }
        }

        return response()->json([
            'success'    => true,
            'lcd_line1'  => $l1,
            'lcd_line2'  => $l2,
            'stats'      => [
                'total'     => Acces::aujourdhui()->count(),
                'autorises' => Acces::aujourdhui()->autorises()->count(),
                'refuses'   => Acces::aujourdhui()->refuses()->count(),
                'inconnus'  => Inconnu::whereDate('created_at', today())->count(),
            ],
            'timestamp'  => now()->toIso8601String(),
        ]);
    }

    /** GET /api/ping — vérification connectivité (ESP32 + Python) */
    public function ping()
    {
        return response()->json([
            'success'   => true,
            'pong'      => true,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
