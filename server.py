import json
import logging
import threading
import time
import requests
import numpy as np
import cv2
from flask import Flask, request, jsonify
from flask_cors import CORS
from insightface.app import FaceAnalysis
import paho.mqtt.client as mqtt

# ─── Configuration ────────────────────────────────────────
LARAVEL_URL  = "http://127.0.0.1:8000/api"
CAMERA_URL   = "http://10.24.76.222:8080/shot.jpg"
MQTT_BROKER  = "10.24.76.48"
MQTT_PORT    = 1883
SEUIL        = 0.5

# ─── Logging ──────────────────────────────────────────────
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s"
)
log = logging.getLogger(__name__)

# ─── Flask ────────────────────────────────────────────────
app = Flask(__name__)
CORS(app)

# ─── InsightFace ──────────────────────────────────────────
log.info("Chargement du modèle InsightFace...")
fa = FaceAnalysis(name="buffalo_l", providers=["CPUExecutionProvider"])
fa.prepare(ctx_id=0, det_size=(640, 640))
log.info("Modèle chargé.")

# ─── Base de visages ──────────────────────────────────────
visages_connus = []

def charger_visages():
    global visages_connus
    try:
        res = requests.get(f"{LARAVEL_URL}/personnes/encodings", timeout=5)
        if res.status_code == 200:
            visages_connus = res.json().get("data", [])
            log.info(f"{len(visages_connus)} visage(s) chargé(s) depuis Laravel.")
        else:
            log.warning(f"Laravel répond {res.status_code}")
    except Exception as e:
        log.error(f"Impossible de charger les visages : {e}")


def boucle_chargement_visages(intervalle=30):
    while True:
        try:
            charger_visages()
        except Exception as e:
            log.error(f"Erreur de rafraîchissement des visages : {e}")
        time.sleep(intervalle)

# ─── MQTT ─────────────────────────────────────────────────
mqtt_client = mqtt.Client()
_dernier_pir = 0

def connecter_mqtt():
    def on_connect(client, userdata, flags, rc):
        if rc == 0:
            log.info(f"MQTT connecté à {MQTT_BROKER}:{MQTT_PORT}")
            client.subscribe("acces/pir")
            client.subscribe("acces/esp32/statut")
        else:
            log.warning(f"MQTT échec connexion (code {rc})")

    def on_message(client, userdata, msg):
        global _dernier_pir

        if msg.topic == "acces/pir":
            maintenant = time.time()
            if maintenant - _dernier_pir < 10:
                log.info("PIR ignoré (anti-rebond 10s)")
                return
            _dernier_pir = maintenant
            log.info("PIR déclenché — capture depuis IP Webcam...")

            try:
                # Attendre 1s que la personne soit bien en face
                time.sleep(1)

                res       = requests.get(CAMERA_URL, timeout=5)
                img_bytes = res.content
                img_np    = cv2.imdecode(
                    np.frombuffer(img_bytes, np.uint8),
                    cv2.IMREAD_COLOR
                )
                resultat = reconnaitre(img_np)
                log.info(f"Résultat : {resultat}")

                publier_resultat(
                    resultat["statut"],
                    resultat.get("prenom", "") + " " + resultat.get("nom", "")
                )
                sauvegarder_acces(resultat, img_bytes)

            except Exception as e:
                log.error(f"Erreur capture PIR : {e}")

        elif msg.topic == "acces/esp32/statut":
            statut = msg.payload.decode()
            log.info(f"ESP32 statut : {statut}")
            try:
                requests.post(
                    f"{LARAVEL_URL}/esp32/statut",
                    json={"statut": statut},
                    timeout=2
                )
            except Exception:
                pass

    try:
        mqtt_client.on_connect = on_connect
        mqtt_client.on_message = on_message
        mqtt_client.connect(MQTT_BROKER, MQTT_PORT, 60)
        mqtt_client.loop_start()
    except Exception as e:
        log.warning(f"MQTT non disponible : {e}")

def publier_resultat(statut, nom=""):
    try:
        payload = json.dumps({"statut": statut, "nom": nom})
        mqtt_client.publish("acces/resultat", payload)
        log.info(f"MQTT publié → acces/resultat : {payload}")
    except Exception as e:
        log.warning(f"Erreur MQTT publish : {e}")

# ─── Reconnaissance faciale ───────────────────────────────
def reconnaitre(image_np):
    faces = fa.get(image_np)
    if not faces:
        log.info("Aucun visage détecté.")
        return {"statut": "inconnu", "message": "Aucun visage détecté"}

    face      = max(faces, key=lambda f: (f.bbox[2] - f.bbox[0]) * (f.bbox[3] - f.bbox[1]))
    embedding = face.embedding

    meilleur_score  = -1
    meilleur_visage = None

    for v in visages_connus:
        if not v.get("encoding"):
            continue
        enc   = np.array(v["encoding"])
        score = float(np.dot(embedding, enc) / (np.linalg.norm(embedding) * np.linalg.norm(enc)))
        if score > meilleur_score:
            meilleur_score  = score
            meilleur_visage = v

    log.info(f"Meilleur score : {meilleur_score:.3f} — {meilleur_visage['nom_complet'] if meilleur_visage else 'aucun'}")

    if meilleur_score >= SEUIL and meilleur_visage:
        parties = meilleur_visage["nom_complet"].split(" ", 1)
        prenom  = parties[0] if len(parties) > 0 else ""
        nom     = parties[1] if len(parties) > 1 else ""
        statut  = "autorise" if meilleur_visage["autorise"] else "refuse"
        return {
            "statut"   : statut,
            "prenom"   : prenom,
            "nom"      : nom,
            "confiance": round(meilleur_score, 4),
        }
    else:
        return {
            "statut"   : "inconnu",
            "confiance": round(meilleur_score, 4) if meilleur_score > 0 else None,
        }

def sauvegarder_acces(resultat, photo_bytes=None):
    try:
        data = {
            "statut"   : resultat["statut"],
            "confiance": resultat.get("confiance"),
            "source"   : "ip_webcam",
        }
        if resultat["statut"] in ["autorise", "refuse"]:
            nom_complet = resultat.get("prenom", "") + " " + resultat.get("nom", "")
            for v in visages_connus:
                if v["nom_complet"].strip() == nom_complet.strip():
                    data["personne_id"] = v["id"]
                    break

        if photo_bytes:
            files = {"photo_passage": ("passage.jpg", photo_bytes, "image/jpeg")}
            res   = requests.post(f"{LARAVEL_URL}/acces", data=data, files=files, timeout=5)
        else:
            res = requests.post(f"{LARAVEL_URL}/acces", json=data, timeout=5)

        if res.status_code == 201:
            log.info("Passage sauvegardé dans Laravel.")
        else:
            log.warning(f"Laravel acces store : {res.status_code} — {res.text}")
    except Exception as e:
        log.error(f"Erreur sauvegarde acces : {e}")

# ─── Routes Flask ─────────────────────────────────────────

@app.route("/ping", methods=["GET"])
def ping():
    return jsonify({"success": True, "pong": True})

@app.route("/reload", methods=["POST"])
def reload_visages():
    charger_visages()
    return jsonify({"success": True, "count": len(visages_connus)})

@app.route("/notify", methods=["POST"])
def notify():
    data = request.get_json(silent=True) or {}
    event = data.get("event")
    visage = data.get("visage") or {}

    if event == "face_update":
        visage_id = visage.get("id")
        encoding = visage.get("encoding")
        if visage_id is not None and encoding:
            try:
                patch_res = requests.patch(
                    f"{LARAVEL_URL}/personnes/{visage_id}/encoding",
                    json={"encoding": encoding},
                    timeout=5,
                )
                if patch_res.status_code != 200:
                    log.warning(
                        f"Échec sauvegarde encoding pour personne {visage_id}: {patch_res.status_code} — {patch_res.text}"
                    )
            except Exception as e:
                log.warning(f"Impossible de sauvegarder l'encoding pour personne {visage_id}: {e}")

    if event in ["face_update", "reload", "refresh"]:
        charger_visages()
        return jsonify({"success": True, "count": len(visages_connus), "event": event})
    return jsonify({"success": True, "event": event})

@app.route("/encode", methods=["POST"])
def encode():
    if "photo" not in request.files:
        return jsonify({"success": False, "message": "Champ 'photo' manquant"}), 400
    file      = request.files["photo"]
    img_bytes = file.read()
    img_np    = cv2.imdecode(np.frombuffer(img_bytes, np.uint8), cv2.IMREAD_COLOR)
    faces     = fa.get(img_np)
    if not faces:
        return jsonify({"success": False, "message": "Aucun visage détecté dans la photo"}), 422
    encoding = faces[0].embedding.tolist()
    return jsonify({"success": True, "encoding": encoding})

@app.route("/recognize", methods=["POST"])
def recognize():
    if "photo" not in request.files:
        return jsonify({"success": False, "message": "Champ 'photo' manquant"}), 400
    file      = request.files["photo"]
    img_bytes = file.read()
    img_np    = cv2.imdecode(np.frombuffer(img_bytes, np.uint8), cv2.IMREAD_COLOR)
    resultat  = reconnaitre(img_np)
    publier_resultat(
        resultat["statut"],
        resultat.get("prenom", "") + " " + resultat.get("nom", "")
    )
    sauvegarder_acces(resultat, img_bytes)
    return jsonify(resultat)

@app.route("/recognize_url", methods=["POST"])
def recognize_url():
    data = request.get_json()
    if not data or "stream_url" not in data:
        return jsonify({"success": False, "message": "Champ 'stream_url' manquant"}), 400
    try:
        res       = requests.get(data["stream_url"], timeout=5)
        img_bytes = res.content
        img_np    = cv2.imdecode(np.frombuffer(img_bytes, np.uint8), cv2.IMREAD_COLOR)
    except Exception as e:
        return jsonify({"success": False, "message": f"Impossible de télécharger l'image : {e}"}), 500
    resultat = reconnaitre(img_np)
    publier_resultat(
        resultat["statut"],
        resultat.get("prenom", "") + " " + resultat.get("nom", "")
    )
    sauvegarder_acces(resultat, img_bytes)
    return jsonify(resultat)

# ─── Démarrage ────────────────────────────────────────────
if __name__ == "__main__":
    log.info("Démarrage du serveur Python AccèsFace...")
    charger_visages()
    threading.Thread(target=boucle_chargement_visages, daemon=True).start()
    connecter_mqtt()
    log.info("Serveur Flask démarré sur http://0.0.0.0:5000")
    app.run(host="0.0.0.0", port=5000, debug=False)