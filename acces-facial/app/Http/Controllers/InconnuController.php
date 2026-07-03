<?php

namespace App\Http\Controllers;

use App\Models\Inconnu;
use App\Models\Personne;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InconnuController extends Controller
{
    public function index(Request $request)
    {
        $query = Inconnu::nonTraites()->latest();

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $inconnus      = $query->paginate(12);
        $totalEleves   = Personne::actifs()->count();
        $totalInconnus = Inconnu::whereDate('created_at', today())->count();

        return view('inconnus.index', compact('inconnus', 'totalEleves', 'totalInconnus'));
    }

    public function destroy(Inconnu $inconnu)
    {
        Storage::disk('public')->delete($inconnu->photo);
        $inconnu->delete();
        return redirect()->route('inconnus.index')
            ->with('success', 'Photo supprimée.');
    }

    public function destroyAll()
    {
        $inconnus = Inconnu::nonTraites()->get();

        foreach ($inconnus as $inconnu) {
            Storage::disk('public')->delete($inconnu->photo);
            $inconnu->delete();
        }

        return redirect()->route('inconnus.index')
            ->with('success', 'Tous les inconnus ont été supprimés.');
    }

    public function enregistrerCommeEleve(Request $request, Inconnu $inconnu)
    {
        $data = $request->validate([
            'prenom' => 'required|string|max:100',
            'nom'    => 'required|string|max:100',
            'classe' => 'nullable|string|max:50',
        ]);

        $newPath = 'eleves/' . basename($inconnu->photo);
        Storage::disk('public')->copy($inconnu->photo, $newPath);

        Personne::create([
            'prenom'   => $data['prenom'],
            'nom'      => $data['nom'],
            'classe'   => $data['classe'] ?? null,
            'photo'    => $newPath,
            'autorise' => true,
            'actif'    => true,
        ]);

        $inconnu->update(['traite' => true]);

        return redirect()->route('inconnus.index')
            ->with('success', $data['prenom'] . ' ' . $data['nom'] . ' enregistré(e) comme élève.');
    }
}
