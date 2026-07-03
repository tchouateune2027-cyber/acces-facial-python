<?php

namespace App\Http\Controllers;

use App\Models\Personne;
use App\Models\Inconnu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EleveController extends Controller
{
    public function index(Request $request)
    {
        $query = Personne::actifs();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->search . '%')
                    ->orWhere('prenom', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('classe')) {
            $query->where('classe', $request->classe);
        }

        $eleves          = $query->latest()->paginate(15);
        $classes         = Personne::actifs()->distinct()->pluck('classe')->filter()->sort()->values();
        $totalEleves     = Personne::actifs()->count();
        $totalInconnus   = Inconnu::whereDate('created_at', today())->count();
        $editingPersonne = $request->filled('edit') ? Personne::actifs()->find($request->edit) : null;

        return view('eleves.index', compact('eleves', 'classes', 'totalEleves', 'totalInconnus', 'editingPersonne'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'prenom'   => 'required|string|max:100',
            'nom'      => 'required|string|max:100',
            'matricule' => 'required|string|max:50|unique:personnes,matricule',
            'email'    => 'nullable|email|unique:personnes,email',
            'classe'   => 'nullable|string|max:50',
            'photo'    => 'nullable|image|mimes:jpeg,png|max:5120',
            'autorise' => 'required|in:0,1',
        ]);

        $data['prenom'] = mb_strtoupper($data['prenom']);
        $data['nom'] = mb_strtoupper($data['nom']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('eleves', 'public');
        }

        $data['actif'] = true;
        $eleve = Personne::create($data);

        if ($request->hasFile('photo')) {
            \App\Jobs\EncoderEleveJob::dispatch($eleve);
        }

        return redirect()->route('eleves.index')
            ->with('success', $data['prenom'] . ' ' . $data['nom'] . ' ajouté(e). Encodage en cours...');
    }

    public function update(Request $request, Personne $personne)
    {
        $data = $request->validate([
            'prenom'   => 'required|string|max:100',
            'nom'      => 'required|string|max:100',
            'matricule' => 'required|string|max:50|unique:personnes,matricule,' . $personne->id,
            'email'    => 'nullable|email|unique:personnes,email,' . $personne->id,
            'classe'   => 'nullable|string|max:50',
            'photo'    => 'nullable|image|mimes:jpeg,png|max:5120',
            'autorise' => 'required|in:0,1',
        ]);

        $data['prenom'] = mb_strtoupper($data['prenom']);
        $data['nom'] = mb_strtoupper($data['nom']);

        if ($request->hasFile('photo')) {
            if ($personne->photo) {
                Storage::disk('public')->delete($personne->photo);
            }

            $data['photo'] = $request->file('photo')->store('eleves', 'public');
        }

        $personne->update($data);

        return redirect()->route('eleves.index')->with('success', $data['prenom'] . ' ' . $data['nom'] . ' modifié(e) avec succès.');
    }

    public function toggleStatut(Personne $personne)
    {
        $personne->update(['autorise' => !$personne->autorise]);
        $msg = $personne->autorise ? 'Élève autorisé.' : 'Élève bloqué.';
        return redirect()->route('eleves.index')->with('success', $msg);
    }

    public function destroy(Personne $personne)
    {
        Storage::disk('public')->delete($personne->photo);
        $personne->delete();
        return redirect()->route('eleves.index')->with('success', 'Élève supprimé.');
    }
}
