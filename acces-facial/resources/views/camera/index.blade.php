@extends('layouts.app')

@section('title', 'Caméra live')
@section('page-title', 'Caméra live')
@section('page-subtitle', 'Flux IP Webcam — Téléphone Android')

@section('content')
<div class="px-8 py-6">
    <div class="grid grid-cols-1 xl:grid-cols-[2fr_1fr] gap-6">

        {{-- FLUX CAMÉRA --}}
        <div class="bg-white rounded-xl border border-gray-100 overflow-hidden xl:col-span-1">
            <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900 text-sm">Flux caméra</h2>
                <span class="flex items-center gap-1.5 text-xs font-medium" id="cam-status">
                    <span class="w-2 h-2 rounded-full bg-gray-300" id="status-dot"></span>
                    <span id="status-text">Déconnecté</span>
                </span>
            </div>

            <div class="p-5">

                {{-- Aperçu vidéo --}}
                <div class="bg-gray-900 rounded-xl overflow-hidden mb-4"
                    style="aspect-ratio:16/9;min-height:380px;display:flex;align-items:center;justify-content:center;position:relative">

                    <img id="mjpeg-stream" src="" alt="Flux caméra"
                        style="width:100%;height:100%;object-fit:cover;display:none;border-radius:12px"
                        onerror="streamErreur()"
                        onload="streamOk()" />

                    <div id="camera-idle" class="text-center px-6">
                        <div class="w-20 h-20 border-2 border-blue-400 rounded-2xl mx-auto mb-4
                            flex items-center justify-center" style="border-color:rgba(96,165,250,0.4)">
                            <svg class="w-10 h-10 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M15 10l4.553-2.069A1 1 0 0121 8.82v6.36a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <p class="text-blue-300 text-sm font-semibold">Connexion en cours...</p>
                        <p class="text-gray-500 text-xs mt-1">Connexion automatique à IP Webcam</p>
                    </div>

                    <div id="camera-error" style="display:none" class="text-center px-6">
                        <svg class="w-10 h-10 text-red-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <p class="text-red-300 text-sm font-semibold">Connexion impossible</p>
                        <p class="text-gray-500 text-xs mt-1">Vérifie que IP Webcam est lancée sur le téléphone</p>
                        <button onclick="connecterStream()"
                            class="mt-3 px-4 py-1.5 bg-blue-600 text-white text-xs rounded-lg">
                            Réessayer
                        </button>
                    </div>

                    {{-- Indicateur analyse en cours --}}
                    <div id="analyse-overlay" style="display:none;position:absolute;top:12px;right:12px">
                        <span class="bg-yellow-500 text-white text-xs font-semibold px-3 py-1.5 rounded-full flex items-center gap-1.5">
                            <span class="w-2 h-2 bg-white rounded-full animate-pulse"></span>
                            Analyse en cours...
                        </span>
                    </div>
                </div>

                {{-- URL manuelle --}}
                <div class="bg-gray-50 rounded-xl p-4 mb-4">
                    <p class="text-xs font-semibold text-gray-600 mb-3">🔗 URL du flux IP Webcam</p>
                    <div class="flex gap-2">
                        <input id="url-input" type="text"
                            value="{{ rtrim($NETWORK['camera_url'] ?? config('network.access_points.default.camera_url', 'http://10.230.220.128:8080'), '/') }}/video"
                            class="flex-1 border border-gray-200 rounded-lg px-3 py-2.5 text-sm
                                bg-white font-mono focus:outline-none focus:border-blue-400" />
                        <button onclick="connecterStream()" id="btn-connect"
                            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium
                                px-4 rounded-lg transition">
                            Connecter
                        </button>
                        <button onclick="deconnecterStream()" id="btn-disconnect" style="display:none"
                            class="border border-gray-200 text-gray-600 text-sm font-medium
                                px-4 rounded-lg hover:bg-gray-50 transition">
                            Déconnecter
                        </button>
                    </div>
                </div>

                {{-- Bouton capture manuelle --}}
                <button id="capture-btn" onclick="captureManuelle()" style="display:none"
                    class="w-full bg-green-600 hover:bg-green-700 text-white text-sm font-semibold
                        py-3 rounded-lg transition flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Capturer et analyser manuellement
                </button>

            </div>
        </div>

        {{-- COLONNE DROITE --}}
        <aside class="space-y-5">

            {{-- Dernière décision --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-gray-900 text-sm">Dernière décision</h2>
                    <span class="text-xs text-gray-400 font-mono" id="last-update">—</span>
                </div>
                <div id="decision-box" class="rounded-lg p-4 border bg-gray-50 border-gray-100">
                    <p class="text-sm text-gray-400">En attente d'une détection PIR...</p>
                </div>
            </div>

            {{-- LCD simulé --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="font-semibold text-gray-900 text-sm mb-3">Affichage LCD 16×2</h2>
                <div style="background:#1a2e1a;border-radius:8px;padding:16px 20px;
                    font-family:'Courier New',monospace;color:#4ade80;font-size:14px;
                    line-height:1.8;border:2px solid #166534;letter-spacing:0.05em">
                    <div id="lcd-line1">Controle Acces</div>
                    <div id="lcd-line2">Approchez SVP</div>
                </div>
                <p class="text-xs text-gray-400 mt-2">
                    Mis à jour automatiquement via MQTT
                </p>
            </div>

            {{-- Statut système --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="font-semibold text-gray-900 text-sm mb-4">État du système</h2>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full" id="dot-webcam" style="background:#9CA3AF"></span>
                            <span class="text-sm text-gray-700">IP Webcam</span>
                        </div>
                        <span class="text-xs font-mono" id="txt-webcam" style="color:#9CA3AF">—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full" id="dot-python" style="background:#9CA3AF"></span>
                            <span class="text-sm text-gray-700">Serveur Python</span>
                        </div>
                        <span class="text-xs font-mono" id="txt-python" style="color:#9CA3AF">—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full" id="dot-esp32" style="background:#9CA3AF"></span>
                            <span class="text-sm text-gray-700">ESP32</span>
                        </div>
                        <span class="text-xs font-mono" id="txt-esp32" style="color:#9CA3AF">—</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 bg-purple-400 rounded-full pulse"></span>
                            <span class="text-sm text-gray-700">Buzzer KY-006</span>
                        </div>
                        <span class="text-xs text-gray-400 font-mono">GPIO 25</span>
                    </div>
                </div>
            </div>

            {{-- Derniers passages --}}
            <div class="bg-white rounded-xl border border-gray-100 p-5">
                <h2 class="font-semibold text-gray-900 text-sm mb-3">Derniers passages</h2>
                <div id="passages-list" class="space-y-2">
                    <p class="text-xs text-gray-400">Aucun passage détecté</p>
                </div>
            </div>

        </aside>
    </div>
</div>

<canvas id="capture-canvas" style="display:none"></canvas>
@endsection

@push('scripts')
<script>
    const PYTHON_URL = @json($NETWORK['python_url'] ?? config('network.access_points.default.python_url', 'http://127.0.0.1:5000'));
    const CAMERA_URL = @json($NETWORK['camera_url'] ?? config('network.access_points.default.camera_url', 'http://10.230.220.128:8080'));

    let streamActif = false;
    let errCount = 0;
    let lcdTimer = null;
    let passages = [];

    const img = document.getElementById('mjpeg-stream');

    // ─── Connexion automatique au chargement ──────────
    window.addEventListener('load', () => {
        setTimeout(connecterStream, 500);
        verifierPython();
        verifierEsp32();
        verifierWebcam();
        setInterval(verifierPython, 60000);
        setInterval(verifierEsp32, 60000);
        setInterval(verifierDernierAcces, 10000);
    });

    // ─── Flux vidéo ───────────────────────────────────
    function connecterStream() {
        const url = document.getElementById('url-input').value.trim();
        errCount = 0;
        img.style.display = 'block';
        document.getElementById('camera-idle').style.display = 'none';
        document.getElementById('camera-error').style.display = 'none';
        setStatut('Connexion...', '#F59E0B');
        img.src = url;

        setTimeout(() => {
            if (!streamActif) streamErreur();
        }, 5000);
    }

    function streamOk() {
        if (streamActif) return;
        streamActif = true;
        errCount = 0;
        setStatut('En direct', '#22C55E');
        document.getElementById('btn-connect').style.display = 'none';
        document.getElementById('btn-disconnect').style.display = 'flex';
        document.getElementById('capture-btn').style.display = 'flex';
        document.getElementById('dot-webcam').style.background = '#22C55E';
        document.getElementById('txt-webcam').textContent = 'En ligne';
        document.getElementById('txt-webcam').style.color = '#15803D';
    }

    function streamErreur() {
        errCount++;
        if (errCount >= 2) {
            img.style.display = 'none';
            document.getElementById('camera-error').style.display = 'block';
            setStatut('Erreur flux', '#EF4444');
            streamActif = false;
            document.getElementById('capture-btn').style.display = 'none';
            document.getElementById('btn-connect').style.display = 'flex';
            document.getElementById('btn-disconnect').style.display = 'none';
            document.getElementById('dot-webcam').style.background = '#EF4444';
            document.getElementById('txt-webcam').textContent = 'Hors ligne';
            document.getElementById('txt-webcam').style.color = '#B91C1C';
        }
    }

    function deconnecterStream() {
        img.src = '';
        img.style.display = 'none';
        streamActif = false;
        document.getElementById('camera-idle').style.display = 'block';
        document.getElementById('camera-error').style.display = 'none';
        document.getElementById('btn-connect').style.display = 'flex';
        document.getElementById('btn-disconnect').style.display = 'none';
        document.getElementById('capture-btn').style.display = 'none';
        setStatut('Déconnecté', '#9CA3AF');
    }

    // ─── Capture manuelle ─────────────────────────────
    async function captureManuelle() {
        const btn = document.getElementById('capture-btn');
        btn.disabled = true;
        btn.textContent = '⏳ Analyse...';
        document.getElementById('analyse-overlay').style.display = 'block';
        showToast('Analyse de la scène en cours...');

        const shotUrl = CAMERA_URL + '/shot.jpg';
        try {
            const res = await fetch(`${PYTHON_URL}/recognize_url`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    stream_url: shotUrl
                })
            });
            const data = await res.json();
            afficherDecision(data);
        } catch (e) {
            afficherDecision({
                statut: 'erreur',
                message: 'Serveur Python inaccessible'
            });
        }

        document.getElementById('analyse-overlay').style.display = 'none';
        btn.disabled = false;
        btn.innerHTML = '📷 Capturer et analyser manuellement';
    }

    // ─── Résultat ─────────────────────────────────────
    function afficherDecision(data) {
        const box = document.getElementById('decision-box');
        const now = new Date().toLocaleTimeString('fr-FR');
        document.getElementById('last-update').textContent = now;

        if (data.statut === 'autorise') {
            box.className = 'rounded-lg p-4 border bg-green-50 border-green-100';
            box.innerHTML = '<span class="status-badge badge-green">✓ Accès autorisé</span>' +
                '<p class="font-semibold text-gray-900 mt-2">' + (data.prenom ?? '') + ' ' + (data.nom ?? '') + '</p>' +
                '<p class="text-xs text-gray-400 mt-1">Confiance : ' + ((data.confiance ?? 0) * 100).toFixed(1) + '%</p>';
            majLcd('Bonjour', ((data.prenom ?? '') + ' ' + (data.nom ?? '')).substring(0, 16));
            showToast('✓ Accès autorisé');
        } else if (data.statut === 'refuse') {
            box.className = 'rounded-lg p-4 border bg-red-50 border-red-100';
            box.innerHTML = '<span class="status-badge badge-red">✗ Accès refusé</span>' +
                '<p class="font-semibold text-gray-900 mt-2">' + (data.prenom ?? '') + ' ' + (data.nom ?? '') + '</p>';
            majLcd('Acces Refuse', ((data.prenom ?? '') + ' ' + (data.nom ?? '')).substring(0, 16));
            showToast('✗ Accès refusé', 'error');
        } else if (data.statut === 'inconnu') {
            box.className = 'rounded-lg p-4 border bg-amber-50 border-amber-100';
            box.innerHTML = '<span class="status-badge badge-orange">⚠ Visage inconnu</span>' +
                '<p class="font-semibold text-gray-900 mt-2">Personne non enregistrée</p>';
            majLcd('Acces Refuse', 'Inconnu');
            showToast('⚠ Visage inconnu', 'error');
        } else {
            box.className = 'rounded-lg p-4 border bg-gray-50 border-gray-100';
            box.innerHTML = '<p class="text-sm text-gray-500">' + (data.message ?? 'Erreur') + '</p>';
        }

        ajouterPassage(data, new Date().toLocaleTimeString('fr-FR'));
    }

    function majLcd(l1, l2) {
        document.getElementById('lcd-line1').textContent = l1;
        document.getElementById('lcd-line2').textContent = l2;
        if (lcdTimer) clearTimeout(lcdTimer);
        lcdTimer = setTimeout(() => {
            document.getElementById('lcd-line1').textContent = 'Controle Acces';
            document.getElementById('lcd-line2').textContent = 'Approchez SVP';
        }, 5000);
    }

    function ajouterPassage(data, heure) {
        passages.unshift({
            data,
            heure
        });
        if (passages.length > 5) passages.pop();

        const list = document.getElementById('passages-list');
        list.innerHTML = passages.map(p => {
            const couleur = p.data.statut === 'autorise' ? 'text-green-600' :
                p.data.statut === 'refuse' ? 'text-red-500' : 'text-amber-500';
            const icone = p.data.statut === 'autorise' ? '✓' :
                p.data.statut === 'refuse' ? '✗' : '⚠';
            const nom = p.data.statut !== 'inconnu' ?
                (p.data.prenom ?? '') + ' ' + (p.data.nom ?? '') :
                'Inconnu';
            return `<div class="flex items-center justify-between text-xs">
            <span class="${couleur} font-medium">${icone} ${nom}</span>
            <span class="text-gray-400">${p.heure}</span>
        </div>`;
        }).join('');
    }

    // ─── Vérification automatique du dernier accès ────
    async function verifierDernierAcces() {
        try {
            const res = await fetch('/api/acces?limit=1', {
                signal: AbortSignal.timeout(2000)
            });
            const data = await res.json();
            const acces = data.data?.[0];
            if (acces && acces.created_at) {
                const dernierTime = new Date(acces.created_at).getTime();
                const maintenant = Date.now();
                // Si le dernier accès date de moins de 15s → afficher
                if (maintenant - dernierTime < 15000) {
                    afficherDecision({
                        statut: acces.statut,
                        prenom: acces.personne?.prenom ?? '',
                        nom: acces.personne?.nom ?? '',
                        confiance: acces.confiance
                    });
                }
            }
        } catch (e) {}
    }

    // ─── Statut composants ────────────────────────────
    async function verifierPython() {
        try {
            const res = await fetch(`${PYTHON_URL}/ping`, {
                signal: AbortSignal.timeout(2000)
            });
            const ok = res.ok;
            document.getElementById('dot-python').style.background = ok ? '#22C55E' : '#EF4444';
            document.getElementById('txt-python').textContent = ok ? 'En ligne' : 'Hors ligne';
            document.getElementById('txt-python').style.color = ok ? '#15803D' : '#B91C1C';
        } catch {
            document.getElementById('dot-python').style.background = '#EF4444';
            document.getElementById('txt-python').textContent = 'Hors ligne';
            document.getElementById('txt-python').style.color = '#B91C1C';
        }
    }

    async function verifierEsp32() {
        try {
            const res = await fetch('/api/esp32/statut', {
                signal: AbortSignal.timeout(2000)
            });
            const data = await res.json();
            const ok = data.statut === 'online';
            document.getElementById('dot-esp32').style.background = ok ? '#22C55E' : '#EF4444';
            document.getElementById('txt-esp32').textContent = ok ? 'Connecté' : 'Hors ligne';
            document.getElementById('txt-esp32').style.color = ok ? '#15803D' : '#B91C1C';
        } catch {
            document.getElementById('dot-esp32').style.background = '#EF4444';
            document.getElementById('txt-esp32').textContent = 'Hors ligne';
        }
    }

    async function verifierWebcam() {
        if (streamActif) return;
        // Réessayer la connexion automatiquement si déconnecté
        connecterStream();
    }

    function setStatut(label, color) {
        document.getElementById('status-text').textContent = label;
        document.getElementById('status-dot').style.background = color;
    }
</script>
@endpush
