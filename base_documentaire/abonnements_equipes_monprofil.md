# Gestion des abonnements des équipes dans monprofil

Examen local du 3 décembre 2026. Le registre canonique consulté dans
`../syncstats-system/AGENTS_REGISTRY.md` attribue `site-web` à `agent-siteweb`
(Legacy Core). Aucun système déployé ni aucune base applicative consultés.

## Interface et données

- `zuser/monprofil.html` : troisième colonne, dates expirées rouges, tri français
  des trois listes, filtres, relecture automatique après les deux opérations.
- `scriptsphp/getAbonnementsEquipesSaison.php` : nouvelle lecture paramétrée,
  limitée à la ligue et à la saison demandées. Aucune écriture.
- `test/unit/abonnements_equipes_interface_test.cjs` et
  `test/unit/abonnements_equipes_lecture_test.py` : vérifications locales isolées.

La date affichée est **`abonEquipeLigue.finAbon`**, tronquée à ses dix premiers
caractères pour AAAA-MM-JJ, sans conversion de fuseau ni calcul depuis la saison.
Chaque ligne d'abonnement est affichée : les doublons préexistants restent donc
visibles. Le rattachement à la saison conserve le chevauchement inclusif utilisé
dans `stats2/infoLigue2JSON.php` : `finAbon >= premierMatch` et
`debutAbon <= dernierMatch`. Les lignes expirées qui chevauchent cette saison
restent présentes ; les abonnements d'autres périodes ne sont pas ajoutés.

La lecture distingue l'expiration (`finAbon < NOW()`) de la validité : permission
`< 31`, `debutAbon <= NOW()` et `finAbon >= NOW()`, en plus du chevauchement avec
la saison. Les indicateurs sont calculés par la base avec son horloge et son
fuseau, et non par le navigateur. À la borne exacte de fin, la validité est incluse.

« Abonner » exclut les équipes ayant au moins une ligne valide pour la saison.
Les autres restent proposées alphabétiquement. Lorsqu'une ligne chevauche déjà
la saison, l'option est désactivée et expliquée : l'écriture existante ne garantit
pas un renouvellement sans doublon. Les équipes sans ligne chevauchante peuvent
être abonnées par l'opération existante. « Désabonner » contient seulement les
équipes ayant au moins une ligne valide, une fois par équipe, par ordre alphabétique.
Un menu sans choix utilisable désactive son bouton. Les deux boutons sont
désactivés pendant une opération et les données sont relues à son terme, sans
rechargement manuel. Une réponse d'écriture différente de HTTP 200 / `1` est
signalée et entraîne aussi une relecture.

## Mécanisme existant, conservé

La table `abonEquipeLigue` comporte notamment `abonEqLig` (identifiant de ligne),
`equipeId`, `ligueId`, `permission`, `debutAbon`, `finAbon`. Il n'y a pas de
`saisonId` dans le mécanisme examiné : le rattachement aux saisons est temporel.
`finAbon` est la borne de la période de rattachement équipe/ligue, et non une
date de paiement ou une date de fin propre à la saison.

Dans `admin/abonequipeligue.php`, le code 1 insère systématiquement une ligne de
permission 30, avec `debutAbon = premierMatch` et `finAbon = dernierMatch` transmis
par cette fenêtre. Le renouvellement après expiration suit exactement cette
insertion : ni recherche, ni réutilisation, ni extension d'une ligne existante,
ni garde contre les doublons. Il peut recréer une période identique ou chevauchante.
Pour une saison terminée, il réinsère même une période déjà expirée. La fenêtre
bloque ce cas risqué ; aucun correctif métier de renouvellement n'est appliqué.
Cette protection d'interface n'est pas une garantie globale contre les appels
directs ou les opérations concurrentes provenant d'autres sessions.

Le code 2 modifie une seule ligne de la paire équipe/ligue, celle ayant le
`finAbon` le plus élevé (`ORDER BY finAbon DESC LIMIT 1`). La fenêtre transmet
le **début** de saison comme `dernierMatch` ; le serveur en soustrait un jour.
La ligne reste en base, mais cesse généralement de chevaucher la saison.
Le début et la permission ne changent pas. Ce ciblage ne désigne pas explicitement
la ligne affichée : avec plusieurs lignes, notamment une période future, une autre
ligne peut être raccourcie. Cette anomalie est conservée et demande une décision
métier distincte avant correction.

Aucune convention explicite « Sans échéance » n'est établie par cette fenêtre et
son writer. Le mécanisme distinct de publication
`api/lib/publication_abonnements.php` emploie une borne conventionnelle
`2050-01-01 00:00:00` et une logique de réutilisation/extension avec contrôles.
Cette date demeure une borne finie ; elle est affichée telle quelle. Ce mécanisme
de publication n'est pas substitué à l'opération Legacy de cette fenêtre.

## Classements et anomalies

Les critères varient déjà selon les lecteurs : `stats2/infoLigue2JSON.php`
utilise le chevauchement avec la saison sans filtre de permission ;
`scriptsphp/listeEquipes.php` ajoute `permission < 31` ;
`scriptsphp/getEquipesAbonneesLigue.php` vérifie la couverture d'une date donnée ;
`api/getEquipesDeUser.php` filtre notamment `finAbon > NOW()`.
La fenêtre rend maintenant explicites les dates et les permissions pour ses menus,
sans modifier ces lecteurs ni les règles des classements.

Les abonnements peuvent donc expliquer des écarts entre certaines listes, mais
l'hypothèse d'équipes absentes des classements **SyncStats Live reste non confirmée** :
aucune équipe réelle, donnée déployée ou chaîne de lecture Live n'a été vérifiée.
Les doublons possibles, le ciblage du désabonnement et la diversité des critères
sont des anomalies de code identifiées, pas un constat sur les données réelles.

## Vérifications

- `node test/unit/abonnements_equipes_interface_test.cjs` : DOM et HTTP simulés ;
  dates, rouge, tri sans mutation du cache, filtres, options indisponibles,
  doublons visibles, menus vides, échec HTTP et rafraîchissement après chaque opération.
- `python test/unit/abonnements_equipes_lecture_test.py` : requête réelle de lecture
  exécutée sur SQLite en mémoire, `NOW()` simulé ; isolation ligue/saison,
  expiration, permission, futur, borne incluse, date 2050, équipe sans fiche.
- Compilation syntaxique des quatre blocs JavaScript intégrés à la page par Node.
- `git diff --check`.

Limites : PHP CLI indisponible dans le PATH ; aucune exécution PHP/MySQL ni
validation visuelle dans un navigateur. La simulation SQL ne remplace pas ces
vérifications. Aucun schéma changé, aucune donnée corrigée, aucun commit, push
ou déploiement.
