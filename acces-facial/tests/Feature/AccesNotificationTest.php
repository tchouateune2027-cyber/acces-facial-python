<?php

namespace Tests\Feature;

use App\Models\Acces;
use App\Models\User;
use App\Notifications\TentativeAccesNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccesNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_tentative_d_acces_envoie_une_notification_aux_utilisateurs(): void
    {
        Notification::fake();

        $users = User::factory()->count(2)->create();

        $response = $this->postJson('/api/acces', [
            'statut' => 'autorise',
            'personne_id' => null,
            'source' => 'test',
            'confiance' => 0.99,
        ]);

        $response->assertStatus(201);

        $acces = Acces::latest()->first();

        Notification::assertSentTo($users, TentativeAccesNotification::class, function (TentativeAccesNotification $notification, $channels) use ($acces) {
            return $notification->acces->id === $acces->id && in_array('database', $channels, true);
        });
    }
}
