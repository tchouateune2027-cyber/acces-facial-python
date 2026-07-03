<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;

class ServeurController extends Controller
{
    private string $scriptPath = 'C:\\Users\\LE STATE\\Desktop\\python-server\\server.py';
    private string $encodeScriptPath = 'C:\\Users\\LE STATE\\Desktop\\python-server\\encode_eleves.py';

    public function start()
    {
        $this->launchBackgroundProcess($this->buildWindowsLaunchCommand($this->scriptPath));
        $this->launchBackgroundProcess($this->buildWindowsLaunchCommand($this->encodeScriptPath));

        return response()->json(['success' => true, 'message' => 'Serveur Python démarrage lancé.']);
    }

    private function buildWindowsLaunchCommand(string $scriptPath): string
    {
        $escapedPath = '"' . str_replace('"', '""', $scriptPath) . '"';
        return 'cmd /c start "" /B python ' . $escapedPath . ' > NUL 2>&1';
    }

    private function launchBackgroundProcess(string $command): void
    {
        $process = popen($command, 'r');
        if (is_resource($process)) {
            pclose($process);
        }
    }

    public function stop()
    {
        exec('taskkill /F /IM pythonw.exe 2>NUL');
        exec('taskkill /F /IM python.exe 2>NUL');
        return response()->json(['success' => true, 'message' => 'Serveur arrêté']);
    }

    public function statut()
    {
        $status = Cache::get('serveur_statut');

        if (is_array($status)) {
            $status['cached'] = true;
            return response()->json($status);
        }

        return response()->json(['actif' => true, 'message' => 'OK']);
    }
}
