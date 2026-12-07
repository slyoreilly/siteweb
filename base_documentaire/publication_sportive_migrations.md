# Publication sportive — migrations du déploiement normal

5 décembre 2026. Aucun déploiement ni accès déployé effectué. Les migrations
ont uniquement été installées dans des bases locales jetables.

## Fichiers et ordre canonique

| Ordre | Fichier | Effet |
| --- | --- | --- |
| 1 | `db/2026-12-05_publication_sportive.sql` | Journal InnoDB `sync_publication_sportive`, colonne nullable `TableEvenement0.publicationSportiveCle`, index unique `uq_publication_sportive_creation` |
| 2 | `db/2026-12-05_penalites_officielles.sql` | Table InnoDB `sync_penalites_officielles`, PK AUTO_INCREMENT, marqueur unique et index de lecture par match |

Les deux fichiers sont des migrations applicatives, pas des fixtures de test.
La migration v1 auparavant conservée dans `test/sql/publication_sportive_migration.sql`
est déplacée vers `db/` ; tous les lanceurs modifiés consomment la source canonique.
Aucune table de correspondances à alimenter par ligue n’est requise. Le catalogue
HQ/Legacy est une ressource de code versionnée, livrée avec l’application.
Aucun INSERT dans EventType/EventTypeDetail ni réécriture de capture existante.

## Point d’entrée prêt pour l’étape habituelle de migration

```text
php outils/migrer_publication_sportive.php
```

Cette commande est exclusivement CLI ; HTTP reçoit 404. Elle utilise la connexion
d’installation existante de `scriptsphp/defenvvar.php`, sans argument d’activation,
sans origine SQL transmise par HTTP et sans nouveau secret de fonctionnalité.
Le code réutilisable est `api/lib/migration_publication_sportive.php`.

Le lanceur sérialise les migrations avec GET_LOCK, installe les éléments absents,
reconnaît une v1 déjà installée et contrôle les moteurs, la colonne native et les
index d’unicité nécessaires. Une deuxième exécution ne réécrit pas les données.
Un schéma partiel/incompatible n’est pas déclaré valide par le seul IF NOT EXISTS.
L’exécution renvoie 0 au succès, 1 à l’échec ; l’échec doit interrompre la promotion.
Aucune route métier ne lance automatiquement du DDL.

Ces DDL peuvent valider implicitement et l’ALTER MyISAM peut verrouiller ou
reconstruire TableEvenement0. Le processus normal doit donc prévoir sa sauvegarde
cohérente MyISAM/InnoDB et sa fenêtre de migration. Le compte de migration doit
disposer de CREATE/ALTER/INDEX et des lectures de métadonnées ; utiliser le canal
de migration administré habituel si le compte applicatif n’a pas ces privilèges.
Il ne s’agit pas d’un paramètre demandé à l’administrateur sportif.

## Livraison actuelle : parcours établi le 6 décembre 2026

Le point d'entrée production documenté est `deploiement/deploy-prod.sh`, appelé
depuis le terminal selon `deploiement/README_DEPLOIEMENT.md`. Il appelle
`scriptTransfert.sh` (FTPS, mode `controlled` par défaut), puis `smoke-tests.sh`,
lit la version distante et écrit `deploy-history.log` après succès seulement.
Le transfert écrit directement dans la racine active : il constitue la promotion.
`rollback-prod.sh` appelle aussi le transfert directement et restaure uniquement
le code. Aucun appelant CI versionné du déploiement production n'a été trouvé ;
`scriptsphp/Jenkinsfile` décrit des étapes Android, pas cette livraison PHP.
Cela établit le parcours du dépôt, pas la configuration d'un job distant.

Le registre canonique est disponible à `../syncstats-system/AGENTS_REGISTRY.md`
(consulté en lecture seule) : métier Legacy à `agent-siteweb`, pipeline à
`agent-ci-cd`. Le présent mandat autorise les corrections locales de livraison.
Aucun autre dépôt n'est modifié.

**Canal confirmé par le propriétaire :** terminal chez l'hébergeur ou phpMyAdmin ;
les changements de base passent actuellement par des commandes SQL manuelles.
Ni le FTPS ni le script de livraison n'exécutent du PHP/SQL côté hébergeur.
Aucun exécuteur distant et aucune sauvegarde automatisée de base ne sont identifiés
dans ce dépôt. Le README demande une sauvegarde des fichiers sensibles ; ce n'est
pas une sauvegarde de base. La méthode de sauvegarde/restauration effectivement
utilisée chez l'hébergeur reste à confirmer avant application.

Les corrections locales conservent le parcours et ses arguments :

- `deploy-prod.sh --dry-run` et `scriptTransfert.sh --dry-run` affichent une
  simulation locale sans sourcer `.env.transfert`, sans réseau, fichier de version
  ou historique. Ils ne valident pas la connexion ni les différences distantes.
- Le transfert `controlled` continue à livrer `api/` et `scriptsphp/`, sans `db/`
  ni `outils/`. Le mode `full` exclut désormais aussi ces deux répertoires et les
  fichiers `*.sql` ; ne jamais y placer des sauvegardes privées sous un autre nom.
- La confirmation habituelle de livraison atteste maintenant sauvegarde restaurée
  et schéma v1/v2 vérifié. C'est une attestation administrative, **pas un contrôle
  automatique de la base**. Répondre non si un prérequis manque.

## Indispensable : première installation SQL administrée

Cette procédure concerne l'administrateur technique de l'hébergement, une fois
pour l'installation, jamais le responsable sportif ni une activation par ligue.
Elle ne requiert pas de refonte du pipeline. Elle n'a pas été exécutée ici.

1. Réserver la fenêtre avec un seul opérateur de livraison. Suspendre les writers
   concernés par le mécanisme habituel d'hébergement, y compris les accès directs
   historiques ; empêcher toute livraison concurrente jusqu'à fin des contrôles.
   Ni phpMyAdmin ni GET_LOCK ne sérialisent une livraison FTPS entière.
2. Identifier la base utilisée par la configuration **déployée** et conserver cette
   configuration à l'identique. Réutiliser la sauvegarde de l'hébergeur si elle
   garantit un instant cohérent MyISAM/InnoDB. Un export phpMyAdmin ou
   `--single-transaction` seul ne prouve pas cette cohérence. Selon le canal
   administré existant, maintenir les writers arrêtés et utiliser une sauvegarde
   avec verrouillage adapté ; inclure schéma, données et triggers/dépendances.
   Vérifier une restauration isolée compatible (schémas, comptes de lignes,
   intégrité), conserver sa référence et la révision applicative hors document
   root. Identifier le responsable et l'accès indépendant de restauration.
   Sans sauvegarde cohérente et restauration vérifiée : arrêt avant tout DDL.
3. Préparer le lot depuis le checkout applicatif à livrer :

   ```bash
   bash deploiement/preparer-lot-sportif.sh
   ```

   Ce script produit un répertoire temporaire privé avec les cinq ressources
   canoniques, `REVISION` et `SHA256SUMS`, sans connexion/configuration/secrets.
   Les bibliothèques n'ont pas d'autre dépendance de code pour la migration ;
   `scriptsphp/defenvvar.php` et ses propres dépendances sont celles de
   l'installation existante et sont volontairement exclues. Les modifications
   locales des cinq sources sont signalées dans `REVISION` ; ne pas présenter
   un lot modifié comme le commit seul. Garder ce checkout inchangé jusqu'au
   transfert. Après acheminement **privé**, contrôler `sha256sum -c SHA256SUMS`.
   FTPS n'est utilisable pour cela que si un emplacement hors racine publique
   est effectivement accessible et confirmé ; ne pas inventer ce chemin.
   phpMyAdmin peut importer les fichiers SQL depuis le poste sans les publier.
4. Dans phpMyAdmin, sélectionner la bonne base et relever l'état **avant** import :

   ```sql
   SELECT DATABASE(), VERSION();
   SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
     ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles');
   SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLLATION_NAME
   FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0'
     AND COLUMN_NAME='publicationSportiveCle';
   SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
   FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN
     ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles')
   ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
   ```

   Sur une base historique sans les deux tables, colonne et index : importer
   **une fois** `db/2026-12-05_publication_sportive.sql`, vérifier son résultat,
   puis importer **une fois** `db/2026-12-05_penalites_officielles.sql`.
   Si v1 est déjà présente et conforme, ne pas la rejouer ; importer uniquement
   v2 si absente. Si v1 et v2 sont conformes, ne rien importer. Un état partiel,
   un nom existant de définition différente ou une erreur SQL impose l'arrêt
   avant transfert et un diagnostic technique ; ne pas ignorer les erreurs,
   ajouter IF NOT EXISTS à l'aveugle ou supprimer des tables pour recommencer.
   Ces imports bruts ne sont pas répétables sans ce contrôle d'état préalable.
5. Relever `SHOW CREATE TABLE` des trois tables et comparer aux deux sources
   canoniques et aux contrôles de `MigrationPublicationSportive::installer` :
   tables de journaux InnoDB, colonne `CHAR(64) ascii_bin NULL`, index unique de
   cette colonne, PK du journal `(matchId,cle)`, PK AUTO_INCREMENT officielle
   `penalite_id`, unicité `uq_creation(publicationSportiveCle)` et index de lecture.
   Ne pas convertir `TableEvenement0` en InnoDB dans cette livraison.
   Vérifier les cinq couples natifs en lecture seule :

   ```sql
   SELECT Code, Subcode FROM EventType WHERE Code=4 AND Subcode IN (1,3,4,10,27)
   UNION
   SELECT Code, Subcode FROM EventTypeDetail WHERE Code=4 AND Subcode IN (1,3,4,10,27);
   ```

   Les cinq couples 4/1, 4/3, 4/4, 4/10 et 4/27 sont requis. S'il en manque un,
   nommer ce couple dans le diagnostic et arrêter ; aucun INSERT de correspondance.
6. Après succès seulement, confirmer `deploiement/deploy-prod.sh` comme d'habitude
   pour promouvoir le PHP de la même révision. Aucun transfert préalable du
   nouveau code vers la racine active. Les anciens PHP restent compatibles avec
   ces ajouts de schéma. Le script conserve l'échec transfert/smoke comme code de
   sortie non nul et n'inscrit pas SUCCESS dans ce cas.
7. Les smoke existants testent seulement les trois accès HTTP, **pas la capacité
   sportive**. Avant de clore la livraison et de rouvrir les écritures, consulter
   par le canal serveur authentifié existant
   `GET /api/sync/capacites-sportives.php?matchLegacyId=<match réel hockey 2026–2027>`
   avec le Bearer interservices existant, jamais dans une URL ni dans un rapport.
   Choisir un match existant de la bonne ligue/date, pas l'ID de fixture 24116.
   Exiger HTTP 200, `versions` contenant `publication-sportive-v2`,
   `penalitesOfficielles=true`, `motif=null` et les cinq `motifsPrisEnCharge` :
   A52→1, A61→3, A44→4, A53→10, A80→27, sport `HOCKEY_GLACE`, catalogue
   `HQ:2026-2027:legacy-v1`. Le seul booléen true n'atteste pas les cinq motifs.
   Ne pas envoyer une publication d'essai écrivant des faits pendant le tournoi.
   En cas d'échec, conserver le gel et les diagnostics, déclarer la livraison en
   échec opérationnel même si l'historique technique FTPS contient SUCCESS.

À chaque livraison suivante, contrôler de nouveau le schéma et les prérequis ;
ne pas réimporter un SQL déjà appliqué. L'exécution répétable automatique reste
le lanceur CLI existant : v1 puis v2, GET_LOCK, vérification des index et refus des
incompatibilités. Si le terminal et les règles de l'hébergeur autorisent à l'avenir
le PHP CLI, exécuter ce lanceur depuis le lot privé en réutilisant la connexion
existante (sans recopier ses secrets dans le lot archivé). Aucune automatisation
SQL n'est annoncée comme livrée dans le parcours FTPS actuel.

## Amélioration future, hors chemin critique

Le [relais CI/CD](relais_ci_cd_migrations_sportives.md) reste le contrat cible
d'automatisation, pas une condition pour développer une nouvelle infrastructure
pendant le tournoi. Il faudra identifier et administrer un canal d'exécution,
réutiliser les sauvegardes d'hébergement après confirmation de leur contrat,
sérialiser la fenêtre complète, installer le lot privé puis appeler le lanceur
à chaque livraison **avant** `scriptTransfert.sh`. Un échec doit interdire la
promotion, les smoke de réussite et SUCCESS. Le smoke sportif authentifié doit
alors être intégré avant l'historique de réussite. Aucun endpoint HTTP de DDL,
compte SQL ou secret nouveau n'est créé par cette préparation locale.

## Reprise et retour de code

Reprendre le lanceur après interruption ; il détecte les éléments déjà installés.
Ne pas supprimer les journaux ni les faits officiels pour réinstaller. Le retour
au code v1 conserve les tables/colonnes additives et les données v2 ; les anciennes
routes restent utilisables mais ne projettent pas les faits officiels. Ne jamais
supprimer ces faits au prétexte d’un rollback de fichiers.

Ne pas promettre de rollback transactionnel : les DDL peuvent valider implicitement
et MyISAM n'est pas transactionnel. Prévoir espace disque, durée et impact de
l'ALTER avant la fenêtre ; ne pas tuer une DDL arbitrairement. Une restauration
de base est une opération distincte, autorisée et cohérente de l'ensemble concerné,
writers arrêtés, après vérification du dump et identification des écritures depuis
la sauvegarde qui seraient perdues. Ne pas restaurer uniquement les nouveaux
journaux. Aucun DROP compensatoire automatique.

Les anciens plans doivent être relus selon le
[diagnostic des six préconditions](diagnostic_six_preconditions_buts.md) : la
migration ajoute un champ natif que des instantanés de test ou historiques ignorent.
Cela n’autorise jamais à modifier une opération déjà réservée ou à résultat incertain.

## Validation locale

Le banc Windows installe la v2 au-dessus de v1 puis répète l’installation. Il teste
aussi l’installation complète sur une base reproduisant le schéma historique,
la conservation d’une capture existante, et le refus d’un index unique officiel
manquant. Les tests HTTP vérifient v1 avant migration et v2 disponible ensuite,
sans variable de fonctionnalité. Aucun privilège ni catalogue déployé n’a été observé.

Préparation de livraison du 6 décembre : `python test/unit/deploiement_local_test.py`
teste les véritables scripts copiés dans un répertoire jetable, avec doublures
interdisant curl/lftp/SSH/Docker/PHP/SQL : simulations sans secrets ni réseau ni
historique, intégrité du lot et absence de configuration, arrêt sur ressource
manquante, syntaxe Bash, parcours habituel et propagation des erreurs, refus des
prérequis, commandes FTPS simulées des deux modes avec configuration préservée.
Huit tests réussis avec Git Bash sous Windows. Les doublures ne prouvent pas le
comportement de l'hébergeur ou une restauration réelle.
`git diff --check` complète ce contrôle local. Aucun SQL, DDL, déploiement ou accès
à un système déployé n'a été effectué. Le writer 49/49 est une validation acquise
rapportée par le demandeur ; il n'est pas relancé et ne prouve pas le pipeline.
