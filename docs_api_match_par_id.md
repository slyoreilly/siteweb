# Consultation transitoire d’un match Legacy par identifiant canonique

Contrat préparé le 4 décembre 2026 pour l’agent backend. Code local uniquement,
non déployé et non vérifié sur une instance déployée.

## Responsabilité et périmètre

Le registre canonique `../syncstats-system/AGENTS_REGISTRY.md`, rubrique
`agent-siteweb (LEGACY CORE)`, attribue à `site-web` la source de vérité métier,
les identifiants canoniques et la logique Legacy critique. La présente consultation
appartient à ce domaine. Le backend reste propriétaire de l’Event Store, de son
API, du Sync Engine et de l’intégration du match à sa première transition.
Les correspondances Legacy → moderne restent celles existantes, sous la
responsabilité du backend et de l’ETL; aucun identifiant moderne n’est créé ici.

Cette dépendance doit disparaître lorsque la création des matchs sera entièrement
prise en charge par le backend. Aucun calendrier, import, écran, changement de
schéma, écriture métier ou synchronisation générale n’est introduit.

## Examen des routes existantes

Examen statique des sources locales, sans requête aux services déployés :

| Route | Entrée et comportement | Motif de non-réutilisation |
| --- | --- | --- |
| `scriptsphp/infoMatch2JSON.php` | GET/POST `matchId`; référence textuelle ou numérique ≥ 1 000 000 recherchée dans `matchIdRef`; nombre inférieur utilisé comme **offset** de liste. Retourne notamment `noMatchId`, équipes, ligue, surface, date. Aucun contrôle d’authentification dans ce script. | Ne recherche pas exactement `TableMatch.match_id`; une valeur numérique peut renvoyer un autre match. |
| `api/getEquipeDeMatch.php` | POST `matchId` recherché dans `matchIdRef`; paramètres de repli `domicile`, `visiteur`, `date`, `ligueId`, `arenaId`. Aucun contrôle d’authentification dans ce script. | Nécessite une autre identité et ne retourne pas l’identifiant canonique du match. |
| `api/getMatchsAVenir.php` | POST `username`; abonnements actifs et fenêtre de −1 à +7 jours. Retourne `GameComId=match_id`, `matchLongId=matchIdRef`, `eqDom`, `eqVis`, `ligueId`, `arenaId`, date en millisecondes, interprétée en `America/Toronto`. | Pas de consultation exacte par ID; dépend de l’utilisateur, des abonnements et du calendrier. |
| `api/getMatchEnCours.php` | POST `matchId` recherché dans `matchIdRef`; sommaire détaillé. | Autre identité et **UPDATE de `Video.tagPrincipal`** en fin de script; incompatible avec une consultation strictement en lecture seule. |
| `api/getMatchActifParSurface.php` | GET `arenaId`, Bearer `LEGACY_MATCH_ACTIF_TOKEN`; renvoie l’ID du match actif et son début observé. | Recherche par surface et état courant; ne fournit pas les équipes, la ligue et l’horaire prévu du match demandé. |

Aucune de ces routes ne satisfait le besoin à partir du seul `match_id`.
Leur comportement existant n’a pas été modifié.

## Requête et authentification

`GET /api/getMatchParId.php?matchId=24116`

- `matchId` : obligatoire, entier décimal positif, de 1 à 2 147 483 647
  (identifiant INT Legacy). Tableaux, fractions, zéro, négatifs et débordements
  sont refusés. Fournir la forme canonique sans zéro initial ni signe.
- Aucun corps de requête requis. Les autres paramètres sont ignorés.
- `Authorization: Bearer <secret interservices>` obligatoire. Le schéma Bearer
  est insensible à la casse; le secret doit correspondre exactement.
- Réutilisation de `LEGACY_MATCH_ACTIF_TOKEN`, du chargeur
  `scriptsphp/chargeSecrets.php` et de la connexion existante
  `scriptsphp/defenvvar.php`, comme `getMatchActifParSurface.php`.
- L’en-tête PHP `HTTP_AUTHORIZATION` est utilisé, avec repli sur
  `REDIRECT_HTTP_AUTHORIZATION`. Aucun jeton dans l’URL, cookie ou compte utilisateur.
- Le chargeur accepte la variable du processus PHP ou le fichier privé `.env.php`
  (tableau retourné ou `putenv`). Une variable de processus déjà définie, même vide,
  est prioritaire. Voir `docs_configuration_legacy_token.md`. Aucun nouveau secret.
- L’authentification précède la validation de l’ID et l’ouverture SQL.
  Ce Bearer donne accès à la consultation interservices, sans filtrage par ligue.

Exemple destiné au client serveur (URL de base et secret fournis par sa configuration) :

```http
GET /api/getMatchParId.php?matchId=24116 HTTP/1.1
Authorization: Bearer <secret interservices>
Accept: application/json
```

## Réponse et provenance

Réponse `200`, exemple **fictif** :

```json
{
  "etat": "match_trouve",
  "match": {
    "matchId": 24116,
    "matchIdRef": "reference-mobile-distincte",
    "equipeLocaleId": 71,
    "equipeVisiteuseId": 83,
    "ligueId": 19,
    "surfaceId": 6,
    "datePrevueLocale": "2026-12-02 19:50:00",
    "fuseauHoraire": "America/Toronto"
  }
}
```

| Champ | Type JSON | Provenance exacte et espace d’identité |
| --- | --- | --- |
| `matchId` | entier | `TableMatch.match_id`, l’identifiant Legacy canonique fourni par le backend; également exposé sous `GameComId` dans `getMatchsAVenir.php`. |
| `matchIdRef` | chaîne ou null | `TableMatch.matchIdRef`, référence historique/mobile, également appelée `matchLongId` dans `getMatchsAVenir.php`. Fournie sans transformation pour faciliter les correspondances existantes. Ce n’est ni `match_id`, ni `TableMatch.matchId`, ni un nouvel identifiant. |
| `equipeLocaleId` | entier ou null | `TableMatch.eq_dom`, référence à `TableEquipe.equipe_id`. |
| `equipeVisiteuseId` | entier ou null | `TableMatch.eq_vis`, référence à `TableEquipe.equipe_id`. |
| `ligueId` | entier ou null | `TableMatch.ligueRef`, référence à `Ligue.ID_Ligue`. C’est la ligue/compétition Legacy attachée au match; aucun ID de tournoi distinct n’est déduit. |
| `surfaceId` | entier ou null | `TableMatch.arenaId`, référence à `TableArena.arenaId`. Il s’agit de la surface Legacy, pas d’un ID d’installation moderne; aucun ID dérivé des noms d’aréna ou de glace. |
| `datePrevueLocale` | chaîne ou null | `TableMatch.date`, DATETIME prévu sans fuseau stocké, retourné tel que lu. Ce n’est pas le début réel d’une transition. |
| `fuseauHoraire` | chaîne constante | Convention d’interprétation `America/Toronto`, déjà utilisée par `api/getMatchsAVenir.php` et `api/lib/match_actif_surface.php`. Elle n’est pas une donnée de fuseau par surface. |

Une unique requête préparée lit `TableMatch WHERE match_id = ? LIMIT 1`.
Aucune jointure ne supprime un match incomplet; aucune dépendance à son statut,
à ses événements ou à une fenêtre temporelle. Les valeurs SQL null sont conservées;
les identifiants numériques 0 ou négatifs éventuellement historiques sont conservés,
sans les remplacer par des identifiants fabriqués. Un `200` signifie « ligne trouvée »,
pas « références complètes et valides ». Leur existence dans les tables référencées
n’est pas vérifiée par cet endpoint.

### Convention temporelle

Une date normale a la forme `YYYY-MM-DD HH:mm:ss`, heure murale à Toronto/Montréal.
Elle ne porte **ni `Z`, ni décalage UTC**. Le consommateur doit employer le fuseau
IANA, indépendamment du fuseau du serveur. Exemple : `2026-12-02 19:50:00`
correspond à `2026-12-03T00:50:00Z`; en été le décalage est généralement −04:00.

Le Legacy ne stocke pas le décalage permettant de distinguer les deux occurrences
d’une heure répétée à l’automne. Aucune occurrence n’est arbitrairement choisie ici.
Le backend doit détecter et traiter séparément une heure ambiguë, inexistante au
printemps, nulle ou invalide (notamment `0000-00-00 00:00:00`), sans normalisation
silencieuse. Les valeurs brutes restent disponibles pour diagnostic.

## Statuts HTTP

Toutes les réponses portent `Content-Type: application/json; charset=utf-8` et
`Cache-Control: no-store`.

| Code | Corps JSON | Traitement backend suggéré |
| --- | --- | --- |
| 200 | Réponse ci-dessus | Résoudre les correspondances existantes et valider références/horaire avant intégration. |
| 400 | `{"etat":"match_id_invalide"}` | Corriger l’ID; aucune consultation SQL. |
| 401 | `{"etat":"non_autorise"}` | Vérifier le Bearer; en-tête `WWW-Authenticate: Bearer`. |
| 404 | `{"etat":"match_inexistant","matchId":24116}` | Aucune ligne pour cet ID; ne pas basculer vers `matchIdRef` ou un match voisin. |
| 405 | `{"etat":"methode_non_autorisee"}` | Employer GET; en-tête `Allow: GET`. |
| 500 | `{"etat":"erreur_consultation"}` | Échec technique de consultation; reprise bornée possible côté backend. Aucun détail SQL dans le corps. |
| 503 | `{"etat":"service_non_configure"}` | Jeton serveur absent ou blanc; faire corriger la configuration. |

Ordre des contrôles : méthode → configuration du jeton → Bearer → ID → SQL.
Les IDs retournés permettent d’exploiter les correspondances existantes;
l’endpoint ne choisit ni ne crée aucune identité moderne. Une correspondance
absente doit être traitée par le backend selon son contrat existant.

## Validation locale

```text
python test/unit/match_par_id_sql_test.py
php -n test/unit/match_par_id_test.php
```

Le test Python exécute la requête SQL de production sur SQLite en mémoire avec
`query_only`, des références distinctes de `match_id`, une surface nulle et un
horaire futur. Il vérifie la sélection exacte, l’absence et l’injection liée.
Il ne remplace pas une validation MySQL/MariaDB.

Le test PHP vérifie la réponse complète et sa provenance, les cas 404/500, les
valeurs incomplètes et les dates aux changements d’heure conservées sans conversion.
La vraie route et son chargeur sont copiés dans un répertoire temporaire sans
secret réel; le connecteur privé est remplacé par un double du pilote qui vérifie
les liaisons de paramètres et de colonnes (succès, absence et panne). Les refus
405/503/401/400 et les deux variantes d’en-tête sont testés avant tout accès SQL.

Exécutés avec succès localement : Python et PHP 7.4 / 8.3 CLI (images déjà présentes,
`--pull=never --network none`, dépôt monté en lecture seule, espace temporaire
jetable). Aucun accès à une base Legacy, aucun changement de données,
aucun commit, push ou déploiement.
