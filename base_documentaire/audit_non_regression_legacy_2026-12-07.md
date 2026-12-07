# Audit local de non-régression Legacy — 7 décembre 2026

## Verdict et décision de déploiement

**La compatibilité des écritures historiques avec le seul ajout SQL est favorable dans les sources examinées, mais la transparence complète est réfutée. Le déploiement des nouveaux writers sportifs doit rester suspendu tant que les risques élevés de coexistence ci-dessous ne sont pas traités ou explicitement acceptés avec une limitation vérifiable du périmètre.**

Aucune insertion applicative active dans `TableEvenement0` sans liste de colonnes n'a été identifiée. Les ajouts de buts, passes et pénalités synthétiques, leur correction, leur lecture et leur association vidéo produisent les mêmes résultats métier avant/après les deux migrations. Plusieurs endpoints historiques exposent toutefois désormais `publicationSportiveCle`, même si sa valeur reste NULL. Le catalogue enrichi change immédiatement les options mobiles et révèle une couverture incomplète de l'ETL.

Après activation de la publication, les suppressions, recréations et corrections historiques peuvent invalider un journal sportif sans le mettre à jour. Le moteur retourne un reçu déjà appliqué sans relire la cible. Ce comportement est distinct d'une erreur de largeur SQL : préserver la colonne lors d'un UPDATE ne suffit pas à préserver la cohérence métier.

**Aucun incident critique de production n'est établi par cet audit exclusivement local.** La version effectivement déployée, le DDL complet, les données et les jobs actifs ne sont pas connus. L'absence de défaut critique identifié ne constitue pas une certification de production. Le succès des migrations et la correction du souscode 2 sont des faits fournis par le demandeur, non vérifiés à distance.

## Mandat, gouvernance et état de départ

Le registre a été lu à son emplacement réel : `C:\Donnees\source\repos\syncstats-system\AGENTS_REGISTRY.md`, ainsi que `canonique/FRONTIERES_AUTORITE_AGENTS.md` et `PIPELINE_AGENT_ROLES.md`. Le chemin relatif `syncstats-system/AGENTS_REGISTRY.md` n'existe pas sous site-web. Le rôle utilisé est Diagnostic/Revue : observation inter-domaines permise, aucune écriture dans les dépôts voisins.

Référence locale : branche `develop`, HEAD `4e31a1ef2efa798a99f5eb17b25c7fa0949336e6`, 5 décembre 2026. Aucun changement de branche. Les modifications initiales de `base_documentaire/publication_sportive_migrations.md` et de trois fichiers de déploiement, ainsi que les fichiers non suivis de catalogue/déploiement/tests, ont été préservés. Les seules écritures de ce mandat sont ce rapport et ses annexes d'analyse.

Aucun commit, push, déploiement, accès à un serveur, une API ou une base déployés. Aucun téléchargement. Aucun script d'administration ou de déploiement exécuté. Les seuls serveurs SQL lancés utilisent des répertoires temporaires neufs, un port libre, un mot de passe de fixture et une écoute `127.0.0.1`, puis sont arrêtés. Les migrations existantes ont été exécutées uniquement dans ces bases synthétiques autorisées pour l'expérience ; aucune migration nouvelle n'a été créée.

## Périmètre et méthode

### Inventaire des références

Recherche `rg --json --hidden -i 'TableEvenement|EventTypeDetail|\$tableEvent\b'` sur les dossiers locaux sous `C:\Donnees\source\repos`, avec exclusion de `.git`, dépendances `node_modules/vendor`, sorties `build/dist/bin/obj`, journaux et sourcemaps. Le nom sans suffixe permet aussi de retrouver la famille de tables et les constantes mobiles. Les commentaires, fichiers de test, copies `.old`, `.orig`, `~`, SQL et documentation sont conservés, sans présumer leur exécution. Le journal d'erreurs de cette recherche est vide.

| Mesure reproductible | Résultat |
| --- | ---: |
| Lignes de correspondance, ensemble des dépôts | 1 613 |
| Occurrences lexicales sur ces lignes | 1 994 |
| Fichiers correspondants | 294 |
| Lignes de correspondance dans site-web | 884 |
| Occurrences lexicales dans site-web | 1 062 |
| Fichiers correspondants dans site-web | 180 |
| Fichiers site-web du relevé SQL complété des accès génériques | 102 |
| Amorces SQL candidates relevées et annotées | 463 |
| Répartition de ces amorces | 287 SELECT ; 102 INSERT INTO ; 41 DELETE FROM ; 33 UPDATE |
| Amorces dans des commentaires PHP, reconnues par `token_get_all` | 52 |

**Ces 463 amorces ne sont pas 463 requêtes SQL distinctes ni 463 chemins exécutés.** Le relevé conserve sous-requêtes, texte d'erreur, commentaires et fixtures. Certaines écritures SQL construites en plusieurs fragments sont analysées séparément ci-dessous. Le nombre de requêtes différentes possibles à l'exécution des endpoints génériques est indéterminé. Cette distinction évite un décompte artificiellement précis.

Recherches complémentaires globales : `INSERT [IGNORE]`, `REPLACE`, `VALUES` sans liste, `INSERT ... SELECT`, `LOAD DATA`, `OUTFILE`, `TRUNCATE`, routines/vues/triggers, tables paramétrées, variables de tables, concaténations, `fetch_row`, indices numériques, `list`, `num_fields`, `fetch_field`, `array_values`, boucles de colonnes, `fputcsv`, sérialisation de lignes complètes et références aux nouvelles tables. Les chemins génériques absents de la recherche littérale ont été ajoutés au relevé : `getGenerique`, `monreste`, `getEvaluation`, `setCalendrier` et variantes intranet.

Les résultats détaillés, chemins et lignes sont conservés dans :

- [Inventaire de toutes les correspondances](audit_legacy_2026-12-07/inventaire_references.md), [données JSON](audit_legacy_2026-12-07/references.json).
- [Revue des 463 amorces SQL avec extraits et qualification](audit_legacy_2026-12-07/revue_sql.md), [données SQL](audit_legacy_2026-12-07/candidats_sql.json).
- [Empreintes de 182 sources site-web](audit_legacy_2026-12-07/empreintes_sources.json).
- [Résultats expérimentaux bruts](audit_legacy_2026-12-07/resultats_experimentaux.json).
- Scripts d'analyse reproductibles : [inventorier.py](audit_legacy_2026-12-07/inventorier.py), [documenter_inventaire.py](audit_legacy_2026-12-07/documenter_inventaire.py), [experimenter.py](audit_legacy_2026-12-07/experimenter.py). Ces utilitaires documentaires ne modifient pas le code applicatif.

Un second scan site-web `rg --no-ignore --hidden` sur les extensions PHP, SQL, JS, HTML, shell, Python, PowerShell et YAML a neutralisé les exclusions Git : 168 fichiers correspondants, sans source opérationnelle supplémentaire par rapport à l'inventaire initial ; les trois utilitaires de cet audit sont les seuls ajouts. Ce contrôle couvre notamment l'éventuel dump SQL ignoré et les dossiers de sauvegarde s'ils sont présents dans ces extensions. [Liste complémentaire](audit_legacy_2026-12-07/fichiers_sans_exclusion_git.txt). Les exclusions de dépendances restent explicites ; les configurations sensibles ne sont pas reproduites dans les annexes.

### Dépôts voisins et accès indirects

| Dépôt | Lignes trouvées | Conclusion sur l'accès Legacy |
| --- | ---: | --- |
| site-web | 884 | API PHP, scripts serveur, statistiques, administration, JavaScript, SyncBoard, synchronisation et anciennes copies ; principal writer direct. |
| syncstatsdataservice | 171 | Lecteur direct MySQL réel : EF historique et ETL Linux. |
| syncstatsref | 311 | Consommateur HTTP des endpoints Legacy et du catalogue ; les constantes `TableEvenement` décrivent aussi la base mobile, pas une preuve d'accès MySQL direct. |
| plateformeweb | 201 | Modèles et services du schéma moderne `EventTypeDetails` ; références de catalogue, pas de writer `TableEvenement0` identifié. |
| backend | 14 | Contrats et scripts de recette de publication HTTP ; aucun writer MySQL direct identifié par ces recherches. Scripts de recette non exécutés. |
| synccam2 | 4 | Constantes de contrat et modèle de découpe ; consommation d'API, pas de SQL direct établi. |
| fileserver | 1 | `scriptserveur/getVideosOrphelins.php:15` définit un alias de table inutilisé dans ses requêtes réelles : faux positif d'accès événement. |
| infraascode | 4 | Alias dans `roles/updates/files/detectAppChange.php:7` et documentation de déploiement ; pas de writer événement démontré. |
| tests | 3 | Cas d'utilisation, pas un writer de production identifié. |
| syncstats-system | 20 | Gouvernance et contrats. |

Les autres dossiers locaux, notamment `syncstatsbd`, `serveurnode`, `SyncCamImport`, `syncup` et `evostats`, n'ont pas produit de correspondance dans le scan défini. Cela ne prouve pas l'absence d'un code généré, ignoré, externe ou d'une connexion configurée hors sources. Aucun dépôt absent localement n'a été téléchargé.

L'ETL Linux lit une projection explicite à `syncstatsdataservice/src/SyncStatsDataService.Linux/Services/EventSyncService.cs:316`. Le modèle EF historique définit explicitement ses huit colonnes dans `syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/MySQL/Ref.edmx:235–244`, consommées à `Services/EventService.cs:126,142`. Les indices numériques de son reader Linux portent donc sur une projection stable ; la nouvelle colonne ne décale pas ces lectures. Aucun modèle n'a été régénéré.

### Historique susceptible d'être déployé

Deux instantanés ont été interrogés par `git grep` et `git show`, sans checkout : `a47ee66` du 5 décembre avant le commit de migration, et `ddfaf94` du 10 mai 2026. Le premier fournit 702 lignes de références à la famille événement/alias. Les inventaires complets sont dans [historique.md](audit_legacy_2026-12-07/historique.md).

Comparaison complète de dix fichiers critiques dans les deux instantanés : upsert, sync/event, correction but/pénalité, get/set générique, dechargeMatchs_2, syncMatchs2, syncMatchsSB et elimineDoublons. **Les dix contenus sont identiques aux fichiers locaux dans ces deux versions.** Leurs insertions événement identifiées ont toutes une liste de colonnes : [comparaison_historique.json](audit_legacy_2026-12-07/comparaison_historique.json). Ce contrôle élargit la preuve historique ; il n'identifie pas le contenu réellement installé ni toutes les versions antérieures. Les copies `.old`/`~` du répertoire courant sont également conservées dans la revue.

## Risques présents dès les changements SQL et du catalogue

Échelle demandée : Critique = régression potentiellement active en production ; Élevé = perte/incohérence ou fonction importante compromise ; Modéré = comportement secondaire ou dégradation significative ; Faible = effet marginal/théorique. Les modifications secondaires avérées de contrat sont classées Modéré ; une rupture d'un consommateur réellement en service exigerait de réévaluer leur criticité. Une condition non prouvée est indiquée, sans présenter un incident comme observé.

### R1 — Modéré : extension effective des réponses historiques

Occurrences établies pour les lignes d'événement complètes :

| Source | Extrait pertinent | Conséquence et correction minimale proposée |
| --- | --- | --- |
| `scriptsphp/getGenerique.php:14–21,26–30` | `SELECT * FROM $table` ; `$vecMatch[] = $r` ; `json_encode($vecMatch)` | Quand `table=TableEvenement0`, le champ nouveau est transmis dès migration. Définir une projection de sortie pour cette table. |
| `scriptsphp/monreste.php:33,56–57` | `select * from ...` ; `json_encode(mysqli_fetch_object($result))` | GET sans clé sur cette table expose la colonne ; les branches avec `id` générique ne correspondent pas à `event_id`, défaut préexistant. Même projection minimale. |
| `stats2/setMAJBut.php:16,58,63` | `$tabButs = $row` ; `echo stripslashes(json_encode($tabButs))` | Réponse de correction enrichie avec `publicationSportiveCle:null`, puis valeur réelle après publication. Sortie déjà composite avec d'autres echo : ne pas la prétendre auparavant conforme à un contrat JSON strict. Projeter les anciens champs. |
| `stats2/setMAJFus.php:16,37,42` | Même reprise et sérialisation de `$tabButs` | Même effet sur la correction de fusillade ; projection minimale. |

`intranet/scriptsintranet/getGenerique.php:28–39` présente le même mécanisme, mais sélectionne `intrasyncstats` : accès à la table migrée non démontré. `scriptsphp/getEvaluation.php:14–30` a une copie de ce mécanisme, avec `$table` et `$ou` non définis dans le fichier : pas un chemin opérationnel vers cette table établi. Ne pas les compter comme incidents actifs.

Les clients qui ignorent les champs inconnus continuent de fonctionner. Les clients stricts et tout copier-coller de ligne complète doivent être testés ; aucun client strict cassé n'a été identifié dans les sources. La clé n'est pas un secret d'authentification, mais sa diffusion est un changement de contrat. L'API de lecture sportive récente à `api/lib/matchs_lecture_sportive.php:18,147–151` renvoie également les événements entiers ; son exposition dépend de son propre déploiement, pas de celui du writer uniquement.

### R2 — Modéré : nouveau catalogue visible, ordre et sentinelle 0

`api/getEventTypeDetail.php:26–33` fait `SELECT * FROM EventTypeDetail WHERE 1`, ignore le filtre `sportIds` lu plus haut et renvoie toutes les lignes. `syncstatsref/.../adapters/SyncAdapter.kt:1946–1975` désérialise puis insère ces lignes dans Room. `data/EventTypeRepository.kt:113–114` demande tous les détails de code 4 ; `data/EventTypeDetailDao.kt:30–31` n'impose ni sport ni ordre dans ce chemin. `ui/activitematch/ListeMotifsFragment.kt:89–116` affiche la liste reçue avec affichage inversé. Les nouveaux souscodes apparaissent donc au prochain rafraîchissement du référentiel, sans déployer le writer sportif.

Le détail 4/0 porte un identifiant technique positif : ce n'est pas l'absence de détail. Sa sélection peut être enregistrée comme pénalité « Non-défini ». Le contrat PHP accepte correctement `Subcode=0` : `api/upsertEvenements.php:416–431` teste `$detailCode !== null`, et ne rejette pas zéro. C'est un changement de choix métier possible, pas une erreur d'encodage. Recommandation minimale : décider explicitement si la sentinelle doit être sélectionnable ; préserver son souscode, sans renumérotation. Stabiliser le tri par Subcode puis ID et le périmètre sport du consommateur concerné si requis.

Le nombre d'options n'est pas fixé dans ce parcours : `MotifAdapter.getItemCount()` utilise `items.size`. Les formulaires web historiques à `zstats/match.html:2685–2689,2797–2804` et `scripts/constantes.js:493–565` utilisent leur nomenclature statique : leur liste ne s'allonge pas par l'import SQL. Les omissions déjà présentes dans le tableau JS (21,31,34,35,36) ne sont pas introduites par la migration ; les switches PHP et la création web couvrent ces valeurs.

### R3 — Modéré : détail perdu dans certaines projections ETL

L'ETL ne recopie pas le nouveau `EventTypeDetail` MySQL comme source de son catalogue moderne : il possède ses définitions. Dans `syncstatsdataservice/src/SyncStatsDataService.Linux/Services/EventTypeDetailSyncService.cs`, les définitions de code 4 couvrent **33 souscodes**, avec absence de **0,21,34,35,36** ; 31 est bien présent. Dans `EventSyncService.cs:413–421` :

```csharp
eventTypeDetailsBySyncKey.TryGetValue(x.EventTypeDetailSyncKey, out var detailId);
EventTypeDetailID = detailId == 0 ? null : detailId;
```

Si ces détails ne préexistent pas dans la cible moderne, une pénalité désormais sélectionnable peut être projetée avec un détail NULL. L'événement peut subsister mais son motif devient non résolu. Le défaut de couverture existait avant l'import ; l'extension des options peut le rendre plus fréquent immédiatement. Recommandation au propriétaire ETL : compléter les définitions avec les **mêmes couples historiques Code/Subcode**, sans table de traduction, et vérifier la cible moderne isolée. L'état de cette cible n'a pas été consulté.

### R4 — Faible à modéré : coûts MyISAM supplémentaires

La nouvelle colonne et le nouvel index ajoutent des octets et une maintenance d'index même quand les anciens writers fournissent NULL. Plusieurs NULL sont acceptés par l'index unique, ce qui est vérifié localement. L'unicité ne transforme donc pas deux captures historiques NULL en conflit. Les résultats mesurés sont exposés dans la section performances ; ils ne prouvent pas un ralentissement perceptible de production.

## Risques apparaissant avec les nouvelles publications

### R5 — Élevé : suppressions et recréations hors journal, puis faux reçu de rejeu

Les migrations ne créent aucune clé étrangère ni trigger de synchronisation. Une suppression de `TableEvenement0` ne supprime ni ne rend caduc son journal InnoDB. Une insertion historique ultérieure n'inscrit pas de marqueur et peut changer l'EventComId. Le journal conserve son ancien `cibleId` et `etat='appliquee'`. Une vidéo référencée par l'ancien ID peut devenir orpheline ; ceci était déjà possible dans le Legacy, mais la nouvelle publication ajoute une autre référence durable affectée.

Occurrences de suppression à examiner avec leurs recréations explicites (toutes reprises avec extrait complet dans la revue SQL) :

| Sources actives dans le checkout | Lignes de suppression |
| --- | --- |
| `api/sync/event.php` | 114 |
| `api/upsertEvenements.php` | 378 |
| `stats2/setMAJPun.php` | 40 |
| `scriptserveur/elimineDoublons.php` | 78 |
| `scriptsphp/setGenerique.php` | 110 |
| `syncboard/scriptsSB/syncMatchsSB.php` | 84,127,165,187,335 ; 208 est commentée |
| `syncscript/syncMatchs2.php` | 71,126,146,168,318 ; 189 est commentée |
| `syncscript/dechargeMatchs_2.php` | 97,218,377,436,554,866,980 ; 611 est commentée |

Copies historiques : `dechargeMatchs.php.old:66,129,197,224,397` (255 commentée) et `dechargeMatchs_2.php~:100,164,258,336,592` (373 commentée). Leur déploiement ou invocation réelle est inconnu. Les branches `setCalendrier.php:51` et intranet générique n'ont pas une cible Legacy résolue dans le fichier : risque conditionnel, pas writer certain. Le DELETE commenté de `setMAJBut.php:107` n'est pas une suppression active.

Exemple de séquence historique (`syncMatchs2.php:71–78`) :

```php
$qDel = "DELETE FROM {$tableEvent} WHERE chrono=... AND match_event_id=...";
$qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES (...)";
```

Le reçu du nouveau moteur ne vérifie pas que la cible existe encore (`api/lib/publication_sportive.php:145–149`) :

```php
if ($journal['etat'] === 'appliquee') return ['etat' => 'appliquee', 'rejouee' => true,
    'cibleId' => (int)$journal['cibleId']];
```

**Reproduction avec le moteur PHP réel :** une correction de l'événement 3 est appliquée, une suppression SQL historique retire cet événement, puis le rejeu de la même demande retourne `etat=appliquee,rejouee=true,cibleId=3`, alors que `COUNT(*) WHERE event_id=3` vaut 0. Preuve complète dans [mesures.md](audit_legacy_2026-12-07/mesures.md). Ce n'est donc pas seulement une hypothèse de lecture du code.

Recommandation minimale : préserver les IDs lors des corrections ; protéger les événements publiés contre la suppression/recréation non réconciliée ; distinguer un reçu historique d'un état courant vérifié lors du rejeu. Ne pas supprimer automatiquement le journal pour « réparer » : cela pourrait autoriser une seconde création. Les tests doivent couvrir suppression, recréation, et correction intervenue après application.

### R6 — Élevé : mutations historiques qui conservent la clé mais invalident le sens de la publication

L'upsert `api/upsertEvenements.php:670–680` énumère ses huit colonnes et ne réécrit pas `publicationSportiveCle` dans `ON DUPLICATE KEY UPDATE`. L'index nouveau ne change donc pas son comportement sur les lignes NULL. **La clé est préservée**, mais les champs sportifs et l'identité de match peuvent changer sans mise à jour du plan/journal. Même conséquence avec les UPDATE ciblés de `api/sync/event.php:198`, `stats2/setMAJBut.php:65,88,91,104`, `stats2/setMAJPun.php:35`, `stats2/setMAJFus.php:44`, `syncscript/dechargeMatchs_2.php:111,121,460`, `scriptserveur/normaliseUniteSpeciale.php:51`, `scriptsphp/fusionne.php:162`, `scriptsphp/updateEquipeMatch.php:134,150,166` et les modes modif/ecrase de `scriptsphp/setGenerique.php:92,123`.

Les modes génériques parcourent les champs reçus sans filtrer cette nouvelle clé. Un client peut donc aussi la vider, la copier ou l'écraser ; une copie d'une clé non NULL déjà portée par une autre ligne déclenche l'unicité, tandis qu'un effacement vers NULL détruit silencieusement la provenance. Les interfaces web identifiées construisent des objets de champs connus (`zstats/resultats.html:892,915,939`, `zstats/match.html:2002,2228,2236`) : aucune copie effective de cette clé depuis ces interfaces n'est démontrée.

Recommandation minimale : rendre le marqueur non modifiable par les writers génériques et définir le traitement d'une correction historique sur une cible publiée. Ajouter une vérification d'état courant au scénario de rejeu. Une réécriture générale de l'accès SQL n'est pas nécessaire pour fermer ce risque.

### R7 — Élevé si la couverture fonctionnelle attendue est globale : pénalités officielles invisibles aux anciens consommateurs

`sync_penalites_officielles` est un espace d'identifiants distinct, sans capture ni chrono. C'est une séparation explicite du nouveau code. Les sommaires `stats2/sommaire2JSON.php:317`, `api/getMatchEnCours.php:354`, les statistiques `stats2/statsJoueur2JSON.php:92` et les deux ETL événements lisent `TableEvenement0`, pas cette table. Aucune intégration à `sync_penalites_officielles` n'a été trouvée dans `stats2`, `scriptsphp` ou les sources ETL consultées.

Une pénalité officielle nouvellement publiée ne devient donc pas automatiquement une pénalité visible/comptée dans ces parcours. `api/lib/matchs_lecture_sportive.php:177–190` l'expose séparément dans `penalitesOfficielles`. La migration seule, avec table vide, n'a pas cet effet. Recommandation : fixer explicitement les consommateurs qui doivent reconnaître ce groupe avant usage opérationnel, puis y tester une même feuille de match. Ne pas inventer de chrono ni injecter de faux événements de capture pour contourner cette frontière.

Les suppressions de matchs et la fusion de joueurs historiques ne connaissent pas non plus les nouvelles références : `stats2/effaceMatchAVenir.php:19` supprime le match et `scriptsphp/fusionne.php:162` change les événements existants. Le rattachement à `matchLegacyId`, `match_event_id` et `joueur_event_ref` des faits officiels peut devenir orphelin ou obsolète. Aucun CASCADE ne le corrige. Les resets/duplications par les endpoints génériques ont le même risque conditionnel ; aucun parcours dédié de clonage complet d'événements ou d'archivage automatique de cette table n'a été identifié.

### R8 — Modéré : durée des verrous de publication

`api/lib/publication_sportive.php:83–86` prend un verrou WRITE global sur `TableMatch`, `TableEvenement0` et le journal, plus plusieurs verrous READ, pour tout le lot. `UNLOCK TABLES` est dans `finally:135`. Jusqu'à 300 opérations sont acceptées avant ce verrou. Une capture en direct ou un lecteur concurrent attend pendant le traitement du lot, même sur un autre match. Le verrou READ du catalogue diffère également d'une absence de contention avec une maintenance du référentiel.

La migration seule n'active pas ce verrou de lot. L'essai local de contention confirme qu'une lecture attend un verrou WRITE MyISAM ; la latence d'un lot métier de 300 opérations sous charge réelle n'a pas été mesurée. Recommandation minimale : mesurer le lot maximal sur une base isolée représentative et retenir une taille/une fenêtre opérationnelle compatible avec le direct. Pas de refonte de moteur proposée.

## Écritures : résultats négatifs et distinctions nécessaires

Les insertions directes de `api/sync/event.php`, `api/upsertEvenements.php`, corrections `stats2/setMAJ*`, `syncMatchs.php`, `syncscript/syncMatchs.php`, `dechargeMatchs_2`, `syncMatchs2`, `syncMatchsSB` et copies historiques utilisent des listes explicites. Les créations génériques `scriptsphp/setGenerique.php:70,138` et `intranet/scriptsintranet/setGenerique.php:42` construisent aussi une liste à partir des clés reçues. `monreste.php:37` utilise `INSERT ... SET`, compatible avec une colonne non renseignée. Le nouveau moteur construit explicitement ses colonnes à `api/lib/publication_sportive.php:163–169`, même si le nom de table provient du plan.

| Construction recherchée | Conclusion locale |
| --- | --- |
| INSERT applicatif sans liste | Aucun writer actif vers cette table identifié. |
| INSERT IGNORE sans liste | Aucun vers cette table ; l'INSERT IGNORE de l'upsert concerne la table d'idempotence et énumère ses colonnes. |
| REPLACE INTO | Aucun vers cette table identifié. Le `OnConflictStrategy.REPLACE` Room concerne le catalogue mobile, pas MySQL `TableEvenement0`. |
| INSERT ... SELECT * / copie SQL de lignes | Aucun chemin ciblant cette table identifié. Le SQL de catalogue fait une projection explicite vers une autre table. |
| LOAD DATA / import à largeur fixe | Aucun import ciblant cette table identifié dans les sources retenues. Les dumps et jobs hors dépôt restent inconnus. |
| Restaurations/archivage | Pas de restauration événement à largeur fixe identifiée ; `demandeRestoreVideo` concerne les médias. Une restauration externe partielle pourrait néanmoins désynchroniser journal et événements. |
| Routines, vues, triggers SQL | Aucune définition présente dans les sources retenues accédant à cette table identifiée ; objets réellement installés inconnus. |

Les fixtures `test/sql/publication_sportive_fixture.sql:12` et `test/unit/matchs_sportifs_fixture.php:38` contiennent des INSERT positionnels. Elles créent leur propre schéma initial ; elles ne sont pas des preuves de writer historique cassé. Réutiliser la première insertion telle quelle après ajout d'une colonne est bien une erreur 1136, reproduite dans la base synthétique. Cela justifie le contrôle systématique, sans attribuer cet exemple à la production.

## Lectures : consommation réelle des étoiles et positions

Les exceptions de ligne brute sont détaillées en R1. Pour les autres groupes :

| Famille, lignes représentatives (toutes les occurrences en annexe) | Consommation et effet de la colonne |
| --- | --- |
| `api/getMatchEnCours.php:354,467,507` ; `stats2/sommaire2JSON.php:317,428,469` | FETCH_ARRAY puis objets punitions/périodes/fusillades formés avec des clés nommées. Champ nouveau ignoré ; pas de largeur fixe du résultat utilisée dans ces boucles. |
| `scriptsphp/statsMatch.php:45` ; `stats2/stats2JSON.php:70` ; `statsequipes.php:116,235,258,280` | Comptages et projections des champs événement connus ; la clé ne change pas les statistiques Legacy de captures. |
| `scriptsphp/calculeUnMatch.php:112,119,128,151`, versions calculeMatch/2/old, `actualiseMatchs` et `stats2/listeMatchs2JSON` | Accès nommés, nombres de lignes, score et statut ; GameValue lu depuis EventType, pas poids nouvellement importés d'EventTypeDetail. Certaines requêtes GROUP BY larges ont des ambiguïtés préexistantes, sans causalité nouvelle établie. |
| `scriptsphp/getVideos.php:24` ; `getVideosParBut.php:44,104,172` ; `getVideoEtContexte.php:177` | Les données vidéo/sommaire sont reconstruites avec des champs nommés. Les accès numériques `getVideoEtContexte.php:104–112` proviennent d'une sélection vidéo explicite antérieure, pas de l'étoile événement. |
| `stats2/equipe2JSON.php:58`, statsJoueur, joueursDansLigue, meneurs* | Projections et agrégations sur les clés connues. Les tableaux résultants ne reprennent pas automatiquement toutes les colonnes de l'événement. |
| `scriptsphp/matchsDsSaison.php:325` | Étoile événement pour gardiens, puis `match`, `gDom`, `gVis` reconstruits par noms. Les gros SELECT à :168 et Light:162 sont commentés ; les lignes brutes actives renvoyées plus loin portent sur des tables/projections sans étoile événement. |
| dechargeMatchs_2, syncMatchs2, SyncBoard, copies anciennes | `SELECT *` pour détection et contrôles, puis champs connus (event_id, chrono, joueur...). Les fetch_row sur références/max, équipes, match_id, event_id utilisent des projections explicites. |
| `scriptserveur/normaliseReferenceVideos.php:56,104`, normaliseChrono, elimineDoublons | Lecture associative des noms événement/match. Pas de collision nouvelle du nom publicationSportiveCle avec les tables jointes dans les sources disponibles. |
| `syncscript/syncPushTempsCam*.php`, `syncTempsCam*.php` ; `api/getEvenements.php` | Étoiles de requêtes externes sur sous-requêtes à projection explicite. Les branches UNION événement/clip énumèrent leurs colonnes : pas de changement d'arité causé par le nouvel ajout. |
| `api/lib/publication_sportive.php:211,243,160` | Ligne complète nécessaire aux préconditions et à la vérification du plan ; nouvelle colonne volontairement incluse. Un client qui soumet un ancien objet `avant` incomplet reçoit `PRECONDITION_NATIVE_INCOMPLETE` (:272–274), risque futur de contrat si prélecture non rafraîchie. |

Aucune déstructuration positionnelle d'une étoile événement causant une casse active n'a été établie. Dans une jointure `TableEvenement0.*, TableJoueur.*`, les positions numériques de TableJoueur se décalent bien théoriquement d'une place ; les consommateurs examinés emploient les noms. Aucune exportation CSV événement à nombre fixe de champs identifiée. Les viewers `montre_bd*` parcourant les champs ont été recherchés : `stats2/montre_bdsom.php` vise `TableSommaire`, pas la table migrée. Un outil générique ou externe peut néanmoins exposer le champ nouveau.

## Catalogue : nomenclature, valeurs et identifiants

Le catalogue SQL local contient exactement 38 couples 4/0 à 4/37, confirmé par l'expérience sur sa table temporaire. Le souscode 2 est « Cingler/Slashing », conforme à `scripts/constantes.js:502–503`, aux switches PHP et aux constantes Android. Le 0 est « Non-défini/Undefined », sentinelle distincte des 37 motifs nommés. Les variantes orthographiques historiques ne justifient pas une nouvelle numérotation. La documentation locale `catalogue_penalites_legacy_2026-12-06.txt` et les switches ont été utilisés comme preuves de nomenclature, sans rechercher une nomenclature sportive externe.

`Description` contient du JSON `fr/en`. `MotifAdapter.kt:75` demande la clé de langue exacte : les nouvelles données fournissent fr et en, y compris des textes français historiques dans certaines valeurs en. Une autre langue sans repli peut provoquer une exception lors de l'affichage d'une nouvelle option ; c'est une fragilité existante dont l'exposition augmente, non un défaut constaté de données françaises/anglaises. Recommandation minimale conditionnelle : repli vers fr/en dans le consommateur, sans changer les souscodes.

Le SQL d'import local laisse `GameValue`/`PlayerValue` à NULL pour les nouvelles lignes lorsqu'ils existent. `EventTypeDetail.kt:25–26` les déclare nullable ; `ModeGeneriqueFlowRoomViewModel.kt:184` utilise `detail.GameValue?.toInt() ?: typeRoom.GameValue`. Les scores PHP concernés lisent `EventType.GameValue` (`calculeUnMatch.php:119,128`). Aucun recalcul de poids ou de score causé directement par le peuplement n'est établi. Les valeurs préexistantes en base, notamment celles du souscode 2 corrigé, sont inconnues.

Les IDs techniques comptent : `PunitionViewModel.kt:94,152` transmet `EventTypeDetailId`, et `upsertEvenements.php:417` résout le couple à partir de cet ID. L'import local ajoute les couples absents sans réutiliser un ID imposé ; les anciens IDs doivent être préservés. Ne pas supprimer/recréer le catalogue, ne pas traiter l'ID technique comme le souscode. La correction du libellé de 2 sans changement de couple/ID ne réinterprète pas les événements stockés. Les doublons de couple, un SportID erroné, des IDs réattribués ou des caches obsolètes restent des risques conditionnels non vérifiés sur les données déployées.

**Observation expérimentale distincte :** le script non suivi `db/2026-12-06_catalogue_penalites_legacy.sql` échoue dans la fixture Windows MariaDB 10.6.25 avec l'erreur 1100 « Table 'EventTypeDetail' was not locked with LOCK TABLES » lors de PREPARE (:132). Aucune modification du SQL n'a été faite. Les 38 valeurs ont été testées séparément en chargeant uniquement sa partie de données temporaires. Cette incompatibilité locale de script de maintenance ne permet pas de contredire le succès du peuplement rapporté par le demandeur ni d'en déduire une panne applicative. Ne pas réutiliser ce script tel quel dans cet environnement sans diagnostiquer son verrouillage/casse des noms ; aucune nouvelle exécution déployée n'est recommandée par l'audit.

## Intégrité MyISAM/InnoDB et échecs partiels

La migration ne transforme pas TableEvenement0 en table transactionnelle. L'expérience `START TRANSACTION; INSERT événement; INSERT journal; ROLLBACK` laisse **1 événement MyISAM et 0 journal InnoDB**. L'index unique ne remplace pas une atomicité inter-tables. Une panne entre deux instructions historiques but/passes/score peut toujours laisser un match partiel : défaut préexistant, augmenté d'une référence de publication lorsqu'une cible est publiée.

Le nouveau moteur tient compte de cette frontière : connexion dédiée en autocommit (:78–79), journal préparé avant effet (:156), verrou global, comparaison avant/après, marqueur de création et réservation d'IDs, puis état appliqué (:177). Une interruption après préparation peut être reprise avec la même clé ; la modification par un writer historique pendant l'intervalle de reprise peut conduire à `ETAT_DISTANT_MODIFIE_INTERVENTION` (:162), ce qui est une protection attendue et non une corruption silencieuse. La durabilité matérielle/crash de MyISAM ne devient pas celle d'InnoDB ; aucun test de coupure système ou corruption physique n'a été réalisé.

Une fois `appliquee`, la vérification est court-circuitée (R5/R6). Un verrou ne protège pas les opérations après son relâchement. Une sauvegarde/restauration séparée des trois tables, une suppression générique ou une fusion de joueurs peut casser leurs relations logiques. Recommandation minimale : traiter leur restauration de manière cohérente, conserver les IDs et prévoir un diagnostic d'orphelins en environnement autorisé, sans lancer ici de nettoyage ni migration.

## Validation locale et performances

### Tests existants exécutés

Commande exécutée localement :

```text
python test/unit/publication_sportive_windows_test.py --php C:\Users\HP\AppData\Local\Temp\sportif-php-tw287gs9\php\php.exe --mariadb C:\Users\HP\AppData\Local\Temp\sportif-mariadb-fn1v909f\mariadb-10.6.25-winx64
```

Succès : 7 validations syntaxiques PHP, 48 vérifications publication SQL, 10 route publication, 114 recette/pénalités, 12 HTTP capacités/pénalités, suite lecture sportive SQL/contrat, 19 routes sportives, 13 lecture PHP sans SQL, 55 destinataire sans base/réseau. Les requêtes HTTP des tests sont locales. Leurs fixtures simplifiées ne sont pas le DDL de production. Les accents de certaines sorties console sont mal décodés, sans échec de test.

### Essais avant/après complémentaires

MariaDB portable 10.6.25, deux bases synthétiques `avant` et `apres`, TableEvenement0 MyISAM ; `apres` reçoit les deux migrations demandées. Données métier artificielles, aucune donnée exportée de production.

| Essai | Résultat |
| --- | --- |
| Insertion but, assistance et pénalité, correction du but, jointure vidéo, agrégat par code, suppression assistance | Sorties métier explicitement projetées identiques dans les deux états. |
| INSERT positionnel de huit valeurs | Réussit avant ; erreur 1136 après. Démonstration du risque de forme, sans writer applicatif actif correspondant trouvé. |
| SELECT * après migration | En-tête comprend publicationSportiveCle, valeur NULL pour une ligne historique. |
| ON DUPLICATE KEY UPDATE historique avec marqueur non NULL | Marqueur conservé. |
| Deux insertions sans marqueur | Deux NULL acceptés par l'index unique. |
| Suppression d'une cible journalisée appliquée | Journal appliqué conservé, event_id joint NULL. |
| Rejeu PHP réel après correction appliquée puis suppression historique | Reçu appliqué/rejoué malgré absence de cible ; risque R5 reproduit. |
| Transaction mixte annulée | MyISAM conserve l'événement, InnoDB annule le journal. |
| Lecture concurrente sous verrou WRITE maintenu une seconde | Attente mesurée de 1,021548 s. |
| Catalogue temporaire issu des seules valeurs SQL locales | 38 souscodes distincts, minimum 0, maximum 37. Script complet : échec local 1100 détaillé plus haut. |

Les preuves de rejeu avec le moteur PHP réel et de contention sont enregistrées dans le JSON expérimental. Les données de performance sont celles de la dernière campagne retenue ; les deux premières campagnes réussies ont été remplacées par cette campagne élargie. Une tentative intermédiaire s'est arrêtée sur l'erreur du script de catalogue ; l'essai final conserve cette erreur comme résultat attendu et poursuit séparément la vérification de ses données. Aucun test bout en bout de l'application mobile, du sommaire historique complet, des imports externes ou de l'ETL moderne n'a été exécuté.

### Banc de 650 000 événements

Schéma synthétique à huit colonnes, clé primaire et index composite match/code/souscode/chrono, puis colonne et index nouveaux pour l'état après. C'est un volume représentatif, **pas une reproduction des types, index, distributions ni des 49 Mo de données / 11 Mo d'index annoncés**. Charset et row format locaux sont ceux du serveur neuf ; types simplifiés en INT/BIGINT/VARCHAR. Les coûts réels restent dépendants du DDL déployé absent.

Chaque opération est chronométrée trois fois, médiane du temps client complet : lancement client, connexion loopback, SQL et transfert de résultat. Cache non vidé ; ordre avant puis après ; pas de charge concurrente métier. Les trois lots d'insertion de 10 000 lignes s'ajoutent successivement ; chaque suppression de 10 000 dispose de ses propres lignes neuves. Les lignes de charge sont ensuite supprimées : TABLE_ROWS revient à 650 000, DATA_LENGTH peut conserver des espaces libérés. Voir [mesures détaillées](audit_legacy_2026-12-07/mesures.md).

| Médiane client | Avant | Après | Écart observé |
| --- | ---: | ---: | ---: |
| INSERT 10 000 | 0,145903 s | 0,183610 s | +25,8 % |
| SELECT * 1 000 | 0,079108 s | 0,060910 s | −23,0 % |
| SELECT explicite 1 000 | 0,068670 s | 0,064045 s | −6,7 % |
| UPDATE 10 000 | 0,239530 s | 0,248424 s | +3,7 % |
| DELETE 10 000 | 0,243110 s | 0,275313 s | +13,2 % |

DATA_LENGTH : 31 910 840 → 34 230 844 octets (+2 320 004) ; INDEX_LENGTH : 19 407 872 → 24 612 864 octets (+5 204 992). Les lectures plus rapides montrent la sensibilité de cette mesure au bruit et au cache : aucun gain causal n'est attribué à la migration. Les ralentissements observés ne constituent pas davantage une estimation du temps de réponse de production.

Les deux plans EXPLAIN testés restent identiques : recherche match/code par `ix_match`, comptage code=4 par parcours couvrant de ce même index. Le nouvel index ne devient pas le plan de ces requêtes. Cela n'établit pas la stabilité de tous les plans de production. Une requête SELECT * perdrait théoriquement une couverture par un ancien index couvrant toutes les anciennes colonnes ; aucun cas concret de ce type n'a été établi ici.

Impacts théoriques : index additionnel à entretenir sur INSERT/DELETE ; modification de la clé plus coûteuse qu'une correction d'un autre champ ; taille des lignes et réseau accrue pour les étoiles ; risque de saturation du key buffer et de durée accrue des REPAIR/OPTIMIZE, sauvegardes et reconstructions. Les lectures par projection explicite n'ajoutent pas le champ au transfert. MyISAM utilise des verrous de table ; les insertions concurrentes dépendent aussi des trous de suppression et de la configuration. La reconstruction initiale ALTER est déjà passée selon le contexte : elle ne se répète pas à chaque requête. Aucune optimisation ni conversion générale de moteur n'est proposée.

## Limites et recommandation finale

L'inventaire est complet pour les correspondances de la recherche définie et complété par les accès paramétrés identifiés ; il ne peut prouver l'absence de SQL arbitraire, de code construit hors dépôt, de dépendances binaires, d'objets SQL déployés ou de tâches cron installées. Les fichiers exclus et les anciennes révisions non retenues ne sont pas certifiés. Les modèles modernes et mobiles distinguent leurs propres tables homonymes de la table MySQL canonique. Aucune vérification locale ne remplace la connaissance de l'artefact effectivement déployé.

Les tests de publication existants réussis ne ferment pas les scénarios inter-writers R5/R6. Le banc MyISAM/InnoDB ne prouve pas la durabilité en cas de panne matérielle, et les chiffres clients locaux ne sont pas des mesures de production. Les hypothèses sur les anciennes données, poids du catalogue, doublons, locales, jobs, permissions et sauvegardes restent explicites.

**Recommandation : conserver l'état SQL en place, sans migration corrective improvisée, et ne pas poursuivre pour l'instant le déploiement opérationnel des nouveaux writers sportifs.** Fermer d'abord la suppression/correction hors journal et le reçu de rejeu trompeur (R5/R6), définir la couverture des pénalités officielles (R7), puis vérifier le lot maximal sous concurrence. Pour le Legacy déjà déployé, traiter les extensions de contrat R1 et les effets catalogue R2/R3 selon les consommateurs réellement utilisés. Ces recommandations sont des corrections minimales à confier aux propriétaires concernés ; aucune n'a été appliquée dans ce mandat d'analyse.
