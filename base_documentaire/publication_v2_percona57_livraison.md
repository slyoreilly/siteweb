# Livraison Legacy v2 — Percona 5.7, 28 novembre 2026

Adaptations locales finalisées dans le seul dépôt Legacy. Aucun commit, push,
déploiement, accès à une base déployée ou recherche de secrets. Le protocole v2
est conservé ; les tables historiques restent MyISAM, les journaux InnoDB.
Le writer déployé reste bloqué. Cette livraison prépare une migration manuelle ;
elle n'autorise aucune publication réelle.

## État des preuves

| Nature | Conclusion |
| --- | --- |
| Confirmé par le propriétaire | Percona Server 5.7.44-48 ; pages 16384 ; Barracuda ; DYNAMIC ; file_per_table et large_prefix ON ; flush_log_at_trx_commit=2 ; mode NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION ; schéma des 40 colonnes, PK INT signées, index et moteurs communiqués ; aucun trigger visible avec le compte utilisé |
| Démontré dans le code | Sept DDL compatibles avec les caractéristiques connues de MySQL 5.7 ; marqueur BINARY(32) nullable dans chacun des quatre INSERT ; contrôles stricts de marqueur/index ; contexte avant effets ; reprises déterministes ; affiliations multiples préservées ; pas de writer activable par configuration en contexte déployé |
| Tests exécutés ici | MariaDB 10.6.28, PHP 8.3, MyISAM/InnoDB, pages 16384, flush=2 et mode global communiqué ; suite SQL/HTTP, régressions PHP et SQLite ; aucun téléchargement |
| Non vérifié | Exécution Percona 5.7 exacte (image absente), crash système, coupure électrique, corruption MyISAM, collations et comptes réels, fichiers 16/95, visibilité exhaustive des triggers, performances et chaîne Backend déployée |

La compatibilité documentaire et les tests MariaDB ne sont pas une preuve
d'exécution Percona. La version et le schéma déjà confirmés ne sont pas redemandés.

## Fichiers de cette mission

L'arbre contenait déjà les travaux v2 non commités à l'arrivée. Ils ont été
conservés. Les fichiers effectivement retouchés ou ajoutés pour cette mission sont :

| Fichier | Modification |
| --- | --- |
| `api/lib/publication_moteur.php` | NO_ENGINE_SUBSTITUTION en session ; contrôle du type BINARY(32) NULL et d'un UNIQUE complet non préfixé avant effet ; logo blanc ; commentaire explicite sur 404 après perte de journal |
| `test/sql/publication_v2_migration_proposee.sql` | Sept instructions conservées, préconditions Percona et sessions précisées ; aucune conversion ni migration automatique |
| `test/sql/publication_v2_verifications.sql` | Variables Percona de durabilité, file_per_table, comptes avant migration, moteurs auxiliaires et anomalies NULL |
| `test/sql/publication_v2_apres_migration.sql` | Conformité des quatre marqueurs/index complets, composants de l'index de 832 octets, expression STORED, FK et orphelins |
| `test/unit/publication_v2_mariadb_test.py` | Mode serveur confirmé et flush=2 dans le conteneur jetable ; conservation exacte des données/index pendant migration ; option image Percona locale, version exacte contrôlée, sans téléchargement |
| `test/unit/publication_v2_sql_test.php` | Session, JSON_OBJECT, STORED/UNIQUE, FK, logo, pertes logiques de journaux, ancien POST, refus de préfixe |
| `base_documentaire/publication_v2_deploiement.md` | Procédure et matrice métier actualisées, scénarios de durabilité, reprise conditionnée au type de panne, commandes clone et lectures propriétaire |
| `base_documentaire/publication_legacy_v2_livraison.md` | Renvoi vers ce bilan, version désormais connue et limites de 404 corrigées |
| `base_documentaire/publication_v2_percona57_livraison.md` | Présent dossier de livraison |

## Migrations finales proposées

Le script [publication_v2_migration_proposee.sql](../test/sql/publication_v2_migration_proposee.sql)
contient exactement quatre ALTER TABLE et trois CREATE TABLE :

1. `TableEquipe` : ajout BINARY(32) NULL et UNIQUE complet.
2. `TableJoueur` : même ajout.
3. `abonEquipeLigue` : même ajout.
4. `abonJoueurEquipe` : même ajout.
5. `sync_publication_operations` : InnoDB/DYNAMIC, clé binaire instance/commande de 320+512=832 octets.
6. `sync_publication_cles` : InnoDB/DYNAMIC, ID métier INT signé, CASE STORED nullable, index inverse UNIQUE par instance pour les seules identités.
7. `sync_publication_sous_operations` : InnoDB/DYNAMIC, ID métier/inscription INT signés, FK interne entre BIGINT UNSIGNED identiques.

Avec les paramètres fournis, la limite InnoDB de 3072 octets permet 832 ;
plusieurs NULL sont permis dans les marqueurs UNIQUE historiques. Les PK,
index existants et inscriptions historiques sont conservés. Les expressions,
TIMESTAMP(6), JSON_OBJECT, UNHEX et `<=>` n'exigent pas MySQL 8.
Les types déjà proposés étaient adaptés : aucune réécriture artificielle du DDL
n'est nécessaire. L'exécution manuelle reste instruction par instruction, sans
`--force` ni `IF NOT EXISTS`, avec contrôle des avertissements et SHOW CREATE.

Avant : [publication_v2_verifications.sql](../test/sql/publication_v2_verifications.sql).
Après : même script puis [publication_v2_apres_migration.sql](../test/sql/publication_v2_apres_migration.sql).
Ces deux fichiers ne contiennent que des lectures ; les résultats attendus et
la reprise d'un DDL partiel figurent dans la procédure. Aucun script ne lance
automatiquement les modifications sur une cible déployée.

## Résultats locaux

Commande principale : `python test/unit/publication_v2_mariadb_test.py`.

- **251 vérifications SQL/HTTP réussies**, serveur `10.6.28-MariaDB-ubu2204`,
  pages 16384, `innodb_flush_log_at_trx_commit=2`,
  `sql_mode=NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`.
- Sept étapes appliquées ; données, PK et index historiques comparés avant/après.
  Scripts SQL avant/après exécutés sur la fixture migrée ; nouvelle application
  intégrale refusée avec 1060, sans étape ignorée silencieusement.
- **59 vérifications destinataire**, **13 vérifications PHP de lecture**,
  **31 scénarios PHP de recherche** réussis dans le lanceur isolé.
- **8 tests SQLite exacts et 9 tests SQLite de recherche** réussis par
  exécution directe des deux scripts `publication_*_sql_test.py` concernés.
- `git diff --check` sans erreur d'espacement sur les fichiers suivis.

Les créations, réutilisations, affiliations multiples, permissions 30, absences,
champs obligatoires, interruptions PHP après effets, résultats partiels, reçus,
répétitions, concurrence et refus d'écriture sans capacité locale sont couverts.
La colonne générée est effectivement calculée, son UNIQUE rejette 1062 et la FK
rejette un orphelin avec 1452. Un index unique préfixé est refusé avant effet.

Deux pertes **logiques** de journaux sont injectées exclusivement dans la fixture :
contexte conservé et étapes/registre effacés → reprise sans doublon ; contexte
effacé après UPDATE survivant → GET 404 puis POST original refusé par révision.
Ces suppressions ne reproduisent pas la récupération physique d'un serveur.
Les conteneurs créés par le lanceur sont arrêtés et supprimés dans finally.

## Durabilité et conventions

Avec 2, le lien commande/empreinte/contexte peut disparaître alors qu'un effet
MyISAM subsiste. Le marqueur UNIQUE identifie et déduplique une création intacte
portant le même marqueur ; il ne reconstitue ni le plan perdu, ni l'état avant
UPDATE, ni un reçu perdu. La durabilité absolue n'est garantie ni lors d'une panne
électrique ni lors d'une corruption MyISAM. Après une panne système : gel et
réconciliation opérateur, aucun renvoi automatique fondé sur un GET 404.
Les cinq scénarios et les mesures d'exploitation sont détaillés dans
[la procédure](publication_v2_deploiement.md).

Les conventions historiques sont conservées : équipe active, ficId=16 ; joueur
0/A/aucune, taille/poids/année=0, ville vide, fichiers 95, proprio=0, références
exclusives NULL ; prénom/nom du plan sans décomposition ; permissions 30 et dates
officielles de saison ; aucune autre affiliation modifiée.
Le choix proposé `logo=blanc` évite l'icône couleur inexistante produite par une
chaîne vide. `sexe=''` conserve l'inconnu ; le formulaire ancien m/f ne doit pas
enregistrer aveuglément les profils du pilote. Une année 0 peut s'afficher telle
quelle. Aucun champ ajouté à SyncUp, aucune naissance ou sexe inventé.

## Conditions du premier déploiement et décisions restantes

La migration seule et l'activation du writer sont deux étapes distinctes.
Avant migration : mandat séparé, fenêtre avec tous writers suspendus, dump
cohérent MyISAM/InnoDB avec verrou global, restauration réellement testée,
répétition sur clone Percona 5.7.44-48 et comptes/privilèges vérifiés ; puis sept
DDL manuels, comparaison avant/après, GET de lecture validés et POST toujours
bloqués. `--single-transaction` ne garantit pas la cohérence MyISAM.

Avant toute levée du blocage, le propriétaire doit approuver :

- Les conventions proposées et les limites des profils historiques, après
  vérification visuelle des images 16/95 et des permissions de création 30.
- La politique d'exploitation avec 2 : archivage indépendant des commandes/reçus,
  maintenance exclusive et réconciliation obligatoire après panne système ; ou
  une mesure renforçant la persistance InnoDB validée dans un mandat distinct.
- La ligue/saison et la commande pilote, la fenêtre de maintenance et le changement
  de code d'activation distinct, après validation du circuit Backend dans son périmètre.

Aucune nouvelle décision stratégique v1/v2 ni conversion générale n'est requise.
La politique Percona par session dépend d'une variable encore inconnue ; aucun
paramètre global n'est modifié. Les commandes SQL exactes en lecture seule pour
ce point et les fichiers 16/95 sont fournies à la fin de la procédure.

Sources de compatibilité : [manuel MySQL 5.7 archivé](https://downloads.mysql.com/docs/refman-5.7-en.pdf)
et [documentation Percona 5.7 sur la durabilité par session](https://docs.percona.com/percona-server/5.7/scalability/innodb_io.html).
