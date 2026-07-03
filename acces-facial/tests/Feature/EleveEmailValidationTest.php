<?php

namespace Tests\Feature;

use App\Models\Personne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EleveEmailValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_email_deja_utilise_est_refuse_lors_de_l_enregistrement(): void
    {
        Personne::create([
            'prenom' => 'Jean',
            'nom' => 'Dupont',
            'email' => 'dupont@example.com',
            'autorise' => true,
            'actif' => true,
        ]);

        $response = $this->from('/eleves')->post('/eleves', [
            'prenom' => 'Alice',
            'nom' => 'Martin',
            'email' => 'dupont@example.com',
            'classe' => 'Terminale A',
            'autorise' => '1',
        ]);

        $response->assertSessionHasErrors(['email']);
        $response->assertRedirect();
    }
}
