import requests

LARAVEL_URL = "http://127.0.0.1:8000/api"
PYTHON_URL  = "http://127.0.0.1:5000"

res = requests.get(f"{LARAVEL_URL}/personnes")
eleves = res.json().get("data", [])

print(f"{len(eleves)} élève(s) trouvé(s)")

for eleve in eleves:
    if not eleve.get("photo"):
        print(f"  ✗ {eleve['prenom']} {eleve['nom']} — pas de photo")
        continue

    photo_url = f"http://127.0.0.1:8000/storage/{eleve['photo']}"
    photo_res = requests.get(photo_url)
    if photo_res.status_code != 200:
        print(f"  ✗ Photo introuvable : {photo_url}")
        continue

    encode_res = requests.post(
        f"{PYTHON_URL}/encode",
        files={"photo": ("photo.jpg", photo_res.content, "image/jpeg")}
    )
    encode_data = encode_res.json()

    if not encode_data.get("success"):
        print(f"  ✗ {eleve['prenom']} {eleve['nom']} — {encode_data.get('message')}")
        continue

    notify_res = requests.post(
        f"{PYTHON_URL}/notify",
        json={
            "event": "face_update",
            "visage": {
                "id": eleve.get("id"),
                "nom_complet": f"{eleve.get('prenom', '')} {eleve.get('nom', '')}".strip(),
                "autorise": bool(eleve.get("autorise", False)),
                "encoding": encode_data["encoding"],
            },
        },
    )

    if notify_res.status_code == 200:
        print(f"  ✓ {eleve['prenom']} {eleve['nom']} — notification envoyée")
    else:
        print(f"  ✗ Erreur notification : {notify_res.text}")

print("\nTerminé ! Le serveur reçoit maintenant les visages via notifications.")