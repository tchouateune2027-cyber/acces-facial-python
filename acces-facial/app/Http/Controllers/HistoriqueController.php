<?php

namespace App\Http\Controllers;

use App\Models\Acces;
use App\Models\Inconnu;
use App\Models\Personne;
use Illuminate\Http\Request;

class HistoriqueController extends Controller
{
    public function index(Request $request)
    {
        $query = Acces::with('personne')->latest();

        $date = $request->date ?? today()->toDateString();
        $query->whereDate('created_at', $date);

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('search')) {
            $query->whereHas('personne', function ($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->search . '%')
                    ->orWhere('prenom', 'like', '%' . $request->search . '%');
            });
        }

        $acces         = $query->paginate(20);
        $totalEleves   = Personne::actifs()->count();
        $totalInconnus = Inconnu::whereDate('created_at', today())->count();

        return view('historique.index', compact('acces', 'totalEleves', 'totalInconnus', 'date'));
    }

    public function export(Request $request)
    {
        $date  = $request->date ?? today()->toDateString();
        $acces = Acces::with('personne')->whereDate('created_at', $date)->latest()->get();

        $csv = "Nom,Prénom,Heure,Statut,Confiance\n";
        foreach ($acces as $a) {
            $nom      = $a->personne?->nom ?? 'Inconnu';
            $prenom   = $a->personne?->prenom ?? '';
            $heure    = $a->created_at->format('H:i:s');
            $statut   = $a->statut;
            $confiance = $a->confiance ?? '';
            $csv .= "{$nom},{$prenom},{$heure},{$statut},{$confiance}\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=acces_{$date}.csv",
        ]);
    }

    public function destroyAll()
    {
        Acces::truncate();
        return redirect()->route('historique.index')
            ->with('success', 'L\'historique a été supprimé avec succès.');
    }
}
