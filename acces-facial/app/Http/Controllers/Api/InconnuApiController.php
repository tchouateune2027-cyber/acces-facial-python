<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inconnu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class InconnuApiController extends Controller
{
    /** GET /api/inconnus — liste les visages non traités */
    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'data'    => Inconnu::nonTraites()->latest()->paginate(20),
        ]);
    }

    /** POST /api/inconnus — sauvegarde un visage inconnu (appelé par Python) */
    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'photo'      => 'nullable|image|mimes:jpeg,png|max:5120',
            'encoding'   => 'nullable|array',
            'encoding.*' => 'nullable|numeric',
            'confiance'  => 'nullable|numeric|min:0|max:1',
        ]);
        if ($v->fails())
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);

        $data = $v->validated();
        if ($request->hasFile('photo'))
            $data['photo'] = $request->file('photo')->store('inconnus', 'public');

        $inconnu = Inconnu::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Visage inconnu sauvegardé.',
            'data'    => ['id' => $inconnu->id],
        ], 201);
    }

    /** DELETE /api/inconnus/{inconnu} — supprime un inconnu */
    public function destroy(Inconnu $inconnu)
    {
        Storage::disk('public')->delete($inconnu->photo);
        $inconnu->delete();
        return response()->json([
            'success' => true,
            'message' => 'Visage inconnu supprimé.',
        ]);
    }
}
