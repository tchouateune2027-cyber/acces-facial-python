<?php

namespace App\Http\Controllers;

use App\Models\Acces;
use App\Models\Inconnu;
use App\Models\Personne;
use Illuminate\Notifications\DatabaseNotification;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total'     => Acces::aujourdhui()->count(),
            'autorises' => Acces::aujourdhui()->autorises()->count(),
            'refuses'   => Acces::aujourdhui()->refuses()->count(),
            'inconnus'  => Inconnu::whereDate('created_at', today())->count(),
        ];

        $dernierPassages = Acces::with('personne')
            ->aujourdhui()
            ->latest()
            ->limit(5)
            ->get();

        $dernierInconnus = Inconnu::whereDate('created_at', today())
            ->latest()
            ->limit(3)
            ->get();

        $dernierAcces = Acces::with('personne')
            ->latest()
            ->first();

        $totalEleves   = Personne::actifs()->count();
        $totalInconnus = Inconnu::whereDate('created_at', today())->count();
        $notifications = DatabaseNotification::latest()->limit(8)->get();

        return view('dashboard.index', compact(
            'stats',
            'dernierPassages',
            'dernierInconnus',
            'dernierAcces',
            'totalEleves',
            'totalInconnus',
            'notifications'
        ));
    }
}
