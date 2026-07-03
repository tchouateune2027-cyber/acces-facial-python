<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>AccèsFace — Caméra</title>
    <script src="https://unpkg.com/mqtt/dist/mqtt.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #0f172a;
            color: white;
            font-family: sans-serif;
            height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        #status {
            position: fixed;
            top: 16px;
            left: 50%;
            transform: translateX(-50%);
            background: #1e293b;
            padding: 8px 20px;
            border-radius: 999px;
            font-size: 13px;
            z-index: 10;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ef4444;
        }

        #dot.connected {
            background: #22c55e;
        }

        #dot.active {
            background: #f59e0b;
            animation: pulse 1s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: 0.4
            }
        }

        #video-wrap {
            width: 100%;
            max-width: 480px;
            position: relative;
        }

        video {
            width: 100%;
            border-radius: 12px;
            display: none;
            transform: scaleX(-1);
        }

        video.active {
            display: block;
        }

        #idle {
            text-align: center;
            padding: 40px 20px;
        }

        #idle .icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        #idle p {
            color: #94a3b8;
            font-size: 14px;
        }

        #result {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            padding: 12px 24px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            display: none;
            text-align: center;
            min-width: 220px;
        }

        #result.autorise {
            background: #166534;
            color: #bbf7d0;
        }

        #result.refuse {
            background: #7f1d1d;
            color: #fecaca;
        }

        #result.inconnu {
            background: #78350f;
            color: #fde68a;
        }

        canvas {
            display: none;
        }
    </style>
</head>

<body>

    <div id="status">
        <span id="dot"></span>
        <span id="status-text">Connexion MQTT...</span>
    </div>

    <div id="video-wrap">
        <div id="idle">
            <div class="icon">📷</div>
            <p>En attente de détection PIR...</p>
            <p style="margin-top:8px;font-size:12px;color:#475569">
                La caméra s'activera automatiquement
            </p>
        </div>
        <video id="video" autoplay playsinline></video>
    </div>

    <div id="result"></div>
    <canvas id="canvas"></canvas>

    <script>
        const MQTT_URL = @json($NETWORK['mqtt_url'] ?? config('network.access_points.default.mqtt_url', 'wss://broker.emqx.io:8084/mqtt'));
        const PYTHON_URL = @json($NETWORK['python_url'] ?? config('network.access_points.default.python_url', 'https://radar-avalanche-laborious.ngrok-free.dev'));
        let stream = null;
        let client = null;

        // ─── MQTT ─────────────────────────────────────────
        function connecterMqtt() {
            client = mqtt.connect(MQTT_URL);

            client.on('connect', () => {
                setStatut('En attente...', 'connected');
                client.subscribe('acces/camera/allumer');
                client.subscribe('acces/camera/eteindre');
            });

            client.on('message', (topic, payload) => {
                if (topic === 'acces/camera/allumer') {
                    allumerCamera();
                } else if (topic === 'acces/camera/eteindre') {
                    eteindrCamera();
                }
            });

            client.on('error', (err) => {
                setStatut('Erreur MQTT', '');
                console.error(err);
            });

            client.on('disconnect', () => {
                setStatut('Déconnecté', '');
            });
        }

        // ─── Caméra ───────────────────────────────────────
        async function allumerCamera() {
            setStatut('Caméra active...', 'active');
            document.getElementById('idle').style.display = 'none';
            document.getElementById('video').classList.add('active');

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'environment',
                        width: 640,
                        height: 480
                    },
                    audio: false
                });
                document.getElementById('video').srcObject = stream;

                // Attendre 2s que la caméra soit prête puis capturer
                setTimeout(capturerEtEnvoyer, 2000);

            } catch (e) {
                setStatut('Erreur caméra', '');
                console.error(e);
            }
        }

        function eteindrCamera() {
            if (stream) {
                stream.getTracks().forEach(t => t.stop());
                stream = null;
            }
            document.getElementById('video').classList.remove('active');
            document.getElementById('video').srcObject = null;
            document.getElementById('idle').style.display = 'block';
            setStatut('En attente...', 'connected');
        }

        // ─── Capture + envoi ──────────────────────────────
        async function capturerEtEnvoyer() {
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');

            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            canvas.getContext('2d').drawImage(video, 0, 0);

            canvas.toBlob(async (blob) => {
                const form = new FormData();
                form.append('photo', blob, 'capture.jpg');

                try {
                    const res = await fetch(`${PYTHON_URL}/recognize`, {
                        method: 'POST',
                        body: form
                    });
                    const data = await res.json();
                    afficherResultat(data);
                } catch (e) {
                    afficherResultat({
                        statut: 'erreur',
                        message: 'Serveur inaccessible'
                    });
                }

                // Éteindre la caméra après 4s
                setTimeout(eteindrCamera, 4000);

            }, 'image/jpeg', 0.85);
        }

        // ─── Affichage résultat ───────────────────────────
        function afficherResultat(data) {
            const box = document.getElementById('result');
            box.style.display = 'block';

            if (data.statut === 'autorise') {
                box.className = 'autorise';
                box.textContent = '✓ Accès autorisé — ' + (data.prenom ?? '') + ' ' + (data.nom ?? '');
                setStatut('Accès autorisé', 'connected');
            } else if (data.statut === 'refuse') {
                box.className = 'refuse';
                box.textContent = '✗ Accès refusé — ' + (data.prenom ?? '') + ' ' + (data.nom ?? '');
                setStatut('Accès refusé', '');
            } else if (data.statut === 'inconnu') {
                box.className = 'inconnu';
                box.textContent = '⚠ Visage inconnu';
                setStatut('Inconnu', '');
            } else {
                box.className = 'refuse';
                box.textContent = data.message ?? 'Erreur';
            }

            setTimeout(() => {
                box.style.display = 'none';
            }, 4000);
        }

        function setStatut(msg, dotClass) {
            document.getElementById('status-text').textContent = msg;
            document.getElementById('dot').className = dotClass;
        }

        // ─── Démarrage ────────────────────────────────────
        connecterMqtt();
    </script>
</body>

</html>
