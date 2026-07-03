<?php

namespace App\Jobs;

use App\Models\Personne;
use App\Services\NetworkResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EncoderEleveJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(public Personne $eleve) {}

    public function handle(): void
    {
        $photoPath = storage_path('app/public/' . $this->eleve->photo);

        if (!file_exists($photoPath)) {
            Log::warning("Photo introuvable : {$photoPath}");
            return;
        }

        try {
            $resolver = new \App\Services\NetworkResolver();
            $pythonUrl = rtrim($resolver->get('python_url') ?? config('network.access_points.default.python_url', 'http://127.0.0.1:5000'), '/');

            $response = Http::timeout(20)
                ->attach('photo', file_get_contents($photoPath), 'photo.jpg')
                ->post($pythonUrl . '/encode');

            if (!$response->successful()) {
                Log::warning("Échec encodage : " . $response->body());
                return;
            }

            $result = $response->json();

            if (!($result['success'] ?? false)) {
                Log::warning("Aucun visage pour {$this->eleve->prenom} {$this->eleve->nom}");
                return;
            }

            $this->eleve->update(['encoding' => $result['encoding']]);

            Http::timeout(5)->post($pythonUrl . '/reload');

            Log::info("Encodage réussi : {$this->eleve->prenom} {$this->eleve->nom}");
        } catch (\Exception $e) {
            Log::error("Erreur encodage : " . $e->getMessage());
        }
    }
}
