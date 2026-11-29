# Analyse de l’importation des matchs Spordle vers SyncStats et Legacy

Date : 28 novembre 2026. Analyse des sources locales de `site-web`, `backend`, `syncup` et, pour les identifiants aval, `syncstatsdataservice`.

Le premier import est réalisable sans refonte des divisions ni des classements. La recommandation est de conserver une identité durable **tournoi + numéro de match**, de rapprocher les équipes par les références officielles T112 existantes, puis de publier les matchs avec un contrat distinct reprenant les garanties de publication récupérable v2.

Le classeur comprend **90 matchs, 47 identifiants d’équipe distincts et 21 matchs avec des participants indéterminés**. La publication des 90 matchs doit donc prendre en charge ces places ouvertes dès la première version. Le mécanisme Legacy observé utilise des équipes à `0`, sans création d’une équipe fictive pour chaque place.

Ce livrable est documentaire. Aucun code applicatif ni donnée n’a été modifié; aucune base, API ou instance déployée n’a été consultée. Aucun commit, push ou déploiement. Les migrations locales décrivent des possibilités et des préconditions, jamais l’état d’un environnement déployé. Les contrôles effectués sont des lectures de sources et des calculs sur les fichiers locaux; aucune recette d’importation n’est présentée comme exécutée.

## 1. Inventaire du fichier Spordle

### Fichier et organisation

Fichier réellement examiné : [export du 28 novembre](</C:/Users/HP/Downloads/Spordle Play - Matchs - 20261128114630.xlsx>).

SHA-256 : `eb66c2ed08e70d62ddf3bc3743774ab428ba022d522cf4bbdac07aa29aaeabe7`.

Une seule feuille, `Matchs`, plage `A1:AA91` : une ligne d’en-têtes, 90 lignes de matchs, 27 colonnes et aucune formule. Les colonnes O, Q, U et Y ont des cellules absentes ou vides selon les lignes; il faut les traiter explicitement comme facultatives. Les numéros F sont des chaînes dans le XML Excel, les identifiants d’horaire D sont numériques, les numéros d’équipe S/W sont des chaînes. Conserver les identifiants comme texte après lecture, sans conversion numérique ni recomposition.

| Colonne | En-tête | Constat et usage |
| --- | --- | --- |
| A | Organisation de l’horaire | `TOURNOI INTERRÉGIONAL M13/M15 DE VILLERAY`, sur les 90 lignes. Libellé de compétition; aucun identifiant officiel global de tournoi exporté. |
| B | Saison | `2026-27`, sur les 90 lignes. |
| C | Type d’horaire | `Tournoi`, sur les 90 lignes. |
| D | Identifiant de l’horaire | Six identifiants, chacun répété 15 fois. Ce n’est pas un identifiant de match. |
| E | Nom de l’horaire | Six libellés de catégorie et classe en anglais. |
| F | Numéro de match | 90 valeurs distinctes, de `1` à `90`, sans numéro manquant. Clé métier dans ce tournoi. |
| G | Date | Dates Excel numériques, du 30 novembre au 13 décembre 2026, sur 14 dates distinctes. |
| H | Heure de début | Fraction de journée Excel, présente partout. |
| I | Heure de fin | Fraction de journée Excel, présente partout. |
| J | Fuseau horaire | `America/Toronto`, partout. |
| K | Ville | `Montréal`, partout. |
| L | Région | `QC`, partout. |
| M | Aréna | `Aréna de Saint-Michel`, partout. |
| N | Patinoire | `Glace 1` : 75 matchs; `Glace 2` : 15 matchs. |
| O | Séparation | Aucune valeur dans cet export. |
| P | Statut | `Actif` : 89; `Conflit` : 1. Il s’agit d’un statut Spordle à conserver séparément du déroulement sportif Legacy. |
| Q | Commentaire du match | Huit valeurs présentes : cinq mentions de demi-finale et trois de finale, avec espaces finaux sur certaines valeurs. |
| R | Nom d’équipe (Visiteur) | 71 valeurs présentes; les noms ne sont pas uniques. |
| S | Numéro d’équipe (Visiteur) | 71 valeurs présentes; référence officielle candidate à comparer au HCR T112. |
| T | Catégorie d’équipe (Visiteur) | 71 valeurs présentes, parmi les six catégories M13/M15 A/B/C. |
| U | Commentaire (Visiteur) | 19 valeurs, associées aux places visiteuses indéterminées. |
| V | Nom d’équipe (Local) | 70 valeurs présentes. |
| W | Numéro d’équipe (Local) | 70 valeurs présentes; même traitement que S. |
| X | Catégorie d’équipe (Local) | 70 valeurs présentes. |
| Y | Commentaire (Local) | 20 valeurs, associées aux places locales indéterminées. |
| Z | Pointage (Visiteur) | `-` partout : absence de résultat, pas un score confirmé de zéro. |
| AA | Pointage (Local) | `-` partout. |

### Catégories et horaires

| Identifiant D | Nom E | Catégorie proposée | Matchs | Identifiants d’équipe distincts connus |
| --- | --- | --- | --- | --- |
| 198629 | Under 15 A - Mixed | M15 A | 15 | 8 |
| 198630 | Under 15 C - Mixed | M15 C | 15 | 8 |
| 198631 | Under 15 B - Mixed | M15 B | 15 | 8 |
| 199042 | Under 13 A - Mixed | M13 A | 15 | 7 |
| 199043 | Under 13 B - Mixed | M13 B | 15 | 8 |
| 199041 | Under 13 C - Mixed | M13 C | 15 | 8 |

Le fichier permet de proposer ces six regroupements. Il ne comporte pas de colonne donnant l’appartenance de chaque équipe à la poule « Div 1 » ou « Div 2 ». Ces poules apparaissent uniquement dans les commentaires des participants éliminatoires. Une catégorie M15 A et sa poule Div 1 sont deux informations différentes.

### Participants indéterminés et éliminatoires

Répartition exacte : **69 matchs avec deux équipes connues, trois avec une seule et 18 sans équipe connue**. Cela représente 141 places connues et 39 places ouvertes, pour 180 places au total.

| Matchs | Situation |
| --- | --- |
| 37 à 42 | Six demi-finales M15; places désignées par `Pos 2, Div 2`, `Pos 1, Div 1`, etc. |
| 43 à 45 | Trois finales M15; participants désignés par `Gagnant #37` à `Gagnant #42`. |
| 82 à 87 | Six demi-finales M13 déduites des places de poule et de l’horaire; commentaires `2e pos, div 2`, `1er pos, div 1`, etc. |
| 88 à 90 | Trois finales M13; participants désignés par `Gagnant #82` à `Gagnant #87`. |
| 48 | Visiteur CHEVALIERS HMRPP; local `À déterminer`. |
| 65 | Visiteur `À déterminer`; local COUGARS ST-LEONARD. |
| 69 | Visiteur HSO ATTACK; local `À déterminer`. |

Les trois dernières places relèvent de M13 A. Cette catégorie n’a que sept identifiants d’équipe connus. Cela concorde avec l’attente d’environ 48 équipes, sans établir l’identité de la huitième : aucun rapprochement ne doit la deviner.

Le commentaire Q ne suffit pas à classifier les éliminatoires : il est vide au match 38 et pour les neuf éliminatoires M13. Conserver les textes U/Y, leurs références de match éventuelles et une qualification proposée, avec sa provenance. La première version n’a pas à calculer les qualifiés ni à résoudre automatiquement les gagnants.

### Anomalies et particularités observées

- Le **match 6**, ligne Excel 5, porte `Conflit` : PANTHERS N.D.G visiteur, TITANS LAVAL-EST local, M15 A, le 30 novembre de 18 h 40 à 19 h 50, Glace 2. Les vérifications de chevauchement des intervalles n’ont trouvé ni double réservation de surface ni chevauchement d’une équipe connue dans ce fichier. La cause du statut ne peut donc pas être déduite de l’export.
- Les noms sont réellement ambigus : `TORNADE VILLERAY` et `BRAVES DU NORD` correspondent chacun à six identifiants distincts dans les six catégories. CHEVALIERS HMRPP en a trois. Le nom seul fusionnerait des équipes différentes.
- Les 47 numéros d’équipe ont 14 ou 15 chiffres : 38 de longueur 14, neuf de longueur 15. Une longueur fixe ou un découpage du préfixe serait injustifié.
- Les durées sont variables : 72 matchs de 70 minutes, 12 de 75 minutes et six de 90 minutes. Aucun calcul de fin à durée fixe.
- Les lignes ne sont pas classées par numéro de match. L’ordre de ligne ne doit jamais identifier un match.
- Le fichier mélange les libellés anglais E et français T/X, et plusieurs graphies des places de poule. Normaliser les espaces pour comparer tout en conservant les textes bruts.
- Aucun identifiant individuel Spordle de match ni identifiant explicite de tournoi n’est présent. Ne pas présenter D comme l’un ou l’autre.

### Comparaison réelle avec des exports précédents

Deux autres fichiers locaux ont été examinés pour les seules lignes du tournoi de Villeray : [export du 18 novembre](</C:/Users/HP/Downloads/Spordle Play - Matchs - 20261118140308.xlsx>) et [export du 22 novembre](</C:/Users/HP/Downloads/Spordle Play - Matchs - 20261122130536.xlsx>).

Le premier contient 89 lignes de ce tournoi, le second 90. Le match 56 est absent du premier et présent dans les suivants. Pour les matchs 51, 52, 53, 54 et 55, N passe de `Glace 2` à `Glace 1`; leur numéro F et leur horaire D restent identiques. Ces observations démontrent l’intérêt d’une identité indépendante de la surface. Elles ne constituent pas une garantie Spordle de stabilité éternelle des identifiants ni une preuve de couverture complète de tous les exports futurs.

## 2. Correspondance avec le modèle canonique

### Identité durable du tournoi et des matchs

Le nom A, la saison B et les six horaires D caractérisent le tournoi exporté, mais aucun de ces éléments pris seul ne lui fournit une identité globale immuable. Un nom peut être corrigé; un tournoi comporte plusieurs horaires; le même nom peut revenir l’année suivante.

Pour la première version, sélectionner ou créer un **dossier d’importation de cette édition du tournoi**, avec un identifiant Backend stable. Réutiliser un contexte canonique existant lorsqu’il représente effectivement cette édition; sinon, un contexte administratif d’import suffit. Ce choix ne nécessite pas un nouveau domaine complet de gestion des compétitions. Le dossier porte la correspondance confirmée vers la ligue et la saison Legacy, ainsi que les six horaires sources.

Identité recommandée : contrainte unique `(tournoiId, numeroMatch)` dans le suivi des matchs importés. Le numéro reste du texte; une normalisation déterministe des espaces doit détecter les collisions. Ne pas convertir arbitrairement `001` en `1` sans règle métier, même si cet export ne comporte que `1` à `90`.

| Élément | Rôle | Limite |
| --- | --- | --- |
| Tournoi Backend + numéro F | Identité métier principale, simple et indépendante de l’horaire | Une renumérotation exige une réconciliation explicite. |
| Identifiant d’horaire D + numéro F | Référence externe secondaire et contrôle de cohérence | D ne représente pas tout le tournoi; un changement de catégorie ne doit pas créer un doublon. |
| Identifiant individuel Spordle futur | Alias externe possible si fourni et vérifié | Absent du fichier actuel; aucune dépendance MVP. |
| Date, heures, équipes, surface | Attributs comparés lors de la réimportation | Tous peuvent évoluer; aucune utilisation comme clé. |
| `TableMatch.match_id` | Identifiant numérique propre à Legacy | À récupérer, jamais à dériver du numéro F. |
| `TableMatch.matchIdRef` | Référence Legacy utilisée par les événements | À préserver lors des corrections. |
| `matchs.id` | UUID du match canonique Backend | Distinct du numéro F et des identifiants Legacy. |

Une modification d’horaire conserve donc la même ligne métier et les mêmes identifiants Legacy. Une nouvelle révision donne une nouvelle commande confirmée, sans changer l’identité du match. La clé idempotente d’une commande n’est pas la clé métier d’un match.

Pour un match déjà créé manuellement dans Legacy, le rapprochement initial doit être confirmé : utiliser le mapping durable s’il existe; sinon, rechercher des candidats dans la ligue/saison puis faire valider la correspondance. Une égalité de date et d’équipes peut suggérer un candidat, pas prouver son identité. Une recherche incomplète ou indisponible ne prouve jamais l’absence. Conserver ensuite `match_id` et `matchIdRef`; ne pas renommer la référence d’un match existant.

### Références Backend déjà occupées par Legacy

Le champ `matchs.external_ref` est unique, mais il est déjà utilisé comme référence Legacy : `Services.LegacyImport.cs` le renseigne depuis `LegacyEventId`; `Repositories.LaboratoireQuery.cs` le restitue sous `legacy_event_id`. Il ne faut donc pas y déposer directement le numéro F ou l’identifiant D.

Recommandation minimale : conserver l’identité Spordle et les versions dans le suivi d’importation; après reçu final, rapprocher ou obtenir le match Backend par la **référence Legacy réellement publiée**. Réutiliser une ligne déjà créée par une ingestion Legacy concurrente, grâce à l’unicité existante, plutôt que créer un deuxième match. L’écran de prévisualisation du tournoi peut lire le suivi d’import avant cette finalisation; il n’a pas à détourner la création d’activité centrée sur une équipe locale.

Pour une nouvelle ligne Legacy, le nouveau contrat devra attribuer une référence technique immuable et unique, compatible avec la taille de `matchIdRef` et les consommateurs observés. Un espace de noms propre à la publication peut convenir, mais son format reste à valider sur la fixture locale. Il ne doit contenir ni date mutable ni nom d’équipe. Les lecteurs historiques qui interprètent textuellement les anciennes références ne doivent pas recalculer ces matchs : le parcours de recette doit vérifier les consommateurs utilisés pour le tournoi.

### Rapprochement des équipes par les T112

Le registre existant est `equipes_references_t112`, défini par la migration 047 :

```text
source, saison_debut, hcr, equipe_id
clé primaire : source + saison_debut + hcr
source actuelle : hockey_quebec
```

`equipe_id` désigne `equipes.id`. Le résolveur T112 commence par la référence exacte de saison et vérifie la portée organisationnelle; il peut réutiliser une référence d’une autre saison dans l’organisation si elle désigne une seule équipe. Les ambiguïtés bloquent le rapprochement. `organisations_references_t112` concerne l’organisation officielle du T112, pas automatiquement l’organisation du tournoi A.

Pour cet export, convertir la saison `2026-27` en début `2026`, puis chercher chaque S/W dans ce registre. Les équipes proviennent de plusieurs organisations : ne pas filtrer toutes les recherches sur l’organisation du tournoi ni déplacer les équipes dans celle-ci. Les catégories T/X servent à contrôler et expliquer une correspondance; elles ne remplacent pas le HCR.

La destination déjà prévue est `destinations_equipes_legacy`, migration 055 :

```text
clé primaire : instance + equipe_id + ligue_id + saison_id
valeur : equipe_legacy_id
unicité inverse : instance + ligue_id + saison_id + equipe_legacy_id
```

Elle est alimentée par `PostgresJournalPublicationLegacy.FinaliserAsync` uniquement après validation d’un reçu complet. Aucun deuxième tableau de correspondance d’équipes propre à Spordle n’est nécessaire.

| État constaté | Traitement proposé |
| --- | --- |
| HCR reconnu, destination exacte présente | Réutiliser l’UUID canonique et l’ID Legacy; vérifier la ligne et son affiliation au contexte/date utile. |
| HCR reconnu, sans destination pour cette ligue/saison | Équipe connue, publication ou rapprochement Legacy encore nécessaire. Une destination d’une autre compétition peut proposer un candidat, sans valider l’affiliation cible. |
| HCR absent du registre | Équipe officielle inconnue; demander l’import T112 ou un rapprochement officiel confirmé dans les mécanismes existants. Aucun ajout d’équipe déclenché par la seule ligne de match. |
| Équipe Legacy existante sélectionnée | Faire vérifier l’ID exact et l’affiliation puis finaliser via le parcours contrôlé des équipes; ne pas créer un doublon sur un nom. |
| Équipe Legacy réellement manquante | Préparer sa création explicite et sa publication via le protocole équipe. Le match reste en attente du reçu. |
| S/W absent et commentaire de place ouverte | Participant à déterminer, distinct d’une équipe officielle inconnue. Aucun HCR ni équipe à créer. |

La publication de matchs ne doit pas rejouer les effectifs ou modifier `abonJoueurEquipe` / `abonJoueurLigue`. Les 48 T112 envisagés constituent un chantier préalable d’identités, avec ses propres confirmations.

### Vérification de la signification des identifiants HCR

L’export nomme S/W « Numéro d’équipe », sans mention HCR dans l’en-tête. Le parseur T112 officiel extrait le nombre après `Équipe: … #… Séries:` dans `EquipeT112.IdentifiantHcr`, sans retirer de préfixe.

Le T112 local `backend/backend/t112/M15A.pdf` contient `TORNADE VILLERAY #20261991017708`, saison `2026-2027`, division M15, classe A. L’export contient exactement `20261991017708` pour TORNADE VILLERAY M15 A. Une comparaison directe est donc établie pour cette équipe; aucune conversion du numéro Spordle n’est nécessaire dans cet exemple.

Il reste à vérifier les autres numéros lors de la prévisualisation des T112 réellement importés. Les 47 identifiants ne sont pas prouvés par ce seul PDF. Conserver la comparaison exacte sous forme textuelle; ne pas supprimer `2026`, ne pas garder seulement les derniers chiffres et ne pas confondre HCR équipe et HCR joueur. Aucun HCR ne doit être ajouté aux tables Legacy.

## 3. Analyse du modèle Legacy

### Tables et champs observés

| Objet | Représentation locale observée |
| --- | --- |
| Ligue | `Ligue.ID_Ligue`, `Nom_Ligue`, `cleValeur`. |
| Saison | `TableSaison.saisonId`, `ligueRef`, `premierMatch`, `dernierMatch`, `typeSaison`, `saisonActive`, `nom`, `structureDivision`. |
| Équipe | `TableEquipe.equipe_id`; affiliation via `abonEquipeLigue` : `equipeId`, `ligueId`, `permission`, `debutAbon`, `finAbon`. |
| Match | `TableMatch.match_id`, identifiant numérique créé par Legacy. |
| Références textuelles | `matchIdRef` et `matchId`, dont l’usage historique n’est pas uniforme. |
| Équipes du match | `eq_dom`, `eq_vis`; équipes indéterminées à `0` dans les créateurs historiques. |
| Date et fin | `date`, `dateFin`; horodatages de mise à jour `dernierMAJ`, `TSDMAJ`. |
| Aréna et surface | `arenaId` pointe `TableArena.arenaId`, qui porte à la fois `nomArena` et `nomGlace`. Il faut deux correspondances de surface pour Saint-Michel. |
| État sportif | `statut`, avec usages observés `0`, `10`, `30`, `F`, ainsi que valeurs de période produites par les calculateurs. |
| Effectif et officiels | `alignementDom`, `alignementVis`, `gardienDom`, `gardienVis`, `arbitreId`. |
| Métadonnées | `cleValeur`; à fusionner sans écraser les clés existantes lors d’une correction. |

Les chemins étudiés ne portent pas de champ dédié au numéro officiel du tournoi ni à la division du match. Ils ne montrent pas non plus un booléen universel « éliminatoire » sur `TableMatch`. `TableSaison.typeSaison` existe, mais ne suffit pas à représenter des matchs préliminaires et éliminatoires mélangés dans la même saison. Conserver numéro, catégorie, phase et désignations des places dans le Backend; un éventuel petit bloc descriptif Legacy doit être défini explicitement, sans identifiants HCR.

Les lectures saisonnières sélectionnent généralement les matchs par **ligue et intervalle de dates**, sans `saisonId` directement sur `TableMatch`. `matchsDsSaison.php` utilise même des bornes strictes `>` / `<`, tandis que le classement utilise des comparaisons inclusives en PHP. Choisir des bornes de saison qui englobent tous les matchs et contrôler les cas de frontière; ne pas assimiler un changement de date à un changement d’identité.

### Création et modification actuelles

| Chemin | Comportement utile | Limite pour cet import |
| --- | --- | --- |
| `stats2/setMatchAVenir.php` | Crée ou modifie par `match_id`; écrit date, fin, équipes, surface; retourne l’ID. | Reconstruit les références depuis date/noms ou IDs d’équipe; création et modification n’utilisent pas exactement la même construction. Lit les effectifs actifs aujourd’hui et écrit les présences, même lors d’une modification d’horaire. |
| `stats2/setBatchAVenir.php` | Création en lot, convention équipes inconnues à zéro. | INSERT sans suivi durable de publication ni différentiel; référence dérivée de date et noms; gestion d’alignements et d’appareils couplée. |
| `api/upsertMatch.php` | Recherche par `matchIdRef`, verrou consultatif, retour `GameComId = match_id`. | UPDATE ne modifie ni `date` ni `dateFin`; réécrit scores, état et `cleValeur`; ne fournit pas le protocole contrôlé des matchs. |
| `scriptsphp/updateEquipeMatch.php` | Modification d’équipes pour correction d’un match déjà joué. | Réattribue des buts, retire des passes et modifie les événements; ne convient pas à la simple résolution d’une place ouverte. |
| `scriptsphp/setGenerique.php` | Writer générique historiquement disponible. | Aucun contrat métier d’import ni reçu récupérable; ne pas en faire le transport du nouvel import. |

La migration locale `db/2026-03-22_tablematch_unique_matchidref.sql` propose une unicité sur `matchIdRef`. Elle n’atteste pas son application. Cette unicité doit être vérifiée dans le schéma isolé de recette et dans une éventuelle future préparation d’exploitation, sans nettoyage automatique de doublons.

Les champs **requis par le futur contrat** seront : contexte tournoi et destination confirmés; numéro métier; référence stable; date/heure de début et de fin valides; fuseau source; surface Legacy validée; deux participants résolus ou deux places explicitement ouvertes; préconditions de modification. La liste exacte des colonnes SQL `NOT NULL`, tailles et valeurs par défaut reste à constater dans un schéma local représentatif : le dépôt ne fournit pas un DDL complet et vérifié de `TableMatch`. Le modèle C# ETL historique n’est pas une preuve du schéma actuel.

### Participants inconnus et état sportif

`setMatchAVenir.php` et `setBatchAVenir.php` convertissent une équipe `undefined` en `0`. `zstats/horaire.html` initialise aussi des équipes à zéro et affiche `tl_horaire_nonDef` lorsque l’équipe n’est pas retrouvée. `matchsDsSaison.php` utilise une jointure externe pour l’équipe locale. Il existe donc une convention de place non définie; il n’est pas justifié de créer « Gagnant 37 » dans `TableEquipe`.

Le nouveau writer pourra utiliser cette convention après validation locale avec les lecteurs nécessaires au tournoi. Le Backend conserve séparément le texte « Gagnant #37 » ou « 1er pos, div 1 ». Le champ `0` seul ne porte pas cette signification. Un affichage détaillé des libellés de places dans toute la plateforme reste distinct de la capacité à publier les lignes.

À la création, initialiser l’état sportif planifié selon la convention Legacy validée, sans fabriquer d’événement de début/fin. Garder `Actif` et `Conflit` dans l’état source de l’import. Une réimportation ne doit ni remettre à zéro les scores ni réouvrir un match commencé ou terminé. Une modification des participants d’un match ayant des événements doit sortir du flux automatique d’horaire et exiger un traitement métier distinct.

### Dates et compatibilité des identifiants

Le Backend utilise `timestamptz` et normalise en UTC. Combiner G/H/I avec J avant cette conversion; conserver également le fuseau et les valeurs locales pour expliquer l’horaire. Les fractions Excel doivent être arrondies à la précision retenue, sans dérive de secondes.

Les scripts Legacy n’ont pas une convention uniforme : `setMatchAVenir.php` force la session SQL à UTC mais reçoit une chaîne de date; le normaliseur `upsert_match_rules.php` convertit un timestamp via le fuseau PHP. La recette doit donc fixer et tester la conversion précise pour le writer dédié, puis vérifier l’heure affichée dans les lecteurs utilisés. Pour novembre/décembre dans Toronto, ne pas prendre un décalage estival constant.

Les identifiants doivent rester distincts : `GameComId` est le `match_id` numérique; les événements sont rattachés via `matchIdRef`. Le service ETL lit aussi `match_id` comme `SyncKey`. Modifier la référence textuelle d’un match déjà publié peut rompre les liens des événements même si son numéro métier reste correct.

## 4. Divisions historiques

### Emplacement et format établis

Le mécanisme observé est **`TableSaison.structureDivision`**, et non une structure de divisions démontrée dans `Ligue.cleValeur`. Les lectures suivantes font `json_decode` du champ et l’exposent comme propriété de saison :

- `stats2/classement2JSONPOST.php`, ligne 79;
- `scriptsphp/listeEquipes.php`, ligne 87;
- `scriptsphp/customCalculPoints.php`, ligne 33.

Le consommateur `zstats/statistiques.html`, fonction `afficheClassement`, attend un tableau de cette forme, reconstituée depuis son code de lecture :

```json
[
  { "Nom": "M15 A", "Equipes": [101, 102] },
  { "Nom": "M15 B", "Equipes": [201, 202] }
]
```

Les IDs ci-dessus illustrent le format; ils ne proviennent pas d’une base. `Equipes` contient des IDs **Legacy `TableEquipe.equipe_id`**, pas des UUID Backend ni des HCR. `Nom` donne le titre affiché. Le code n’établit pas une clé immuable de division ni une hiérarchie catégorie/poule.

### Lecture, classement et cohérence

Le classement calcule les statistiques par équipe, ligue, saison et matchs terminés. Il récupère les équipes via `abonEquipeLigue`, avec chevauchement des dates de saison et permission `<31`. Le JSON de divisions est transmis à l’interface; il ne restreint pas ces calculs à des matchs de poule.

Dans `afficheClassement`, l’interface crée un tableau par élément du JSON, puis affecte chaque équipe selon son ID. Si `structureDivision` est null, elle présente un tableau général. Si le JSON est présent et qu’une équipe ne figure dans aucune liste, `noDiv` reste à zéro : elle apparaît dans le premier groupe. Si elle figure dans plusieurs listes, la dernière correspondance l’emporte.

Les pages historiques `ligues/cosommixte/{A2020,H2020,E2021}/classements_mardi_cosom_montreal.html` utilisent un autre parcours : elles recherchent l’ID numérique dans chaque `Equipes` avec `indexOf(parseInt(...))`. Une équipe absente peut alors disparaître de tous les groupes et une équipe présente plusieurs fois apparaître dans plusieurs tableaux. Des IDs JSON encodés comme chaînes risquent aussi de ne pas correspondre dans ces pages.

Conséquences : après publication d’une équipe supplémentaire, son affiliation ne met pas automatiquement à jour le JSON. Selon la page, elle est mal classée ou invisible. Une éventuelle écriture future doit vérifier que les IDs existent, appartiennent à la ligue/saison, sont numériques et ne figurent pas dans plusieurs divisions lorsque cette exclusivité est attendue. Elle doit préserver les divisions déjà établies et détecter les modifications concurrentes du JSON.

### Écriture et administration

La recherche du nom exact `structureDivision` dans le dépôt a retrouvé ces lecteurs et pages, mais aucun writer dédié ni écran spécialisé qui l’enregistre explicitement. `admin/modifiersaison.php` et `zadmin/gestionligue.html` gèrent les champs ordinaires de saison; `zadmin/paramsligue.html` / `setParamsLigue.php` gèrent `Ligue.cleValeur`, sans établir l’écriture des divisions.

`setGenerique.php` peut techniquement modifier une colonne fournie par un appelant; cela ne démontre pas un parcours de gestion des divisions réellement utilisé. Sans consultation de données déployées, l’historique de saisie et le contenu concret du JSON du tournoi restent indéterminés. Le futur lot doit inventorier la valeur dans sa fixture ou son export local autorisé, sans inventer un administrateur existant.

### Choix entre les options A, B et C

| Option | Intérêt | Limite pour ce tournoi |
| --- | --- | --- |
| A : structurer avant l’import | Structure explicite et réutilisation des niveaux/catalogues existants. | Saisie préalable et risque de bloquer l’import sur une modélisation de poules non nécessaire. |
| B : tout déduire de Spordle | Les six horaires fournissent rapidement une proposition de catégories. | Le fichier ne donne pas l’appartenance complète aux poules; il ne suffit pas à créer leurs listes d’équipes. |
| C : proposition puis correspondances confirmées | Six regroupements suggérés, réutilisation des structures connues et confirmation des exceptions. | Nécessite une confirmation de structure, mais une seule fois par regroupement, pas par match. |

**Retenir C**, en conservant dès la V1 D/E/T/X, les commentaires de qualification et les correspondances confirmées. Une catégorie proposée ne renomme pas l’équipe et ne la déplace pas dans le niveau de l’organisateur. Les catalogues `structures_sportives`, `categories_modeles`, catégories offertes et correspondances de niveaux existent côté Backend, mais ne prouvent pas un registre complet de poules de tournoi.

La publication initiale peut conserver ces regroupements uniquement dans le suivi Backend. Le JSON Legacy peut être réutilisé dans un lot ultérieur, après obtention des IDs Legacy et validation de ses lecteurs. La refonte des classements et leur filtrage par catégorie/poule ne sont pas des prérequis des 90 créations.

## 5. Réutilisation de la publication contrôlée v2

### Socle observé et limites actuelles

Le service Backend `PublicationControleeLegacyService` prépare un plan serveur déterministe, en conserve la chaîne exacte et le SHA-256, exige une confirmation, journalise avant émission et consulte le destinataire avant une reprise. Il distingue notamment `Preparee`, `EnCours`, `Partielle`, `Terminee`, `Conflit`, `Incertaine`. Un HTTP 202 ou un ACK n’est pas un reçu final.

Le journal PostgreSQL est **`publications_equipes_legacy`**; la finalisation associe le reçu, les destinations d’équipe et les références de personnes dans une transaction locale. Les tables techniques PHP v2 sont **`sync_publication_operations`**, **`sync_publication_cles`**, **`sync_publication_sous_operations`**. Le moteur protège les opérations métier MyISAM par journalisation, preuves de création et verrouillage; il ne suppose pas qu’un rollback annule les effets métier.

Le schéma v2 proposé précise qu’il n’y a pas de lien obligatoire à `sync_inbox`. Il faut réutiliser les mécanismes réels de publication, pas supposer que l’inbox générique garantit déjà la reprise des matchs.

Les types sont spécialisés : le validateur PHP n’accepte que `publication-equipe-v2-recuperable`, exige une équipe et au moins un joueur. Les tables techniques ont des types ENUM relatifs aux équipes, identités et inscriptions. Le journal Backend et les reçus sont eux aussi typés équipes/joueurs. Ils ne prennent donc pas en charge les matchs par simple changement de contenu.

L’état local reste également incomplet pour une publication réelle : le client HTTP Backend refuse ses POST hors fixture locale; l’attestation PHP de destination est vide. La note `publication_v2_utilisable_relais.md` prévoit le raccordement commun de destination. Le code SyncUp examiné utilise déjà `destination.valeur?.instance` et affiche les prérequis; ne pas lui attribuer sans vérification les anciennes limitations décrites dans cette note. La migration 055 présente dans le dépôt n’est pas réputée appliquée ailleurs.

### Ce qui se réutilise et ce qui s’étend

| Composant | Réutilisation recommandée |
| --- | --- |
| Authentification et autorisation | Même identité serveur de l’administrateur, contrôle répété à confirmation/reprise; conserver le périmètre d’administrateur global existant pour le pilote plutôt qu’inventer un mapping de rôles locaux. |
| Destination et transport | Même origine serveur gouvernée et secrets côté serveur; TLS, absence de redirection, limites de taille/délai, validation stricte. Achever le raccordement existant avant activation. |
| Prévisualisation et empreinte | Même principe de plan relu, sérialisation déterministe et SHA-256 des octets exacts. Nouveau DTO de matchs. |
| Journal durable et états | Même séquence préparer/consulter/émettre/suivre/finaliser. Journal de matchs distinct, sans colonnes Equipe/Joueurs détournées. |
| Reprise et conflits | Même clé et même plan pour une commande partielle ou incertaine; nouvelle clé seulement pour une nouvelle modification confirmée après résolution de l’opération précédente. |
| Destinations d’équipe | Lecture du registre existant, sans copie concurrente et sans finalisation sur reçu partiel. |
| Exécuteur PHP | Nouveau contrat et writer de matchs; reprise des techniques de verrouillage, intention durable, vérifications avant/après et reçus. Le moteur actuel n’est pas un exécuteur générique de matchs. |
| Stockage technique PHP | Examiner une extension additive bornée des types et preuves existants, ou un journal de matchs séparé si le typage actuel l’impose. Ne pas mélanger deux formats sous la même version. Aucune généralisation préalable nécessaire. |
| Preuve d’unicité des créations | Utiliser la référence immuable UNIQUE sur `TableMatch` si validée comme marqueur suffisant, ou un marqueur de publication atomique dans l’INSERT si nécessaire. Une clé inscrite seulement après l’INSERT ne couvre pas une interruption entre les deux. |

Un reçu de match doit au minimum prouver la destination, la clé, l’empreinte, l’identité métier publiée, `match_id`, `matchIdRef`, l’action et les valeurs d’horaire appliquées. Une erreur au match 40 ne doit pas annuler fictivement les 39 effets déjà prouvés. Pour environ 90 matchs, privilégier des commandes unitaires par match, regroupées dans un lot visible : une confirmation utilisateur globale, des reçus et reprises par ligne. Cela évite un contrat monolithique de 90 écritures indivisibles.

### Dépendance envers les publications d’équipes

Une publication de match dépend des reçus finaux des équipes connues dans la destination exacte, puis de leur relecture. Une équipe canonique reconnue mais sans destination est « en attente de publication d’équipe »; elle n’est pas une place ouverte.

Le lot peut faire publier séparément les équipes après confirmation, puis recalculer son plan de matchs. La confirmation des matchs doit porter sur les IDs résolus et la nouvelle empreinte; elle ne doit pas approuver d’avance un ID Legacy encore inconnu. Les matchs indépendants peuvent être prêts pendant que d’autres restent bloqués. Les 18 matchs à deux places ouvertes n’exigent pas la création anticipée de leurs futurs participants.

## 6. Architecture minimale recommandée

### Stockage limité au besoin démontré

Le Backend doit conserver trois ensembles fonctionnels, dont les tables exactes restent à concevoir dans le mandat d’implémentation :

1. Le dossier de l’édition du tournoi : ID stable, libellé/saison source, destination ligue/saison Legacy confirmée et correspondances des deux surfaces.
2. Les imports et lignes sources : fichier ou référence de conservation, SHA-256, date de réception, auteur, version de parseur, lignes brutes, valeurs normalisées et révisions acceptées. Chaque match a la clé unique tournoi/numéro et conserve ses participants résolus ou ses places ouvertes, catégorie, phase et commentaires.
3. La publication des matchs : commandes immuables, préconditions, états, reçus et lien vers le match canonique/Legacy. Une seule correspondance durable par match et destination; aucune recopie du registre d’équipes.

Ce périmètre exige de nouvelles données de suivi des matchs, car elles n’existent pas dans le protocole équipe. Il n’exige ni un deuxième référentiel HCR ni une abstraction générique d’importateurs. Le choix de l’autorité d’écriture doit être explicite dans le contrat Backend, conformément à R1/R5 : registre d’import SQL reconnu pour ses décisions et/ou événements métier existants, jamais écriture dans une projection.

### Flux et expérience SyncUp

| Étape | Traitement Backend et interaction |
| --- | --- |
| Réception | SyncUp transmet le classeur et le dossier tournoi choisi; le Backend valide le format, les en-têtes, la taille, la saison, les clés et le fuseau. Conserve la provenance. |
| Résolution | Compare S/W au registre T112; lit les destinations d’équipes; propose les six catégories et les deux surfaces. Lit les matchs Legacy nécessaires avec une lecture complète et bornée au contexte. |
| Prévisualisation | Pour chaque match : nouveau/existant, inchangé/modifié, différences de champs, deux participants et leurs états, place ouverte éventuelle, anomalie, prêt/en attente/bloqué. Les deux classifications ne sont pas confondues : un match existant peut être modifié ou inchangé. |
| Décisions | Confirmer une fois le contexte et les correspondances évidentes par groupe; demander des choix pour équipes ambiguës, adoption d’un match manuel, surfaces ou statut Conflit. Pas 90 confirmations individuelles. |
| Confirmation du lot | Relecture serveur et empreinte du plan, avec les références d’équipes effectivement obtenues. Une dérive invalide la confirmation. |
| Publication | Journaliser les commandes par match; créer seulement les manquants ou appliquer les modifications autorisées. Protéger l’unicité et les préconditions de chaque ligne contre les writers historiques. |
| Résultats | Afficher reçus, IDs Legacy, états partiels, erreurs et reprises. Un chargement de la page doit retrouver le suivi Backend; le stockage navigateur n’est pas le journal. |
| Réimportation | Reprendre le même dossier tournoi, comparer par F et proposer les changements. Le changement de date, de glace ou de participants ne recrée pas le match. |

### Comparaison et corrections

Conserver **la dernière source acceptée**, **le dernier état effectivement publié** et **l’état Legacy relu**. Comparer ces trois valeurs permet de distinguer une correction Spordle d’une modification manuelle concurrente. Si Legacy ne correspond ni à l’état antérieur attendu ni au résultat déjà appliqué, produire un conflit; ne pas écraser le travail manuel.

Les commandes de modification sont limitées aux champs autorisés de l’horaire : début, fin, surface, participants encore modifiables et métadonnées convenues. Préserver scores, événements, présences, alignements, affiliations et clés JSON étrangères. Ne pas appeler les scripts historiques qui recréent ces effets annexes.

Une réimportation du même fichier et des mêmes décisions doit retrouver le même import/résultat dans ce dossier, sans nouvelle création. Un fichier différent peut ne produire aucun changement normalisé; aucun POST Legacy n’est alors nécessaire. Une commande en cours se reprend avec sa clé initiale avant de traiter une révision plus récente du même match.

Un match absent d’un export ultérieur reçoit un avertissement « absent de cet export », sans suppression ni annulation automatique. Un export plus ancien ne doit pas faire régresser silencieusement une version acceptée : le nom de fichier horodaté ne constitue pas à lui seul une preuve d’ordre officiel. Prévoir avertissement de régression et confirmation explicite si l’ordre ne peut être établi.

## 7. Plan de réalisation par mandats

Les mandats ci-dessous sont proposés; aucun n’a été exécuté dans cette analyse.

| Mandat et dépendances | Objectif et composants | Livrable | Critères de validation |
| --- | --- | --- | --- |
| 1. Contrat de première importation | Backend/Legacy : fixer dossier tournoi, identité, destination, convention de date, champs modifiables et places ouvertes. Examiner un schéma isolé représentatif de `TableMatch`, index et moteurs. | Contrat de matchs et décisions limitées au pilote; fixtures locales sans données de production. | Les 90 lignes ont une identité; les 21 matchs ouverts sont représentables; deux surfaces sont distinguées; aucun numéro ne devient un `GameComId`; préconditions et contraintes SQL établies. |
| 2. Lecture Excel et conservation source, après 1 | Backend : parseur dédié et suivi des versions, sans writer Legacy. | Prévisualisation technique du fichier, provenance et diagnostics. | 90 matchs, six horaires, 47 numéros d’équipe, 69/3/18 participants connus, 39 places ouvertes, statut Conflit au 6; durées 70/75/90 minutes; rejet des clés dupliquées et conversions de date invalides. |
| 3. Résolution des équipes et du contexte, après 1–2 | Backend/SyncUp : réutiliser T112 et destinations; choisir ligue/saison et surfaces. Publication des équipes traitée dans son parcours existant. | Vue des équipes reconnues, inconnues et en attente de publication; décisions réutilisables. | HCR exact de Villeray reconnu; homonymes séparés; équipe inconnue jamais créée implicitement; équipe Legacy existante réutilisée après validation; aucune affiliation extérieure modifiée. |
| 4. Lecture Legacy et différentiel, après 2–3 | Backend/Legacy : lecture exacte des matchs et adoption confirmée des matchs manuels; comparaison à trois états. | Prévisualisation métier et confirmation groupée. | Match inchangé sans commande; date/heure/glace corrigée sur la même identité; candidat ambigu bloqué; lecture indisponible jamais interprétée comme absence; modifications manuelles concurrentes détectées. |
| 5. Publication récupérable de matchs, après 1 et 4 | Legacy : nouveau writer/contrat; Backend : journal, reçus, suivi et finalisation des correspondances. Réutiliser les garanties v2 sans DTO équipe détourné. | Création et modification unitaires, regroupées en lot. | Rejeu sans doublon; interruption après INSERT et avant reçu récupérée; mise à jour conditionnelle; même clé/autre empreinte refusée; deux confirmations concurrentes ne créent qu’un match; scores/événements/affiliations préservés; aucun succès sur 202. |
| 6. Parcours SyncUp et réimportation, après 3–5 | SyncUp : chargement, résumé, exceptions, confirmation du lot, résultats et reprise. | Premier parcours complet utilisable en local. | Une confirmation pour les lignes prêtes; reprise après fermeture du navigateur; nouveau fichier avec date ou heure corrigée sans création; absence d’un match signalée sans suppression; dépendances équipes expliquées; autorisation contrôlée côté serveur. |
| 7. Recette intégrée du tournoi, après 6 | QA avec Backend/Legacy/SyncUp : environnement isolé et composants réels locaux. Achever les prérequis du transport équipes si nécessaire. | Rapport de recette et procédure de pilote pour un mandat d’exploitation distinct. | Publier les 90 lignes, y compris les places ouvertes; récupérer tous les IDs; réimporter sans doublon; reproduire Glace 2 vers Glace 1 aux 51–55 et l’arrivée du 56; simuler perte de réponse, partialité et conflit; comparer les données étrangères avant/après. |

Le chantier divisions peut suivre ces mandats : lire la configuration locale autorisée, confirmer six catégories et éventuelles poules, puis produire le JSON avec les IDs Legacy obtenus. Il ne doit pas précéder la capacité à créer les matchs.

## 8. Risques et décisions utiles au premier import

### Décisions à prendre avant de publier les 90 matchs

1. **Destination de cette édition** : dossier tournoi stable, ligue/saison Legacy, bornes couvrant le 30 novembre au 13 décembre et deux surfaces exactes. Une seule ligue/saison est l’option minimale si elle correspond à l’organisation existante; ne pas créer six ligues par défaut.
2. **Match 6 en Conflit** : corriger le fichier ou autoriser explicitement sa publication planifiée avec l’anomalie conservée. Les 89 autres lignes peuvent être préparées et publiées indépendamment. Ce point bloque cette ligne, pas toute l’analyse ni tout le lot.
3. **Équipes réellement disponibles** : rapprocher les 47 numéros connus et attendre les reçus de publication nécessaires. La huitième équipe M13 A peut rester une place ouverte tant qu’elle n’est pas officiellement désignée.
4. **Compatibilité Legacy nécessaire au pilote** : confirmer dans l’environnement isolé l’unicité de création, les types/tailles, la convention `0`, les heures affichées et la préservation des références. Ces choix conditionnent un writer correct, sans nécessiter de refonte Web.
5. **Matchs préexistants** : confirmer l’adoption des candidats manuels pour éviter les doublons lors du premier passage. Ni la date ni le nom d’équipe ne suffisent seuls.

### Conditions techniques à traiter dans la réalisation

La publication équipe n’est pas automatiquement activable dans le code Backend observé; ses raccordements et la validation locale font partie des dépendances réelles si les équipes ne sont pas déjà disponibles. Un schéma de publication présent dans le dépôt ne garantit pas sa disponibilité runtime. Les validations d’activation/déploiement relèvent d’un mandat distinct, sans accès distant dans celui-ci.

Le principal risque de doublon est de confondre clé du match, clé de commande et référence Legacy. Le principal risque de corruption est de réutiliser un writer d’horaire qui modifie aussi présences, événements ou références. Le principal risque de régression est de remplacer une correction manuelle Legacy par un ancien export. Les préconditions, le suivi des trois états et les reçus par match répondent directement à ces risques.

### Décisions et fonctionnalités reportables

- API Spordle et récupération automatique des fichiers.
- Attribution automatique des gagnants, calcul des qualifiés et gestion avancée des éliminatoires.
- Registre avancé de compétitions/poules, refonte des divisions et administration complète de leur JSON.
- Nouveaux classements et filtrage Web par catégorie/poule.
- Refonte des droits locaux interorganisations; le pilote peut reprendre l’administrateur global déjà exigé.
- Synchronisation bidirectionnelle générale et suppression automatique des matchs absents.

## Références locales principales

Les chemins ci-dessous permettent de vérifier les constats et de préparer les mandats par domaine.

| Sujet | Sources |
| --- | --- |
| Références officielles T112 | [migration 047](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Api/db/migrations/20261113_047_references_t112.sql), [résolution des correspondances](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Infrastructure/ImportationsT112.Correspondances.cs), [parseur](/C:/Donnees/source/repos/backend/backend/src/SyncStats.T112/ExtracteurT112.cs), [contrat T112](/C:/Donnees/source/repos/backend/backend/docs/syncup/contrats/workflow_import_t112.md). |
| Modèle et références des matchs Backend | [schéma cœur](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Api/db/migrations/20260410_000_create_core_schema.sql), [repository matchs](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Infrastructure/Repositories.cs), [import Legacy](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Application/Services.LegacyImport.cs), [lecture du laboratoire](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Infrastructure/Repositories.LaboratoireQuery.cs), [contrat d’activité](/C:/Donnees/source/repos/backend/backend/docs/syncup/contrats/workflow_activite_match.md). |
| Modèle Legacy et writers | [création/modification](/C:/Donnees/source/repos/site-web/stats2/setMatchAVenir.php), [création en lot](/C:/Donnees/source/repos/site-web/stats2/setBatchAVenir.php), [upsert](/C:/Donnees/source/repos/site-web/api/upsertMatch.php), [normalisation upsert](/C:/Donnees/source/repos/site-web/api/lib/upsert_match_rules.php), [correction d’équipes et événements](/C:/Donnees/source/repos/site-web/scriptsphp/updateEquipeMatch.php), [unicité proposée](/C:/Donnees/source/repos/site-web/db/2026-03-22_tablematch_unique_matchidref.sql). |
| Lecteurs et surfaces | [matchs de saison](/C:/Donnees/source/repos/site-web/scriptsphp/matchsDsSaison.php), [horaire et équipes non définies](/C:/Donnees/source/repos/site-web/zstats/horaire.html), [surfaces](/C:/Donnees/source/repos/site-web/api/getArenas.php), [états actifs](/C:/Donnees/source/repos/site-web/api/lib/match_actif_surface.php), [calcul d’état et scores](/C:/Donnees/source/repos/site-web/scriptsphp/calculeUnMatch.php). |
| Divisions et classements | [classement JSON](/C:/Donnees/source/repos/site-web/stats2/classement2JSONPOST.php:79), [liste équipes](/C:/Donnees/source/repos/site-web/scriptsphp/listeEquipes.php:87), [calcul historique](/C:/Donnees/source/repos/site-web/scriptsphp/customCalculPoints.php:33), [affichage principal](/C:/Donnees/source/repos/site-web/zstats/statistiques.html:495), [page de ligue historique](/C:/Donnees/source/repos/site-web/ligues/cosommixte/E2021/classements_mardi_cosom_montreal.html:215), [modification des saisons](/C:/Donnees/source/repos/site-web/admin/modifiersaison.php), [paramètres de ligue](/C:/Donnees/source/repos/site-web/scriptsphp/setParamsLigue.php), [writer générique](/C:/Donnees/source/repos/site-web/scriptsphp/setGenerique.php). |
| Publication Backend v2 | [service et contrats typés](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Application/PublicationControleeLegacy.cs), [journal et finalisation](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Infrastructure/PublicationControleeLegacy.Journal.cs), [lecture des destinations](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Infrastructure/PublicationControleeLegacy.Lecture.cs), [migration 055](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Api/db/migrations/20261128_055_publication_controlee_legacy_v2.sql), [client et blocage POST](/C:/Donnees/source/repos/backend/backend/src/SyncStats.Infrastructure/HttpClients.PublicationControleeLegacy.cs), [contrat réel](/C:/Donnees/source/repos/backend/backend/docs/syncup/contrats/workflow_publication_controlee_legacy.md). |
| Publication PHP v2 | [validateur](/C:/Donnees/source/repos/site-web/api/lib/publication_commande.php), [moteur](/C:/Donnees/source/repos/site-web/api/lib/publication_moteur.php), [route](/C:/Donnees/source/repos/site-web/api/sync/publication-equipe.php), [activation](/C:/Donnees/source/repos/site-web/api/lib/publication_activation.php), [schéma proposé](/C:/Donnees/source/repos/site-web/test/sql/publication_v2_migration_proposee.sql), [livraison et relais locaux](/C:/Donnees/source/repos/site-web/base_documentaire/publication_v2_utilisable_relais.md). |
| SyncUp et identifiants aval | [prévisualisation existante](/C:/Donnees/source/repos/syncup/web/src/pages/PrevisualisationPublicationLegacyPage.jsx), [SyncKey des matchs ETL](/C:/Donnees/source/repos/syncstatsdataservice/src/SyncStatsDataService.Linux/Services/GameSyncService.cs), [règles Backend](/C:/Donnees/source/repos/backend/backend/docs/architecture/ARCHITECTURE_RULES.md). |

Le contrôle ponctuel de l’identité HCR utilise le T112 local suivant : :codex-file-citation{path="C:/Donnees/source/repos/backend/backend/t112/M15A.pdf" purpose="source"}.
