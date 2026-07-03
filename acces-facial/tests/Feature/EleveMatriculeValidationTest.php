<?php

namespace Tests\Feature;

use App\Models\Personne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EleveMatriculeValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_matricule_deja_utilise_est_refuse_lors_de_l_enregistrement(): void
    {
        Personne::create([
            'prenom' => 'JEAN',
            'nom' => 'DUPONT',
            'matricule' => 'M-001',
            'email' => 'jean@example.com',
            'autorise' => true,
            'actif' => true,
        ]);

        $response = $this->from('/eleves')->post('/eleves', [
            'prenom' => 'ALICE',
            'nom' => 'MARTIN',
            'matricule' => 'M-001',
            'email' => 'alice@example.com',
            'classe' => 'Terminale A',
            'autorise' => '1',
        ]);

        $response->assertSessionHasErrors(['matricule']);
        $response->assertRedirect();
    }
}
