> **REMPLACÉE par [FIAB-13](../../../syncstats-system/docs/architecture/fiabilite-stockage-video/fiab-13-collecte-repetable-inventaire.md)
> (ratifiée le 14 décembre 2026).** La collecte réelle est désormais un service
> quotidien automatique sur Mexico (`fiab-inventaire`, exploité par `agent-ci-cd`) ;
> n'exécutez plus cette recette manuelle. Contenu conservé pour mémoire, **sans
> mise à jour** ; usage actuel de l'outil : [README](README.md#usage-automatisé-fiab-13).
>
> Corrections confirmées par le fondateur (FIAB-13 § 1), qui prévalent sur le texte ci-dessous :
> - **Base** : `syncsta1_900` est la base de production ; `syncsta1_901` est le développement seulement.
> - **Hôte** : la base de production n'est **pas** sur le serveur vidéo OVH, mais sur un hôte MySQL externe déjà lu par l'ETL de Mexico ; l'extraction ne se fait donc pas depuis OVH.
> - **Chemin** : le stockage collecté est OVH `/home/lookatthis` (et `/home/vidsintegraux`, presque vide), et non `/home/syl/lookatthis` ; Sidney (`/home/sylvain/fileserver/lookatthis`) est hors périmètre de la collecte.
> - `inventaire_disque.sh` suit désormais une racine-lien (défaut : un lien donnait un inventaire vide sans erreur) et sort en code 4 si aucun fichier.

# FIAB — première collecte réelle du patrimoine vidéo

Agent : `agent-siteweb`. Recette préparée le 14 décembre 2026. Prolongement de
[l'inventaire FIAB existant](../../../syncstats-system/docs/architecture/fiabilite-stockage-video/inventaire-analytique-video.md), sans reprise de son analyse.

**Chemin minimal : étapes 1 à 5 (Legacy + stockage principal), puis 7.**
L'étape 6 complète ensuite le même inventaire avec la plateforme et le secondaire.
Vous pouvez déjà exécuter l'étape 5 avec le Legacy seul si le disque tarde.

**Aucun déploiement nécessaire.** Les scripts sont autonomes : ils n'ont besoin
ni du PHP Legacy, ni de l'API Web, ni d'une nouvelle image. Vous ne transférez que
des outils ponctuels dans un dossier privé, hors des répertoires Web. Les seules
écritures sont les fichiers de collecte et les rapports. Aucun script historique
de transfert, migration, nettoyage ou redirection ne doit être lancé, même en
mode d'essai. Les commandes distantes ci-dessous sont à exécuter par vous-même ;
aucune n'a été exécutée par l'agent.

## 1. Préparer votre poste — PowerShell

Prérequis existants : Python 3.8+, clients OpenSSH `ssh`/`scp`. Sur les hôtes Linux :
`sh`, `awk`, `nice`, GNU `find` ; client `mysql` sur l'hôte d'extraction.
Préférez une période hors tournoi. N'installez et ne redémarrez aucun service pour cette collecte.

Paramètres **à renseigner/confirmer** avant la première connexion :

| Paramètre | Point de départ documentaire | Ce que vous confirmez |
| --- | --- | --- |
| `$AccesLegacy`, `$PortLegacy` | `syl@syncstats.ca`, 22000 | Votre accès SSH habituel à OVH et sa clé d'hôte |
| Base Legacy | `syncsta1_900` | Base canonique actuelle, pas une copie de développement |
| Fichier MySQL privé | `$HOME/.my.cnf` sur OVH | Compte existant, idéalement SELECT seulement, hôte/port corrects |
| `$AccesPrincipal`, `$PortPrincipal` | `sylvain@192.168.0.99`, 22 | Sidney comme premier stockage à mesurer, selon votre indication |
| `$EtiquettePrincipal`, `RACINE` | `sidney`, `/home/sylvain/fileserver/lookatthis` | Identité physique et dossier effectivement servi |
| Secondaire | OVH `/home/syl/lookatthis` | Rôle à confirmer ; inversez principal/secondaire si nécessaire |
| SQL Server facultatif | `syncstats.live,783`, `syncstats_db`, `dbo` | Serveur, base, schéma, compte SELECT et méthode d'authentification |

L'IaC de migration désigne `syncsta1_900` sur OVH ; le Compose du Legacy sur Sidney
déclare **`syncsta1_901`, port hôte 3308**. Ne substituez pas cette dernière base
sans confirmer qu'elle est désormais canonique. Si OVH n'est plus la source,
renseignez l'accès à l'hôte approprié et le fichier MySQL avec son vrai port.
Ne recopiez jamais de mot de passe dans une commande, un rapport ou cette recette.

```powershell
Set-Location 'C:\Donnees\source\repos\site-web'
$Outils = (Resolve-Path '.\outils\inventaire_video').Path
$Collecte = Join-Path $env:USERPROFILE ('FIAB-video-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
New-Item -ItemType Directory -Path $Collecte -ErrorAction Stop | Out-Null
$Lot = Split-Path $Collecte -Leaf
$AccesLegacy = 'syl@syncstats.ca'             # À CONFIRMER
$PortLegacy = 22000                         # À CONFIRMER
$AccesPrincipal = 'sylvain@192.168.0.99'      # À CONFIRMER
$PortPrincipal = 22
$EtiquettePrincipal = 'sidney'               # À CONFIRMER
$DateReference = Get-Date -Format 'yyyy-MM-dd'
$Inventaires = @{}
python test/unit/inventaire_video_test.py
if ($LASTEXITCODE -ne 0) { throw 'Tests locaux en échec' }
ssh -p $PortLegacy $AccesLegacy "umask 077; mkdir -p fiab-collectes/$Lot"
if ($LASTEXITCODE -ne 0) { throw 'Préparation Legacy en échec' }
scp -P $PortLegacy "$Outils\extraire_legacy.sh" "$Outils\extraction_legacy.sql" "${AccesLegacy}:fiab-collectes/$Lot/"
if ($LASTEXITCODE -ne 0) { throw 'Transfert Legacy en échec' }
ssh -p $PortPrincipal $AccesPrincipal "umask 077; mkdir -p fiab-collectes/$Lot"
if ($LASTEXITCODE -ne 0) { throw 'Préparation stockage en échec' }
scp -P $PortPrincipal "$Outils\inventaire_disque.sh" "${AccesPrincipal}:fiab-collectes/$Lot/"
if ($LASTEXITCODE -ne 0) { throw 'Transfert inventaire en échec' }
"Lot à reporter dans les sessions Linux : $Lot"
"Résultats locaux : $Collecte"
ssh -p $PortLegacy $AccesLegacy
```

Attendu : 22 tests OK, transferts réussis, puis session sur l'hôte Legacy.
Gardez cette session PowerShell ouverte : les variables servent aux étapes suivantes.
Les fichiers réels restent dans `$Collecte`, **hors Git**.

## 2. Extraire le Legacy — terminal Linux OVH (ou hôte confirmé)

Répertoire : `$HOME/fiab-collectes/<lot affiché à l'étape 1>`.
Remplacez uniquement les trois valeurs indiquées ci-dessous. Le fichier d'options
MySQL doit déjà exister, être privé et contenir les accès autorisés (`[client]`,
host, port, user, password). À défaut, préparez-le avec votre éditeur privé et des
droits 600 ; ne transmettez pas ce fichier. Aucun secret n'est chargé depuis Git.

```sh
LOT='REMPLACER_PAR_LE_LOT_AFFICHE'
BASE='syncsta1_900'                    # À CONFIRMER
IDENTIFIANTS="$HOME/.my.cnf"           # À RENSEIGNER si autre chemin
cd "$HOME/fiab-collectes/$LOT" || exit 1
umask 077
command -v mysql || exit 1
test -r "$IDENTIFIANTS" || exit 1
mysql --defaults-extra-file="$IDENTIFIANTS" --batch "$BASE" -e 'SELECT DATABASE(), @@hostname, @@port, UTC_TIMESTAMP(); SHOW COLUMNS FROM Video;' > verification-legacy.tsv || exit 1
cat verification-legacy.tsv
# Vérifiez l'identité de la base et les colonnes avant de continuer.
sh extraire_legacy.sh "$BASE" ./extraits "$IDENTIFIANTS" 2> extraction-legacy.log || exit 1
cat extraction-legacy.log
for NOM in videos matchs ligues saisons; do
    test -s "extraits/$NOM.tsv" || exit 1
    head -n 1 "extraits/$NOM.tsv"
    wc -l "extraits/$NOM.tsv"
done
sha256sum extraits/*.tsv > legacy.sha256 || exit 1
sha256sum -c legacy.sha256 || exit 1
date -u '+%Y-%m-%dT%H:%M:%SZ' > legacy.ok
exit
```

Attendu : les quatre TSV **avec en-tête**, journal sans erreur, SHA-256 OK et
`legacy.ok`. Les compteurs affichés excluent l'en-tête ; une table vide donne un
en-tête seul. Les requêtes sont des SELECT simples en session READ ONLY, sans
transaction globale commune : évitez les changements de données durant le relevé.
Si une colonne manque (notamment `etat` ou `angleOk`), **ne poursuivez pas avec
un export partiel de `videos.tsv`** : transmettez le diagnostic sans identifiants.
Une correction d'extraction locale pourra utiliser `NULL AS colonne`, jamais 0.

Récupération depuis votre PowerShell d'origine :

```powershell
scp -r -P $PortLegacy "${AccesLegacy}:fiab-collectes/$Lot/extraits" $Collecte
if ($LASTEXITCODE -ne 0) { throw 'Récupération TSV en échec' }
scp -P $PortLegacy "${AccesLegacy}:fiab-collectes/$Lot/legacy.ok" "${AccesLegacy}:fiab-collectes/$Lot/legacy.sha256" "${AccesLegacy}:fiab-collectes/$Lot/verification-legacy.tsv" "${AccesLegacy}:fiab-collectes/$Lot/extraction-legacy.log" $Collecte
if ($LASTEXITCODE -ne 0) { throw 'Récupération preuves en échec' }
Get-Content "$Collecte\legacy.sha256" | ForEach-Object {
    $Empreinte, $Chemin = $_ -split '\s+', 2
    if ((Get-FileHash (Join-Path $Collecte $Chemin) -Algorithm SHA256).Hash -ne $Empreinte) { throw "Empreinte différente : $Chemin" }
}
ssh -p $PortPrincipal $AccesPrincipal
```

## 3. Confirmer le stockage — terminal Linux du principal

Les sources locales ne permettent pas de trancher le rôle actuel des serveurs :

| Source locale | Information connue, pas une observation actuelle |
| --- | --- |
| `syncstats-system/memoire-operationnelle/infrastructure/etat-serveurs.md` | OVH = stockage vidéo de production ; ASPHostPortal = plateforme Web |
| `infraascode/host_vars/Sidney.yml` et `host_vars/syncstats.ca.yml` | Racines fileserver : `/home/sylvain/fileserver/` et `/home/syl/` |
| `infraascode/roles/video_migration/defaults/main.yml` | Migration OVH → Sidney, cible `fileserver.sm.syncstats.ca` ; ne prouve pas son exécution |
| Fiche FIAB inventaire, §0 et §5 | Vous indiquez Sidney ≈ 1 To ; incident historique : fichiers plus récents sur Sidney que sur OVH |
| `infraascode/docs/mediamtx-sidney.md`, vers ligne 371 | Mention d'un cron vidéo / synchronisation OVH hors périmètre ; aucune tâche interserveurs déclarée retrouvée dans l'analyse FIAB |

```sh
LOT='REMPLACER_PAR_LE_LOT_AFFICHE'
RACINE='/home/sylvain/fileserver/lookatthis'  # À CONFIRMER ; OVH : /home/syl/lookatthis
cd "$HOME/fiab-collectes/$LOT" || exit 1
umask 077
test -d "$RACINE" || exit 1
{
    date -u '+%Y-%m-%dT%H:%M:%SZ'
    hostname
    readlink -f "$RACINE"
    ls -ld "$RACINE" "$(dirname "$RACINE")/vidsintegraux"
    findmnt -T "$RACINE" -o TARGET,SOURCE,FSTYPE,OPTIONS
    df -B1 "$RACINE"
    lsblk -b -o NAME,SIZE,TYPE,FSTYPE,MOUNTPOINT
    find "$(dirname "$RACINE")" -maxdepth 2 -type d \( -name lookatthis -o -name vidsintegraux \)
} > stockage.txt 2> stockage-erreurs.log
cat stockage.txt
cat stockage-erreurs.log
# Si Docker est utilisé et accessible, ne relever QUE les montages, jamais l'environnement :
docker ps --format '{{.Names}}' > conteneurs.txt 2> docker-erreurs.log
while IFS= read -r CONTENEUR; do
    docker inspect --format '{{.Name}} {{range .Mounts}}{{.Source}} -> {{.Destination}}; {{end}}' "$CONTENEUR"
done < conteneurs.txt > montages.txt 2>> docker-erreurs.log
```

Attendu : identité hôte, chemin physique/montage, capacité/occupé/disponible en
octets, montages des conteneurs reliant les dossiers hôtes aux chemins servis.
`df` mesure le système de fichiers entier, pas seulement les vidéos. Une erreur
`vidsintegraux` absent ou Docker inaccessible limite ce contrôle, pas l'extraction
du dossier confirmé. Un montage réseau partagé entre les deux hôtes ne représente
pas deux copies indépendantes. Relevez aussi les chemins d'upload déclarés dans
vos configurations de service, en consultation privée : les montages seuls ne
prouvent pas quel serveur reçoit actuellement les nouvelles vidéos.

Pour vérifier la synchronisation historique, sur **chaque serveur**, dans ce même
dossier de collecte (lecture seulement, aucun script trouvé ne doit être exécuté) :

```sh
crontab -l > cron-utilisateur.prive.txt 2> cron-erreurs.log
systemctl list-timers --all --no-pager > timers.txt 2> timers-erreurs.log
grep -RIlE 'autoDownloadInterServ|downloadInterServer|migrate_videos|rsync|syncstats.ca|lookatthis' /etc/crontab /etc/cron.d /etc/cron.daily /etc/cron.hourly /etc/systemd/system > taches-candidates.txt 2> taches-erreurs.log
find /home/sylvain /home/syl /opt -maxdepth 5 -type f \( -iname '*sync*video*' -o -name 'autoDownloadInterServ*.php' -o -name 'migrate_videos.py' \) -print > scripts-candidats.txt 2> scripts-erreurs.log
```

Consultez localement les tâches candidates, ainsi que la crontab du compte de
service ou root avec vos droits habituels (`sudo crontab -l -u root`, si autorisé).
Pour une unité identifiée : `systemctl cat NOM.service` puis
`journalctl -u NOM.service --since '7 days ago' --no-pager`, en consultation privée.
Notez dans `synchronisation.txt` le compte, l'horaire, le script, le sens du
transfert, les dossiers et la date du dernier succès/échec visible. **Ne joignez
pas les crontabs, unités ou journaux bruts pouvant contenir des secrets.**
Un script présent prouve seulement son existence ; un timer actif et ses journaux
étayent son utilisation. Aucun résultat avec droits insuffisants = inconnu.
Les outils historiques G1 copient par HTTP puis permettent des repointages ; G2
copie par SSH/SCP puis modifie `Video.emplacement`. Aucun n'est nécessaire ici.

## 4. Relever le disque principal, puis récupérer — même terminal Linux

`RACINE`, `LOT` et le répertoire de travail sont ceux de l'étape 3.

```sh
date -u '+%Y-%m-%dT%H:%M:%SZ' > debut-disque.txt
sh inventaire_disque.sh "$RACINE" > lookatthis.tsv 2> inventaire-disque.log || exit 1
awk -F '\t' 'NF != 3 || $2 !~ /^[0-9]+$/ { erreur=1 } END { exit erreur }' lookatthis.tsv || exit 1
wc -l lookatthis.tsv
awk -F '\t' '{n++; octets+=$2} END {printf "fichiers=%d octets=%.0f\n", n, octets}' lookatthis.tsv
sha256sum lookatthis.tsv > disque.sha256 || exit 1
sha256sum -c disque.sha256 || exit 1
date -u '+%Y-%m-%dT%H:%M:%SZ' > disque.ok
exit
```

Attendu : un TSV **sans en-tête**, trois colonnes nom/octets/mtime, journal sans
erreur et `disque.ok`. Un TSV vide n'est valide que si le dossier est réellement
vide et lisible. Le relevé ne descend pas dans les sous-dossiers et ignore les
liens symboliques : confirmez l'absence de vidéos servies de cette façon avant
de qualifier le relevé de complet. Une erreur de permissions rend le relevé
inutilisable pour conclure « absent ». Les fichiers qui arrivent pendant la
collecte peuvent expliquer des écarts : conservez les dates de relevé.

PowerShell, récupération :

```powershell
$DisquePrincipal = Join-Path $Collecte $EtiquettePrincipal
New-Item -ItemType Directory -Path $DisquePrincipal -ErrorAction Stop | Out-Null
scp -P $PortPrincipal "${AccesPrincipal}:fiab-collectes/$Lot/lookatthis.tsv" "${AccesPrincipal}:fiab-collectes/$Lot/disque.ok" "${AccesPrincipal}:fiab-collectes/$Lot/disque.sha256" "${AccesPrincipal}:fiab-collectes/$Lot/stockage.txt" "${AccesPrincipal}:fiab-collectes/$Lot/stockage-erreurs.log" "${AccesPrincipal}:fiab-collectes/$Lot/montages.txt" "${AccesPrincipal}:fiab-collectes/$Lot/inventaire-disque.log" "${AccesPrincipal}:fiab-collectes/$Lot/debut-disque.txt" $DisquePrincipal
if ($LASTEXITCODE -ne 0) { throw 'Récupération disque en échec' }
$Empreinte = ((Get-Content "$DisquePrincipal\disque.sha256") -split '\s+')[0]
if ((Get-FileHash "$DisquePrincipal\lookatthis.tsv" -Algorithm SHA256).Hash -ne $Empreinte) { throw 'Empreinte disque différente' }
Get-Content "$DisquePrincipal\inventaire-disque.log"
$Inventaires["${EtiquettePrincipal}:lookatthis"] = "$DisquePrincipal\lookatthis.tsv"
```

Récupérez également votre `synchronisation.txt` expurgé, s'il a été rédigé :
`scp -P $PortPrincipal "${AccesPrincipal}:fiab-collectes/$Lot/synchronisation.txt" $DisquePrincipal`.

## 5. Produire immédiatement le premier rapport — PowerShell local

Si vous n'avez que le Legacy, laissez `$Inventaires = @{}` : tailles et présences
resteront inconnues. Ajoutez uniquement les inventaires réussis et complets.

```powershell
$ArgumentsAnalyse = @('analyser', '--videos', "$Collecte\extraits\videos.tsv",
    '--matchs', "$Collecte\extraits\matchs.tsv", '--ligues', "$Collecte\extraits\ligues.tsv",
    '--saisons', "$Collecte\extraits\saisons.tsv", '--date-reference', $DateReference,
    '--seuils-age', '60,180,365', '--nature-donnees', 'reelle')
# À CONFIRMER d'après les hôtes réellement référencés ; aucun alias pour un emplacement vide.
$ArgumentsAlias = @('--alias', 'fileserver.sm.syncstats.ca=sidney',
    '--alias', 'syncstats.ca=ovh', '--alias', '5.39.81.14=ovh')
$Rapport = Join-Path $Collecte 'rapport-minimal'
$ArgumentsDisque = @()
foreach ($Cle in $Inventaires.Keys) { $ArgumentsDisque += @('--disque', "$Cle=$($Inventaires[$Cle])") }
python "$Outils\inventaire_video.py" @ArgumentsAnalyse @ArgumentsAlias @ArgumentsDisque --sortie $Rapport
if ($LASTEXITCODE -ne 0) { throw 'Analyse en échec' }
$Bilan = Get-Content "$Rapport\rapport.json" -Raw -Encoding UTF8 | ConvertFrom-Json
$Bilan.repartition.par_serveur | ConvertTo-Json -Depth 8
Get-Content "$Rapport\rapport.md" -Encoding UTF8
```

Attendu : `rapport.md`, `rapport.json`, `videos.jsonl`,
`fichiers_sans_reference.jsonl`. Vérifiez la mention **RÉELLE**, la date, le nombre
de vidéos égal au nombre de lignes de `videos.tsv` moins l'en-tête, et la part
`non_verifie` dans `repartition.par_presence`. Des hôtes inattendus dans
`par_serveur` exigent des alias **confirmés**, puis une nouvelle analyse vers un
autre dossier de sortie. Ne déduisez pas l'hôte d'un emplacement vide.
Si les noms d'hôtes ne correspondent pas, les tailles restent inconnues.

## 6. Compléments indépendants — vous pouvez les différer

### 6a. Plateforme Web — poste Windows autorisé avec `sqlcmd`

Aucun transfert si c'est votre poste ; sinon transférez uniquement
`extraction_plateforme.sql` sur ce poste, puis récupérez le TSV par votre canal
privé habituel (par exemple `scp` si SSH y est déjà disponible).
La connexion active dans le fichier local
`plateformeweb/SyncStatsLive/SyncStatsLive/appsettings.json` donne
`syncstats.live,783` / `syncstats_db` ; ce n'est pas une confirmation runtime.
Vérifiez le schéma `dbo` avec l'administrateur. Utilisez un compte existant SELECT.

```powershell
$ServeurSQL = 'syncstats.live,783'  # À CONFIRMER
$BaseSQL = 'syncstats_db'         # À CONFIRMER
$CompteSQL = Read-Host 'Compte SQL autorisé en lecture'
# sqlcmd demande le mot de passe : ne pas ajouter -P ni définir SQLCMDPASSWORD.
sqlcmd -S $ServeurSQL -d $BaseSQL -U $CompteSQL -b -r 1 -f 65001 -h -1 -W -w 65535 -s "`t" -i "$Outils\extraction_plateforme.sql" -o "$Collecte\vues_plateforme.tsv"
if ($LASTEXITCODE -ne 0) { throw 'Export plateforme en échec : ne pas utiliser ce TSV' }
Get-Content "$Collecte\vues_plateforme.tsv" -TotalCount 3 -Encoding UTF8
Get-FileHash "$Collecte\vues_plateforme.tsv" -Algorithm SHA256
```

Si l'authentification Windows est autorisée, remplacez `-U $CompteSQL` par `-E`.
Conservez la vérification TLS habituelle ; ne contournez pas une erreur de certificat.
Attendu : quatre colonnes **sans en-tête**, clé SyncKey, nombre de vues, deux dates
(ou NULL), aucun message SQL mélangé aux données. `-b` rend l'erreur bloquante,
`-f 65001` évite un TSV UTF-16 illisible par le moteur. Zéro ligne n'est pas une
preuve de zéro visionnement : confirmez la base et la couverture des événements.

### 6b. Stockage secondaire — PowerShell puis Linux OVH

Paramètres à confirmer :

```powershell
$AccesSecondaire = $AccesLegacy  # OVH selon l'hypothèse ; à adapter
$PortSecondaire = $PortLegacy
$EtiquetteSecondaire = 'ovh'
ssh -p $PortSecondaire $AccesSecondaire "umask 077; mkdir -p fiab-collectes/$Lot"
if ($LASTEXITCODE -ne 0) { throw 'Préparation secondaire en échec' }
scp -P $PortSecondaire "$Outils\inventaire_disque.sh" "${AccesSecondaire}:fiab-collectes/$Lot/"
if ($LASTEXITCODE -ne 0) { throw 'Transfert secondaire en échec' }
ssh -p $PortSecondaire $AccesSecondaire
```

Sur ce serveur, exécutez les blocs Linux des étapes **3 et 4** en renseignant
`RACINE='/home/syl/lookatthis'` et le même `LOT`.
De retour en PowerShell, exécutez le bloc suivant, puis **le bloc de récupération
de l'étape 4**, qui utilisera ces valeurs :

```powershell
$AccesPrincipal = $AccesSecondaire
$PortPrincipal = $PortSecondaire
$EtiquettePrincipal = $EtiquetteSecondaire
```

Il ajoutera `ovh:lookatthis` à `$Inventaires` sans retirer `sidney:lookatthis`.
Si le secondaire n'est pas OVH, adaptez aussi les alias et son étiquette.

Pour chaque dossier `vidsintegraux` effectivement servi : relevez-le séparément
avec `sh inventaire_disque.sh /CHEMIN_CONFIRME/vidsintegraux > vidsintegraux.tsv`,
vérifiez code retour/format/SHA-256 comme à l'étape 4, récupérez le TSV puis ajoutez :
`$Inventaires['sidney:vidsintegraux'] = 'CHEMIN_LOCAL_DU_TSV'` (ou `ovh:vidsintegraux`).
Ne fournissez jamais un TSV vide pour simuler un dossier non relevé. Relevez de la
même façon tout autre volume confirmé ; le moteur attend les étiquettes logiques
`lookatthis` et `vidsintegraux`, un relevé complet par couple serveur/dossier.

### 6c. Recalculer avec les seuls compléments disponibles — PowerShell

```powershell
$ArgumentsDisque = @()
foreach ($Cle in $Inventaires.Keys) { $ArgumentsDisque += @('--disque', "$Cle=$($Inventaires[$Cle])") }
$ArgumentsPlateforme = @()
# Exécutez cette ligne uniquement après un export plateforme validé :
# $ArgumentsPlateforme = @('--vues-plateforme', "$Collecte\vues_plateforme.tsv")
$Rapport = Join-Path $Collecte ('rapport-complement-' + (Get-Date -Format 'HHmmss'))
python "$Outils\inventaire_video.py" @ArgumentsAnalyse @ArgumentsAlias @ArgumentsDisque @ArgumentsPlateforme --sortie $Rapport
if ($LASTEXITCODE -ne 0) { throw 'Analyse complémentaire en échec' }
```

Le chemin minimal reste consultable. Conservez la même date de référence pour
comparer les rapports. Un échec d'une source ne doit pas empêcher d'analyser les autres.

## 7. Analyses prioritaires et dossier à transmettre — PowerShell local

À exécuter après l'étape 5 **ou** 6c ; `$Rapport` désigne la version à étudier.

```powershell
$Bilan = Get-Content "$Rapport\rapport.json" -Raw -Encoding UTF8 | ConvertFrom-Json
$Bilan.repartition.par_ligue | ConvertTo-Json -Depth 10
$Bilan.repartition.par_anciennete | ConvertTo-Json -Depth 10
$Bilan.utilisation.distribution_legacy_nb_vues | ConvertTo-Json
$Bilan.utilisation.distribution_plateforme_par_sequence | ConvertTo-Json
$Bilan.multicamera.sequences_par_nb_angles | ConvertTo-Json -Depth 10
$Bilan.croisements | ConvertTo-Json -Depth 10
python "$Outils\inventaire_video.py" requete --modele "$Rapport\videos.jsonl" --presence absent --lister
if ($LASTEXITCODE -ne 0) { throw 'Requête présence en échec' }
```

Les croisements automatiques utilisent **âge ≥ 60, 180, 365 jours** depuis la date
du match. Pour votre demande strictement « plus de », utilisez respectivement
61, 181, 366 jours (un an est ici conventionnellement 365 jours) :

```powershell
foreach ($Age in 61,181,366) {
    python "$Outils\inventaire_video.py" requete --modele "$Rapport\videos.jsonl" --age-min $Age --utilisation aucune_vue_connue
    if ($LASTEXITCODE -ne 0) { throw 'Requête ancienneté en échec' }
}
```

Pour obtenir ces seuils stricts dans un fichier, les absents et les présomptions
d'archives/copies, exécutez ce bloc local (aucune connexion) :

```powershell
$Videos = @(Get-Content "$Rapport\videos.jsonl" -Encoding UTF8 | ForEach-Object { $_ | ConvertFrom-Json })
$Absentes = @($Videos | Where-Object { $_.presence_fichier -eq $false })
ConvertTo-Json -InputObject $Absentes -Depth 12 | Set-Content "$Rapport\references_absentes.json" -Encoding UTF8
$Secondaire = 'ovh' # À CONFIRMER ; nom physique seulement, aucune hypothèse de rôle automatique
$FichiersSecondaires = @(
    foreach ($Video in $Videos) {
        if ($Video.serveur_reference -eq $Secondaire -and $Video.presence_fichier -eq $true) {
            [pscustomobject]@{ emplacement = "$Secondaire`:$($Video.dossier_attendu)"; nom = $Video.nom_fichier; taille_octets = $Video.taille_octets; origine = 'reference_directe' }
        }
        foreach ($Copie in $Video.copies_autres_emplacements) {
            if ($Copie.emplacement.StartsWith("${Secondaire}:")) {
                [pscustomobject]@{ emplacement = $Copie.emplacement; nom = $Video.nom_fichier; taille_octets = $Copie.taille_octets; origine = 'copie_presumee' }
            }
        }
    }
)
$FichiersSecondaires = @($FichiersSecondaires | Group-Object { ConvertTo-Json -InputObject @($_.emplacement, $_.nom) -Compress } | ForEach-Object { $_.Group[0] })
$CouvertureSecondaire = @($Inventaires.Keys | Where-Object { $_.StartsWith("${Secondaire}:") })
$OctetsSecondaires = $null
if ($CouvertureSecondaire.Count -gt 0) {
    $OctetsSecondaires = 0L
    foreach ($Fichier in $FichiersSecondaires) { $OctetsSecondaires += $Fichier.taille_octets }
}
$SeuilsStricts = @{}
foreach ($Age in 61,181,366) {
    $Texte = python "$Outils\inventaire_video.py" requete --modele "$Rapport\videos.jsonl" --age-min $Age --utilisation aucune_vue_connue
    if ($LASTEXITCODE -ne 0) { throw 'Requête ancienneté en échec' }
    $SeuilsStricts["age_ge_$Age"] = ($Texte -join "`n" | ConvertFrom-Json)
}
$Priorites = [ordered]@{
    date_reference = $DateReference
    inventaires_fournis = @($Inventaires.Keys)
    seuils_strictement_superieurs = $SeuilsStricts
    secondaire_a_confirmer = $Secondaire
    dossiers_secondaires_releves = $CouvertureSecondaire
    octets_secondaires_references_connus = $OctetsSecondaires
    fichiers_secondaires_references = $FichiersSecondaires
    marqueurs_archive_legacy = @($Videos | Where-Object { $_.etat_legacy -eq 'archive' })
    interpretation = 'Copies presumees sans empreinte ; archive Legacy declarative ; couverture limitee aux dossiers releves.'
}
$Priorites | ConvertTo-Json -Depth 15 | Set-Content "$Rapport\priorites.json" -Encoding UTF8
```

Le volume secondaire est dédoublonné par emplacement/nom : il couvre les fichiers
référencés trouvés, directement ou comme copie, sur les dossiers secondaires
relevés. Les fichiers sans référence sont comptés séparément dans
`rapport.json → fichiers_sans_reference_video_connue` et listés dans
`fichiers_sans_reference.jsonl`. Ne les ajoutez pas aux références pour attribuer
une ligue ou un âge de match. `etat_legacy=archive` reste un marqueur déclaratif :
sa liste expose les tailles connues/inconnues et les copies, sans prouver un archivage.

**Lecture correcte des résultats :**

- `null` = inconnu ; **0** = valeur nulle mesurée dans la source disponible.
  `octets_connus=0` avec des tailles inconnues ne signifie pas volume total nul.
- Absence physique = nom absent d'un dossier inventorié complètement sur l'hôte
  référencé ; dossier non relevé = `presence_fichier=null`. La liste ne couvre que
  les références Legacy, pas toutes les références plateforme/backend.
- Sans plateforme : `non_fourni` ; avec export mais clé absente : `non_synchronise`.
  Les deux signifient visionnements plateforme inconnus, pas zéro.
- « Aucune vue connue » regroupe les sources disponibles à zéro ; cela ne prouve
  pas l'absence historique de lecture. Le croisement `aucune_vue_2_sources` exige
  les deux compteurs connus à zéro. Les âges inconnus sont exclus des seuils,
  mais conservés dans la tranche `inconnu` de la répartition générale.
- Legacy compte des affichages par angle ; plateforme compte des premières
  ouvertures par IP et par séquence, pas des lectures par angle. Ne les additionnez
  pas. La date plateforme est celle de la dernière nouvelle IP, pas de la dernière lecture.
- « Même nom / même taille » est une présomption de copie ; aucun contrôle de
  contenu n'est réalisé. Les candidats sans référence peuvent appartenir à une
  autre source non extraite. Aucun de ces résultats n'autorise une suppression.
- Les volumes sont des octets connus, dédoublonnés par fichier dans chaque groupe.
  Un fichier partagé entre deux ligues peut apparaître dans chacune : ne sommez
  pas ces groupes pour remplacer le total global.

Rédigez dans `$Collecte\contexte.txt` : rôles observés des hôtes, chemins réels,
dates de collecte, sources absentes/partielles, erreurs éventuelles, alias confirmés,
conclusion sur la synchronisation (ou « inconnue »). Joignez à votre assistant :
`rapport.md`, `rapport.json`, `priorites.json`, `references_absentes.json`,
`fichiers_sans_reference.jsonl` et ce contexte. Joignez `videos.jsonl` si une
analyse détaillée est nécessaire. Conservez les TSV et empreintes pour les
recalculs ; **aucun fichier d'accès, configuration complète ou journal privé**.

## Vérification locale du livrable (14 décembre 2026)

Les six outils d'origine, le README, les 22 tests et la fiche architecturale FIAB
sont présents ; les 22 tests synthétiques ont été relancés avec succès. Aucun
outil d'origine n'a été modifié. Les 11 blocs PowerShell ont passé la validation
syntaxique. Le bloc de résultats prioritaires a été exécuté sur deux jeux
synthétiques (principal seul, puis principal + secondaire) : distinction
absent/inconnu, dédoublonnage des copies, marqueur archive et seuils d'âge vérifiés.
La validation shell n'a pas pu être relancée
dans ce poste Windows (WSL et Git Bash refusés par l'environnement) ; la fiche
du 11 décembre consigne leur validation antérieure. Aucun SQL réel, SSH, inventaire
serveur ou déploiement n'a été exécuté. Cette recette est le point de reprise
opérationnel FIAB dans le domaine `site-web` ; le suivi canonique du dépôt frère
est consulté en lecture seule et n'est pas modifié par ce mandat.
