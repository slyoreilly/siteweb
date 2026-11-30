# Réconciliation opérateur T112

Implémentation locale uniquement. Aucun accès aux bases déployées, aucune migration ni publication réelle effectuée par l’agent. Le correctif de normalisation et d’extension existant est conservé.

La commande CLI réconcilie exclusivement `CREATION_DIVERGENTE:debutAbon` ou `CREATION_DIVERGENTE:finAbon` sur une création joueur-équipe retrouvée par son marqueur unique. Elle exige un préfixe entièrement appliqué, les registres et preuves intacts, des étapes suivantes sans preuve, et des dates exactement équivalentes selon la normalisation existante. L'équipe et les identités du préfixe peuvent avoir été créées et marquées, ou sélectionnées explicitement dans le plan. Les associations déjà appliquées peuvent également être préexistantes. L'abonnement cible doit toujours être une création marquée ; sa réutilisation sans marqueur, les extensions de périodes pendant la réconciliation, les autres diagnostics et les réparations multiples sont refusés. Un refus doit être investigué, jamais contourné par UPDATE/DELETE manuel des journaux.

### Équipe Legacy préexistante

Le moteur ordinaire conserve pour une équipe sélectionnée (`CreerEquipe=false`) : l'identifiant explicite de destination dans le plan, les paramètres et leur empreinte dans la sous-opération `equipe`, son état `appliquee` et son `legacyId`, ainsi que le registre `sync_publication_cles` liant la clé technique à cet identifiant et à l'empreinte du nom demandé. `preuveJson=NULL` et l'absence de marqueur dans `TableEquipe` sont normaux. Aucune preuve de création ne doit être inventée.

La réconciliation utilise cet identifiant explicite, contrôle l'existence de l'équipe, le registre et ses empreintes, la concordance avec l'autorisation et la sous-opération durable, puis la validité actuelle de la destination ligue/saison. Pour une création demandée, la résolution par marqueur reste obligatoire. Un marqueur correspondant présent est toujours vérifié par le résolveur ordinaire.

L'association équipe-ligue appliquée est vérifiée par son identifiant durable, son équipe et sa ligue, l'unicité de la période intersectante, sa permission valide, sa couverture complète de la période demandée, son registre technique et sa preuve exacte (permission et dates). Sa permission historique et une période plus large peuvent être conservées. Le même contrôle s'applique aux associations joueur-équipe déjà appliquées ; les identités sélectionnées utilisent leur identifiant explicite et leur registre durable. Aucun effet du préfixe ne peut nécessiter une reconstruction de registre. Seul le registre manquant de la création cible peut être reconstruit après toutes les vérifications.

## Préparation par le propriétaire

1. Faire approuver et installer le code selon votre procédure habituelle, incluant le correctif existant de normalisation. Ce mandat n’autorise pas son déploiement.
2. Prévoir une fenêtre opérateur : `LOCK TABLES` bloque les écritures Legacy concurrentes pendant la vérification. Sauvegarder les journaux et les lignes concernées avec votre outil habituel.
3. Sur la connexion Legacy choisie explicitement, exécuter `test/sql/publication_t112_diagnostic_select.sql`. Vérifier la base, l’instance `legacy-principal`, la clé exacte, l’empreinte recalculée, le diagnostic, le plan, le contexte et l’ordre des sous-opérations. L’UUID fourni est présumé être la clé Legacy ; si ce n’est pas le cas, obtenir la clé exacte auprès du propriétaire Backend avant de poursuivre.
4. Inspecter les tables de journaux avec `SHOW CREATE TABLE`. Elles doivent être InnoDB. Appliquer manuellement, une seule fois, `test/sql/publication_reconciliation_migration.sql`, sans `--force`, puis vérifier `SHOW CREATE TABLE sync_publication_reconciliations`. Si la table existe, comparer sa définition ; ne pas la recréer ni la vider.
5. Obtenir du propriétaire Backend la commande originale contenant `cleIdempotence`, `empreinte` et la chaîne `planJson` exacte ; la conserver dans `commande-originale.json`. Ne pas recalculer une nouvelle commande, révision ou clé. Si le Backend ne peut plus fournir la commande, le SELECT suivant permet de reconstruire son enveloppe à partir des octets durables ; le propriétaire doit en vérifier la concordance avec le plan attendu avant d’autoriser la reprise.

```sql
SELECT JSON_OBJECT(
 'cleIdempotence', CONVERT(cleIdempotence USING utf8mb4),
 'empreinte', empreinte,
 'planJson', CONVERT(planJson USING utf8mb4))
FROM sync_publication_operations
WHERE instance='legacy-principal'
 AND cleIdempotence='76875624-106b-4535-b0ee-8c0c4bce42c2';
```

Exporter **uniquement la valeur JSON**, sans en-tête ni échappement supplémentaire du client SQL. Avec le client mysql utiliser `--batch --raw --skip-column-names` et rediriger vers le fichier. Ne pas éditer le contenu de `planJson`.

## Autorisation explicite

Le SELECT suivant prépare l’autorisation pour les identifiants confirmés. Remplacer le nom de l’opérateur et le motif par votre identité et votre référence d’intervention. Exporter uniquement le JSON dans `autorisation.json`, avec les mêmes options brutes. Vérifier qu’il y a exactement une ligne ; zéro ou plusieurs lignes interdisent l’exécution. Relire le contexte et `sousOperation` avant de poursuivre. Le contexte est comparé octet par octet, pas resérialisé.

```sql
SELECT JSON_OBJECT(
 'decision', 'reconcilier-dates-equivalentes',
 'operateur', 'NOM DU PROPRIETAIRE',
 'motif', 'T112 : équivalence de précision des dates, référence intervention A COMPLETER',
 'contexteJson', CONVERT(o.contexteJson USING utf8mb4),
 'sousOperation', CONVERT(s.cleSousOperation USING utf8mb4),
 'equipeId', 1969, 'equipeLigueId', 2352,
 'identiteId', 16085, 'abonnementId', 15665)
FROM sync_publication_operations o
JOIN sync_publication_sous_operations s ON s.operationId=o.operationId
WHERE o.instance='legacy-principal'
 AND o.cleIdempotence='76875624-106b-4535-b0ee-8c0c4bce42c2'
 AND o.etat='conflit' AND s.etat='conflit' AND s.type='joueur-equipe';
```

Les dates attendues sont `2026-10-16 08:00:00.000000` et `2027-10-07 08:00:00.000000`, face aux mêmes secondes sans fraction dans MySQL. Le moteur vérifie aussi identité, équipe, permission, marqueur, empreintes, preuves appliquées et contexte courant. Il ne réinsère ni ne modifie aucun abonnement ni aucune identité.

## Exécution et reprise

Dans le répertoire du code approuvé, avec l’environnement PHP/les secrets habituels de **la destination vérifiée** (la connexion provient de `scriptsphp/defenvvar.php`), exécuter :

```sh
php scriptsphp/reconcilier-publication-dates.php commande-originale.json autorisation.json
```

Code de sortie 0 et `etat=reconciliee` : la décision, le diagnostic historique et la preuve sont enregistrés dans `sync_publication_reconciliations`, le registre manquant est reconstruit et l’opération est préparée pour reprise. Les écritures de journaux sont atomiques InnoDB sous verrou ; le diagnostic d’origine n’est pas effacé. Un nouvel appel de réconciliation d’une opération déjà libérée est refusé : vérifier son état puis reprendre la commande normale.

Tout autre code : arrêter et conserver la sortie. Aucun refus métier ne modifie les journaux. En cas d’erreur de stockage ou d’arrêt, relire les journaux ; une perte système avec durabilité relâchée nécessite une nouvelle analyse opérateur. Ne jamais forcer un état.

Consulter ensuite les preuves :

```sql
SELECT r.reconciliationId, r.creeLe, CONVERT(r.decisionJson USING utf8mb4)
FROM sync_publication_reconciliations r
JOIN sync_publication_operations o ON o.operationId=r.operationId
WHERE o.instance='legacy-principal'
 AND o.cleIdempotence='76875624-106b-4535-b0ee-8c0c4bce42c2'
ORDER BY r.reconciliationId;
```

Demander au propriétaire Backend de relancer sa publication avec **la même clé et le même plan**. Si vous assurez vous-même l’appel direct autorisé, renvoyer l’enveloppe originale sur l’endpoint habituel avec son authentification serveur :

```sh
curl --fail-with-body -H "Authorization: Bearer $LEGACY_MATCH_ACTIF_TOKEN" \
  -H 'Content-Type: application/json' --data-binary @commande-originale.json \
  "$URL_PUBLICATION_EQUIPE"
```

`URL_PUBLICATION_EQUIPE` doit désigner la destination déjà vérifiée, chemin `/api/sync/publication-equipe.php`. Ne pas afficher ni partager le jeton. Attendre HTTP 200, `Termine=true`, `EquipeId=1969`, et l’entrée du joueur `LegacyId=16085`, `InscriptionId=15665`. En cas de 409, arrêter et analyser le nouveau diagnostic. Le GET habituel avec la même clé/empreinte retrouve le reçu si la réponse est perdue.

Relancer les SELECT du diagnostic, vérifier le reçu durable et l’unicité de la ligne portant le marqueur attendu de `16085:1969:105:667`. Ne pas remplacer l’abonnement 15665. Conserver les deux fichiers d’entrée, les sorties et l’audit selon votre procédure d’exploitation.

## Validation locale

```sh
python test/unit/publication_v2_mariadb_test.py
python test/unit/publication_v2_mariadb_test.py --image percona:5.7.44-48
```

Images locales requises, aucun téléchargement automatique. Le lanceur ne contacte aucune base déployée. Les nouveaux cas de `publication_reconciliation_sql_test.php` simulent l’ancien échec après insertion et avant registre ; ils vérifient les refus sans écriture, le reçu final idempotent et l’absence de doublons.

Validation exécutée le 30 novembre 2026 : MariaDB 10.6.28, tables métier MyISAM et journaux InnoDB, 330 vérifications SQL/HTTP réussies, puis 55 + 13 + 31 vérifications PHP de régression réussies. Aucune vérification de production effectuée.

### Validation Percona exacte — 30 novembre 2026

Commande exécutée avec succès, code de sortie 0 :

```sh
python test/unit/publication_v2_mariadb_test.py --image percona:5.7.44-48
```

Résultats : **330 vérifications SQL/HTTP + 55 + 13 + 31 vérifications PHP = 429 réussites**, aucun échec du passage final. Aucun changement du code métier, du lanceur ou des tests n’a été nécessaire pour cette validation.

Le serveur SQL retourne exactement `5.7.44-48`. Le binaire confirme `Percona Server (GPL), Release 48, Revision 497f936a373`, Linux x86_64. Paramètres constatés : `sql_mode=NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`, `innodb_page_size=16384`, `innodb_flush_log_at_trx_commit=2`. La suite vérifie les tables métier MyISAM et les journaux InnoDB ; elle utilise des données synthétiques, sans accès aux bases déployées, sans port publié ni réseau extérieur pour les conteneurs de test.

Le scénario de réconciliation est inclus dans les 330 vérifications : identité déjà créée, abonnement déjà inséré puis interruption avant registre, contexte saison `DATETIME(6)` face à un abonnement `DATETIME(0)`, reconstitution du conflit historique `CREATION_DIVERGENTE:debutAbon` dans la fixture uniquement, refus de reprise automatique, autorisation opérateur, reconstruction de preuve/registre, reprise de l’enveloppe originale jusqu’au reçu final et répétition idempotente sans doublon d’identité ni d’abonnement. Les divergences d’identité, permission, marqueur, début/fin, équipe, preuve appliquée, contexte, plan et décision sont refusées sans mutation des journaux. Une interruption avant COMMIT annule ensemble la réparation et l’audit. Le diagnostic historique et la décision explicite sont contrôlés.

Provenance de l’environnement : le tag `percona:5.7.44-48` était absent localement et le téléchargement depuis `library/percona` retournait `not found`. La version a été obtenue depuis le [dépôt officiel documenté par Percona](https://docs.percona.com/percona-server/5.7/installation/docker.html), sous `percona/percona-server:5.7.44-48`, puis exposée sous l’alias local attendu par le lanceur. Empreinte du manifeste officiel : `sha256:b973fc67a6a8ade0a2b90d8beb689a51c5bc9e5dfd4631c0e9046542e59b37eb`.

Incidents préparatoires résolus : arrêt de Docker pendant le téléchargement (`unexpected EOF`), puis extraction locale défectueuse (utilisateur `mysql` absent, `/bin/bash` inexécutable, fichiers extraits vides). Les archives des couches contenaient pourtant les fichiers valides. Les dix empreintes non compressées ont été vérifiées contre la configuration officielle. Les couches ont été réimportées avec pour seule modification l’ajout du répertoire vide `/validation-percona-locale` dans la couche de base, afin de forcer une nouvelle extraction sans réutiliser le cache défectueux. Aucun exécutable ou fichier de configuration Percona n’a été modifié. Identifiant de l’image locale utilisée pour le passage réussi : `sha256:60ddbe78e483b4fd9dbbc3828bd1f826459e98bea8fe55e992f031d248ed909b`. La version réelle a été vérifiée avant les tests puis par le lanceur lui-même.

Cette validation confirme le fonctionnement sur la version SQL cible dans la fixture isolée ; elle ne constitue pas une vérification de l’installation Legacy déployée. Aucun commit, push, déploiement ou contact avec les systèmes déployés.

### Correctif de réutilisation — validation du 30 novembre 2026

Suite complète réexécutée après le correctif avec
`python test/unit/publication_v2_mariadb_test.py --image percona:5.7.44-48` :
**439 vérifications SQL/HTTP + 55 + 13 + 31 vérifications PHP = 538 réussites**, code de sortie 0.
Version retournée : `5.7.44-48`, tables métier MyISAM et journaux InnoDB,
`sql_mode=NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`, `innodb_page_size=16384`,
`innodb_flush_log_at_trx_commit=2`. Même image locale que la validation précédente.

Trois scénarios complets couvrent désormais l'équipe créée, l'équipe préexistante,
puis un préfixe comprenant également une identité et un abonnement joueur-équipe
préexistants sans marqueur, avec permission historique et période plus large.
Le deuxième reproduit la clé `76875624-106b-4535-b0ee-8c0c4bce42c2`, l'équipe `1969`,
l'association `2352`, l'identité créée `16085`, l'abonnement créé `15665`, la
destination ligue `105` / saison `667` et les dates indiquées ci-dessus. L'instance
reste volontairement `fixture-locale` ; aucun accès à la destination déployée.

Chaque scénario passe par l'interruption après insertion, le conflit historique,
les refus sans mutation, l'annulation atomique avant COMMIT, la réconciliation,
la reprise et le reçu idempotent, sans doublon dans les quatre tables métier.
La réconciliation seule laisse les quatre tables métier identiques. Les cas de
réutilisation vérifient en plus les refus pour identifiant d'équipe durable
divergent, registre divergent ou absent, empreinte divergente, preuve
d'association absente, permission modifiée, mauvaise ligue, période modifiée
et association multiple. Les protections antérieures restent exercées dans les
trois scénarios. `git diff --check` réussit. Aucun commit, push ou déploiement.
