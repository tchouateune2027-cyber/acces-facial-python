<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NetworkResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class ServiceApiController extends Controller
{
    private function resolver(): NetworkResolver
    {
        return new NetworkResolver();
    }

    private function pythonUrl(): string
    {
        return $this->resolver()->get('python_url', request())
            ?? config('network.access_points.default.python_url', 'http://10.230.220.48:5000');
    }

    private function mqttBroker(): string
    {
        return $this->resolver()->get('mqtt_broker', request())
            ?? config('network.access_points.default.mqtt_broker', '10.230.220.48');
    }

    private function mqttUrl(): string
    {
        return $this->resolver()->get('mqtt_url', request())
            ?? config('network.access_points.default.mqtt_url', 'ws://10.230.220.48:9001/mqtt');
    }
    /**
     * GET /api/services/health — Vérifier la santé de tous les services
     */
    public function health()
    {
        $pythonUrl = $this->pythonUrl();
        $mqttBroker = $this->mqttBroker();

        $pythonStatus = $this->checkPython($pythonUrl);
        $mqttStatus = $this->checkMQTT($mqttBroker);

        // Cache le statut pour un suivi historique
        Cache::put('service_health', [
            'python' => $pythonStatus,
            'mqtt' => $mqttStatus,
            'timestamp' => now()->toIso8601String(),
        ], 60);

        return response()->json([
            'success' => true,
            'services' => [
                'python' => $pythonStatus,
                'mqtt' => $mqttStatus,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * POST /api/services/python/restart — Redémarrer le serveur Python
     */
    public function restartPython()
    {
        try {
            $pythonUrl = $this->pythonUrl();

            // Essayer l'endpoint /restart s'il existe
            $response = Http::timeout(5)->post("$pythonUrl/restart", []);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Python server redémarré',
                    'timestamp' => now()->toIso8601String(),
                ]);
            }
        } catch (\Exception $e) {
            // Le serveur peut être down, retourner une erreur gracieuse
        }

        return response()->json([
            'success' => false,
            'message' => 'Impossible de redémarrer Python server',
            'hint' => 'Redémarrez manuellement : python server.py',
        ], 503);
    }

    /**
     * POST /api/services/mqtt/restart — Redémarrer la connexion MQTT
     */
    public function restartMQTT()
    {
        try {
            $pythonUrl = $this->pythonUrl();

            // Envoyer une requête au Python pour reconnexion MQTT
            $response = Http::timeout(5)->post("$pythonUrl/mqtt/reconnect", []);

            if ($response->successful()) {
                Cache::put('mqtt_last_restart', now(), 3600);
                return response()->json([
                    'success' => true,
                    'message' => 'MQTT reconnecté',
                    'timestamp' => now()->toIso8601String(),
                ]);
            }
        } catch (\Exception $e) {
            // Silencieux si Python est down
        }

        return response()->json([
            'success' => false,
            'message' => 'Impossible de reconnectrer MQTT',
            'hint' => 'Vérifiez que le broker MQTT est en ligne',
        ], 503);
    }

    /**
     * POST /api/services/python/connect — Démarrer la surveillance Python
     */
    public function connectPython()
    {
        try {
            $pythonUrl = $this->pythonUrl();

            // Vérifier que Python répond
            $response = Http::timeout(3)->get("$pythonUrl/ping");

            if ($response->successful()) {
                Cache::put('python_connected', true, 3600);
                return response()->json([
                    'success' => true,
                    'message' => 'Python connecté',
                ]);
            }
        } catch (\Exception $e) {
            // Python ne répond pas
        }

        return response()->json([
            'success' => false,
            'message' => 'Python serveur inaccessible',
        ], 503);
    }

    /**
     * POST /api/services/python/disconnect — Arrêter la surveillance Python
     */
    public function disconnectPython()
    {
        Cache::put('python_connected', false, 3600);

        return response()->json([
            'success' => true,
            'message' => 'Python déconnecté (mode surveillance arrêté)',
        ]);
    }

    /**
     * POST /api/services/mqtt/connect — Activer MQTT
     */
    public function connectMQTT()
    {
        try {
            $pythonUrl = $this->pythonUrl();

            // Demander à Python de se connecter au broker MQTT
            $response = Http::timeout(5)->post("$pythonUrl/mqtt/connect", []);

            if ($response->successful()) {
                Cache::put('mqtt_connected', true, 3600);
                return response()->json([
                    'success' => true,
                    'message' => 'MQTT connecté',
                ]);
            }
        } catch (\Exception $e) {
            // Python down
        }

        return response()->json([
            'success' => false,
            'message' => 'Impossible de connecter MQTT',
        ], 503);
    }

    /**
     * POST /api/services/mqtt/disconnect — Désactiver MQTT
     */
    public function disconnectMQTT()
    {
        try {
            $pythonUrl = $this->pythonUrl();

            // Demander à Python de déconnecter le broker MQTT
            Http::timeout(3)->post("$pythonUrl/mqtt/disconnect", []);

            Cache::put('mqtt_connected', false, 3600);
        } catch (\Exception $e) {
            // Silencieux
        }

        return response()->json([
            'success' => true,
            'message' => 'MQTT déconnecté',
        ]);
    }

    /**
     * Vérifier l'état du serveur Python
     */
    private function checkPython(string $pythonUrl)
    {
        try {
            $response = Http::timeout(2)->get("$pythonUrl/ping");

            return [
                'status' => 'online',
                'reachable' => $response->successful(),
                'timestamp' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'offline',
                'reachable' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * Vérifier l'état du broker MQTT
     */
    private function checkMQTT(string $mqttBroker)
    {
        // Pour éviter l’incohérence, on teste le broker configuré puis localhost.
        $hosts = array_unique([$mqttBroker, '127.0.0.1', 'localhost']);
        $ports = [1883, 9001];

        foreach ($hosts as $host) {
            foreach ($ports as $port) {
                $sock = @fsockopen($host, $port, $errno, $errstr, 1);
                if (is_resource($sock)) {
                    fclose($sock);
                    return [
                        'status' => 'online',
                        'broker' => $host,
                        'port' => $port,
                        'timestamp' => now()->toIso8601String(),
                    ];
                }
            }
        }

        return [
            'status' => 'offline',
            'broker' => $mqttBroker,
            'error' => 'Broker inaccessible sur ports 1883/9001',
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
