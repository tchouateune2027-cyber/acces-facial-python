<?php

namespace Tests\Feature;

use App\Models\Personne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EleveEncodingValidationTest extends TestCase
{
    use RefreshDatabase;

    private function encodingValide(): array
    {
        return array_map(fn($i) => round($i / 128, 6), range(1, 128));
    }

    public function test_deux_eleves_ne_peuvent_pas_avoir_le_meme_encodage(): void
    {
        $encoding = $this->encodingValide();

        $first = Personne::create([
            'prenom' => 'JEAN',
            'nom' => 'DUPONT',
            'matricule' => 'M-001',
            'email' => 'jean@example.com',
            'autorise' => true,
            'actif' => true,
            'encoding' => $encoding,
        ]);

        $second = Personne::create([
            'prenom' => 'ALICE',
            'nom' => 'MARTIN',
            'matricule' => 'M-002',
            'email' => 'alice@example.com',
            'autorise' => true,
            'actif' => true,
        ]);

        $response = $this->patchJson('/api/personnes/' . $second->id . '/encoding', [
            'encoding' => $encoding,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['encoding']);
    }
}
