# Inventaire analytique vidéo — outil hors ligne (lecture seule)

Moteur d'inventaire du patrimoine vidéo SyncStats. Chantier FIAB ; conception, sources et limites : `syncstats-system/docs/architecture/fiabilite-stockage-video/inventaire-analytique-video.md`.

L'outil **ne se connecte à rien et ne modifie rien**. Il lit des fichiers TSV extraits au préalable, puis produit un modèle par vidéo et des statistiques. Il n'efface, ne déplace et ne redirige aucune vidéo, et n'applique aucune règle de conservation.

## Contenu

| Fichier | Rôle |
| --- | --- |
| `extraction_legacy.sql` | Quatre `SELECT` simples (Video, TableMatch, Ligue, TableSaison), sans jointure sur la production. |
| `extraire_legacy.sh` | Exécute ces requêtes en transaction `READ ONLY` et écrit `videos.tsv`, `matchs.tsv`, `ligues.tsv`, `saisons.tsv`. |
| `extraction_plateforme.sql` | Export **agrégé** des visionnements de la plateforme Web (SQL Server), sans aucune adresse IP. |
| `inventaire_disque.sh` | `find` à basse priorité : `nom<TAB>octets<TAB>mtime` pour un dossier (même format que le simulateur FIAB-07). |
| `inventaire_video.py` | Moteur (Python 3.8+, bibliothèque standard seulement) : commandes `analyser` et `requete`. |
| `../../test/unit/inventaire_video_test.py` | 22 tests sur données synthétiques. |

## Procédure pour un premier inventaire réel

Ces étapes sont à exécuter par le propriétaire, avec ses accès habituels, de préférence **hors tournoi**. Toutes sont en lecture seule.

1. **Base Legacy** (sur un hôte qui a le client `mysql` et accès à la base) :
   ```sh
   sh extraire_legacy.sh <base_legacy> ./extraits ~/.my.cnf
   ```
   Les identifiants restent dans le fichier d'options MySQL ; ne les passez jamais en ligne de commande.
2. **Disque**, sur **chaque** serveur vidéo et pour chaque dossier servi :
   ```sh
   sh inventaire_disque.sh /home/sylvain/fileserver/lookatthis > sidney-lookatthis.tsv
   sh inventaire_disque.sh /home/syl/lookatthis               > ovh-lookatthis.tsv
   ```
   Les chemins sont ceux déclarés dans l'IaC et doivent être confirmés sur place. Inventoriez aussi `vidsintegraux/` s'il existe. Un dossier non inventorié produit « présence non vérifiée », jamais « absent ».
3. **Plateforme Web** (facultatif, recommandé) :
   ```powershell
   sqlcmd -S <serveur> -d <base> -E -h -1 -W -s "`t" -i extraction_plateforme.sql -o vues_plateforme.tsv
   ```
   Adaptez le schéma `dbo` si nécessaire.
4. **Analyse locale** (sur votre poste, avec les fichiers rapatriés) :
   ```powershell
   python inventaire_video.py analyser --videos extraits/videos.tsv --matchs extraits/matchs.tsv --ligues extraits/ligues.tsv --saisons extraits/saisons.tsv --vues-plateforme vues_plateforme.tsv --disque sidney:lookatthis=sidney-lookatthis.tsv --disque ovh:lookatthis=ovh-lookatthis.tsv --alias fileserver.sm.syncstats.ca=sidney --alias syncstats.ca=ovh --alias 5.39.81.14=ovh --seuils-age 60,180,365 --recent-jours 30 --nature-donnees reelle --sortie inventaire-2026-12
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
| `rapport.md` | Synthèse lisible ; affiche « RÉELLE » ou « SYNTHÉTIQUE » en tête. |

Règles de calcul : une valeur inconnue reste `null`, jamais 0. Un fichier physique partagé par plusieurs lignes `Video` n'est compté qu'une fois dans les volumes. Aucun compteur consolidé n'est calculé.

## Tests

```powershell
python test/unit/inventaire_video_test.py
```

À lancer depuis `site-web`. Données synthétiques seulement ; les requêtes SQL livrées sont exécutées sur SQLite en mémoire.
