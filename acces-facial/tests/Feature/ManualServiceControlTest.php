<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ManualServiceControlTest extends TestCase
{
    public function test_server_start_launches_python_server_without_blocking(): void
    {
        $response = $this->postJson(route('serveur.start'));

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'message']);

        $this->assertStringContainsString('Serveur Python', $response->json('message'));
    }

    public function test_mqtt_start_returns_success_without_privilege_errors(): void
    {
        $response = $this->postJson(route('mqtt.start'));

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'message']);

        $this->assertStringContainsString('Démarrage', $response->json('message'));
    }

    public function test_server_status_returns_cached_result_when_available(): void
    {
        Cache::put('serveur_statut', ['actif' => true, 'message' => 'En ligne', 'cached' => true], 30);

        $response = $this->getJson(route('serveur.statut'));

        $response->assertOk()
            ->assertJsonFragment(['actif' => true])
            ->assertJsonFragment(['cached' => true]);
    }
}
