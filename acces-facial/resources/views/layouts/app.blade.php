<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'AccèsFace') — Contrôle d'accès</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .sidebar-link {
            transition: all 0.15s ease;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #EFF6FF;
            color: #1D4ED8;
            border-left: 3px solid #1D4ED8;
        }

        .sidebar-link.active {
            font-weight: 600;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-green {
            background: #DCFCE7;
            color: #15803D;
        }

        .badge-red {
            background: #FEE2E2;
            color: #B91C1C;
        }

        .badge-orange {
            background: #FEF3C7;
            color: #B45309;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: 0.5
            }
        }

        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #1E293B;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 14px;
            z-index: 2000;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s ease;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1D4ED8, #7C3AED);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: #1D4ED8;
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.1);
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">

    <div id="toast" class="toast">✓ Action effectuée</div>

    <div class="flex h-screen overflow-hidden">

        {{-- SIDEBAR --}}
        <aside class="w-64 bg-white border-r border-gray-100 flex flex-col flex-shrink-0">
            <div class="px-6 py-5 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900">AccèsFace</p>
                        <p class="text-xs text-gray-400">Contrôle d'accès</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-2">Navigation</p>

                <a href="{{ route('dashboard') }}"
                    class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }} flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Tableau de bord
                </a>

                <a href="{{ route('eleves.index') }}"
                    class="sidebar-link {{ request()->routeIs('eleves.*') ? 'active' : '' }} flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Élèves
                    <span class="ml-auto bg-blue-100 text-blue-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                        {{ $totalEleves ?? 0 }}
                    </span>
                </a>

                <a href="{{ route('historique.index') }}"
                    class="sidebar-link {{ request()->routeIs('historique.*') ? 'active' : '' }} flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Historique
                </a>

                <a href="{{ route('inconnus.index') }}"
                    class="sidebar-link {{ request()->routeIs('inconnus.*') ? 'active' : '' }} flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Inconnus
                    @if(($totalInconnus ?? 0) > 0)
                    <span class="ml-auto bg-red-100 text-red-600 text-xs font-semibold px-2 py-0.5 rounded-full">
                        {{ $totalInconnus }}
                    </span>
                    @endif
                </a>

                <a href="{{ route('camera.index') }}"
                    class="sidebar-link {{ request()->routeIs('camera.*') ? 'active' : '' }} flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 10l4.553-2.069A1 1 0 0121 8.82v6.36a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    Caméra live
                    <span class="ml-auto flex items-center gap-1">
                        <span class="w-2 h-2 bg-green-500 rounded-full pulse"></span>
                    </span>
                </a>
            </nav>

            {{-- Statut système --}}
            <div class="px-4 py-4 border-t border-gray-100">
                <div class="bg-gray-50 rounded-lg p-3 space-y-3">

                    {{-- Serveur Python --}}
                    <p class="text-xs font-semibold text-gray-500">Services</p>

                    <div class="bg-white rounded-lg p-2.5 border border-gray-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-gray-700">Serveur Python</span>
                            <div class="flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full pulse" id="py-dot" style="background:#9CA3AF"></span>
                                <span class="text-xs" id="py-status" style="color:#9CA3AF">...</span>
                            </div>
                        </div>
                        <div class="flex gap-1.5">
                            <button id="btn-py-start" onclick="startServeur()"
                                class="flex-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium
                  py-1.5 rounded transition" style="display:none">
                                ▶ Start
                            </button>
                            <button id="btn-py-stop" onclick="stopServeur()"
                                class="flex-1 bg-red-500 hover:bg-red-600 text-white text-xs font-medium
                  py-1.5 rounded transition" style="display:none">
                                ■ Stop
                            </button>
                        </div>
                    </div>

                    {{-- MQTT --}}
                    <div class="bg-white rounded-lg p-2.5 border border-gray-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-gray-700">Broker MQTT</span>
                            <div class="flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full pulse" id="mqtt-dot" style="background:#9CA3AF"></span>
                                <span class="text-xs" id="mqtt-status" style="color:#9CA3AF">...</span>
                            </div>
                        </div>
                        <div class="flex gap-1.5">
                            <button id="btn-mqtt-start" onclick="startMqtt()"
                                class="flex-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium
                  py-1.5 rounded transition" style="display:none">
                                ▶ Start
                            </button>
                            <button id="btn-mqtt-stop" onclick="stopMqtt()"
                                class="flex-1 bg-red-500 hover:bg-red-600 text-white text-xs font-medium
                  py-1.5 rounded transition" style="display:none">
                                ■ Stop
                            </button>
                        </div>
                    </div>

                    {{-- ESP32 --}}
                    <div class="bg-white rounded-lg p-2.5 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-gray-700">ESP32</span>
                            <div class="flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full" id="esp32-dot" style="background:#9CA3AF"></span>
                                <span class="text-xs" id="esp32-text" style="color:#9CA3AF">...</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </aside>

        {{-- CONTENU PRINCIPAL --}}
        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="bg-white border-b border-gray-100 px-8 py-4 flex items-center justify-between sticky top-0 z-10">
                <div>
                    <h1 class="text-lg font-semibold text-gray-900">@yield('page-title', 'Tableau de bord')</h1>
                    <p class="text-sm text-gray-400">@yield('page-subtitle')</p>
                </div>
                <div class="flex items-center gap-4">
                    @yield('topbar-actions')
                    <div class="avatar">AD</div>
                </div>
            </header>

            {{-- PAGE --}}
            <main class="flex-1 overflow-y-auto">
                @yield('content')
            </main>

        </div>
    </div>

    {{-- TOAST JS --}}
    <script>
        const CSRF = '{{ csrf_token() }}';
        const NETWORK = {
            pythonUrl: @json($NETWORK['python_url'] ?? config('network.access_points.default.python_url', 'http://127.0.0.1:5000')),
            mqttUrl: @json($NETWORK['mqtt_url'] ?? config('network.access_points.default.mqtt_url', 'ws://127.0.0.1:9001/mqtt')),
            cameraUrl: @json($NETWORK['camera_url'] ?? config('network.access_points.default.camera_url', 'http://10.230.220.128:8080')),
            esp32Url: @json($NETWORK['esp32_url'] ?? config('network.access_points.default.esp32_url', 'http://10.230.220.60')),
        };

        function showToast(msg, type = 'success') {
            const t = document.getElementById('toast');
            t.textContent = msg;
            t.style.background = type === 'error' ? '#DC2626' : '#1E293B';
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 2800);
        }

        // ─── Statut Python (ping direct) ──────────────────
        async function verifierServeur() {
            try {
                const res = await fetch(NETWORK.pythonUrl + '/ping', {
                    signal: AbortSignal.timeout(2000)
                });
                const ok = res.ok;
                majStatut('py', ok, 'btn-py-start', 'btn-py-stop');
            } catch {
                majStatut('py', false, 'btn-py-start', 'btn-py-stop');
            }
        }

        // ─── Statut MQTT (via Laravel, rapide) ────────────
        async function verifierMqtt() {
            try {
                const res = await fetch('/mqtt/statut', {
                    signal: AbortSignal.timeout(2000)
                });
                const data = await res.json();
                majStatut('mqtt', data.actif, 'btn-mqtt-start', 'btn-mqtt-stop');
            } catch {
                majStatut('mqtt', false, 'btn-mqtt-start', 'btn-mqtt-stop');
            }
        }

        // ─── Statut ESP32 ─────────────────────────────────
        async function verifierEsp32() {
            try {
                const res = await fetch('/api/esp32/statut');
                const data = await res.json();
                const actif = data.statut === 'online';
                document.getElementById('esp32-dot').style.background = actif ? '#22C55E' : '#EF4444';
                document.getElementById('esp32-text').textContent = actif ? 'Connecté' : 'Hors ligne';
                document.getElementById('esp32-text').style.color = actif ? '#15803D' : '#B91C1C';
            } catch {
                document.getElementById('esp32-dot').style.background = '#EF4444';
                document.getElementById('esp32-text').textContent = 'Erreur';
            }
        }

        // ─── Actions ──────────────────────────────────────
        async function attendreServeurReady(maxTries = 10, delayMs = 2000) {
            for (let i = 0; i < maxTries; i++) {
                try {
                    const res = await fetch(NETWORK.pythonUrl + '/ping', {
                        signal: AbortSignal.timeout(1500)
                    });
                    if (res.ok) {
                        majStatut('py', true, 'btn-py-start', 'btn-py-stop');
                        showToast('Serveur Python en ligne', 'success');
                        return true;
                    }
                } catch {
                    // Le serveur n'est pas encore prêt, on retente.
                }
                await new Promise(resolve => setTimeout(resolve, delayMs));
            }
            majStatut('py', false, 'btn-py-start', 'btn-py-stop');
            showToast('Impossible de joindre le serveur Python', 'error');
            return false;
        }

        async function startServeur() {
            const btn = document.getElementById('btn-py-start');
            if (btn) {
                btn.disabled = true;
            }

            showToast('Démarrage du serveur Python lancé.');

            const response = await fetch('/serveur/start', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF
                }
            });

            if (!response.ok) {
                showToast('Échec du démarrage du serveur Python', 'error');
                if (btn) {
                    btn.disabled = false;
                }
                return;
            }

            majStatut('py', false, 'btn-py-start', 'btn-py-stop');
            setTimeout(verifierServeur, 2000);

            if (btn) {
                btn.disabled = false;
            }
        }

        async function stopServeur() {
            showToast('Arrêt du serveur Python en cours...');
            const response = await fetch('/serveur/stop', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF
                }
            });

            if (!response.ok) {
                showToast('Échec de l’arrêt du serveur Python', 'error');
                return;
            }

            showToast('Serveur Python arrêté avec succès');
            setTimeout(verifierServeur, 1000);
        }

        async function startMqtt() {
            showToast('Démarrage du broker MQTT en cours...');
            const response = await fetch('/mqtt/start', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF
                }
            });

            if (!response.ok) {
                showToast('Échec du démarrage du broker MQTT', 'error');
                return;
            }

            showToast('Broker MQTT démarré avec succès');
            setTimeout(verifierMqtt, 2000);
        }

        async function stopMqtt() {
            showToast('Arrêt du broker MQTT en cours...');
            const response = await fetch('/mqtt/stop', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF
                }
            });

            if (!response.ok) {
                showToast('Échec de l’arrêt du broker MQTT', 'error');
                return;
            }

            showToast('Broker MQTT arrêté avec succès');
            setTimeout(verifierMqtt, 1000);
        }

        // ─── Helper ───────────────────────────────────────
        function majStatut(prefix, actif, btnStart, btnStop) {
            document.getElementById(prefix + '-dot').style.background = actif ? '#22C55E' : '#EF4444';
            document.getElementById(prefix + '-status').textContent = actif ? 'En ligne' : 'Hors ligne';
            document.getElementById(prefix + '-status').style.color = actif ? '#15803D' : '#B91C1C';
            document.getElementById(btnStart).style.display = actif ? 'none' : 'block';
            document.getElementById(btnStop).style.display = actif ? 'block' : 'none';
        }

        // ─── Polling décalé ───────────────────────────────
        verifierServeur();
        setTimeout(verifierMqtt, 3000);
        setTimeout(verifierEsp32, 6000);

        // Aucun rafraîchissement automatique : la page ne se met plus à jour seule.
    </script>

    @stack('scripts')
</body>

</html>
