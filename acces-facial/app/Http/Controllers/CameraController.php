<?php

namespace App\Http\Controllers;

use App\Models\Acces;
use App\Models\Inconnu;
use App\Models\Personne;

class CameraController extends Controller
{
    public function index()
    {
        $dernierAcces  = Acces::with('personne')->latest()->first();
        $totalEleves   = Personne::actifs()->count();
        $totalInconnus = Inconnu::whereDate('created_at', today())->count();

        $lcdLine1 = 'Controle Acces';
        $lcdLine2 = 'Approchez SVP';

        if ($dernierAcces && $dernierAcces->created_at->diffInSeconds(now()) < 8) {
            if ($dernierAcces->statut === 'autorise' && $dernierAcces->personne) {
                $lcdLine1 = 'Bonjour';
                $lcdLine2 = substr($dernierAcces->personne->prenom . ' ' . $dernierAcces->personne->nom, 0, 16);
            } else {
                $lcdLine1 = 'Acces Refuse';
                $lcdLine2 = $dernierAcces->statut === 'inconnu'
                    ? 'Inconnu'
                    : substr($dernierAcces->personne?->nom ?? '', 0, 16);
            }
        }

        return view('camera.index', compact(
            'dernierAcces',
            'totalEleves',
            'totalInconnus',
            'lcdLine1',
            'lcdLine2'
        ));
    }
}
