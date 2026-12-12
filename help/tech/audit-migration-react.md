# Audit : réécriture de l'interface en React et API métier dédiée

*Audit du 11/12/2026, sur `main` (a4ad228).*

## 1. Synthèse

**Périmètre retenu.** Seule l'interface est réécrite, en React. Les règles du jeu ne sont pas réécrites : elles sont déplacées dans une **API dédiée, versionnée et sécurisée**, qui devient le seul point d'accès au jeu. L'interface React ne contient aucune règle métier. Elle affiche ce que renvoie l'API et lui envoie des commandes.

```
Navigateur ── SPA React (fichiers statiques) ──HTTPS/JSON──► API XNovia /api/v1
                                                              │ authentification, validation, droits, versions
                                                              ▼
                                                     Services applicatifs (cas d'usage)   ← logique extraite
                                                              │                              des contrôleurs et des vues
                                                              ▼
                                                     Domaine existant src/Game, src/Lobby, src/Admin
                                                              │
                                                              ▼
                                                     Core\Database ── MySQL / MariaDB
```

**Constat principal.** Le domaine (`src/Game`, ~8 200 lignes) est réutilisable, mais une grande partie de la logique applicative vit ailleurs : dans les contrôleurs (12 750 lignes, dont 4 400 pour l'administration) et dans des classes de `src/View`. Cette logique est pilotée par des globales, des lectures directes de `$_POST`/`$_GET` et des `exit`. Le domaine lui-même produit encore du texte traduit et du HTML : 173 accès à `$lang` et des rendus de templates dans 9 fichiers de `src/Game`. Le travail consiste donc à **extraire et assainir, pas à réécrire** : sortir la logique des contrôleurs et des vues, retirer toute présentation du domaine, puis exposer le résultat par l'API.

**Recommandations clés :**

1. **Point d'entrée distinct** : `api/index.php`, ou un vhost `api.<domaine>`, avec son propre kernel, sans session PHP ni template, qui ne renvoie que du JSON.
2. **Couche de services applicatifs** entre l'API et le domaine. Chaque action du jeu devient un cas d'usage typé (entrées validées, résultat en données, exceptions métier).
3. **Versionnage par l'URL (`/api/v1`)**, avec un contrat OpenAPI par version, des règles de compatibilité écrites et une dépréciation annoncée (en-têtes `Deprecation` et `Sunset`).
4. **Authentification par jetons** : un jeton d'accès opaque de courte durée, gardé en mémoire par la SPA, et un jeton de rafraîchissement en cookie `HttpOnly; Secure; SameSite=Strict`, renouvelé à chaque usage avec détection de réutilisation. Les deux sont stockés hachés en base et révocables. Les droits sont vérifiés pour chaque ressource.
5. **Domaine sans présentation** : messages et rapports enregistrés en données structurées (type et paramètres), plus aucun texte traduit ni HTML produit côté serveur. La traduction et le formatage appartiennent à l'interface.
6. **Migration par domaine fonctionnel** : l'API d'un domaine d'abord, puis ses écrans. L'ancienne interface est gelée (corrections seulement) et supprimée à la fin, administration comprise.

## 2. État des lieux

### 2.1 Volumes

| Couche | Lignes | Devenir |
| --- | --- | --- |
| `src/Game` | 8 200 | **Conservé** dans l'API, une fois retirés le texte et le HTML |
| `src/Lobby`, `src/Core`, `src/Security` | ~1 500 | **Conservés**. `Security\Session` et `Csrf` ne servent plus qu'à l'ancienne interface |
| `src/Admin` | ~2 000 | **Conservé**, en retirant le rendu (16 appels à `Template`) |
| `src/Common` | ~600 | **À répartir** : `Authentication` et `FleetDeparture` vers l'API ; `CurrentUser` et `PlanetSelection` remplacés par le contexte de requête |
| `src/Controller` | 12 750 | **Logique à extraire** vers des services, puis contrôleurs supprimés |
| `src/View` | 2 700 | **Logique à extraire** (`ConstructionPages`, files, galaxie, barre du haut, événements de flotte), puis classes supprimées |
| `templates/OpenGame` | 5 750 (240 fichiers) | **Remplacé** par React, puis supprimé avec LightnCandy |
| `scripts/`, `css/`, `skins/` | 1 000 / 1 700 / 16 Mo | **Remplacé**. Les styles et images peuvent être repris |
| `language/{en,fr,it}` | 47 fichiers par langue | **Transféré** à l'interface (JSON i18next). L'API ne garde que les e-mails |
| `src/Install`, `install/` | ~3 000 | **Conservé** : l'installeur web peut rester, ou devenir uniquement CLI |
| `tests/Unit` | ~295 tests | **Conservés** et complétés par des tests de services et de contrat d'API |

### 2.2 Atouts pour l'API

- **Domaine déjà isolé** : `Game\Fleet\Navigation`, `Combat\BattleEngine`, `ElementCost`, `TechTree`, `Shipyard`, `StockExchange`, `Market\*`, `Score\*`. `Core\Database` filtre par univers (`{{universe}}`), et `Game\GameData` centralise les données statiques.
- **Briques de sécurité réutilisables** : Argon2id et mise à niveau des anciens hachages (`Common\Authentication`), limitation de débit en base (`Security\RateLimit`), bannissements du lobby et de l'univers, jetons hachés (`auth_tokens`), journal des actions staff (`Admin\StaffLog`), gestion d'erreurs sans fuite d'information (`includes/error-reporting.php`).
- **Routage déclaratif** : `Http\Routes` et `Route` décrivent déjà l'identité requise, les droits staff ou lobby et le mode `light`. La table `ApiRoutes` en reprend le principe.
- **Pas de démon** : le prélude de `Kernel::boot()` (`DueEvents`, `FleetProcessor`, `MissileImpacts`, `Scoreboard::refreshRanks`, `PlayerCleanup`, `StockExchange::tick`) se déplace tel quel dans le kernel API.
- **Précédent** : `ResourcesJsonController` montre déjà le schéma « mise à jour de la planète puis JSON ».

## 3. Ce que l'API doit absorber

### 3.1 Logique applicative hors du domaine

| Emplacement | Logique à extraire vers un service |
| --- | --- |
| `View\ConstructionPages` (bâtiments, recherche, chantier, défense) | Validation de l'élément selon le type de planète, ajout, annulation et retrait dans les files, démarrage de l'élément suivant, sauvegarde conditionnelle de la planète et du joueur, quantité maximale constructible |
| `View\BuildingQueueView`, `ShipyardQueueView` | Calcul des files, des temps restants et des fins de construction |
| `View\TopNavigation`, `ResourcesJsonController` | Mise à jour des ressources, taux de production, énergie, stockage plein |
| `View\Galaxy\GalaxyView`, `GalaxyController`, `Galaxy2Controller` | Lecture d'un système, débris, lunes, activité, actions possibles par cible |
| `View\FleetEvents`, `OverviewController` | Événements de flotte visibles, renommage et abandon de planète |
| `FleetController` → `FleetDestinationController` → `FleetMissionController` → `FleetSendController`, plus `FleetAjaxController`, `QuickfleetController`, `FleetbackController`, `FleetGroupController`, `FleetshortcutController` | Composition de la flotte, missions possibles, distance, durée, consommation, protection des débutants, mode vacances, emplacements de flotte, envoi, rappel, attaques groupées, raccourcis |
| `AllianceController` (1 028 lignes, une page à modes) | Création, candidatures, membres, rangs et droits, circulaires, dissolution, transfert |
| `MessagesController`, `NotesController`, `BuddyController` | Lecture et marquage des messages, suppression, envoi, notes, amis |
| `MerchantController`, `MarketController`, `StockExchangeController`, `OfficersController`, `CommandersController` | Échanges, offres du marché, ordres de bourse, achats d'officiers et de commandants |
| `PhalanxController`, `MissileAttackController`, `JumpgateController` | Coût et portée de la phalange, tirs de missiles, saut de porte |
| `StatController`, `RecordsController`, `SearchController` | Classements, records, recherche |
| `OptionsController`, `Lobby\*`, `RegController`, `LostpasswordController`, `VerifyEmailController` | Paramètres, mode vacances, suppression de compte, inscription (captcha en session), mot de passe perdu, vérification d'e-mail, choix et création d'univers |
| `Controller\Admin\*` (41 contrôleurs) | Toutes les opérations staff : listes, éditeur, sanctions, tickets, événements, annonces, migrations, réinitialisation, restauration |

### 3.2 Présentation à retirer du domaine

| Problème | Où | Correction |
| --- | --- | --- |
| HTML stocké en base | `Mission\AttackMission:231`, `MoonDestructionMission:351`, `EspionageMission`, `EspionageReport`, `DeployMission` et `Combat\CombatReport` rendent des templates ; le résultat va dans `combat_reports.report` et `messages.message_text` via `Game\Mailbox::send()` | Stocker un message structuré (`type`, `params` en JSON, version du schéma) et un rapport de combat en données (rounds, flottes, pertes, butin, débris). L'historique HTML reste lisible en lecture seule, assaini par le client |
| Texte traduit produit par le domaine | 173 accès à `$lang` dans `src/Game` (sujets et corps de messages, libellés), 14 dans `src/Admin` | Le domaine produit des codes et des paramètres. Seuls les e-mails, envoyés par le serveur, restent traduits côté API |
| Formatage | `Game\Format` (nombres, `colored_text` en HTML) | Valeurs brutes dans l'API, formatage par `Intl` côté client |
| Rendu dans l'administration | `Admin\AdminList`, `GmChart`, `GmView`, `CelestialList`, `FlyingFleetTable`, `Announcements::banner`… | Renvoyer des données. Les graphiques et tableaux passent côté interface |

### 3.3 Mécanismes incompatibles avec une API

- **Globales** : 247 `global` au total, dont 50 dans `src/Game` (`$user`, `$planetrow`, `$lang`, `$game_config`, `$resource`, `$pricelist`, `$reslist`…), avec des tableaux passés par référence et sauvegardés au cas par cas. → Un objet `RequestContext` (compte, joueur, univers, planète, configuration effective avec les événements actifs, horloge) est construit par le kernel et passé explicitement aux services. Les globales restent accessibles par une façade, le temps de la transition.
- **État implicite** : l'univers vient de `$_SESSION['universe_id']`, la planète courante de `users.current_planet`, modifiée par un GET (`Common\PlanetSelection`). → L'univers et la planète figurent dans l'URL, et leur appartenance est vérifiée à chaque requête.
- **Entrées non typées** : 533 lectures de `$_POST` et 153 de `$_GET`, et pas de `strict_types` dans les fichiers anciens. → Le corps JSON est validé contre le schéma de l'endpoint, puis converti en objet d'entrée typé ; rien n'est lu dans les superglobales.
- **Contrôle de flux** : 107 `exit`, environ 100 `Page::message()` / `Page::alert()` de type `never`, 52 redirections. → Des exceptions métier typées (`RuleViolation`, `InsufficientResources`, `QueueFull`, `NotFound`, `Forbidden`, `Conflict`), converties en `problem+json` par le kernel.
- **Parcours avec état dans le formulaire** : l'envoi de flotte transporte 12 à 20 champs cachés par étape. → Un appel de calcul sans effet (`POST /fleets/preview`) et une commande unique (`POST /fleets`) qui revalide tout, avec `Idempotency-Key`.
- **Formats maison** : `fleet_ajax` répond `600;message|compteurs`, et `login?ucount=1` renvoie du texte. → Remplacés par des endpoints JSON.

## 4. Conception de l'API

### 4.1 Organisation du code

```
api/index.php                 point d'entrée unique de l'API (ou racine d'un vhost dédié)
src/Api/Kernel.php            CORS, en-têtes, authentification, contexte, prélude du jeu, routage, erreurs
src/Api/Routes.php            table : méthode, motif, action, identité, droits, limite de débit, version
src/Api/Action/<Domaine>/*    une classe par endpoint : lit l'entrée validée, appelle un service, sérialise
src/Api/Schema/               validation des entrées (schémas JSON ou objets d'entrée)
src/Api/Resource/*            sérialiseurs de sortie (DTO → tableau JSON), un par ressource et par version
src/Application/<Domaine>/*   services applicatifs (cas d'usage), indépendants de HTTP
src/Game, src/Lobby, …        domaine existant, débarrassé de la présentation
openapi/v1.yaml               contrat de la version 1
frontend/                     projet React (Vite) ; build vers des fichiers statiques
```

Les services applicatifs ne connaissent ni HTTP ni JSON. Ils peuvent être appelés par l'API, par la CLI (`statbuilder`, cron) et par les tests. Pendant la transition, l'ancienne interface peut appeler les mêmes services, ce qui évite de maintenir deux logiques.

### 4.2 Versionnage

- **Version majeure dans l'URL** : `/api/v1/…`. Une seule majeure active à la fois, plus la précédente pendant la période de dépréciation.
- **Changements compatibles dans la même version** : nouvel endpoint, nouveau champ optionnel en entrée, nouveau champ en sortie, nouvelle valeur d'énumération annoncée comme extensible. Les clients doivent ignorer les champs inconnus.
- **Changements incompatibles** (champ retiré ou renommé, type changé, sémantique modifiée, nouveau champ obligatoire) : uniquement dans `/api/v2`. La v1 est maintenue au moins jusqu'à la date annoncée par `Deprecation` (RFC 9745) et `Sunset` (RFC 8594), avec un lien vers le guide de migration.
- **Contrat** : un fichier `openapi/vN.yaml` par version, source des types TypeScript générés (`openapi-typescript`). Des tests de contrat PHPUnit valident chaque réponse contre le schéma, et la CI vérifie qu'aucun changement incompatible n'entre dans une version publiée (comparaison OpenAPI, par exemple `oasdiff`).
- **Traçabilité** : en-tête `X-Api-Version` (version du code, `VERSION`) dans chaque réponse, et un `CHANGELOG` de l'API.
- **Données statiques versionnées** : `GET /v1/game-data` renvoie un `ETag` dérivé du contenu de `includes/data`, et la SPA met en cache jusqu'au changement.

### 4.3 Sécurité

**Authentification**

- `POST /v1/auth/login` : identifiant et mot de passe, avec `Authentication::verify()`, la limitation `allowLoginAttempt()` (compte et adresse IP), la mise à niveau des hachages MD5 et le refus des comptes bannis. La réponse contient un **jeton d'accès** opaque (32 octets aléatoires, durée 15 min, renvoyé dans le corps et gardé en mémoire par la SPA) et pose un **jeton de rafraîchissement** en cookie `HttpOnly; Secure; SameSite=Strict; Path=/api/v1/auth`.
- Les jetons sont stockés **hachés (SHA-256)** dans une table `api_tokens` : compte, type, famille, expiration, dernière utilisation, adresse IP et agent, révocation.
- `POST /v1/auth/refresh` remplace le jeton de rafraîchissement à chaque usage. Si un jeton déjà utilisé est présenté, toute la famille est révoquée (signe de vol). La durée est de 12 h, ou de 30 jours avec « se souvenir de moi », comme aujourd'hui.
- `POST /v1/auth/logout` révoque la famille ; `POST /v1/auth/logout-all` révoque toutes les sessions du compte. Un changement de mot de passe ou un bannissement révoque tous les jetons (même logique que `password_version` aujourd'hui).
- Inscription, mot de passe perdu, vérification d'e-mail : endpoints dédiés, avec limitation de débit et des réponses identiques que le compte existe ou non. Le captcha actuel, gardé en session, est remplacé par un défi signé et sans état (ou un service externe, à décider).
- **Staff** : TOTP recommandé pour les niveaux opérateur et administrateur, et ré-authentification récente exigée pour les actions destructrices (réinitialisation d'univers, ajout de ressources, restauration, migrations).
- Pas de JWT longs non révocables, et aucun jeton dans `localStorage` ni `sessionStorage`.

**CSRF et CORS**

- Les appels authentifiés portent `Authorization: Bearer`, que le navigateur n'ajoute jamais tout seul : ils ne sont pas exposés au CSRF.
- Les seuls endpoints qui reposent sur un cookie (`refresh`, `logout`) sont protégés par `SameSite=Strict`, une vérification stricte de l'en-tête `Origin` et un en-tête personnalisé obligatoire (`X-Requested-With: xnovia`), qui force une requête préliminaire CORS.
- **Même origine recommandée** (SPA et API sous le même domaine) : aucun CORS à ouvrir. Si l'API est sur un sous-domaine, il faut une liste blanche exacte des origines, `Access-Control-Allow-Credentials` limité à `/auth/*`, et jamais `*`.

**Autorisation**

- Chaque route déclare son niveau requis : public, compte, joueur de l'univers `{u}`, staff au moins au niveau N, ou administrateur du lobby.
- Chaque ressource adressée par identifiant (planète, lune, flotte, message, rapport, note, alliance, offre, ordre) est chargée **avec** le propriétaire dans la requête SQL, et une ressource étrangère renvoie 404 pour ne pas révéler son existence.
- Les droits d'alliance (rangs) et les droits staff restent vérifiés côté serveur.
- Bannissement, maintenance et migration en attente sont appliqués par le kernel, comme aujourd'hui (403 ou 503 avec `Retry-After`).

**Robustesse**

- **Validation stricte** : types, bornes (galaxie, système, position, quantités), énumérations, taille maximale du corps. Les champs inconnus sont refusés en entrée, ce qui ferme la porte à l'affectation de masse.
- **Limitation de débit** (`Security\RateLimit`, par compte et par adresse IP) : connexion, inscription, réinitialisation, envoi de messages, envoi de flottes, bourse, recherche. Les endpoints de lecture ont un plafond global, et la réponse 429 porte `Retry-After`.
- **Concurrence** : mises à jour conditionnelles (`UPDATE … WHERE metal >= ?`) et transactions dans les services, `Idempotency-Key` sur les commandes coûteuses (envoi de flotte, achat, ordre de bourse) pour neutraliser les doubles clics et les nouvelles tentatives réseau.
- **En-têtes** : `Content-Type: application/json`, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store` pour toute donnée de joueur, `Referrer-Policy`, `Strict-Transport-Security` en production. La SPA garde une CSP stricte (`script-src 'self'`, `connect-src` limité à l'API).
- **Erreurs** : aucune trace ni requête SQL dans la réponse. Une référence d'erreur est renvoyée et journalisée (mécanisme existant de `error-reporting.php`).
- **Journalisation et audit** : connexions réussies et échouées, révocations, actions staff (`StaffLog`), refus d'autorisation répétés. Les jetons et mots de passe sont masqués dans les journaux.
- **Tests de sécurité** : étendre `AccessControlTest`, `CsrfTest`, `RateLimitTest` et `SourceScanTest` à l'API (aucun accès aux superglobales hors du kernel, chaque route déclare ses droits), et ajouter un test d'accès croisé entre deux joueurs pour chaque endpoint qui prend un identifiant.

### 4.4 Format des échanges

- JSON UTF-8 en `camelCase`, dates en secondes Unix. Chaque réponse porte `serverTime`, référence des comptes à rebours côté client.
- **Grands nombres** : les ressources, les montants et les points peuvent dépasser 2^53. Décider tôt de les sérialiser en chaînes décimales.
- **Erreurs** au format RFC 9457 `application/problem+json` :

  ```json
  {"type": "…/errors/insufficient-resources", "status": 409, "code": "insufficient_resources",
   "params": {"metal": 1200}, "errors": [{"field": "quantity", "code": "max", "params": {"max": 40}}]}
  ```

  Le client traduit `code` et `params`, et l'API ne renvoie aucun texte destiné à l'affichage.
- **Pagination** par curseur pour les messages et les journaux, par `page`/`limit` pour les classements.
- **Mutations** : la réponse renvoie la ressource mise à jour (planète avec ressources et files après un ajout en file), ce qui évite un second aller-retour.

### 4.5 Contexte univers et planète

```
/api/v1/auth/*                                       authentification
/api/v1/account, /api/v1/universes                   compte, lobby, choix et création d'univers
/api/v1/universes/{u}/me                             joueur, officiers, commandants, points, paramètres
/api/v1/universes/{u}/planets/{p}/…                  tout ce qui dépend d'une planète
/api/v1/universes/{u}/…                              flottes, galaxie, messages, alliance, économie, classements
/api/v1/universes/{u}/admin/…                        administration de l'univers
/api/v1/lobby-admin/…                                comptes et univers (administrateurs du lobby)
```

Pour chaque requête de jeu, le kernel :

1. authentifie le jeton ;
2. entre dans l'univers `{u}` (`Universe::set()`, `Universes::canEnter()`) et charge le joueur ;
3. applique bannissements et maintenance ;
4. exécute le prélude des événements dus ;
5. charge et met à jour la planète `{p}` si la route en a une.

### 4.6 Inventaire des endpoints

| Domaine | Origine | Endpoints (préfixe `/api/v1/universes/{u}` sauf mention) |
| --- | --- | --- |
| Auth et compte (sans `{u}`) | `login`, `logout`, `reg`, `lostpassword`, `verify-email`, `lobby/account` | `/auth/login|refresh|logout|logout-all|register|password-reset|verify-email`, `GET/PATCH /account` |
| Lobby (sans `{u}`) | `lobby`, `lobby/universes`, `lobby/accounts` | `GET /universes`, `POST /universes/{u}/join`, `/lobby-admin/universes`, `/lobby-admin/accounts` |
| Données statiques (sans `{u}`) | `includes/data`, `techtree`, `rules`, `changelog` | `GET /game-data`, `GET /changelog`. Règles de l'univers : `GET /settings` |
| Joueur | barre du haut, `options`, `declare_shared_ip`, `announcements` | `GET /me`, `GET/PATCH /me/settings`, `POST /me/vacation`, `DELETE /me`, `POST /me/shared-ip`, `GET /announcements` |
| Planètes | `overview`, `resources`, `resources_json`, `empire` | `GET /planets`, `GET/PATCH/DELETE /planets/{p}`, `GET/PATCH /planets/{p}/production`, `GET /empire` |
| Construction | `buildings` (4 modes) | `GET /planets/{p}/buildings|research|shipyard|defense`, `POST …/building-queue`, `DELETE …/building-queue/{id}`, de même pour `research-queue` et `shipyard-queue` |
| Flottes | `fleet*`, `fleetback`, `fleet_group`, `fleetshortcut`, `quickfleet`, `fleet_ajax` | `GET /fleets`, `POST /fleets/preview`, `POST /fleets`, `POST /fleets/{id}/recall`, `/fleet-groups`, `/fleet-shortcuts` |
| Galaxie et actions ciblées | `galaxy`, `galaxy2`, `phalanx`, `missile_attack`, `jumpgate` | `GET /galaxy/{g}/{s}`, `POST /planets/{p}/phalanx-scans`, `POST /planets/{p}/missile-launches`, `POST /planets/{p}/jumps` |
| Messagerie | `messages`, `combat_report`, `notes`, `buddy`, `support`, `contact` | `GET /messages?folder=&cursor=`, `POST /messages`, `PATCH/DELETE /messages`, `GET /combat-reports/{rid}`, `/notes`, `/buddies`, `/tickets` |
| Alliance | `alliance` | `/alliances`, `/alliances/{id}`, `/alliances/{id}/applications|members|ranks|circulars` |
| Économie | `merchant`, `market`, `stock_exchange`, `officers`, `commanders` | `POST /planets/{p}/merchant-trades`, `/market/offers`, `/stock-exchange/quotes|orders|portfolio`, `POST /officers/{id}`, `/commanders` |
| Classements | `stat`, `records`, `search`, `banned` | `GET /rankings`, `GET /records`, `GET /search`, `GET /bans` |
| Administration | 41 pages `admin/*` | `/admin/players|planets|moons|alliances|fleets|messages|sanctions|tickets|events|announcements|features|settings|statistics|logs|health|migrations…`, avec des droits par niveau staff |

Restent hors API : `banner` (image PNG publique, endpoint à part), `csp_report` (servi avec la SPA), `admin/statbuilder` et les migrations (CLI), l'installeur.

### 4.7 Événements, performance et temps réel

- **Prélude dans l'API** : `DueEvents::find()` ne coûte qu'une requête quand rien n'est dû. Une SPA multiplie les petites requêtes, donc le prélude est réservé aux routes de jeu, et `PlayerCleanup`, les rangs et la bourse restent espacés comme aujourd'hui.
- Un **cron d'une minute** (le `docker/crontab` existe déjà) résout les événements même sans trafic. Il devient conseillé.
- **Cache** : `ETag` et `max-age` pour `game-data`, les classements et les records (le cache des records existe déjà) ; `no-store` pour le reste.
- **Temps réel** : en v1, la SPA interroge la planète toutes les 30 à 60 s et fait des estimations locales entre deux appels, comme `scripts/resources.js` aujourd'hui. Plus tard, des Server-Sent Events pour les arrivées de flotte et les nouveaux messages, via un composant dédié (Mercure ou un petit service), parce que PHP-FPM bloque un worker par connexion ouverte.
- Mesurer avec `bench/` avant et après, en particulier les endpoints de galaxie, de classements et de vue générale.

## 5. Interface React

- **Rôle** : affichage et saisie uniquement. Les seuls calculs côté client sont des estimations d'affichage (ressources entre deux lectures, comptes à rebours), toujours recalées sur l'API. Toute règle (coût, durée, missions possibles, maximum constructible) vient de l'API ou de `game-data`.
- **Stack** : Vite, React et TypeScript ; React Router ; TanStack Query (cache, invalidation après mutation, rafraîchissement périodique, nouvelle tentative avec la même `Idempotency-Key`) ; client HTTP généré depuis l'OpenAPI ; i18next ; Vitest et Testing Library ; Playwright pour les parcours critiques (connexion, construction, envoi de flotte).
- **Authentification côté client** : jeton d'accès en mémoire, rafraîchissement silencieux au chargement et sur réponse 401 (une seule requête de rafraîchissement à la fois), déconnexion sur échec.
- **Traductions** : les catalogues JSON ICU de `language/<locale>/<domaine>.json` sont partagés avec PHP. Chaque domaine fournit des identifiants stables et des paramètres nommés utilisables avec React Intl. Adapter le HTML historique des messages au portage des vues. Traduire les messages structurés et les erreurs à partir de leur `code`. Voir [Translations](development.md#translations).
- **Styles** : reprise de `skins/epicblue` et de `css/` pour garder l'identité, puis passage à des variables CSS. Les skins tiers fondés sur les templates ne fonctionneront plus.
- **Composants transverses** : layout et menu, barre de ressources, sélecteur de planète (dans l'URL), compte à rebours synchronisé sur `serverTime`, infobulles, carte de coût et de durée, tableau paginé, affichage des erreurs `problem+json`, rendu des messages par type.
- **Déploiement** : fichiers statiques versionnés servis par Apache ou nginx, avec un fallback SPA pour les routes de l'interface. Le `Dockerfile` gagne un étage de build Node, mais Node n'est pas nécessaire en production.

## 6. Stratégie de migration

Principe : **on déplace, on ne réécrit pas**. Pour chaque domaine :

1. Écrire des tests de caractérisation sur le comportement actuel.
2. Extraire le service applicatif du contrôleur ou de la vue, sans changer le comportement.
3. Faire appeler ce service par l'ancien contrôleur.
4. Exposer l'endpoint, avec son contrat OpenAPI, ses tests de contrat et ses tests d'accès croisé.
5. Construire les écrans React.
6. Basculer, puis supprimer l'ancien écran.

L'ancienne interface est gelée dès la phase 0 : corrections seulement, aucune nouvelle fonctionnalité.

| Phase | Contenu | Taille |
| --- | --- | --- |
| 0. Fondations | `api/index.php`, `Api\Kernel`, `Api\Routes`, `RequestContext`, exceptions et `problem+json`, jetons (table `api_tokens`, login, refresh, logout), limitation de débit, OpenAPI v1 et CI de contrat, `game-data`, export des traductions, projet React (layout, auth, client généré), déploiement (réécritures, Docker, CSP) | L |
| 1. Domaine sans présentation | Messages et rapports structurés (migration de schéma et rendu de l'historique), suppression de `$lang` et `Template` dans `src/Game` et `src/Admin`, `Format` sans HTML | L |
| 2. Lecture seule | `/me`, planètes, vue générale, empire, classements, records, arbre technologique, annonces | M |
| 3. Construction et économie simple | Bâtiments, recherche, chantier, défense (extraction de `ConstructionPages` et des vues de files), production, officiers, commandants, marchand, notes, amis, paramètres | L |
| 4. Cœur du jeu | Flottes (aperçu, envoi idempotent, rappel, groupes, raccourcis), galaxie, phalange, missiles, porte de saut, messagerie, alliance (découpage de `AllianceController`), marché, bourse | XL |
| 5. Lobby et compte | Inscription (nouveau captcha), mot de passe perdu, vérification d'e-mail, lobby, création d'univers, administration du lobby | M |
| 6. Administration | Les 41 écrans staff via `/admin/*`, avec TOTP et ré-authentification | L |
| 7. Retrait | Suppression de `src/Controller`, `src/View`, `templates/`, `scripts/`, LightnCandy, `Security\Session` et `Csrf` côté jeu, des anciennes réécritures `.htaccess` et des endpoints `fleet_ajax` / `resources_json` | M |

## 7. Risques et décisions

| Sujet | Risque | Mesure |
| --- | --- | --- |
| Régressions pendant l'extraction | Élevé : code ancien faiblement typé, effets de bord par référence, sauvegardes conditionnelles | Tests de caractérisation d'abord ; extraction sans changement de comportement, puis nettoyage séparé |
| Historique HTML des messages et rapports | XSS, affichage incohérent | Nouveaux contenus structurés ; historique assaini côté client (DOMPurify) ou converti par un script si c'est faisable |
| Concurrence accrue | Courses sur les ressources et les files (onglets multiples, nouvelles tentatives) | Mises à jour conditionnelles, transactions, `Idempotency-Key` |
| Grands nombres | Perte de précision en JavaScript | Chaînes décimales dans le contrat dès la v1 |
| Vol de jeton | Prise de contrôle de compte | Jeton d'accès court en mémoire, rafraîchissement renouvelé à chaque usage avec détection de réutilisation, révocation, CSP stricte, TOTP pour le staff |
| Double maintenance pendant la transition | Coût | Services partagés entre l'ancienne interface et l'API ; ancienne interface gelée ; bascule par domaine |
| Pages publiques et référencement | Une SPA est moins bien indexée | Accueil, règles et inscription prérendus, ou servis en statique |
| Charge serveur | Interrogations périodiques, prélude à chaque appel | Cron des événements, ETag, mesures `bench/`, SSE plus tard |
| Skins et mods tiers | Incompatibles avec la nouvelle interface | Annonce, puis documentation des variables CSS |

Décisions attendues :

- **(D1)** API et SPA sur la même origine (recommandé) ou sur un sous-domaine dédié.
- **(D2)** Jetons opaques et rafraîchissement par cookie (recommandé), ou session par cookie avec en-tête anti-CSRF.
- **(D3)** Grands nombres : chaînes (recommandé) ou nombres.
- **(D4)** Captcha : défi interne sans état, ou service externe.
- **(D5)** Temps réel : interrogation périodique en v1 (recommandé), SSE en v1.x.
- **(D6)** Installeur web conservé, ou installation uniquement en CLI et Docker.
- **(D7)** Historique des messages et rapports : conversion par script ou affichage HTML assaini.
- **(D8)** TOTP obligatoire ou facultatif pour le staff.

## Annexe : repères dans le code

- Prélude à déplacer dans le kernel API : `src/Http/Kernel.php` (`boot()`, `enterUniverse()`). Modèle de table de routes : `src/Http/Routes.php` et `Route.php`.
- Authentification réutilisable : `src/Common/Authentication.php`, `src/Lobby/Account.php`, `src/Controller/LoginController.php`, `src/Security/RateLimit.php`.
- Logique à extraire de la vue : `src/View/ConstructionPages.php`, `BuildingQueueView.php`, `ShipyardQueueView.php`, `TopNavigation.php`, `FleetEvents.php`, `Galaxy/GalaxyView.php`.
- Présentation dans le domaine : `src/Game/Mailbox.php`, `src/Game/Format.php`, `src/Game/Combat/CombatReport.php`, `src/Game/Fleet/Mission/{Attack,MoonDestruction,Espionage,Deploy}Mission.php`, `EspionageReport.php`, `src/Game/Market/Interception.php`, `src/Game/StockExchange.php`, et dans `src/Admin` : `AdminList`, `Announcements`, `CelestialList`, `FlyingFleetTable`, `GameEvents`, `GmChart`, `GmView`, `Sanctions`, `Tickets`.
- État implicite à supprimer : `src/Common/PlanetSelection.php`, `$_SESSION['universe_id']` (`Lobby\LobbyController`, `Http\Kernel`).
- Échanges asynchrones actuels à remplacer : `src/Controller/ResourcesJsonController.php`, `src/Controller/FleetAjaxController.php`.
