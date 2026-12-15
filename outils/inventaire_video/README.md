# Inventaire analytique vidéo — outil hors ligne (lecture seule)

Moteur d'inventaire du patrimoine vidéo SyncStats. Chantier FIAB ; conception, sources et limites : `syncstats-system/docs/architecture/fiabilite-stockage-video/inventaire-analytique-video.md`.

L'outil **ne se connecte à rien et ne modifie rien**. Il lit des fichiers TSV extraits au préalable, puis produit un modèle par vidéo et des statistiques. Il n'efface, ne déplace et ne redirige aucune vidéo, et n'applique aucune règle de conservation.

**Collecte réelle : automatisée par FIAB-13.** Depuis le 14 décembre 2026, la collecte est un service quotidien non surveillé sur Mexico (`fiab-inventaire`, exploité par `agent-ci-cd`) : voir [FIAB-13](../../../syncstats-system/docs/architecture/fiabilite-stockage-video/fiab-13-collecte-repetable-inventaire.md) et la section « Usage automatisé » ci-dessous. La [recette manuelle](RECETTE_FIAB.md) du même jour est **remplacée** ; elle est conservée pour mémoire.

Faits de production (FIAB-13 § 1) : base Legacy de production `syncsta1_900` (`syncsta1_901` = développement), hébergée sur un hôte MySQL externe, **pas** sur le serveur vidéo OVH ; stockage OVH `/home/lookatthis` (et `/home/vidsintegraux`, presque vide) ; Sidney hors périmètre de la collecte.

## Contenu

| Fichier | Rôle |
| --- | --- |
| `extraction_legacy.sql` | Quatre `SELECT` simples (Video, TableMatch, Ligue, TableSaison), sans jointure sur la production. |
| `extraire_legacy.sh` | Vérifie les droits (`droits.txt`) et la base, puis exécute ces requêtes en transaction `READ ONLY` et écrit `videos.tsv`, `matchs.tsv`, `ligues.tsv`, `saisons.tsv`. |
| `extraction_plateforme.sql` | Export **agrégé** des visionnements de la plateforme Web (SQL Server), sans aucune adresse IP. |
| `inventaire_disque.sh` | `find` à basse priorité : `nom<TAB>octets<TAB>mtime` pour un dossier (même format que le simulateur FIAB-07). Suit une racine-lien. |
| `inventaire_video.py` | Moteur (Python 3.8+, bibliothèque standard seulement) : commandes `analyser` (avec contrôles FIAB-13) et `requete`. |
| `../../test/unit/inventaire_video_test.py` | 40 tests sur données synthétiques (dont scripts shell avec faux client `mysql`). |

## Usage automatisé (FIAB-13)

Contrat d'interface partagé avec `agent-ci-cd` : [mandats FIAB-13](../../../syncstats-system/docs/architecture/fiabilite-stockage-video/mandats-fiab-13-2026-12-14.md). L'orchestration (SSH, verrou, `statut.json`, lien `dernier`, Zabbix) relève du service ; l'outil fournit les étapes et leurs codes.

| Étape | Codes de sortie |
| --- | --- |
| `inventaire_disque.sh DOSSIER` | 0 ; **2** dossier introuvable ; 3 erreur de `find` (liste partielle) ; **4** zéro fichier. Suit la racine si c'est un lien et écrit `racine_reelle=<chemin>` sur stderr. Rien n'est écrit sur l'hôte inventorié. |
| `extraire_legacy.sh BASE SORTIE IDENTIFIANTS` | 0 ; 2 identifiants illisibles ; 3 section SQL absente ; **5** droit autre que `USAGE`/`SELECT` (ou aucun droit lisible ; `WITH GRANT OPTION`, rôles et `PROXY` refusés) ; **6** `SELECT DATABASE()` ≠ `BASE` ; **7** extraction sans ligne. `SORTIE/droits.txt` est écrit avant toute extraction. Autre code : échec du client `mysql`. |
| `inventaire_video.py analyser` | **0** `succes` ; **10** `succes_avec_anomalie` ; **20** `echec` de contrôle ; tout autre code (1, 2) = erreur d'exécution. Toutes les sorties sont écrites même en échec. |

Options d'`analyser` pour l'exploitation :

- `--precedent DOSSIER` : dossier `--sortie` de la dernière collecte **réussie** ; l'outil y lit `etat_inventaire.json` (absent : erreur d'exécution, code 1).
- `--reference-initiale fichiers=79096[,octets=N]` : première exécution seulement ; ignorée si `--precedent` est fourni. Tolérance ± 20 % (appliquée aussi aux octets s'ils sont donnés).
- `--seuils-variation cle=valeur[,cle=valeur]` (répétable). Défauts FIAB-13 § 4 : `croissance_fichiers_pct=5`, `croissance_octets_gio=40`, `baisse_fichiers_pct=2`, `baisse_octets_gio=15`, `effondrement_fichiers_pct=50`, `reference_tolerance_pct=20`, `non_verifie_pct=5`. Une clé inconnue est une erreur.
- `--min-fichiers serveur:dossier=N` (répétable) : `echec` si l'inventaire a moins de N fichiers ou n'est pas fourni.

Contrôles (`controles.json` → `controles[]` : `nom`, `resultat` ∈ `reussi|anomalie|echec|non_applicable`, `valeur`, `seuil`, `message`) :

| Contrôle | Résultat |
| --- | --- |
| `extraction_videos` | `echec` si aucune ligne `Video` |
| `inventaire_vide` | `echec` si les inventaires fournis totalisent 0 fichier |
| `min_fichiers:<étiquette>` | `echec` sous le minimum |
| `effondrement` | `echec` si baisse > 50 % des fichiers depuis `--precedent` |
| `croissance` | `anomalie` si hausse > 5 % des fichiers ou > 40 Gio |
| `diminution` | `anomalie` si baisse > 2 % ou > 15 Gio, sous le seuil d'effondrement (jamais `echec`) |
| `validation_initiale_fichiers` / `_octets` | `echec` hors ± 20 % de la référence initiale |
| `variations` | `non_applicable` sans `--precedent` ni `--reference-initiale` |
| `rattachement` | `anomalie` si plus de 5 % des vidéos en `non_verifie` ; cause dans `emplacements_sans_alias` |

Les variations sont calculées sur le **total** des inventaires `--disque` fournis (détail dans `variations.par_emplacement`) ; les noms disparus et apparus sont préfixés par l'étiquette (`ovh:lookatthis/nom.mp4`) et bornés à 1 000 listés (`nb`, `liste`, `tronquee`). 1 Gio = 2³⁰ octets.

Exemple (orchestration du service) :

```sh
sh inventaire_disque.sh /home/lookatthis > lookatthis.tsv        # via la commande forcée SSH sur OVH
sh extraire_legacy.sh syncsta1_900 ./extraits /etc/fiab/my.cnf   # fichier d'options 0600, compte SELECT seul
python3 inventaire_video.py analyser --videos extraits/videos.tsv --matchs extraits/matchs.tsv \
  --ligues extraits/ligues.tsv --saisons extraits/saisons.tsv \
  --disque ovh:lookatthis=lookatthis.tsv --disque ovh:vidsintegraux=vidsintegraux.tsv \
  --alias syncstats.ca=ovh --alias 5.39.81.14=ovh --min-fichiers ovh:lookatthis=1 \
  --precedent ../dernier/analyse --nature-donnees reelle --sortie ./analyse
# première exécution : --reference-initiale fichiers=79096 au lieu de --precedent
```

Les valeurs `--alias` de l'exemple sont à relever dans `rapport.json` → `repartition.par_serveur` (variable IaC `fiab_inventaire_alias`). `/home/vidsintegraux` étant presque vide, `inventaire_disque.sh` peut y sortir en code 4 : au service de décider si ce code est bloquant pour ce dossier (il l'est pour `lookatthis`).

## Procédure manuelle (analyses ponctuelles)

La collecte réelle passe désormais par le service FIAB-13. Ces étapes restent valables pour une analyse ponctuelle ; elles sont à exécuter par le propriétaire, avec ses accès habituels, de préférence **hors tournoi**. Toutes sont en lecture seule.

1. **Base Legacy** (sur un hôte qui a le client `mysql` et accès à la base) :
   ```sh
   sh extraire_legacy.sh syncsta1_900 ./extraits ~/.my.cnf
   ```
   Base de production `syncsta1_900`, sur l'hôte MySQL externe (pas le serveur vidéo OVH). Les identifiants restent dans le fichier d'options MySQL ; ne les passez jamais en ligne de commande. Le script refuse (code 5) un compte ayant un droit autre que `SELECT`.
2. **Disque**, pour chaque dossier servi :
   ```sh
   sh inventaire_disque.sh /home/lookatthis     > ovh-lookatthis.tsv
   sh inventaire_disque.sh /home/vidsintegraux  > ovh-vidsintegraux.tsv
   ```
   Chemins OVH confirmés par le fondateur le 14 décembre 2026 (Sidney hors périmètre de la collecte FIAB-13). Un dossier non inventorié produit « présence non vérifiée », jamais « absent ».
3. **Plateforme Web** (facultatif, recommandé) :
   ```powershell
   sqlcmd -S <serveur> -d <base> -E -h -1 -W -s "`t" -i extraction_plateforme.sql -o vues_plateforme.tsv
   ```
   Adaptez le schéma `dbo` si nécessaire.
4. **Analyse locale** (sur votre poste, avec les fichiers rapatriés) :
   ```powershell
   python inventaire_video.py analyser --videos extraits/videos.tsv --matchs extraits/matchs.tsv --ligues extraits/ligues.tsv --saisons extraits/saisons.tsv --vues-plateforme vues_plateforme.tsv --disque ovh:lookatthis=ovh-lookatthis.tsv --disque ovh:vidsintegraux=ovh-vidsintegraux.tsv --alias syncstats.ca=ovh --alias 5.39.81.14=ovh --seuils-age 60,180,365 --recent-jours 30 --nature-donnees reelle --sortie inventaire-2026-12
   ```
   Les `--alias` relient les valeurs de `Video.emplacement` aux étiquettes d'inventaire. Ils ne sont **jamais implicites** : sans eux, une vidéo est rattachée au nom d'hôte brut. Relevez les valeurs réelles dans `rapport.json` → `repartition.par_serveur`, puis relancez avec les alias.
5. **Questions libres** sur le modèle produit, sans retourner sur les serveurs :
   ```powershell
   python inventaire_video.py requete --modele inventaire-2026-12/videos.jsonl --age-min 180 --utilisation aucune_vue_connue --serveur sidney
   ```
   Options : `--age-min`, `--age-max`, `--base-age match|creation`, `--utilisation vue|aucune_vue_connue|aucune_vue_connue_2_sources|inconnu`, `--ligue`, `--serveur`, `--nature`, `--presence present|absent`, `--vue-plateforme-depuis-jours`, `--lister`.

Données personnelles : l'export de la plateforme est agrégé ; aucun fichier produit ne contient d'adresse IP ni de compte utilisateur. Conservez néanmoins les extraits hors des dépôts Git.

## Sorties (`--sortie`)

| Fichier | Contenu |
| --- | --- |
| `videos.jsonl` | Une ligne JSON par `videoId` : modèle analytique (champs décrits dans le document FIAB). |
| `fichiers_sans_reference.jsonl` | Fichiers présents sur disque dont le nom n'apparaît dans aucune ligne `Video` extraite. Ce ne sont **pas** des orphelins prouvés. |
| `rapport.json` | Répartitions, utilisation, multicaméra, croisements paramétrés, avec la version du schéma, la date de référence et la nature des données. |
| `rapport.md` | Synthèse lisible ; affiche en tête « RÉELLE » ou « SYNTHÉTIQUE », puis le statut proposé, les variations et les contrôles non réussis. |
| `controles.json` | `statut_propose`, `code_sortie`, `controles[]`, `inventaire`, `variations`, `emplacements_sans_alias`, `part_non_verifie`, `seuils` (voir « Usage automatisé »). |
| `etat_inventaire.json` | Par étiquette d'inventaire : nombre de fichiers, octets, noms triés. Lu par `--precedent` lors de la collecte suivante ; à conserver avec les rapports. |

Règles de calcul : une valeur inconnue reste `null`, jamais 0. Un fichier physique partagé par plusieurs lignes `Video` n'est compté qu'une fois dans les volumes. Aucun compteur consolidé n'est calculé.

## Tests

```powershell
python test/unit/inventaire_video_test.py
```

À lancer depuis `site-web`. Données synthétiques seulement ; les requêtes SQL livrées sont exécutées sur SQLite en mémoire. Les tests des scripts shell utilisent `sh` (Git Bash sous Windows, où une jonction remplace le lien symbolique) et un faux client `mysql` placé en tête du `PATH` ; ils sont ignorés si `sh` est introuvable.

## Historique

### 14 décembre 2026 — M-SW-13 (FIAB-13), `agent-siteweb`

Outil rendu fiable pour une exécution quotidienne non surveillée, selon le contrat d'interface de [mandats-fiab-13-2026-12-14.md](../../../syncstats-system/docs/architecture/fiabilite-stockage-video/mandats-fiab-13-2026-12-14.md). Aucun commit, aucun accès déployé, aucune donnée réelle.

- **Fichiers modifiés** : `inventaire_disque.sh` (racine-lien suivie, `racine_reelle`, codes 2/3/4), `extraire_legacy.sh` (`droits.txt` + garde `SHOW GRANTS` code 5, `SELECT DATABASE()` code 6, extraction vide code 7), `inventaire_video.py` (options `--precedent`, `--reference-initiale`, `--seuils-variation`, `--min-fichiers` ; `controles.json`, `etat_inventaire.json` ; statut en tête de `rapport.md` ; codes 0/10/20), `test/unit/inventaire_video_test.py`, ce README, bandeau de `RECETTE_FIAB.md`.
- **Tests** : 40 (22 existants + 18 nouveaux), tous verts sous Windows (Python 3.13, Git Bash) et Ubuntu 24.04 (Python 3.12, `dash`, vrai lien symbolique) ; syntaxe Python 3.8 vérifiée (`ast`, `feature_version=(3, 8)`) ; `sh -n` et `bash -n` OK sur les deux scripts. Cas nouveaux : racine-lien, inventaire vide (code 4), droits d'écriture simulés (code 5, cinq variantes), base inattendue (code 6), extraction vide (code 7), croissance, baisse modérée, effondrement, première exécution avec référence initiale, rattachement `non_verifie` élevé, chaînage `--precedent` par la ligne de commande.
- **Écarts et précisions au contrat** :
  1. Contrôle « Cohérence disque » (octets inventoriés vs `df`, FIAB-13 § 4) **non implémenté** dans `analyser` : le contrat ne lui donne aucune entrée `df`. À porter par le service, ou par une option ultérieure à convenir avec `agent-ci-cd`.
  2. `--precedent` lit `etat_inventaire.json`, nouveau fichier de sortie : la collecte précédente doit avoir été analysée par cette version, et ce fichier conservé avec les rapports (pas soumis à la rétention de 30 jours des extraits bruts).
  3. Ajouts compatibles : code 3 d'`inventaire_disque.sh` (erreur de `find`, inventaire partiel) ; garde des droits en refus par défaut (aucun droit lisible, `WITH GRANT OPTION`, rôle ou `PROXY` → code 5) ; tolérance de la référence initiale appliquée aussi aux octets s'ils sont fournis ; contrôle `extraction_videos` dans `analyser`.
  4. Les seuils de variation s'appliquent au total des inventaires `--disque` fournis (détail par emplacement dans `variations.par_emplacement`).
  5. Sans `--precedent` ni `--reference-initiale`, les variations sont `non_applicable` (statut non dégradé) : le service doit toujours passer l'une des deux options.
  6. `inventaire_disque.sh` sort en code 4 sur un dossier vide, y compris `/home/vidsintegraux` (presque vide) : le service décide si ce code est bloquant pour ce dossier.

À transmettre par le fondateur à `agent-ci-cd` pour l'intégration de M-CICD-13 partie B.
