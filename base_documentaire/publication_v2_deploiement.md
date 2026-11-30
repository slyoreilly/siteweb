# Préparation locale Legacy v2 — 28 novembre 2026

> **Mise à jour du 29 novembre 2026 — verrous de déploiement retirés.** À la
> demande du propriétaire, l'attestation de destination
> (`PUBLICATION_DESTINATION_APPROUVEE_SHA256`), la vérification d'empreinte et
> l'indicateur d'écritures autorisées (`LEGACY_PUBLICATION_ECRITURES_AUTORISEES`)
> ont été retirés du code. Les étapes 7 et 8 ci-dessous ont été ajustées en
> conséquence ; les étapes de sauvegarde, migration, privilèges et réconciliation
> restent valables. La publication (GET et POST) ne renvoie plus
> `503 ECRITURES_BLOQUEES` et ne dépend plus d'un changement de code pour être
> activée : la connexion déployée (`scriptsphp/defenvvar.php`) détermine seule la
> base écrite, sans vérification d'identité de destination.

Ce document prépare un mandat de déploiement distinct. Aucune base déployée n'a été consultée ou modifiée. Aucun déploiement, commit ou push n'est effectué. Le schéma communiqué par le propriétaire de `syncsta1_900` constitue la référence : quatre tables MyISAM, PK INT signées AUTO_INCREMENT (`equipe_id`, `joueur_id`, `abonEqLig`, `abonJouEq`). L'index secondaire non unique `TableEquipe.equipe_id` est conservé. La consultation des triggers sans résultat reste bornée aux privilèges de visibilité du compte employé.

## Valeurs des INSERT et décisions

Les scripts historiques sont examinés comme preuves de conventions ; aucun n'est appelé par le moteur v2. Les dates des inscriptions proviennent de la saison relue sous verrou, sans reprise des dates NOW()/2030/2050 des scripts historiques. Aucune affiliation n'est fermée, aucun retrait, aucune écriture dans `abonJoueurLigue`, aucune référence HCR modifiée.

| Champs | Valeurs locales retenues | Origine et statut |
| --- | --- | --- |
| Équipe `nom_equipe` | `NomEquipe` | Dérivée du plan |
| `ligue_equipe_ref` | `Destination.LigueId` | `admin/modifierequipe.php:34` utilise la ligue fournie ; dérivable |
| `equipeActive` | 1 | Création dans `admin/modifierequipe.php:34`, `syncscript/dechargeTransactions.php:82` |
| `ficId` | 16 | Convention d'import dans `syncscript/dechargeTransactions.php:82`, `syncboard/scriptsSB/syncEquipesSB.php:47` ; disponibilité du fichier à vérifier |
| `logo` | `blanc`, choix local proposé | `scripts/equipes.js:197` construit `/images/icones/{logo}.bmp` ; `blanc.bmp` existe et `blanc` figure dans le sélecteur historique. Une chaîne vide produit une URL invalide. Le logo principal utilise `ficId` |
| Joueur `NomJoueur` | prénom puis nom, espaces externes retirés | Dérivée du plan, ordre conservé du moteur v2 |
| `nom`, `prenom` | `Nom`, `Prenom` ou chaîne vide si absent | Aucune décomposition heuristique, aucun prénom inventé |
| `NumeroJoueur` | `'0'` initial, puis `Numero` si fourni | Convention `admin/enregistreMasseJoueurs.php:33`. Valeur nulle du plan préserve l'existant |
| `position` | `'A'` initial, puis `Position` si fournie | Défaut SQL confirmé ; au plus deux caractères. Valider métier la convention A lorsque la position manque |
| `Equipe` | `'aucune'` | `admin/enregistreMasseJoueurs.php:33`, `syncscript/dechargeTransactions.php:26` ; les affiliations effectives restent dans les tables d'abonnement |
| `taille`, `poids`, `anneeNaissance` | 0 | Valeurs inconnues conventionnelles de l'import de masse ; l'année 2000 de l'autre import est écartée : elle inventerait une naissance |
| `villeOrigine` | chaîne vide | Convention des mêmes imports ; aucune ville inventée |
| `ficIdJoueur`, `ficIdPortrait` | 95 | Convention des deux imports ; existence et sens du fichier à vérifier |
| `proprio` | 0 | Convention des deux imports ; aucun propriétaire personnel attribué |
| `sexe` | chaîne vide explicite, candidate locale | Le défaut SQL M ne constitue pas une donnée personnelle connue. Le plan ne fournit pas ce champ. Décider d'une représentation officielle de l'inconnu avant activation |
| `equipe_id_ref`, `Ligue` | NULL | Colonnes nullables ; pas de création d'appartenance exclusive |
| `dernierMAJ` | défaut SQL | Équipe : mise à jour automatique confirmée ; joueur : défaut de création seulement |

Les zéros et chaînes vides représentent l'absence de données. Le choix précis proposé est `logo=blanc`, `sexe=''` ; les autres conventions restent celles identifiées dans les imports, sans nouvelle collecte SyncUp. Elles ne deviennent pas configurables depuis HTTP. `admin/entreprofil.html:248` propose seulement m/f et sélectionne Homme initialement : ne pas enregistrer ce formulaire pour les joueurs du pilote sans contrôle humain explicite. `stats2/perso2JSONGET.php` restitue le sexe tel quel ; les profils affichent l'année 0 littéralement (`pageperso.php:231`). L'inspection des consommateurs PHP/JS n'a pas révélé de calcul d'âge ou de filtre sexe imposant une valeur connue ; elle ne couvre pas les clients externes. Les portraits utilisent `ficIdPortrait`, le logo principal utilise `ficId` ; leur contenu réel reste à vérifier par le propriétaire. La validation avant pilote porte sur ces choix et leurs limites d'affichage.

### Permissions

La valeur de création retenue est **30 pour `abonEquipeLigue` et 30 pour `abonJoueurEquipe`**. Preuves d'écriture : `admin/abonequipeligue.php:34` et `admin/modifierequipe.php:48` pour l'équipe ; `admin/enregistreMasseJoueurs.php:39` et `syncscript/dechargeTransactions.php:46` pour le joueur. Le même import utilise 30 pour équipe-ligue à la ligne 97. Ce choix est fondé sur les INSERT, pas sur le prédicat de lecture `<31`. Le constructeur exige toujours une permission explicite ; les lanceurs locaux injectent désormais 30.

`stats2/attribueJoueursDansEquipe.php` utilise aussi 30, mais ferme d'autres affiliations : il ne doit pas être réutilisé. Les inscriptions existantes compatibles conservent leur permission et leurs dates (y compris 10 dans les données synthétiques) ; la permission 30 concerne uniquement les créations. Le propriétaire métier doit confirmer que ces droits historiques conviennent au nouveau flux.

## Conditions SQL et compatibilité restante

La fixture reproduit toutes les colonnes, défauts et index communiqués des quatre tables. Les tables de lecture auxiliaires restent minimales ; la collation déployée n'a pas été fournie. Aucun changement de moteur historique. Les trois journaux sont InnoDB avec `ROW_FORMAT=DYNAMIC`, `utf8mb4_bin` explicite. Les clés instance/commande sont VARBINARY ; les condensats hexadécimaux sont ASCII avec `ascii_bin`, les marqueurs métier BINARY(32), sans collation ni index préfixé. Les marqueurs NULL des anciennes lignes peuvent coexister sous UNIQUE.

Les noms `uq_equipe_creation_publication`, `uq_joueur_creation_publication`, `uq_equipe_ligue_creation_publication`, `uq_joueur_equipe_creation_publication` ne collisionnent pas avec les index confirmés. Vérifier à nouveau au moment du mandat distinct. Les identifiants métier et d'inscription des journaux sont INT signés comme les PK métier ; seuls les identifiants internes d'opération sont BIGINT UNSIGNED, identiques des deux côtés de la FK. Le validateur borne les IDs métier à 2147483647 ; vérifier la marge AUTO_INCREMENT.

La cible est **Percona Server 5.7.44-48**, confirmée par le propriétaire : pages 16384, DYNAMIC par défaut, Barracuda, file_per_table et large_prefix ON ; mode global `NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`. Avec ces paramètres, `uq_commande` (320+512=832 octets) reste sous 3072 octets. La colonne STORED nullable `identiteLegacyId` et son index UNIQUE sont compatibles avec MySQL 5.7 ; son CASE utilise seulement les colonnes de la ligne. Elle interdit deux clés pour la même identité dans une instance, sans interdire les affiliations multiples. TIMESTAMP(6), DEFAULT/ON UPDATE CURRENT_TIMESTAMP(6), VARBINARY, BINARY, UNHEX, COALESCE, comparaison `<=>`, préparations mysqli et JSON_OBJECT sont disponibles. Aucune expression de défaut MySQL 8, JSON_TABLE, RETURNING, CTE ou collation utf8mb4_0900 n'est utilisée. La FK relie uniquement deux BIGINT UNSIGNED internes. Le JSON de commande reste en BLOB, sans normalisation SQL des octets signés. PHP utilise json_encode/json_decode ; seule la construction JSON_OBJECT des SELECT dépend du serveur. Les champs JSON sont triés en PHP avant calcul de révision.

Cette compatibilité est constatée dans le code et la documentation 5.7, avec les paramètres fournis ; **aucun test Percona n'a été exécuté**, faute d'image locale. La répétition sur clone isolé de même version reste une condition du futur déploiement, sans redemander le schéma déjà confirmé.

Références : [manuel officiel MySQL 5.7 archivé](https://downloads.mysql.com/docs/refman-5.7-en.pdf), sections limites InnoDB, colonnes générées et fonctions JSON ; [réglage Percona de durabilité par session](https://docs.percona.com/percona-server/5.7/scalability/innodb_io.html). Les anciens liens HTML MySQL 5.7 redirigent désormais vers des versions plus récentes ; utiliser le manuel archivé. Ces références ne remplacent pas un test sur clone.

## Procédure du futur mandat de déploiement

1. **Préconditions SQL et gel.** Obtenir le mandat distinct, identifier explicitement serveur/base et responsable. Maintenir le writer HTTP bloqué. Planifier une fenêtre excluant les writers historiques et les autres agents. Exécuter et archiver `test/sql/publication_v2_verifications.sql` en lecture seule. Comparer au schéma communiqué, compléter les structures de Ligue/TableSaison/abonJoueurLigue et les tables indirectes. Faire confirmer les triggers par un compte ayant la visibilité adéquate. Toute divergence arrête la préparation.
2. **Sauvegarde vérifiée.** Avec tous les writers suspendus, réaliser une sauvegarde cohérente de la base, schéma, données et triggers, via un outil administré compatible MyISAM avec verrou global (par exemple mysqldump `--lock-all-tables --routines --events --triggers --hex-blob`, jamais `--single-transaction` comme garantie MyISAM). Ne pas placer de secret dans une ligne de commande. Archiver version, paramètres, empreinte du dump, compte des lignes et SHOW CREATE. Restaurer dans une base isolée de même version ; comparer schémas/comptes et exécuter CHECK TABLE sur la restauration. Sans restauration validée, ne pas migrer. Conserver le gel jusqu'à fin de la migration pour que cette sauvegarde reste un point de récupération cohérent.
3. **Application contrôlée.** Sur le clone restauré, appliquer manuellement les sept instructions de `test/sql/publication_v2_migration_proposee.sql`, puis les vérifications ci-dessous et la suite locale adaptée à cette version. Sur la cible, uniquement dans le futur mandat, exécuter chaque instruction séparément et archiver résultat/heure. Aucun lancement par l'application, tâche automatique ou option client `--force`. Quatre ALTER ajoutent marqueur et UNIQUE ensemble, puis trois CREATE créent les journaux ; aucune conversion.
4. **Index, marqueurs et réexécution.** Rejouer les vérifications et `test/sql/publication_v2_apres_migration.sql`. Comparer les comptes métier avant/après ; première installation : zéro marqueur, journaux vides. Vérifier PK historiques conservées, moteur MyISAM, marqueurs exactement BINARY(32) NULL et UNIQUE complet, sans préfixe. Vérifier journaux InnoDB/DYNAMIC, clé 832 octets, FK interne et expression/index générés. Un second passage intégral est volontairement refusé à la première colonne existante (1060 en test). Après interruption DDL, établir une matrice des sept étapes depuis SHOW CREATE/INDEX : définition exactement conforme = étape déjà faite ; étape totalement absente = instruction manuelle correspondante ; colonne sans index, nom occupé ou définition différente = arrêt et arbitrage DBA. Ne pas masquer l'écart avec IF NOT EXISTS, ne pas supprimer les objets pour recommencer. Le DDL MyISAM peut laisser des effets après interruption : inspecter et vérifier les tables avant toute suite.
5. **Privilèges.** Séparer compte de migration (CREATE/ALTER/INDEX/REFERENCES selon version, et droits nécessaires à la sauvegarde) et futur compte applicatif. Ce dernier doit pouvoir SELECT sur les tables lues, INSERT sur les quatre tables métier et les journaux, UPDATE sur les attributs joueur et états/preuves de journal, et LOCK TABLES pour toutes les tables/alias de `verrouiller()`. Tester la liste exacte des verrous et l'autocommit avec ce compte sur le clone, y compris tables indirectes des triggers. Ne pas accorder DDL ni DELETE au writer. Vérifier la durabilité InnoDB (`innodb_flush_log_at_trx_commit`), les journaux serveur et la capacité disque nécessaire aux ALTER.
6. **Données existantes.** Examiner les anomalies/doublons/recouvrements et orphelins retournés par le script, permissions et périodes de la ligue/saison choisie. Les affiliations multiples dans différentes équipes/ligues restent légitimes ; pas de déduplication ou clôture automatique. Vérifier que les fichiers 16/95 existent et conviennent, les zéros sont compris comme inconnus, le nom affiché est acceptable, les IDs sont représentables. Aucune correction automatique des données historiques.
7. **Lectures.** Vérifier les GET exacts et recherches Legacy avec authentification, sélection/ligue/saison valides et invalides, révision avant/après migration sans changement des données métier. Les verrous de déploiement ayant été retirés (voir le bandeau), `api/sync/publication-equipe.php` ne renvoie plus 503 ECRITURES_BLOQUEES : un secret invalide donne toujours 401, un secret valide atteint désormais directement le moteur (consultation sur GET, écriture sur POST). Le GET de reçu 404/202/200 reste couvert par la suite isolée. Les écritures locales ne valident pas la production.
8. **Première activation.** La publication n'est plus verrouillée par le code : dès que la route est déployée et joignable avec le bon secret, un POST écrit dans la base pointée par `scriptsphp/defenvvar.php`, sans attestation de destination ni indicateur d'activation pour s'interposer. Le propriétaire reste donc seul responsable de vérifier, **avant** d'exposer la route en production, les conditions cumulatives suivantes : connexion déployée pointant bien vers l'installation Legacy voulue ; compatibilité version réelle démontrée sur clone ; sauvegarde restaurée ; migrations/permissions validées ; décisions logo, sexe et conventions explicitées ; validation métier des deux permissions 30 ; visibilité triggers suffisante ; coût des verrous mesuré ; circuit Backend testé dans son propre mandat ; une ligue/saison et une commande pilote explicitement autorisées ; writers historiques exclus jusqu'à résolution de toute commande partielle. Ne pas recopier simplement le constructeur local (base aléatoire et instance fixture imposées) dans la configuration déployée.
9. **Arrêt sur anomalie.** Bloquer les nouveaux POST, maintenir la maintenance, conserver les lectures diagnostiques, logs, journaux, commandes exactes et sauvegardes. Identifier la dernière sous-opération préparée/appliquée et les effets marqués. Aucun DELETE compensatoire ni rollback MyISAM fictif ; ne pas effacer journaux/marqueurs ni relancer avec une nouvelle clé. Une corruption ou un effet divergent exige une décision DBA/métier. Une restauration complète doit préserver la cohérence des quatre tables et des trois journaux et tenir compte de toute écriture postérieure au dump ; ne jamais restaurer partiellement les seules tables métier.
10. **Reprise après interruption de processus.** Après rétablissement et vérification des contraintes, consulter le reçu avec la même clé et empreinte. 200 : conserver le reçu ; 202 : renvoyer les octets exacts du POST initial avec même clé/empreinte/planJson dans le futur writer autorisé ; le marqueur retrouve l'INSERT MyISAM avant confirmation du journal. 409 : arrêter pour arbitrage ; 503 : résultat incertain, rétablir le stockage avant d'interpréter l'absence. 404 après simple arrêt PHP avec SQL resté sain : examiner les effets avant renvoi original. **Après panne système ou redémarrage SQL non maîtrisé avec le réglage 2, aucun renvoi automatique, même avec 404 ou 200** : appliquer le diagnostic de durabilité ci-dessous. Vérifier les effets avant réouverture des writers historiques. Ne pas changer les conventions entre interruption et reprise. Le choix `logo=blanc` modifie la preuve de création : recréer les fixtures ; aucune conversion des commandes locales déjà en cours avec logo vide n'est fournie.

## Vérifications locales et limites

Commande : `python test/unit/publication_v2_mariadb_test.py`. Deux conteneurs jetables sans port publié, réseau extérieur absent, dépôt monté en lecture seule ; compilation mysqli depuis les sources embarquées. La suite couvre les quatre INSERT, inscriptions, réutilisation, affiliations multiples, interruptions de processus, reprise/déduplication, concurrence, reçus, attributs et blocage HTTP sans capacité locale. Elle vérifie aussi les champs obligatoires, permission 30, absence de prénom/attributs, position trop longue, collisions UNIQUE et le refus de réexécution intégrale du DDL. Les anciennes lignes synthétiques avec permission 10 testent leur conservation.

Résultats actualisés : voir `publication_v2_percona57_livraison.md`. Les essais démontrent le fonctionnement sur la fixture conforme aux structures communiquées, pas la durabilité lors d'une coupure machine ou d'une corruption MyISAM, ni les collations, privilèges, triggers ou performances de production. La politique de durabilité, les décisions métier et la répétition sur clone Percona restent des conditions d'activation.

## Durabilité avec le réglage confirmé 2

Le COMMIT InnoDB écrit le journal mais ne force pas sa synchronisation sur disque à chaque transaction. Le flush périodique n'est pas une borne temporelle garantie. Les verrous et l'autocommit ordonnent les instructions du processus ; ils ne constituent pas une barrière de persistance entre MyISAM et InnoDB.

| Scénario | Garantie obtenue et limite |
| --- | --- |
| Intention confirmée, puis INSERT MyISAM | Ordre logique correct. Avec 2, l'intention peut encore n'être que dans le cache du système |
| INSERT réussi, puis arrêt PHP | Le marqueur est dans le même INSERT que les données. Sans corruption, la reprise retrouve cette ligne, compare la preuve et confirme le journal ; UNIQUE empêche une seconde création avec le même marqueur |
| INSERT réussi, puis panne système avant flush InnoDB | Ligne et index MyISAM peuvent survivre, disparaître ou être corrompus ; les intentions/clefs/reçus InnoDB peuvent être perdus. Aucune atomicité inter-moteurs, aucune durabilité absolue |
| Contexte conservé, étapes/registre partiellement perdus | Reconstruction possible par étapes déterministes et marqueurs si révision, période, preuves et attributs sont encore compatibles. Démontré par suppression contrôlée dans la fixture, sans panne réelle |
| Opération/contexte perdu | Le marqueur conserve une identité technique, pas le plan, sa révision, l'empreinte de commande ou les attributs avant UPDATE. Le POST exact peut être refusé car la révision a changé. Reconstruire le contexte depuis l'état courant effacerait la preuve des attributs avant : aucune reconstruction aveugle |
| Ancienne clé après redémarrage | Si opération conservée : comparaison exacte et reçu. Sinon GET 404 décrit seulement le journal. UNIQUE protège les créations portant le même marqueur intact, mais ne protège pas la liaison perdue clé de commande/empreinte, ni un UPDATE d'attributs, ni des marqueurs différents. Ne pas traiter cette absence comme une nouvelle commande sûre |

**Garantie essentielle impossible avec le seul réglage 2 :** conserver systématiquement le lien entre une commande acceptée, son état avant et tous ses effets après panne système. Exemple : UPDATE MyISAM survivant, contexte InnoDB perdu ; l'ancienne valeur et le reçu ne se déduisent pas du marqueur de création. Même un reçu InnoDB survivant ne prouve pas que MyISAM est intact après panne. Les tests d'arrêt PHP ne valident pas ces scénarios physiques.

**Mesure d'exploitation ciblée proposée :** première phase en maintenance exclusive, commandes exactes et reçus archivés sur stockage indépendant par l'opérateur ; après toute panne système, gel des publications jusqu'à rapprochement manuel de cet archivage, des trois journaux, des quatre tables et de leurs marqueurs. Ne pas effacer les journaux, ne pas changer de clé, ne pas compenser par DELETE. Une incertitude non résolue exige restauration cohérente ou décision DBA/métier. Le writer déployé reste bloqué tant que cette politique n'est pas acceptée.

Percona fournit une option spécifique : la valeur par session de `innodb_flush_log_at_trx_commit` n'est effective que si `innodb_use_global_flush_log_at_trx_commit=OFF`. Sa valeur n'a pas été communiquée ; le script de lecture seule la relève. Si elle est **déjà OFF**, un futur writer pourrait demander `SET SESSION innodb_flush_log_at_trx_commit=1` et en valider l'effet sur clone avant chaque écriture ; cette livraison ne le fait pas. Si ON, la demande par session est ignorée : ne pas prétendre corriger 2 par un simple SET SESSION. Une instance isolée configurée à 1 peut aussi être étudiée dans un mandat d'exploitation distinct. Aucun SET GLOBAL proposé ou exécuté, aucune conversion MyISAM. Ces mesures amélioreraient la persistance des intentions InnoDB sans rendre MyISAM résistant à la corruption.

## Sessions et répétition sur clone isolé

Sur le clone restauré, avant les sept instructions manuelles, utiliser une session dédiée avec `SET NAMES utf8mb4; SET SESSION innodb_strict_mode=ON; SET SESSION sql_mode='NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION';`. Après **chaque** instruction, `SHOW WARNINGS;` et comparaison SHOW CREATE : tout avertissement de substitution/format incompatible arrête la migration. Aucune modification globale. Le writer local impose pour sa propre session autocommit=1, utf8mb4, STRICT_ALL_TABLES, NO_ZERO_DATE, NO_ZERO_IN_DATE et NO_ENGINE_SUBSTITUTION. Il renseigne explicitement les champs obligatoires, sans dépendre du mode global permissif.

Pour la fixture synthétique, si l'image exacte est déjà installée localement :

```powershell
python test/unit/publication_v2_mariadb_test.py --image percona:5.7.44-48
```

Le tag local `percona:5.7` est également admis mais le lanceur exige que le serveur retourne 5.7.44-48. `--pull=never`, réseau none, aucun port publié, base aléatoire et montage source en lecture seule sont conservés. L'absence d'image provoque un échec explicite ; aucun téléchargement. La suite imprime version/mode/page/durabilité, puis exécute migrations, contrôles et tests PHP. Ce test synthétique est à compléter par l'application manuelle des sept étapes sur une **restauration isolée** de même version avec les comptes réels simulés. Ne pas pointer le lanceur vers une base restaurée ou déployée : il crée exclusivement sa fixture jetable.

La requête supplémentaire réellement utile au propriétaire, sans reconfirmer les informations déjà fournies, est en lecture seule :

```sql
SHOW VARIABLES WHERE Variable_name IN
 ('innodb_use_global_flush_log_at_trx_commit','innodb_flush_log_at_timeout','sync_binlog');
SELECT ficId,type,OCTET_LENGTH(content) AS octets
FROM TableFichier WHERE ficId IN (16,95);
```

La seconde lecture est fondée sur `admin/afficheImage.php`, ne retourne aucun contenu binaire, et doit être suivie d'une vérification visuelle des images par le propriétaire. Les scripts avant/après fournissent les contrôles complets de migration à archiver ; ils ne s'exécutent jamais automatiquement sur une base déployée.

## Correctif T112 du 30 novembre 2026 — abonnements et conflit de date

### 1. Cause technique exacte et limites du diagnostic

Dans `PublicationMoteur::creation()`, `CREATION_DIVERGENTE:debutAbon` provient
de la comparaison après l'INSERT et sa relecture par `syncCreationPublication`.
La valeur attendue est `contexteJson.periode.debut`, capturée depuis
`TableSaison.premierMatch`, puis transmise à `debutAbon`. La valeur observée est
`abonJoueurEquipe.debutAbon` de la ligne marquée nouvellement insérée.
Ce diagnostic implique le chemin sans identifiant explicite et sans marqueur
trouvé avant insertion. Une ligne déjà marquée divergente aurait produit
`MARQUEUR_DIVERGENT:debutAbon`; un abonnement préexistant couvrant la saison
utilise le chemin avec identifiant explicite.

L'ancienne comparaison était textuelle. Une saison SQL DATE donne par exemple
`2026-01-01`, tandis que l'abonnement DATETIME restitue
`2026-01-01 00:00:00`. La stricte égalité échoue après que l'effet MyISAM a
réellement eu lieu, avant son enregistrement dans `sync_publication_cles` et
avant confirmation de la sous-opération. Cette cause est reproduite sur la
fixture avec une saison DATE. Les valeurs exactes de la publication
`76875624-106b-4535-b0ee-8c0c4bce42c2` ne sont pas connues localement : confirmer
le format par les SELECT fournis; si les valeurs diffèrent temporellement,
examiner notamment les triggers. Le diagnostic utilisateur seul ne prouve pas
la différence de format.

Le plan Backend v2 ne fournit pas les dates des abonnements : elles viennent
du contexte durable Legacy. La construction du plan observée dans
`backend/src/SyncStats.Application/PublicationControleeLegacy.cs` n'explique
donc pas directement cet écart. Relais à `agent-backend` : conserver exactement
la commande, ses clés d'identité et son empreinte; ne pas générer une nouvelle
publication pour contourner le conflit. Les retraits et la réconciliation
nécessiteront une coordination du protocole avec cet owner.

### 2. Invariant et compatibilité métier

Une publication T112 ne réécrit pas le passé des abonnements d'un joueur présent.
Pour une seule ligne compatible qui recoupe la période demandée, conserver la
permission, prendre le début le plus ancien et la fin la plus tardive. Une
couverture déjà suffisante ne déclenche aucun UPDATE. Plusieurs lignes qui
recoupent la demande restent un conflit : aucune sélection arbitraire ni fusion.
Une période disjointe n'est jamais étendue à travers un intervalle vide. Une
nouvelle ligne séparée reste possible lorsque la création est permise et sans
collision de marqueur; un marqueur durable désignant une autre ligne reste
bloquant. Toutes les périodes du périmètre sont validées, même disjointes.

Un abonnement expiré ou futur suit cette même règle selon son intersection
avec la saison : aucune dépendance à « maintenant ». Les bornes sont inclusives,
conformément aux lectures Legacy `<=`/`>=` et BETWEEN. Une DATE seule représente
minuit, y compris pour la fin : le correctif n'ajoute pas automatiquement
23:59:59 et n'allonge pas silencieusement le dernier jour. Les colonnes DATETIME
expriment une heure civile sans fuseau; aucune conversion UTC ni utilisation du
fuseau PHP n'est introduite. Pour un futur retrait, définir explicitement la
date d'effet, sa précision et le fuseau métier (à confirmer : America/Toronto),
plutôt que d'utiliser implicitement NOW() sur le serveur.

### 3. Portée et autres équipes

`abonJoueurEquipe` porte le couple joueur/équipe, sans ligue ni saison : une
extension peut donc aussi élargir ses droits dans une autre ligue à laquelle
**la même équipe** appartient. `abonEquipeLigue` porte équipe/ligue : son
extension peut élargir la couverture effective des autres joueurs de cette
équipe. Ce sont des conséquences du modèle existant, pas des droits isolés par
T112. Aucun abonnement joueur/autre équipe ni aucune ligne `abonJoueurLigue`
n'est modifié. Les attributs `NumeroJoueur`/`position` restent globaux comme
avant; leur publication peut être visible depuis d'autres équipes.

Le protocole v2 n'a ni attestation de T112 officiel complet ni commande de
retrait ni date d'effet. Il ne ferme donc aucune inscription absente, même si
l'appelant considère son document complet. Un T112 partiel reste sans effet
sur les absents. Pour autoriser un retrait officiel, faire évoluer le contrat
avec complétude/provenance, périmètre, liste explicite des inscriptions et date
d'effet; vérifier les usages de la même équipe dans d'autres ligues. Fermer
seulement la fin future concernée en conservant le début et les périodes
effectuées; une période future non commencée demande une politique explicite
d'annulation, sans intervalle invalide. Ne jamais fermer les droits globaux ou
de ligue encore utilisés. Ce retrait n'est pas implémenté par ce correctif :
déduire cette autorisation de la seule absence serait dangereux.

### 4. Correction minimale appliquée localement

`publication_abonnements.php` distingue l'équivalence de représentation SQL et
le calcul de couverture monotone. Seuls `debutAbon` et `finAbon` bénéficient de
l'équivalence DATE/minuit (et fractions entièrement nulles). Les identités,
destinations, permissions invalides, marqueurs et empreintes restent contrôlés.
Les paramètres originaux servant au registre restent inchangés; la ligne
réutilisée conserve sa permission. Les extensions se font sous LOCK TABLES,
avec relecture de la preuve d'une étape confirmée avant toute mutation. Une
preuve confirmée modifiée reste bloquante, même si une nouvelle période paraît
compatible. Aucun DDL de production supplémentaire n'est nécessaire au correctif.

### 5. Réconciliation et reprise de l'opération en conflit

La reprise automatique du conflit existant est **impossible** : `executer()` et
`consulter()` retournent 409 dès `etat='conflit'`; `confirmer()` refuse également
une sous-opération en conflit. Le correctif ne retire aucun de ces contrôles.
Une simple relance ne recrée pas l'identité 16085 et ne reprend pas le travail.
Ne pas remettre manuellement les états à `preparee`, ne pas supprimer les
marqueurs/journaux, ne pas changer le plan ou son empreinte et ne pas changer
de clé pour obtenir un succès artificiel.

La plus petite évolution sûre à développer dans un mandat distinct est une
réconciliation opérateur typée, limitée au diagnostic de représentation de
date prouvé, sous les mêmes verrous. Elle devra : vérifier les octets/empreintes
du plan, le contexte saison, la destination, chaque preuve appliquée, le
marqueur d'identité 16085 et la ligne d'abonnement marquée exacte; vérifier son
couple joueur/équipe, sa permission et ses deux dates équivalentes; enregistrer
une décision append-only avec auteur, justification, états/diagnostic initiaux,
preuves et empreinte du correctif. Ensuite seulement, reconstruire le registre
manquant et confirmer l'effet déjà présent sans INSERT, puis continuer les
étapes préparées. Le diagnostic historique doit être conservé, avec un statut
de réconciliation distinct du diagnostic initial. Les étapes appliquées doivent
être vérifiées sans réexécuter leurs mutations. Tout écart réel d'identité,
de destination ou de dates doit refuser cette procédure. Une extension métier
ne constitue pas une preuve d'équivalence de la création initiale.

Le schéma actuel n'a pas ce journal de décisions et le moteur n'a pas ce point
d'entrée. Aucun mécanisme de déblocage générique n'a été ajouté. Les reprises
de simples interruptions **sans état conflit**, y compris après INSERT
d'identité ou UPDATE d'extension, restent idempotentes et sont testées.

### 6. Tests

La suite `test/unit/publication_v2_mariadb_test.py` exerce les tables MyISAM,
journaux InnoDB, verrous et routes HTTP dans des conteneurs jetables sans port
publié. Les nouveaux cas couvrent : débuts/fins plus larges conservés, extension,
couverture inchangée, répétition sans doublon, permissions conservées,
passé/futur sans horloge, intersection inclusive, périodes disjointes, extension
équipe-ligue, interruption après extension, DATE vers DATETIME à la création
et après interruption, identité déjà créée réutilisée et conflit historique
toujours bloquant. Les régressions existantes vérifient les autres affiliations,
les joueurs non sélectionnés, les ambiguïtés et les altérations réelles.
Le cas « retrait officiel complet » reste un scénario de contrat à réaliser
après l'évolution ci-dessus; le comportement actuel vérifié préserve les absents.

Le lanceur de recherche sans base corrige aussi son chemin de dépendance :
eval() résolvait `__DIR__` depuis le test et échouait à charger
`publication_activation.php`, indépendamment du correctif métier.

Résultat local : suite complète réussie sur MariaDB 10.6.28, avec **297
vérifications SQL/HTTP**, puis **55 vérifications destinataire, 13 vérifications
de lecture et 31 scénarios de recherche** sans connexion SQL. `git diff --check`
ne signale aucune erreur. Cette exécution ne constitue pas une validation sur
Percona 5.7.44-48 ni une observation de production.

### 7. Vérifications du propriétaire en production

Exécuter exclusivement les lectures de
`test/sql/publication_t112_diagnostic_select.sql`. Confirmer la clé d'idempotence
si l'UUID communiqué est un identifiant Backend différent. Comparer le contexte
durable à la valeur de la ligne portant le marqueur attendu; ne pas substituer
la saison actuelle au contexte historique. Confirmer l'empreinte recalculée,
les preuves appliquées, l'identité 16085, les autres affiliations et l'absence
d'ambiguïté. Aucun résultat de production n'a été obtenu dans ce mandat.
Valider ensuite le correctif sur une restauration isolée de Percona 5.7.44-48
avant tout mandat de déploiement ou de réconciliation.
