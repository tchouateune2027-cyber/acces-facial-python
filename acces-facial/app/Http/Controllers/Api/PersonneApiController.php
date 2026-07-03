<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Personne;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PersonneApiController extends Controller
{
    /** GET /api/personnes — liste tous les élèves */
    public function index(Request $request)
    {
        $query = Personne::actifs();
        if ($request->boolean('sans_encoding'))
            $query->select(['id', 'prenom', 'nom', 'classe', 'photo', 'autorise', 'actif']);
        return response()->json(['success' => true, 'data' => $query->get()]);
    }

    /** GET /api/personnes/encodings — encodings pour Python */
    public function encodings()
    {
        $data = Personne::actifs()->whereNotNull('encoding')
            ->get(['id', 'prenom', 'nom', 'autorise', 'encoding'])
            ->map(fn($p) => [
                'id'          => $p->id,
                'nom_complet' => $p->prenom . ' ' . $p->nom,
                'autorise'    => $p->autorise,
                'encoding'    => $p->encoding,
            ]);
        return response()->json(['success' => true, 'count' => $data->count(), 'data' => $data]);
    }

    /** POST /api/personnes — crée un élève */
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'prenom'   => 'required|string|max:100',
            'nom'      => 'required|string|max:100',
            'email'    => 'nullable|email|unique:personnes,email',
            'classe'   => 'nullable|string|max:50',
            'photo'    => 'nullable|image|mimes:jpeg,png|max:5120',
            'autorise' => 'nullable|boolean',
        ]);
        if ($v->fails())
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $data = $v->validated();
        if ($request->hasFile('photo'))
            $data['photo'] = $request->file('photo')->store('eleves', 'public');

        $data['autorise'] = $data['autorise'] ?? true;
        $data['actif']    = true;
        $p = Personne::create($data);

        return response()->json([
            'success' => true,
            'message' => $p->prenom . ' ' . $p->nom . ' ajouté(e).',
            'data'    => $p,
        ], 201);
    }

    /** PATCH /api/personnes/{personne}/encoding — sauvegarde encoding insightface */
    public function updateEncoding(Request $request, Personne $personne)
    {
        $v = Validator::make($request->all(), [
            'encoding'   => [
                'required',
                'array',
                'min:128',
                function ($attribute, $value, $fail) use ($personne) {
                    $duplicate = Personne::where('id', '!=', $personne->id)
                        ->whereNotNull('encoding')
                        ->get()
                        ->contains(fn($candidate) => $candidate->encoding === $value);

                    if ($duplicate) {
                        $fail('Cet encodage est déjà utilisé par un autre élève.');
                    }
                },
            ],
            'encoding.*' => 'required|numeric',
        ]);
        if ($v->fails())
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $personne->update(['encoding' => $request->encoding]);
        return response()->json(['success' => true, 'id' => $personne->id]);
    }

    /** DELETE /api/personnes/{personne} — supprime un élève */
    public function destroy(Personne $personne)
    {
        Storage::disk('public')->delete($personne->photo);
        $nom = $personne->prenom . ' ' . $personne->nom;
        $personne->delete();
        return response()->json(['success' => true, 'message' => $nom . ' supprimé(e).']);
    }
}
