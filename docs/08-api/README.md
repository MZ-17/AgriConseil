# 08-api — Contrat d'API et services tiers (tâche 8)

| Fichier | Rôle |
| --- | --- |
| `openapi.yaml` | **Le contrat** (OpenAPI 3.0.3) : 83 chemins, 119 opérations, 95 schémas. Source de vérité pour l'API, le web et le mobile. |
| `AgriConseil.postman_collection.json` | Les 119 requêtes, rangées en 16 dossiers, avec des exemples de corps. |
| `AgriConseil-local.postman_environment.json` | Environnement Postman `localhost:8081` (web, émulateur iOS). |
| `AgriConseil-emulateur-android.postman_environment.json` | Environnement Postman `10.0.2.2:8081` (émulateur Android). |
| `doc-html/index.html` (+ `redoc.standalone.js`) | Documentation lisible du contrat (Redoc). Ouvrir avec un petit serveur : `npx serve doc-html`. |
| `outils/build_openapi.py` | Générateur du contrat. **On modifie le générateur, puis on régénère**, on ne retouche pas le YAML à la main. |
| `fiche-services-tiers.pdf` | À exporter depuis le doc « Fiche des services tiers ». |

## Utiliser le contrat

- **Lire** : Swagger Editor (editor.swagger.io → File → Import file) ou la doc HTML.
- **Tester l'API** : Postman → Import des 3 fichiers JSON → choisir l'environnement → lancer `Authentification > Connexion par mot de passe` : le jeton est enregistré dans `{{token}}` et utilisé par toutes les autres requêtes.
- **Vérifier le ping** : démarrer Laravel avec `php artisan serve --host=0.0.0.0 --port=8081`, puis ouvrir `http://localhost:8081/api/v1/ping` ou lancer `Route de test` dans Postman. La route est également accessible depuis l'émulateur Android à `http://10.0.2.2:8081/api/v1/ping`. Un téléphone physique doit utiliser l'adresse IPv4 LAN du PC sur le même Wi-Fi.
- **Côté web (React)** : générer les types TypeScript : `npx openapi-typescript docs/08-api/openapi.yaml -o web/src/types/api.d.ts`.
- **Côté mobile (Flutter)** : les modèles Dart reprennent les noms des schémas (`Producteur`, `Parcelle`…) et les valeurs des énumérations à l'identique.
- **Côté Laravel** : un Form Request par schéma `…Saisie` / `…Creation` / `…Modification`, une API Resource par schéma de réponse.

Le client Web doit utiliser Axios avec `withCredentials: true` (et `withXSRFToken: true`) pour les requêtes nécessitant la session Sanctum. Pour le développement Android, voir [le guide mobile](../../mobile/README.md) concernant l'accès réseau en HTTP clair. Les captures de preuve doivent être prises sur les clients réellement exécutés et déposées dans `docs/`; elles ne sont pas générées par le serveur API.

## Régénérer et vérifier

```bash
cd docs/08-api
python3 outils/build_openapi.py openapi.yaml       # régénère le contrat (PyYAML)
npx @redocly/cli lint openapi.yaml                 # doit afficher « valid »
npx @redocly/cli build-docs openapi.yaml -o doc-html/index.html
```

## Routes ajoutées par rapport au tableau de l'architecture Laravel V3

Le tableau du document Laravel liste les routes principales. Le contrat ajoute celles-ci, nécessaires aux écrans :

- `PATCH /auth/me`, `PUT /auth/me/mot-de-passe`, `POST /auth/mot-de-passe/reinitialiser` (profil, mot de passe)
- `PUT /agents/{uuid}/villages` (secteur d'un agent)
- `GET|POST /organisations` (GIC et coopératives)
- `GET /producteurs/doublons`, `POST /producteurs/{uuid}/restaurer`, `POST /producteurs/{uuid}/valider`, `GET /producteurs/{uuid}/pieces`
- `GET|POST|PUT /dotations`, `POST|PUT /campagnes-agricoles`
- `GET /paiements` (liste)
- `POST /signalements/{uuid}/prise-en-charge`, `POST /signalements/{uuid}/clore`
- `GET /campagnes-sms/{uuid}/sms`, `POST /campagnes-sms/{uuid}/annuler`
- `POST /notifications/{uuid}/lu`, `POST /notifications/tout-lu`

## Services tiers retenus

Paiement : **NotchPay** (canal `cm.orange`, repli CinetPay) · SMS : pilote **fake** en développement, **Twilio** (essai) pour la démo · E-mail : **Mailtrap** · Push : **Firebase Cloud Messaging** · Cartes : **OpenStreetMap** (pas de pré-téléchargement hors ligne) · Météo : **Open-Meteo**. Détails et procédure de test : fiche des services tiers.
