# Lot 1 — Recherche et lecture sportive Legacy

Contrat implémenté localement le 4 décembre 2026. Aucun déploiement ni appel aux
systèmes déployés. Les exemples sont issus exclusivement de fixtures fictives.

## Intégration Backend

1. Rechercher les candidats par `GET /api/rechercherMatchs.php` avec les critères
   disponibles. Parcourir les pages lorsque `suite` vaut `true`.
2. Garder tous les candidats plausibles : cette API ne choisit pas une correspondance.
3. Charger chacun par `GET /api/getMatchSportif.php?matchId=<match_id>`.
4. Comparer les données natives côté Backend. Aucun calcul ou rapprochement
   d'identités Backend/AcroForm n'est effectué par ces routes.

Pour les deux appels : `Authorization: Bearer <secret interservices>` et
`Accept: application/json`. Réutilisation de `LEGACY_MATCH_ACTIF_TOKEN`, du
chargeur `scriptsphp/chargeSecrets.php`, de `defenvvar.php` et du socle existant
`api/lib/publication_lecture.php`. Aucun jeton dans l'URL, aucune nouvelle
configuration, aucun accès direct du Backend à MySQL.

Le Bearer permet la consultation de toutes les ligues, comme les routes
interservices existantes. Garder ces appels côté serveur.

## Recherche : GET /api/rechercherMatchs.php

Tous les critères ci-dessous sont facultatifs individuellement. Il faut au moins
une date, une équipe (nom ou ID) ou une ligue (nom ou ID) pour borner la recherche.
Ni l'autre équipe, ni l'heure, ni la ligue, ni le pointage ne sont requis.
Les paramètres absents ou `""` sont ignorés; les tableaux sont refusés.
Les paramètres inconnus sont ignorés, notamment tout paramètre de pointage.

| Paramètre | Contrat |
| --- | --- |
| `date` | Jour local exact `YYYY-MM-DD`, calendrier valide, années 1000–9999. |
| `equipeLocaleId` | Entier positif ≤ 2147483647, `TableEquipe.equipe_id`, rôle local. |
| `equipeVisiteuseId` | Même espace, rôle visiteur. |
| `equipeLocale` | Fragment littéral de `TableEquipe.nom_equipe`, 1–200 octets UTF-8 après trim. |
| `equipeVisiteuse` | Même recherche, rôle visiteur. |
| `ligueId` | Entier positif ≤ 2147483647, `Ligue.ID_Ligue`. |
| `ligue` | Fragment littéral de `Ligue.Nom_Ligue`, 1–200 octets après trim. |
| `heure` | Heure locale approximative `HH:mm` sur 24 heures. |
| `toleranceMinutes` | Entier 1–720, défaut 120 si `heure` fournie. Nécessite `heure`. 720 couvre toutes les heures. |
| `limit` | Entier positif ≤ 2147483647, défaut 50, plafonné à 200. |
| `apresMatchId` | Entier positif ≤ 2147483647, curseur exclusif sur `TableMatch.match_id`. |

Les critères fournis se combinent par **ET**, y compris nom et ID d'une même
équipe. Les noms utilisent la collation de la base : casse et accents dépendent
donc du schéma Legacy. `%`, `_` et `!` sont recherchés littéralement.

L'heure filtre à ± la tolérance, bornes incluses, avec passage de minuit sur
l'heure murale. Une `date` fournie reste le jour exact : la fenêtre horaire
n'étend pas la recherche à la veille ou au lendemain. Omettre `heure` si elle est
incertaine; changer explicitement `date` pour consulter un jour adjacent.

Ordre stable par `match_id` croissant, sans score de pertinence. La requête lit
`limit + 1` matchs pour déterminer `suite`, puis retourne au plus `limit` lignes.
Reprendre avec les mêmes critères et `apresMatchId=prochainApresMatchId`.
Une liste vide est un succès `200`. Aucun total global ni sélection automatique.

Exemple de requête minimale :

```http
GET /api/rechercherMatchs.php?date=2026-12-02&limit=1 HTTP/1.1
Authorization: Bearer <secret interservices>
Accept: application/json
```

Exemple de réponse fictive (les types numériques dépendent du pilote mysqli;
le client doit accepter les nombres natifs et leurs représentations décimales) :

```json
{
  "etat": "ok",
  "version": "recherche-matchs-legacy-v1",
  "criteres": {"date": "2026-12-02", "limit": 1},
  "fuseauHoraire": "America/Toronto",
  "matchs": [{
    "match_id": 24116,
    "matchId": "ancienne-cle",
    "matchIdRef": "ref-distincte",
    "eq_dom": 71,
    "eq_vis": 83,
    "nomEquipeLocale": "Équipe 100%_locale",
    "nomEquipeVisiteuse": "Visiteurs",
    "date": "2026-12-02 19:50:00",
    "dateFin": null,
    "ligueRef": 19,
    "nomLigue": "Compétition A",
    "arenaId": 6,
    "nomArena": "Aréna A",
    "nomGlace": "Glace B",
    "score_dom": 5,
    "score_vis": 2,
    "statut": "final"
  }],
  "suite": true,
  "prochainApresMatchId": 24116
}
```

## Lecture : GET /api/getMatchSportif.php

`matchId` obligatoire, entier décimal positif ≤ 2147483647, désigne exclusivement
`TableMatch.match_id`. Aucun repli sur une autre identité ou un match voisin.
Les autres paramètres sont ignorés. Les zéros initiaux sont acceptés par le
validateur interservices existant; tableaux, fractions et débordements refusés.

```http
GET /api/getMatchSportif.php?matchId=24116 HTTP/1.1
Authorization: Bearer <secret interservices>
Accept: application/json
```

| Champ `200` | Données retournées |
| --- | --- |
| `etat`, `version` | `ok`, `lecture-sportive-legacy-v1`. |
| `fuseauHoraire` | Convention `America/Toronto`, sans conversion des valeurs. |
| `resume` | Même objet que chaque élément de `matchs` dans la recherche. |
| `matchNatif` | Toutes les colonnes de `TableMatch`, plus les cinq noms joints du résumé. Inclut `alignementDom`, `alignementVis`, `gardienDom`, `gardienVis`, `score_dom`, `score_vis`, `statut`, `date`, `dateFin`, et toute donnée temporelle/métadonnée native présente dans cette table. |
| `evenements` | Toutes les colonnes de `TableEvenement0` pour `match_event_id = matchIdRef`, triées par `chrono`, puis `event_id`. Aucun filtre de code, joueur, équipe ou vidéo. |
| `joueurs` | `joueur_id`, `NomJoueur`, `NumeroJoueur`, `position` de chaque joueur résolu depuis les alignements JSON simples d'IDs, les gardiens désignés ou les événements. Aucun renseignement de compte utilisateur. |
| `buts` | Événements natifs `code = 0`. |
| `assistances` | Événements natifs `code = 1`. |
| `presences` | Événements natifs `code = 3`, tous sous-codes conservés. |
| `gardiens` | Événements natifs `code = 3`, `souscode = 5`; gardiens désignés également dans `matchNatif`. |
| `penalites` | Événements natifs `code = 4`. |
| `periodes` | Événements natifs `code = 11`. Sous-codes de période inchangés. |
| `videosEvenements` | Colonnes natives de chaque `Video.type = 0` liée par `reference = event_id`, avec `nomMatch` égal à la représentation textuelle de `match_id` **ou** à `matchIdRef`. Ajout de `url` par le constructeur existant; null si fichier/hôte absent. Toutes les caméras et vidéos retenues sont conservées. |

Les groupes sont des vues des mêmes événements, avec leurs `event_id`, `chrono`,
`noSequence`, `joueur_event_ref`, `equipe_event_id`, `souscode` et autres colonnes
natives. Les codes inconnus et la fusillade (`code = 2`) restent dans `evenements`.
Aucune assistance n'est arbitrairement attribuée à un but; les clés temporelles
et séquences originales restent disponibles. Aucune période ou durée n'est recalculée.

Les alignements restent les chaînes JSON originales, y compris lorsqu'elles sont
invalides. Les références de joueurs non résolues restent dans les alignements,
les champs gardiens et les événements; elles ne produisent pas de joueur fabriqué.
Une liste vide n'est pas une preuve d'absence sportive confirmée.

Le fichier [docs_api_lecture_sportive_exemples.json](docs_api_lecture_sportive_exemples.json)
contient une réponse complète de recherche et une réponse complète de lecture,
générées par les fixtures des tests. Les champs SQL nuls et les numéros `01`/`07`
sont conservés. `score_dom`/`score_vis` sont le pointage stocké, final seulement
si le statut natif le confirme; aucun pointage n'est reconstruit depuis les buts.

## Espaces d'identifiants

| Champ / liaison | Signification |
| --- | --- |
| `TableMatch.match_id` | Clé interne canonique Legacy, également `GameComId`. Entrée `matchId` de ces routes de consultation. |
| `TableMatch.matchIdRef` | Référence externe historique/mobile, également `matchLongId`. Liaison à `TableEvenement0.match_event_id`. |
| `TableMatch.matchId` | Troisième champ natif historique; retourné sans lui attribuer la sémantique de `match_id` ou `matchIdRef`. Jamais utilisé comme clé de consultation ici. |
| `eq_dom`, `eq_vis`, `equipe_event_id` | Références à `TableEquipe.equipe_id`. |
| `ligueRef` | Référence à `Ligue.ID_Ligue`; pas d'ID de tournoi moderne déduit. |
| `arenaId` | Référence à `TableArena.arenaId`, surface Legacy; `nomArena` = installation et `nomGlace` = surface nommée. Aucun ID d'installation distinct fabriqué. |
| `joueur_event_ref`, alignements, gardiens | Références à `TableJoueur.joueur_id`. |
| `event_id` | Identifiant natif de l'événement (`EventComId` dans les contrats de synchronisation). |
| `Video.reference` | Référence à `event_id` uniquement pour les vidéos découpées retenues (`type = 0`). |
| `videoId`, `camId` | Identifiants natifs vidéo et caméra, sans extraction depuis le nom de fichier. |

Les DATETIME sont les heures murales Legacy sans `Z` ni décalage. Les champs
temporels des événements sont retournés tels quels; `chrono` suit la convention
historique d'horodatage Unix en millisecondes sans être converti en temps de jeu.
Les valeurs nulles, zéro, sous-codes, chaînes et identifiants restent inchangés.
Le Backend doit traiter dates invalides et heures ambiguës aux changements d'heure.

## Erreurs et garanties de lecture

Toutes les réponses : `Content-Type: application/json; charset=utf-8` et
`Cache-Control: no-store`. Ordre : méthode → configuration Bearer →
authentification → validation → connexion SQL.

| HTTP | Corps |
| --- | --- |
| 400 | `{"etat":"parametre_invalide","parametre":"date"}` pour la recherche; `parametre=perimetre` si aucun critère de recherche. Pour la lecture : `{"etat":"parametre_invalide","detail":"matchId entier positif requis"}`. |
| 401 | `{"etat":"non_autorise"}` et `WWW-Authenticate: Bearer`. |
| 404 | Lecture seulement : `{"etat":"match_inexistant","matchId":42}`. |
| 405 | `{"etat":"methode_non_autorisee"}` et `Allow: GET`. |
| 500 | `{"etat":"erreur_consultation"}`, sans détail SQL dans le JSON. |
| 503 | `{"etat":"service_non_configure"}` si jeton absent ou blanc. |

Le socle existant ouvre `START TRANSACTION READ ONLY`; les nouvelles requêtes
sont exclusivement des SELECT préparés, puis la transaction est annulée par
`rollback()`. Aucun appel à `stats2/sommaire2JSON.php`, `getMatchEnCours.php`, aux
routes de publication ou aux fonctions d'écriture. Aucun UPDATE de
`Video.tagPrincipal`, aucun compteur de vues, aucune création d'identité.
Les interfaces historiques n'ont pas été modifiées.

## Vérifications locales et limites

Tests exécutés avec les images locales PHP 8.1 et 8.3, hors réseau, dépôt monté
en lecture seule; PHP 8.1 minimum, comme le socle `publication_lecture.php` réutilisé.
Production requiert mysqli avec `get_result()`/mysqlnd, déjà utilisé par ce socle.

```text
php test/unit/matchs_sportifs_test.php
php test/unit/matchs_sportifs_routes_test.php
python test/unit/matchs_sportifs_mariadb_test.py
```

Le premier test exécute les vrais SELECT sur SQLite en mémoire en lecture seule,
et vérifie identités distinctes, injection liée, filtres, pagination, conservation
des valeurs, événements orphelins, vidéos multivues et absence de mutation.
Le second teste les vraies routes dans une copie temporaire avec connecteur
fictif : 19 vérifications, dont authentification, erreurs, lecture et pagination.
Le troisième exécute 22 SELECT préparés sur MariaDB 10.6 avec les mêmes fixtures,
sur InnoDB et MyISAM, dans un conteneur jetable sans réseau ni port publié.
Il requiert Docker et les images locales `php:8.3-cli` et `mariadb:10.6`;
aucune image n'est téléchargée. Aucun de ces tests n'utilise la configuration
privée réelle. Régressions `publication_lecture_test.php`, `match_par_id_test.php`
et `evenements_avec_videos_test.php` vérifiées également.

Limites connues :

- Lecture complète sans pagination des événements d'un match : adaptée aux matchs
  sportifs usuels; volume/mémoire non évalués sur une base déployée.
- Les clips manuels (`type=5`) et RAW (`type=10000`) ont d'autres espaces de
  références; ils ne sont pas présentés comme vidéos d'événements sportifs.
- Aucune reconstruction des présences depuis les abonnements actuels ou des
  absences depuis les alignements. Seules les observations natives sont exposées.
- Une référence `matchIdRef` absente donne des événements/vidéos vides, sans
  repli sur `match_id`. Des références externes historiquement dupliquées rendent
  la liaison événement ambiguë; l'API ne tranche pas cette anomalie.
- Pas de garantie d'instantané cohérent entre tables MyISAM en cours de mutation;
  les données peuvent changer entre recherche et lecture. Reconsulter avant toute
  décision Backend. Aucune publication sportive n'est implémentée dans ce lot.
- Aucun changement de schéma ni nouvel index. Les recherches par fragments de
  noms et par heure sans date peuvent parcourir beaucoup de lignes; privilégier
  les identifiants et la date disponibles. Performances déployées non mesurées.
- Le contrat suppose les tables Legacy utilisées par les routes existantes;
  aucune compatibilité avec un schéma dépourvu de ces tables n'est inventée.

## Références consultées

Registre canonique `../syncstats-system/AGENTS_REGISTRY.md` (`agent-siteweb`, Legacy
core), frontières d'autorité et ADR de dates
`../syncstats-system/docs/architecture/adr-contrat-synchronisation-dates-match-2026-06.md`.
Contrats locaux : `docs_api_match_par_id.md`, `docs_api_evenements_avec_videos.md`,
`docs_configuration_legacy_token.md` et socle `api/lib/publication_lecture.php`.
Requêtes/conventions reprises : `scriptsphp/infoMatch2JSON.php`,
`stats2/getMatchAVenir.php`, `scriptsphp/statsMatch.php`,
`stats2/sommaire2JSON.php` (lecture statique uniquement) et
`api/lib/evenements_avec_videos.php`.
