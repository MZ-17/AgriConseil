# Squelette Laravel d'AgriConseil : migrations, modèles, Enums, seeders

Ce dossier se copie **dans `api/`**, une fois le projet Laravel créé (étapes 1 à 4 du guide d'installation). Il remplace ou ajoute des fichiers. Il ne contient ni contrôleur ni route : ce sera l'étape suivante.

## Contenu

| Dossier | Contenu |
| --- | --- |
| `database/migrations/` | 33 migrations, une par table du script SQL V3, dans l'ordre des clés étrangères. Plus `0001_01_01_000000_create_users_table.php`, qui **remplace** celle de Laravel : notre table `users` est créée plus loin, après les arrondissements. |
| `app/Models/` | 32 modèles (toutes les tables sauf le pivot `agent_village`) : `protected $table`, `$fillable`, casts (Enums, dates, JSON, décimaux), relations dans les deux sens. Remplace `User.php`. |
| `app/Enums/` | Les 16 énumérations du référentiel commun, avec `libelle()` et `valeurs()`. |
| `database/seeders/` | `ReferentielSeeder` (territoire, cultures, intrants, maladies, calendrier cultural, modèles de SMS, paramètres), `UtilisateurSeeder` (comptes de test), `DemoSeeder` (producteurs, parcelles, bons, paiements, signalements, campagne SMS). Les données sont dans `seeders/data/`. |
| `database/factories/UserFactory.php` | Remplace la fabrique de Laravel (qui utilise `name`), pour les tests. |
| `outils/gen_laravel.py` | Le générateur des migrations, modèles et Enums à partir de `agriconseil_schema.sql`. Il écrit dans un dossier à part : `python3 outils/gen_laravel.py ../docs/04-conception/base-de-donnees/agriconseil_schema.sql /tmp/genere`, puis comparer avant de copier. |

## Installation

Depuis la racine du dépôt, sur ta branche `feature/api-initialisation` :

```bash
# 1. Copier le contenu du dossier api/ du zip dans api/ (accepter de remplacer User.php,
#    UserFactory.php, DatabaseSeeder.php et 0001_01_01_000000_create_users_table.php)

cd api
php artisan make:notifications-table   # table des notifications (GET /notifications)
php artisan migrate:fresh --seed       # crée les 33 tables + celles de Laravel, puis les données
```

Résultat attendu : **3 régions, 6 départements, 12 arrondissements, 32 villages**, 4 organisations, 9 cultures, 6 intrants, 7 maladies, 9 activités du calendrier, 5 modèles de SMS, 10 paramètres, 9 comptes, 47 producteurs, 73 parcelles, 99 cultures pratiquées, 8 bons d'intrants, 6 paiements, 4 signalements et une campagne de 12 SMS.

## Ce qui a été vérifié

Ce squelette a été installé dans un vrai Laravel 13.45 avec Sanctum, sur MariaDB 10.11 (compatible MySQL) :

- `migrate:fresh --seed` passe sans erreur, et `migrate:reset` aussi (les `down()` fonctionnent).
- Les tables créées par Laravel sont **identiques** à celles du script SQL : 367 colonnes (type, NULL, défaut), 122 index et 54 clés étrangères comparés un à un.
- Les relations, les casts en Enum, `visiblePar()` pour chaque rôle, le hachage des mots de passe et les jetons Sanctum ont été testés sur les données.
- `ReferentielSeeder` peut être relancé sans créer de doublons.

## Comptes de test

Mot de passe : `password`, ou la valeur de `SEED_PASSWORD` dans le `.env`.

| Rôle | Téléphone | E-mail | Périmètre |
| --- | --- | --- | --- |
| Administrateur | +237699000100 | admin@agriconseil.test | Tout |
| Délégué | +237699000201 | delegue.obala@agriconseil.test | Obala |
| Délégué | +237699000202 | delegue.dschang@agriconseil.test | Dschang |
| Agent | +237699000301, 302, 303 | — | 2 villages d'Obala chacun |
| Agent | +237699000304 | — | Dschang |
| Producteur | numéro du premier producteur d'Obala | — | Sa fiche (connexion par code SMS) |

Cas prévus pour tester les écrans : 2 producteurs **non assignés** (agent désactivé), des fiches en brouillon, un signalement de plus de 48 h pour tester l'**escalade**, un paiement Orange Money **échoué**, un bon **annulé**, un SMS en **échec**.

## Règles d'équipe

- **Le script SQL reste la source de vérité.** Pour changer une table : modifier `agriconseil_schema.sql`, relancer `python3 outils/gen_laravel.py`, puis créer une **nouvelle** migration Laravel pour la modification. On ne retouche jamais une migration déjà poussée.
- Les modèles générés sont un point de départ : ajoutez-y vos méthodes (scopes, accesseurs). En cas de régénération, comparez avant d'écraser.
- `scopeVisiblePar($user)` est déjà écrit pour `Producteur`, `Parcelle`, `CultureParcelle`, `Distribution`, `SignalementMaladie` et `PieceProducteur` : les contrôleurs et les Policies l'utilisent pour le périmètre de chaque rôle.
- Les données de démonstration (villages, noms, prix) sont fictives mais plausibles. À remplacer par les vraies listes avant une utilisation réelle.
