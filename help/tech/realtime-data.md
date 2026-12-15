# Le temps réel dans XNovia

Une construction se termine à 14 h 05. Même si le joueur ferme son navigateur à 14 h 01,
le serveur termine la construction à l’échéance. Trois programmes PHP restent actifs en
arrière-plan. On les appelle des *workers*.

```text
Le joueur lance une construction
               │
               ▼
       MySQL garde la date de fin
               │
               ▼
       PHP prévient le worker
               │
               ▼
       Le worker attend 14 h 05
               │
               ▼
       Il vérifie la commande et termine le bâtiment
```

## Que se passe-t-il si le joueur change ses plans ?

Imaginons que le même joueur lance une recherche courte pendant la construction.

```text
14 h 00   Bâtiment lancé       → réveil prévu à 14 h 05
14 h 01   Recherche lancée     → réveil avancé à 14 h 02
14 h 02   Recherche terminée   → prochain réveil à 14 h 05
14 h 05   Bâtiment terminé     → attente de nouvelles commandes
```

Si le joueur annule la recherche à 14 h 01, le worker relit la file. Il retrouve le bâtiment
prévu à 14 h 05. Même si un ancien réveil survient, il vérifie toujours la commande en base
avant de la traiter. Le schéma omet les contrôles de secours.

## Qui fait quoi ?

```text
                     Serveur Linux
                          │
       ┌──────────────────┼──────────────────┐
       ▼                  ▼                  ▼
 Files de production   Flottes           Ressources
 Bâtiments             Arrivées          Métal
 Recherches            Retours           Cristal
 Chantiers             Expéditions       Deutérium
 Défenses              Impacts
       │                  │                  │
 À l’échéance       À l’échéance       Calcul à la lecture
       └──────────────────┼──────────────────┘
                          ▼
                        MySQL
```

Le chantier fabrique les missiles. Le worker des flottes traite leur arrivée.
MySQL calcule les stocks à chaque lecture. Le troisième worker met à jour les taux de production.

Le temps réel concerne ici **l’état du jeu sur le serveur**. Le navigateur découvre les
changements quand il reçoit de nouvelles données. Cette architecture ne pousse aucune mise
à jour vers un onglet ouvert.

## Ressources en temps réel

Avec 100 unités de métal et un gain de 4 unités par seconde, deux requêtes espacées
de 250 ms donnent des valeurs différentes, même si aucun joueur ne se connecte.

```text
Stock enregistré à 12 h 00       100
Lecture 250 ms plus tard         101
Lecture 500 ms plus tard         102
Achat de 80 à cet instant         22  ← nouveau stock enregistré
Lecture 250 ms après l’achat      23
```

Pour consulter les soldes actuels, utiliser la vue créée par la migration 0031.
Adapter le préfixe et les identifiants à l’installation.

```sql
SELECT id, metal, crystal, deuterium, UNIX_TIMESTAMP(NOW(6)) AS instant
FROM game_planets_live
WHERE universe_id = 1 AND id = 1;
```

La table physique `game_planets` garde les stocks au dernier enregistrement et sa date
`produced_at`. Une lecture de la vue ne modifie aucune ligne. MySQL utilise la même heure
pour toute la requête. Le calcul conserve les fractions et le navigateur arrondit à l’unité
inférieure pour l’affichage. La réponse JSON indique un âge nul pour éviter de compter
deux fois la production.

### Dépenses, livraisons et changements de taux

- [LiveResources](../../src/Game/Planet/LiveResources.php) ajoute au stock enregistré
  le temps écoulé multiplié par le taux par seconde. La production s’arrête à la
  capacité de stockage. Une livraison peut la dépasser. La consommation ne descend pas
  sous zéro. Les lunes et les planètes détruites ne produisent rien.
- [Database](../../src/Core/Database.php) applique le calcul aux lectures de stocks et
  aux écritures du jeu sur les planètes. Pour une dépense, MySQL vérifie le solde et
  le débite dans la même requête. Même un débit de deutérium seul actualise les trois
  soldes, puisqu’ils partagent le même horodatage. Débris, cargaisons et comptes de
  bourse conservent leurs propres règles.
- Après une modification de mine, de stockage, de pourcentage ou de bonus, le signal
  réveille [ResourceWorker](../../src/Game/Planet/ResourceWorker.php). Il enregistre
  la production à l’ancien taux avant d’appliquer le nouveau dans la même transaction.
  Il programme aussi les débuts et fins des événements de production.
- Si le worker s’arrête, les stocks continuent d’évoluer au dernier taux connu. Un
  changement de taux prend effet quand le worker le traite. Le réveil de secours contrôle
  les lignes marquées. Une vérification globale a lieu toutes les cinq minutes.
  Une indisponibilité prolongée ne permet pas de reconstituer les taux intermédiaires.

Un débit SQL direct sur la table physique peut utiliser un solde périmé. Passer par les
requêtes du jeu ou actualiser explicitement les trois stocks et leur date ensemble.
Les anciennes options Docker `XNOVIA_WORKER_INTERVAL` et `XNOVIA_WORKER_IDLE_INTERVAL`
ne règlent plus la production.

Le [test MySQL](../../tests/live-resources.php) contrôle les fractions, les limites,
les paiements et les livraisons dans une transaction annulée sur la pile de test.

```powershell
Get-Content tests/live-resources.php -Raw | docker compose -f compose.realtime.yaml exec -T -u www-data app php
```

## Comment PHP attend une échéance

**PHP CLI** exécute les workers indépendamment des requêtes HTTP. **ReactPHP** attend
qu’un délai expire ou qu’un message arrive. Une **socket Unix** est un point de
communication local entre processus. Elle apparaît dans le système de fichiers et
n’ouvre aucun port réseau.

```text
Requête PHP               MySQL                 Worker PHP CLI
     │                      │                         │
     ├── écriture ─────────►│                         │
     ├── COMMIT ───────────►│                         │
     │◄── validation ───────┤                         │
     ├── signal local via socket Unix ────────────────►│
     │                      │◄── lecture des files ───┤
     │                      ├── prochaine échéance ──►│
     │                      │                         │  ReactPHP attend
     │                      │◄── contrôle et mise à jour à l’échéance
```

### Démarrage et attente

1. [L’entrée Docker](../../docker/entrypoint.sh) lance les processus sous le compte du
   serveur web quand `XNOVIA_WORKER=1`. Elle relance un processus arrêté après cinq secondes.
2. [BackgroundWorker](../../src/Core/BackgroundWorker.php) prend un verrou MySQL nommé
   pour chaque type de worker et préfixe de tables. Les autres instances du même type
   patientent. Le worker vérifie les migrations et sélectionne les univers actifs.
3. Il ouvre sa socket avant la première lecture des échéances, traite les événements en
   retard et cherche la prochaine date sur l’ensemble des univers sélectionnés.
4. [WorkerWakeup](../../src/Core/WorkerWakeup.php) utilise `StreamSelectLoop` de
   `react/event-loop`. La boucle attend le premier signal reçu ou l’expiration du minuteur.
   Au réveil, le worker abandonne l’ancien minuteur et recommence le traitement.
5. Sans événement proche, un contrôle de secours a lieu après 30 secondes. Il permet de
   retrouver une modification sans notification et d’actualiser le fichier de suivi.

Les dates du jeu sont exprimées en secondes Unix. Le délai d’attente peut être fractionnaire.
Le traitement prend du temps et peut attendre un verrou SQL. Le système ne garantit donc
aucune latence maximale. Si la date reste dépassée après un passage, le worker attend
50 ms avant de reprendre pour éviter une boucle continue.

### Écritures et transactions

[Database](../../src/Core/Database.php) signale les écritures qui ont modifié des lignes.
La détection repose sur le nom de table et la forme de la requête SQL. Pour les planètes,
elle repère les affectations de `b_building`, `b_tech`, `b_hangar` et leurs variantes
en `_id`. Pour les flottes, elle surveille `fleets` et `missile_attacks`.

- En validation automatique, le signal suit l’écriture.
- Dans `Database::transaction()`, les signaux sont regroupés par destinataire jusqu’au
  commit. Un rollback les efface.
- Un worker ignore ses propres notifications puisqu’il recalcule déjà sa prochaine échéance.
- Le datagramme Unix contient un seul octet. Il demande une relecture. MySQL conserve les
  données, les dates et l’état des commandes.

Une écriture SQL directe ou une nouvelle forme de requête non reconnue dépend du contrôle
de secours. Lorsqu’on ajoute un type d’événement, vérifier à la fois la détection dans
`WorkerWakeup::changed()`, le calcul de l’échéance et la sélection des lignes à traiter.

### Calcul des échéances

[QueueWorker](../../src/Game/Queue/QueueWorker.php) traite les files par planète.

| File | Prochain réveil |
| --- | --- |
| Construction ou démolition | `b_building`. Une file en attente avec une date à zéro doit démarrer immédiatement. |
| Recherche | `b_tech` si la date est positive et `b_tech_id` renseigné. |
| Chantier | `Shipyard::nextUnitAt()` calcule la fin de la première unité à partir de `b_hangar`, de la commande et des bonus. |

Le worker parcourt les chantiers par lots de 500 planètes. Il garde la date la plus proche,
y compris après une livraison. Une planète modifiée est relue sous verrou dans une transaction.
Les ressources nécessaires au lancement d’un bâtiment sont actualisées par la logique existante.

[FleetWorker](../../src/Game/Fleet/FleetWorker.php) utilise les mêmes conditions pour
chercher la prochaine échéance et les événements échus dans [DueEvents](../../src/Game/DueEvents.php).

| Événement | Date |
| --- | --- |
| Aller ordinaire | `fleet_start_time` |
| Fin du séjour en expédition, mission 15 | `fleet_end_stay` |
| Retour | `fleet_end_time` |
| Impact | `impact_time` |

### Déploiement et limites

Si plusieurs conteneurs utilisent la même base sans partager leurs sockets, définir
`XNOVIA_DISTRIBUTED=1` sur chaque worker. Le contrôle de secours passe alors à une
seconde, au prix de lectures SQL supplémentaires.

Les processus PHP web et CLI doivent voir les mêmes sockets locales sous le même compte.
Dans le conteneur de test, elles appartiennent à `www-data` avec les droits `0600`.

- `cache/resource_worker.sock` pour [resource-worker.php](../../install/resource-worker.php)
- `cache/queue_worker.sock` pour [queue-worker.php](../../install/queue-worker.php)
- `cache/fleet_worker.sock` pour [fleet-worker.php](../../install/fleet-worker.php)

Avec plusieurs conteneurs et des caches séparés, un signal envoyé depuis un autre conteneur
peut manquer le titulaire du verrou MySQL. Le délai peut alors atteindre 30 secondes, plus
le temps de traitement. Un redémarrage reprend les événements échus depuis MySQL.

L’image autorise `stream_socket_client` et `stream_socket_server`. Ces fonctions permettent
aussi des connexions réseau. Voir les [paramètres de sécurité](security.md).
Sous Windows natif, les scripts conservent leur attente par intervalle. Pour tester les
sockets Unix depuis Windows, utiliser Docker Desktop en mode conteneurs Linux.

### Vérification et débogage

Depuis la racine du dépôt, dans PowerShell, démarrer la [pile de test](../../compose.realtime.yaml).

```powershell
docker compose -f compose.realtime.yaml up -d --build --wait
docker compose -f compose.realtime.yaml ps
docker compose -f compose.realtime.yaml exec -T app ls -l cache/resource_worker.sock cache/queue_worker.sock cache/fleet_worker.sock
```

Ouvrir [XNovia local](http://127.0.0.1:18085/). Dans l’administration, contrôler la santé
des workers. Le fichier `cache/<worker>-<univers>.heartbeat` indique le dernier passage réussi.

Le [test d’intégration](../../tests/realtime.php) utilise la planète 1 de la base de test.
Elle doit être libre de recherche. Chaque exécution ajoute un niveau de recherche énergétique.
Le test vérifie un rollback, annule une recherche, avance l’échéance et mesure le délai
jusqu’à la fin de la recherche et d’un événement de flotte sans dégâts.

```powershell
Get-Content tests/realtime.php -Raw | docker compose -f compose.realtime.yaml exec -T -u www-data app php
docker compose -f compose.realtime.yaml logs --tail 50 app
```

Si le site répond mais que les files restent bloquées, vérifier les journaux des trois workers,
les droits sur les sockets, les migrations et les verrous MySQL. Un délai proche de 30 secondes
suggère une notification perdue. Vérifier en priorité que l’émetteur voit la même socket
que le worker actif.

Après une modification PHP, reconstruire avec la commande de démarrage. Pour arrêter la pile
en conservant les données, exécuter `docker compose -f compose.realtime.yaml down`.
