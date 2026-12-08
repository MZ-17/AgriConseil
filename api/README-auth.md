# Authentification et Policies d'AgriConseil

À copier dans `api/` **après** le squelette (migrations, modèles, seeders). Ce lot ajoute la connexion des 4 profils, le profil connecté, les mots de passe, la révocation des téléphones, les Policies de toutes les ressources et 43 tests automatisés.

## Routes livrées (conformes à `docs/08-api/openapi.yaml`)

| Verbe | Route | Qui | Rôle |
| --- | --- | --- | --- |
| GET | `/api/v1/ping` | public | Route de test |
| POST | `/auth/login` | admin, délégué, agent | Mobile : jeton par appareil. Web : cookie de session. 5 essais par minute |
| POST | `/auth/code` | producteur | Code à 6 chiffres par SMS, valable 10 min. 3 demandes par heure |
| POST | `/auth/code/verifier` | producteur | Connexion par code ; crée le compte à la 1re connexion si une seule fiche validée a ce numéro |
| POST | `/auth/logout` | tous | Supprime le jeton (mobile) ou la session (web) |
| GET | `/auth/me` | tous | Compte + périmètre (arrondissement, villages, fiche) + permissions |
| PATCH | `/auth/me` | tous | Langue, prénom, e-mail |
| PUT | `/auth/me/mot-de-passe` | admin, délégué, agent | Ferme les autres sessions mobiles |
| POST | `/auth/mot-de-passe-oublie` | public | Code envoyé par SMS au téléphone du compte |
| POST | `/auth/mot-de-passe/reinitialiser` | public | Ferme toutes les sessions |
| GET | `/appareils` | admin, délégué, autres | Téléphones connectés (le délégué voit ceux de ses agents) |
| DELETE | `/appareils/{uuid}` | admin, délégué | Révocation : le téléphone reçoit 401 `SESSION_REVOQUEE` |
| POST | `/appareils/fcm-token` | tous | Jeton de notification push |

## Fichiers

| Dossier | Contenu |
| --- | --- |
| `app/Http/Controllers/Api/V1/` | `AuthController`, `CodeSmsController`, `MoiController`, `MotDePasseController`, `AppareilController`, `PingController` |
| `app/Http/Requests/Auth/` | Validation (le téléphone saisi « 699 00 03 01 » est normalisé en `+237699000301`) |
| `app/Http/Resources/` | `UserResource`, `MoiResource`, `AppareilResource` (jamais l'id interne) |
| `app/Http/Middleware/` | `DefinirLangue` (Accept-Language), `VerifierCompte` (compte désactivé, appareil révoqué) |
| `app/Policies/` | `Producteur`, `Parcelle`, `Distribution`, `SignalementMaladie`, `User`, `Appareil`, `CampagneSms` + `Concerns/Perimetre` |
| `app/Services/` | `PermissionService` (droits par rôle), `CodeVerificationService`, `AppareilService`, `Journal`, `Sms/FakeSmsGateway`, `Sms/TwilioSmsGateway` |
| `app/Contracts/SmsGateway.php` | Interface SMS (pilote choisi par `SMS_DRIVER`) |
| `app/Providers/AppServiceProvider.php` | Pilote SMS, une Gate par permission, limites d'essais |
| `bootstrap/app.php` | Préfixe `/api/v1`, cookie pour le web, erreurs JSON en français ou anglais |
| `config/agriconseil.php`, `config/cors.php` | Réglages SMS et auth, CORS avec cookies pour `FRONTEND_URL` |
| `lang/` | Messages en français et en anglais |
| `tests/` | 43 tests : connexion, code SMS, mots de passe, révocation, Policies |

## Installation

```bash
# copier le contenu du dossier api/ du zip dans api/ (accepter de remplacer)
cd api
php artisan migrate:fresh --seed
php artisan test          # 43 tests doivent passer
```

À ajouter dans `.env` (et `.env.example`) :

```
APP_NAME=AgriConseil
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
FRONTEND_URL=http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=localhost:5173
SESSION_DOMAIN=localhost
SMS_DRIVER=fake
```

En mode `fake`, les SMS (dont les codes de connexion) s'écrivent dans `storage/logs/laravel.log` : c'est là qu'on lit le code pendant les tests.

## Règles des Policies

- **Hors périmètre → 404**, dans le périmètre sans le droit → **403**. Le délégué de Dschang ne sait même pas qu'un producteur d'Obala existe.
- Le périmètre : admin = tout ; délégué = son arrondissement ; agent = ses producteurs affectés ; producteur = sa fiche.
- Les droits par rôle sont dans `PermissionService::PAR_ROLE`. Ils sont aussi renvoyés par `/auth/me` pour que le web et le mobile cachent les boutons interdits.
- Règles métier déjà dans les Policies : un bon payé ne s'annule pas, la remise exige un bon payé, le délégué ne diagnostique qu'un signalement escaladé, la réaffectation exige un agent actif du même arrondissement, personne ne masque son propre compte.

Utilisation dans les prochains contrôleurs :

```php
// liste : seulement le périmètre
$producteurs = Producteur::visiblePar($request->user())->paginate(20);

// une fiche : 404 hors périmètre, 403 sans le droit
Gate::authorize('update', $producteur);
Gate::authorize('reaffecter', [$producteur, $agentCible]);
Gate::authorize('create', [Parcelle::class, $producteur]);
```

## Côté web (React) : à savoir

- Appeler `GET /sanctum/csrf-cookie` avant `POST /api/v1/auth/login`, avec Axios `withCredentials: true` (Axios renvoie tout seul l'en-tête `X-XSRF-TOKEN`).
- Ouvrir le site sur `http://localhost:5173` et appeler l'API sur `http://localhost:8000`, **pas** `127.0.0.1` : sinon le navigateur n'envoie pas le cookie.

## Ce qui a été vérifié

- Les 43 tests passent (Laravel 13.45, PHPUnit 12, SQLite en mémoire).
- Test de bout en bout sur MariaDB avec `php artisan serve` : connexion mobile par jeton, connexion web par cookie avec CSRF et CORS depuis `localhost:5173`, `/auth/me`, déconnexion.
