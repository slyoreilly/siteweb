# Livraison ciblée : buts et assistances — 7 décembre 2026

## Mandat et frontières

Registre consulté : `../syncstats-system/AGENTS_REGISTRY.md`, avec la politique
`canonique/FRONTIERES_AUTORITE_AGENTS.md`. Intervention dans le domaine Legacy
de `agent-siteweb`, limitée aux deux risques demandés. Les modifications déjà
présentes dans le dépôt au début de l'intervention sont conservées.

## Comportement livré

Une opération journalisée comme appliquée est désormais relue sous les verrous
existants avant de produire un reçu de rejeu. Une cible absente produit
`etat: intervention`, `motif: CIBLE_APPLIQUEE_SUPPRIMEE`. Une divergence produit
`etat: intervention`, `motif: CIBLE_APPLIQUEE_MODIFIEE`. Le journal reste appliqué :
il atteste l'opération passée. Aucun événement n'est recréé ou réécrit dans ces
deux cas. Le contenu réservé reste réservé ; une nouvelle correction explicite
emploie une nouvelle clé et une lecture native à jour.

Pour un événement, la comparaison couvre l'identifiant, le match, le joueur,
l'équipe, le code, le souscode, le chrono et la séquence, ainsi que les valeurs
écrites par le plan (dont la clé lors d'une création). Les métadonnées étrangères
aux faits sportifs peuvent évoluer. Pour un match, la comparaison couvre son
identité, ses équipes et les champs écrits par l'opération : un changement
indépendant d'alignement ne rend pas divergent un reçu portant uniquement sur le
score. Pour une pénalité officielle, les valeurs explicites du plan sont relues,
sans réévaluer le catalogue au rejeu.

Les deux `setGenerique.php` refusent une valeur contenant le champ
`publicationSportiveCle`, y compris NULL, les variantes de casse et les identifiants
entourés de backticks. Réponse HTTP 422 et texte
`CHAMP_PUBLICATION_SPORTIVE_RESERVE`, avant toute instruction d'écriture.
Les autres écritures historiques, y compris correction et suppression, demeurent
autorisées. Aucun filtrage des événements publiés n'a été ajouté aux anciens writers.

## Validation locale

Banc Windows existant étendu avec `publication_generique_routes_test.php` ; le
lanceur Docker existant référence aussi ce nouveau test. Exécution effective sur
PHP portable et MariaDB 10.6.25, serveur jetable lié à `127.0.0.1`, port alloué
dynamiquement, données synthétiques et connexions remplacées par la fixture.
Aucun chargement des connexions applicatives réelles dans les routes testées.
Le serveur créé pour les tests est arrêté par le lanceur.

Commande exécutée depuis la racine du dépôt :

```powershell
python test/unit/publication_sportive_windows_test.py --php C:/Users/HP/AppData/Local/Temp/sportif-php-tw287gs9/php/php.exe --mariadb C:/Users/HP/AppData/Local/Temp/sportif-mariadb-fn1v909f/mariadb-10.6.25-winx64
```

Couverture : corrections de buteur et d'assisteur, conservation des identifiants,
chronos, séquences et vidéos, rejeu sans doublon, pannes avant/après écriture,
cibles corrigées ou créées puis supprimées, divergences des champs sportifs,
journal inchangé après divergence, métadonnées indépendantes, correction de score
indépendante d'un alignement. Les vrais endpoints génériques sont exercés en HTTP
avec refus sans écriture partielle et maintien des créations/corrections/suppressions
historiques. L'ancienne API `mysql_*` intranet est adaptée uniquement dans le banc
de test, sans modernisation du code applicatif.

La recette existante des pénalités vérifie notamment les 44 opérations après
relecture native des préconditions, les cinq pénalités officielles, leurs reprises
et rejeux, puis les 49 opérations collectives. Aucun ajout aux consommateurs
historiques ou à l'ETL n'est requis pour cette livraison.

## Anomalies secondaires conservées

- Le payload simulé de 44 opérations omet la précondition native complète des six
  buts : refus initial de ces six opérations, puis réussite après relecture réelle.
  Le contrat existant reste inchangé et aucune valeur NULL n'est inventée.
- L'audit `audit_non_regression_legacy_2026-12-07.md` documente l'exposition de la
  colonne technique par certaines lectures `SELECT *`. Les réponses historiques
  ne sont pas remaniées dans ce correctif.
- L'intranet utilise toujours `mysql_*`. Sa compatibilité native avec une version
  PHP déployée n'a pas été vérifiée ; le test utilise une adaptation locale.
- Les constructions SQL génériques et le repli historique `ecrase` sur le nombre
  de lignes modifiées restent inchangés. Cette intervention protège le champ
  réservé ; elle ne constitue pas un audit général de sécurité de ces endpoints.
- Les limites d'exploitation des pénalités par les sommaires et l'ETL demeurent
  hors périmètre, sans incidence sur le verdict demandé.

## Verdict

**Livrable pour le périmètre réduit : exécution finale réussie, code retour 0.**
Résultats : 82 vérifications du writer, 10 de sa route, 114 de la recette Backend
et pénalités, 12 des routes de capacité/pénalités, 102 des endpoints génériques,
19 des routes sportives, 13 de lecture et 55 du destinataire ; la suite sportive
SQL/contrat est également passée. Syntaxe PHP des endpoints modifiés et du nouveau
test vérifiée ; `git diff --check` réussi. Le lanceur Docker n'a pas été exécuté.

Aucune nouvelle migration SQL, conversion de moteur, modification
de SyncStatsRef, de l'ETL, du catalogue ou du déploiement. Aucun commit, push,
changement de branche, déploiement ou accès aux systèmes déployés effectué.
La validation locale ne constitue pas une recette d'un environnement déployé.
