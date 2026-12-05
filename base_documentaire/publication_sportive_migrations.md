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

## Intégration au processus existant : écart identifié

`deploiement/deploy-prod.sh` effectue transfert, smoke tests, rapport et historique ;
il **ne contient aucune étape SQL**. Son mode `--dry-run` appelle également les
smoke tests réseau : il ne doit pas être exécuté pour cette préparation sans accès
déployé. `scriptTransfert.sh`, mode controlled, transfère `api/` et `scriptsphp/`,
mais **pas `db/` ni `outils/`**. Un transfert habituel seul ne peut donc pas installer
ces migrations. Ce serait incorrect de prétendre le raccordement déjà effectué.

Le registre canonique attribue la stratégie de déploiement et IaC à agent-ci-cd /
infrastructure. Les scripts de déploiement n’ont pas été modifiés. Le
[prompt de relais CI/CD](relais_ci_cd_migrations_sportives.md) demande d’intégrer
ce point d’entrée une seule fois dans la phase de migration normale, de transporter
les ressources nécessaires par le canal administré et de conserver les simulations
sans aucun DDL ni contact réseau. Cette intégration relève du pipeline, pas d’une
activation manuelle par match ou par administrateur.

Ordre attendu lors d’une future livraison autorisée : sauvegarde/fenêtre habituelles,
acheminement du lot de migration, installation v1 puis v2, validation SQL, promotion
des fichiers PHP correspondants, contrôle de capacité, puis utilisation Backend v2.
Les anciens PHP restent compatibles avec les ajouts de schéma avant promotion.
Dès le schéma installé et le nouveau code en place, v2 est disponible sans variable.

Les contrôles postmigration vérifient les tables/index, la présence des couples
4/1, 4/3, 4/4, 4/10, 4/27 dans le catalogue natif et la capacité du contexte hockey
2026–2027. Une absence native est un écart de catalogue précis à traiter techniquement,
pas un motif pour inventer une valeur ou demander un souscode à un usager.

## Reprise et retour de code

Reprendre le lanceur après interruption ; il détecte les éléments déjà installés.
Ne pas supprimer les journaux ni les faits officiels pour réinstaller. Le retour
au code v1 conserve les tables/colonnes additives et les données v2 ; les anciennes
routes restent utilisables mais ne projettent pas les faits officiels. Ne jamais
supprimer ces faits au prétexte d’un rollback de fichiers.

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
