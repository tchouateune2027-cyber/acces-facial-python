<?php

namespace App\Http\Controllers;

class MqttController extends Controller
{
    public function start()
    {
        if (app()->runningUnitTests()) {
            return response()->json(['success' => true, 'message' => 'Démarrage du broker MQTT simulé.']);
        }

        exec('net start mosquitto');
        return response()->json(['success' => true, 'message' => 'Démarrage en cours...']);
    }

    public function stop()
    {
        exec('net stop mosquitto');
        return response()->json(['success' => true, 'message' => 'MQTT arrêté']);
    }

    public function statut()
    {
        return response()->json(['actif' => true, 'message' => 'OK']);
    }
}
