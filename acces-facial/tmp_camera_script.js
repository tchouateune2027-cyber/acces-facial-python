const CAMERA_URL =
    '{{ config("network.camera_url", "http://10.230.220.128:8080") }}';
const PYTHON_URL =
    '{{ config("network.python_url", "http://127.0.0.1:5000") }}';

let streamActif = false;
let errCount = 0;
let lcdTimer = null;
let passages = [];
let img = null;

// ─── Connexion automatique au chargement ──────────
window.addEventListener("load", () => {
    img = document.getElementById("mjpeg-stream");
    setTimeout(connecterStream, 500);
    verifierPython();
    verifierEsp32();
    verifierMqttBroker();
    verifierWebcam();
    setInterval(verifierPython, 60000);
    setInterval(verifierEsp32, 60000);
    setInterval(verifierMqttBroker, 60000);
    setInterval(verifierDernierAcces, 10000);
});

// ─── Flux vidéo ───────────────────────────────────
function normalizeCameraUrl(url) {
    url = url.trim();
    if (!url) return url;
    url = url.replace(/\/+$/g, "");
    if (
        /\/video(\?|#|$)/i.test(url) ||
        /\.(mjpg|mjpeg|jpg|jpeg|gif)$/i.test(url)
    ) {
        return url;
    }
    return `${url}/video`;
}

function connecterStream() {
    const rawUrl = document.getElementById("url-input").value.trim();
    const url = normalizeCameraUrl(rawUrl);
    document.getElementById("url-input").value = url;
    errCount = 0;
    streamActif = false;
    if (!img) {
        img = document.getElementById("mjpeg-stream");
    }
    img.style.display = "block";
    document.getElementById("camera-idle").style.display = "none";
    document.getElementById("camera-error").style.display = "none";
    setStatut("Connexion...", "#F59E0B");
    img.dataset.streamUrl = url;
    img.src = url;

    setTimeout(() => {
        if (!streamActif) streamErreur();
    }, 5000);
}

function streamOk() {
    if (streamActif) return;
    streamActif = true;
    errCount = 0;
    setStatut("En direct", "#22C55E");
    document.getElementById("btn-connect").style.display = "none";
    document.getElementById("btn-disconnect").style.display = "flex";
    document.getElementById("capture-btn").style.display = "flex";
    document.getElementById("dot-webcam").style.background = "#22C55E";
    document.getElementById("txt-webcam").textContent = "En ligne";
    document.getElementById("txt-webcam").style.color = "#15803D";
}

function streamErreur() {
    errCount++;
    if (errCount >= 2) {
        img.style.display = "none";
        document.getElementById("camera-error").style.display = "block";
        setStatut("Erreur flux", "#EF4444");
        streamActif = false;
        document.getElementById("capture-btn").style.display = "none";
        document.getElementById("btn-connect").style.display = "flex";
        document.getElementById("btn-disconnect").style.display = "none";
        document.getElementById("dot-webcam").style.background = "#EF4444";
        document.getElementById("txt-webcam").textContent = "Hors ligne";
        document.getElementById("txt-webcam").style.color = "#B91C1C";
    }
}

function deconnecterStream() {
    img.src = "";
    img.style.display = "none";
    streamActif = false;
    document.getElementById("camera-idle").style.display = "block";
    document.getElementById("camera-error").style.display = "none";
    document.getElementById("btn-connect").style.display = "flex";
    document.getElementById("btn-disconnect").style.display = "none";
    document.getElementById("capture-btn").style.display = "none";
    setStatut("Déconnecté", "#9CA3AF");
}

// ─── Capture manuelle ─────────────────────────────
async function captureManuelle() {
    const btn = document.getElementById("capture-btn");
    btn.disabled = true;
    btn.textContent = "⏳ Analyse...";
    document.getElementById("analyse-overlay").style.display = "block";
    showToast("Analyse de la scène en cours...");

    const shotUrl = CAMERA_URL + "/shot.jpg";
    try {
        const res = await fetch(`${PYTHON_URL}/recognize_url`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            body: JSON.stringify({
                stream_url: shotUrl,
            }),
        });
        const data = await res.json();
        afficherDecision(data);
    } catch (e) {
        afficherDecision({
            statut: "erreur",
            message: "Serveur Python inaccessible",
        });
    }

    document.getElementById("analyse-overlay").style.display = "none";
    btn.disabled = false;
    btn.innerHTML = "📷 Capturer et analyser manuellement";
}

// ─── Résultat ─────────────────────────────────────
function afficherDecision(data) {
    const box = document.getElementById("decision-box");
    const now = new Date().toLocaleTimeString("fr-FR");
    document.getElementById("last-update").textContent = now;

    if (data.statut === "autorise") {
        box.className = "rounded-lg p-4 border bg-green-50 border-green-100";
        box.innerHTML =
            '<span class="status-badge badge-green">✓ Accès autorisé</span>' +
            '<p class="font-semibold text-gray-900 mt-2">' +
            (data.prenom ?? "") +
            " " +
            (data.nom ?? "") +
            "</p>" +
            '<p class="text-xs text-gray-400 mt-1">Confiance : ' +
            ((data.confiance ?? 0) * 100).toFixed(1) +
            "%</p>";
        majLcd(
            "Bonjour",
            ((data.prenom ?? "") + " " + (data.nom ?? "")).substring(0, 16),
        );
        showToast("✓ Accès autorisé");
    } else if (data.statut === "refuse") {
        box.className = "rounded-lg p-4 border bg-red-50 border-red-100";
        box.innerHTML =
            '<span class="status-badge badge-red">✗ Accès refusé</span>' +
            '<p class="font-semibold text-gray-900 mt-2">' +
            (data.prenom ?? "") +
            " " +
            (data.nom ?? "") +
            "</p>";
        majLcd(
            "Acces Refuse",
            ((data.prenom ?? "") + " " + (data.nom ?? "")).substring(0, 16),
        );
        showToast("✗ Accès refusé", "error");
    } else if (data.statut === "inconnu") {
        box.className = "rounded-lg p-4 border bg-amber-50 border-amber-100";
        box.innerHTML =
            '<span class="status-badge badge-orange">⚠ Visage inconnu</span>' +
            '<p class="font-semibold text-gray-900 mt-2">Personne non enregistrée</p>';
        majLcd("Acces Refuse", "Inconnu");
        showToast("⚠ Visage inconnu", "error");
    } else {
        box.className = "rounded-lg p-4 border bg-gray-50 border-gray-100";
        box.innerHTML =
            '<p class="text-sm text-gray-500">' +
            (data.message ?? "Erreur") +
            "</p>";
    }

    ajouterPassage(data, new Date().toLocaleTimeString("fr-FR"));
}

function majLcd(l1, l2) {
    document.getElementById("lcd-line1").textContent = l1;
    document.getElementById("lcd-line2").textContent = l2;
    if (lcdTimer) clearTimeout(lcdTimer);
    lcdTimer = setTimeout(() => {
        document.getElementById("lcd-line1").textContent = "Controle Acces";
        document.getElementById("lcd-line2").textContent = "Approchez SVP";
    }, 5000);
}

function ajouterPassage(data, heure) {
    passages.unshift({
        data,
        heure,
    });
    if (passages.length > 5) passages.pop();

    const list = document.getElementById("passages-list");
    list.innerHTML = passages
        .map((p) => {
            const couleur =
                p.data.statut === "autorise"
                    ? "text-green-600"
                    : p.data.statut === "refuse"
                      ? "text-red-500"
                      : "text-amber-500";
            const icone =
                p.data.statut === "autorise"
                    ? "✓"
                    : p.data.statut === "refuse"
                      ? "✗"
                      : "⚠";
            const nom =
                p.data.statut !== "inconnu"
                    ? (p.data.prenom ?? "") + " " + (p.data.nom ?? "")
                    : "Inconnu";
            return `<div class="flex items-center justify-between text-xs">
            <span class="${couleur} font-medium">${icone} ${nom}</span>
            <span class="text-gray-400">${p.heure}</span>
        </div>`;
        })
        .join("");
}

// ─── Vérification automatique du dernier accès ────
async function verifierDernierAcces() {
    try {
        const res = await fetch("/api/acces?limit=1", {
            signal: AbortSignal.timeout(2000),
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
                    prenom: acces.personne?.prenom ?? "",
                    nom: acces.personne?.nom ?? "",
                    confiance: acces.confiance,
                });
            }
        }
    } catch (e) {}
}

// ─── Statut composants ────────────────────────────
async function verifierPython() {
    try {
        const res = await fetch(`${PYTHON_URL}/ping`, {
            signal: AbortSignal.timeout(2000),
        });
        const ok = res.ok;
        document.getElementById("dot-python").style.background = ok
            ? "#22C55E"
            : "#EF4444";
        document.getElementById("txt-python").textContent = ok
            ? "En ligne"
            : "Hors ligne";
        document.getElementById("txt-python").style.color = ok
            ? "#15803D"
            : "#B91C1C";
    } catch {
        document.getElementById("dot-python").style.background = "#EF4444";
        document.getElementById("txt-python").textContent = "Hors ligne";
        document.getElementById("txt-python").style.color = "#B91C1C";
    }
}

async function verifierEsp32() {
    try {
        const res = await fetch("/api/esp32/statut", {
            signal: AbortSignal.timeout(2000),
        });
        const data = await res.json();
        const ok = data.statut === "online";
        document.getElementById("dot-esp32").style.background = ok
            ? "#22C55E"
            : "#EF4444";
        document.getElementById("txt-esp32").textContent = ok
            ? "Connecté"
            : "Hors ligne";
        document.getElementById("txt-esp32").style.color = ok
            ? "#15803D"
            : "#B91C1C";
    } catch {
        document.getElementById("dot-esp32").style.background = "#EF4444";
        document.getElementById("txt-esp32").textContent = "Hors ligne";
    }
}

async function verifierWebcam() {
    if (streamActif) return;
    // Réessayer la connexion automatiquement si déconnecté
    connecterStream();
}

async function verifierMqttBroker() {
    try {
        const res = await fetch("/mqtt/statut", {
            signal: AbortSignal.timeout(2000),
        });
        const data = await res.json();
        const mqttOk = res.ok && data.actif;

        document.getElementById("dot-mqtt").style.background = mqttOk
            ? "#22C55E"
            : "#EF4444";
        document.getElementById("txt-mqtt").textContent = mqttOk
            ? "En ligne"
            : "Hors ligne";
        document.getElementById("txt-mqtt").style.color = mqttOk
            ? "#15803D"
            : "#B91C1C";
    } catch (e) {
        console.warn("MQTT status échoué:", e);
        document.getElementById("dot-mqtt").style.background = "#EF4444";
        document.getElementById("txt-mqtt").textContent = "Hors ligne";
        document.getElementById("txt-mqtt").style.color = "#B91C1C";
    }
}

function setStatut(label, color) {
    document.getElementById("status-text").textContent = label;
    document.getElementById("status-dot").style.background = color;
}

// ─── Vérification de la santé des services ──────
async function verifierSante() {
    try {
        const res = await fetch("/api/services/health");
        const data = await res.json();

        const pythonOk = data.services?.python?.status === "online";

        document.getElementById("dot-python").style.background = pythonOk
            ? "#22C55E"
            : "#EF4444";
        document.getElementById("txt-python").textContent = pythonOk
            ? "En ligne"
            : "Hors ligne";
        document.getElementById("txt-python").style.color = pythonOk
            ? "#15803D"
            : "#B91C1C";
    } catch (e) {
        console.warn("Health check échoué:", e);
    }
}

// Vérifier la santé tous les 60s
verifierSante();
setInterval(verifierSante, 60000);
