<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Acces;
use App\Models\Inconnu;
use App\Models\User;
use App\Notifications\TentativeAccesNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class AccesApiController extends Controller
{
    /** GET /api/acces — liste les passages */
    public function index(Request $request)
    {
        $q = Acces::with('personne')->latest();
        $q->whereDate('created_at', $request->date ?? today());
        if ($request->filled('statut'))
            $q->where('statut', $request->statut);
        return response()->json(['success' => true, 'data' => $q->paginate(50)]);
    }

    /** POST /api/acces — enregistre un passage (appelé par Python) */
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'personne_id'   => 'nullable|exists:personnes,id',
            'statut'        => 'required|in:autorise,refuse,inconnu',
            'confiance'     => 'nullable|numeric|min:0|max:1',
            'source'        => 'nullable|string|max:50',
            'photo_passage' => 'nullable|image|mimes:jpeg,png|max:5120',
        ]);
        if ($v->fails())
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $data = $v->validated();
        if ($request->hasFile('photo_passage'))
            $data['photo_passage'] = $request->file('photo_passage')
                ->store('passages', 'public');

        $acces = Acces::create($data);

        if (User::exists()) {
            Notification::send(User::all(), new TentativeAccesNotification($acces));
        }

        // Si inconnu → sauvegarder aussi dans la table inconnus
        if ($data['statut'] === 'inconnu')
            Inconnu::create([
                'photo'     => $data['photo_passage'] ?? null,
                'confiance' => $data['confiance'] ?? null,
            ]);

        $acces->load('personne');

        return response()->json([
            'success' => true,
            'message' => 'Passage enregistré.',
            'data'    => [
                'id'        => $acces->id,
                'statut'    => $acces->statut,
                'personne'  => $acces->personne
                    ? $acces->personne->prenom . ' ' . $acces->personne->nom
                    : null,
                'confiance' => $acces->confiance,
            ],
        ], 201);
    }

    /** GET /api/acces/stats — stats du jour pour le dashboard */
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total'     => Acces::aujourdhui()->count(),
                'autorises' => Acces::aujourdhui()->autorises()->count(),
                'refuses'   => Acces::aujourdhui()->refuses()->count(),
                'inconnus'  => Acces::aujourdhui()->inconnus()->count(),
                'date'      => today()->toDateString(),
            ],
        ]);
    }
}
