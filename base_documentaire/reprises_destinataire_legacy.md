# Reprises serveur — contrat destinataire Legacy (reprises-destinataire-v1)

15 décembre 2026. Responsable : agent-siteweb. Mandat Reprises du 14 décembre 2026
([source Backend](../../backend/backend/docs/medias/reprises-mandats-integration-2026-12-13.md)).
Implémentation et tests **locaux** uniquement. Le transport HTTP v1 est implémenté dans
`fileserver`, **inactif** par défaut. Aucun accès au fileserver déployé, aucune migration
appliquée, aucune mise en service. Mis à jour le 15 décembre après le relais Backend
(transport v1, validation MariaDB/Percona, PHP 7.4), puis le 16 décembre : raccord de
l'identité technique Backend (voir « Authentification du destinataire ») et préparation
de la recette ([bilan du 16 décembre](reprises_destinataire_recette_2026-12-16.md)).

## Périmètre et frontières

| Élément | Emplacement | Statut |
| --- | --- | --- |
| Dépôt durable (`IStockageDurableReprises`) | `api/lib/reprises_destinataire_depot.php` | implémenté, testé localement |
| Publication Legacy (`IPublicationReprises`) | `api/lib/reprises_destinataire_publication.php` | implémenté, testé localement |
| Accès SQL (PDO, mysqli) | `api/lib/reprises_destinataire_sql.php` | PDO (SQLite) et mysqli (MariaDB 10.6, Percona 5.7) testés |
| Transport HTTP v1 | `fileserver/syncscript/reprisesTransport.php`, `fileserver/syncscript/reprises/transport.php` | implémenté, **inactif**, testé localement |
| Vérification d'identité Backend | `api/lib/reprises_destinataire_identite.php` | implémentée (16 déc.), testée en TLS réel contre un Backend simulé |
| Tests d'identité | `test/unit/reprises_destinataire_identite_test.php`, `reprises_identite_support.php`, `reprises_identite_backend_simule.php` | voir « Preuves » |
| Copie de la bibliothèque | `fileserver/syncscript/reprises/lib/` + `MANIFESTE.sha256` | copie conforme, vérifiée par test |
| Tests du transport | `fileserver/tests/reprises/transport_test.php` | voir « Preuves » |
| Migration additive | `db/2026-12-15_reprises_destinataire.sql` | **non appliquée** |
| Contrat exécutable | `test/unit/reprises_destinataire_test.php`, `test/fixtures/reprises_destinataire/contrat-v1.json` | voir « Preuves » |
| Segments réels + ffmpeg | `test/unit/reprises_destinataire_segments_test.py` | voir « Preuves » |

- La source de la bibliothèque est `site-web/api/lib`. `fileserver/syncscript/reprises/lib`
  en est une copie octet pour octet (manifeste SHA-256, contrôlé par le test du transport) :
  `api/` n'est pas monté dans le conteneur fileserver. Toute modification se fait dans
  site-web, puis la copie et le manifeste sont régénérés.
- Compatible **PHP 7.4** : le rôle `infraascode/roles/fileserver` construit sur
  `php:7.4-apache`, avec mysqli seul (pas de pdo_mysql). Sous 7.4, `fsync()` n'existe
  pas : seul `fflush()` est appliqué, et la durabilité après une coupure d'alimentation
  dépend alors du noyau.
- Propriété applicative de fileserver attribuée à agent-siteweb par le mandat Reprises.
  Le registre (`AGENTS_REGISTRY.md`) l'indique encore comme « proposé, non actif » ; son
  report revient à agent-architecture.
- Backend choisit les coupes, les révisions et les clés. Le destinataire ne fabrique
  aucune révision, ne relit aucun réglage caméra et ne décide d'aucune coupe.
- Les highlights suivent la conservation historique : l'objet durable n'expire pas
  ici. L'intégrale reste temporaire selon MediaMTX ; rien ici ne prolonge ni ne
  réserve des segments.

## Dépôt durable

Arborescence sous une racine dédiée, distincte des segments MediaMTX et de `lookatthis/` :
`tmp/` (temporaires bornés), `objets/ab/<sha256>.mp4`, `recus/depot/<sha256(clé)>.json`,
`etapes/<sha256>.json`, `verrous/`.

1. Validation : `cleDepot` (texte Backend ≤ 200), `clipId`/`artefactId` UUID minuscules,
   `revisionRendu` ≥ 1, `sha256` hexadécimal de 64 caractères, `taille` > 0 et ≤ `tailleMax`
   (512 Mio par défaut).
2. Verrou exclusif par clé (`flock`). Même clé et même empreinte de demande : le reçu
   initial est rendu inchangé, sans relire le flux. Même clé avec une autre demande :
   `conflit_depot`.
3. Copie bornée vers `tmp/*.part` : arrêt dès que la taille déclarée est dépassée,
   SHA-256 incrémental, `fsync`, puis `rename` atomique vers l'objet. C'est une copie
   réelle : jamais de lien vers la source. Contrôle d'espace libre. Les temporaires
   orphelins sont purgés après le TTL (1 h par défaut).
4. Relecture intégrale de l'objet final (hash et taille), puis reçu scellé écrit
   atomiquement.

Reçu (champs du record `RecuDepotReprise` plus des extensions additives) :
`cleDepot`, `referenceDurable` (`rdv1:sha256:<sha>`, opaque), `sha256`, `taille`,
`lectureVerifiee=true`, `verifieUtc` (`yyyy-MM-ddTHH:mm:ss.fffZ`), `clipId`, `revisionRendu`,
`artefactId`, `empreinteDemande`, `contrat`, `controle`. Ce reçu satisfait
`GarantiesPublicationReprises.VerifierDepot`.

**Ce que le reçu atteste, et ce qu'il n'atteste pas.** `lectureVerifiee` atteste la
relecture des octets. Elle n'atteste pas l'aptitude à la lecture. Trois étapes
distinctes vivent dans `etapes/<sha>.json` et ne modifient jamais le reçu :
`aptitude` (décodage intégral par ffmpeg), `filigrane` et `vignette`. Chacune vaut
`en_attente | reussi | echec | non_requis`.

Reçu illisible (tronqué, ou `controle` invalide) : `lireRecu` lève `recu_illisible`.
Un nouveau dépôt sous la même clé préserve le fichier en `*.illisible-*.json`,
revérifie l'objet et réécrit le reçu. Un objet altéré est mis en quarantaine,
jamais écrasé en silence.

## Publication Legacy

Elle réutilise la mécanique historique, sans modifier `videoUpload.php`,
`preEnregistre.php` ni les lectures :

| Référence de la demande | Effet Legacy |
| --- | --- |
| `evenementNatif` = `TableEvenement0` / `event_id` | `Video.type = 0`, `Video.reference = event_id` (lu par `getEvenementsAvecVideos`, la lecture sportive et `getListeVideoDeEventId`) |
| `evenementNatif` = `Clips` / `clipId` | `Video.type = 5`, `Video.reference = Clips.clipId` (lu par `getMatchEnCours` et `getListeVideoDeEventId`) |
| `matchNatif` = `TableMatch` / `match_id` | `Video.nomMatch = match_id` interne (convention de `preEnregistreVideo.php` depuis 2017 ; les lectures acceptent `match_id` ou `matchIdRef`) |
| `cameraNative.id` | `Video.camId` |
| `chronoUnixMs` (facultatif) | `Video.chrono` |
| configuration `emplacement` | `Video.emplacement` (hôte servant `lookatthis/`) |
| Clip + révision de rendu | `Video.nomFichier = reprise_<clipId sans tirets>_r<revisionRendu>.mp4` |

Toutes les références natives doivent porter l'instance configurée
(`instance_incorrecte` sinon). Le match doit exister, et l'événement ou le clip
doit appartenir à ce match (`TableEvenement0.match_event_id` ou `Clips.matchId`
égal à `TableMatch.matchIdRef`). Sinon : `reference_native_introuvable` (rejouable)
ou `reference_native_incoherente`.

**Champs consolidés avec Backend (15 décembre).**
- `evenementNatif` provient de la corrélation native tardive Backend
  (`TableEvenement0`/`event_id` ou `Clips`/`clipId`). Il n'est jamais fabriqué ;
  sans lui, aucune lecture historique ne verrait la vidéo.
- `chronoUnixMs` est l'instant original du fait, nul pour un retrait. Pour un retrait,
  le destinataire ignore la valeur reçue : elle n'entre ni dans l'empreinte ni dans un
  effet.
- Clés choisies par Backend : `depot:<clip>:r<rendu>`, `pub:<clip>:f<fait>:r<rendu>`,
  `pub:<clip>:f<fait>:retrait`. Le destinataire n'interprète pas leur forme : seules
  l'égalité de clé et l'empreinte de la demande comptent.

### Machine d'états par Clip

La table `RepriseLegacyClip` (`vide | publie | retire`) mémorise la révision
maximale `(revisionFait, revisionRendu)`. La table `RepriseLegacyRecu` contient un
reçu immuable par clé, refus compris.

1. Verrou du Clip : ligne de garde insérée si elle manque, puis `SELECT … FOR UPDATE`.
   Un interblocage InnoDB (1213), une attente de verrou dépassée (1205) ou un verrou
   SQLite occupé rejouent toute la transaction, jusqu'à 8 essais
   (`concurrence_transitoire`, rejouable, au-delà). Des interblocages réels ont été
   observés et absorbés en recette MariaDB.
2. Clé déjà connue avec la même empreinte : reçu initial (ACK perdu). Avec une autre
   empreinte : `conflit_publication`.
3. Refus persistés, donc stables au rejeu :
   - `revision_inferieure` : révision de fait plus basse, ou même révision de fait
     avec un rendu ≤ au rendu courant ;
   - `clip_retire` : un retrait n'est levé que par une révision de fait supérieure ;
   - `remplacement_requis` : `publication` alors que le Clip est publié ;
   - `aucune_publication_a_remplacer` ;
   - `precedente_incorrecte` : `clePublicationPrecedente` doit désigner la
     publication courante.
4. Erreurs non persistées, rejouables ou corrigibles : `depot_non_verifie`,
   `objet_durable_altere`, `aptitude_non_verifiee` (lorsque `aptitudeRequise`),
   `fichier_inapte_lecture`, références natives.
5. `publication` / `remplacement` :
   - relecture de l'objet durable, puis copie vers `lookatthis/.<nom>.tmp` et
     `rename` atomique, puis relecture du fichier public ;
   - puis la ligne `Video` : `INSERT`, ou `UPDATE` du même `videoId` pour un
     remplacement, sans doublon ;
   - puis l'état et le reçu, puis le commit ;
   - après le commit : suppression de l'ancien fichier public et demande des dérivés
     (`demandeDerives` ; en production, la file `watermark-<env>` déjà utilisée par
     `videoUpload.php`). Un échec de cette demande laisse la publication valide,
     avec des dérivés `en_attente`.
6. `retrait` (`depot` nul) :
   - `DELETE` de la ligne `Video` et suppression du fichier public. L'objet durable
     reste conservé.
   - Un retrait avant toute publication crée une barrière contre une publication
     tardive.

`Video` est en MyISAM : une insertion survit à un rollback. Le nom déterministe
permet de retrouver la ligne après un crash (`nomFichier`, `type`, `reference`).
Le rejeu de la même clé la réutilise sans doublon.

Reçu de publication : `clePublication`, `clipId`, `revisionFait`, `revisionRendu`,
`operation`, `etat` (`publie | retire | refuse`), `motif`, `mediaNatif`
(`{instance, table:"Video", id}`), `fichier` (`emplacement`, `nomFichier`, `url`,
`sha256`, `taille`, `referenceDurable`), `verifieUtc`, plus `etapes` (instantané) et
`derivesAttendus` (`filigrane`, `vignette`), ou `videoRetire` pour un retrait.
`lireEtatClip` donne l'état courant et les étapes vivantes. Un reçu illisible lève
`recu_illisible`. Le rejeu de la même clé le reconstruit depuis les colonnes
d'autorité (`reconstruit:true`) et conserve l'original dans `recuIllisibleJson`.
Aucun effet n'est rejoué.

## Transport HTTP v1 (fileserver, inactif)

Transport proposé par Backend et confirmé par le destinataire, avec les précisions
ci-dessous. Base :
`https://<hôte fileserver>/syncscript/reprisesTransport.php`. La route passe par le
PATH_INFO, sans réécriture Apache.

- `GET` / `PUT {base}/reprises/v1/depots/{cle}`. Le `PUT` porte :
  - un corps binaire ;
  - un `Content-Length` obligatoire, égal à `taille` (sinon `longueur_requise` ou
    `longueur_incoherente`). Le transfert fragmenté est refusé ;
  - l'en-tête `X-Reprises-Demande` : JSON ASCII imprimable de 4 096 octets au plus.
- `GET` / `PUT {base}/reprises/v1/publications/{cle}`. Le `PUT` porte la demande JSON,
  de 64 Kio au plus (`demande_trop_grande`).
- La clé du chemin (décodée une fois, sans `/`) doit égaler celle du corps
  (`cle_incoherente`). Le contrôle a lieu avant toute lecture du flux.
- Codes :
  - `200` : reçu, refus métier compris ;
  - `404` : `cle_inconnue` (GET) ou `route_inconnue` ;
  - `409` : `conflit_*` ;
  - `422` : non conforme ;
  - `503` : rejouable (dont `aptitude_non_verifiee`, `concurrence_transitoire`,
    `erreur_interne`) ;
  - `500` : `recu_illisible` ;
  - `401` : `identite_refusee` ;
  - `403` : `capacite_insuffisante` (principal authentifié autre que `backend-reprises`) ;
  - `503` : `verification_identite_indisponible` (rejouable) ;
  - `405` : méthode (avec `Allow: GET, PUT`).
- Corps d'erreur : `{"cause","rejouable"}`. `Cache-Control: no-store`. Aucune
  redirection n'est jamais émise.
- **Inactivité et identité.** Sans configuration privée, ou avec `actif ≠ true`, la
  réponse est `503 transport_inactif` (non rejouable). Sans vérificateur d'identité
  configuré, ou s'il refuse, la réponse est `401`. Il n'existe aucun mode permissif.
  L'identité est établie **avant** la route et avant toute lecture du corps.
- Configuration privée hors dépôt : `scriptsphp/reprises_config.php`, ou la variable
  `REPRISES_CONFIG`. Modèle : `syncscript/reprises/config.exemple.php`.
  `syncscript/reprises/.htaccess` interdit l'accès direct à la bibliothèque.
- Un timeout signifie un effet incertain : il faut relire le reçu, puis rejouer la
  même clé.

Besoins d'exploitation (agent-ci-cd, autorisation distincte) :
- un volume durable **hors** `/var/www/html`, car `Options Indexes` y est actif ;
- le même système de fichiers pour `tmp/` et `objets/` (condition du `rename`
  atomique) ;
- l'application de la migration 2026-12-15 sur la base Legacy qui porte `Video` ;
- `LimitRequestBody` Apache compatible avec `tailleMax` ;
- l'identité technique et l'activation.

### Authentification du destinataire (16 décembre)

Raccord au contrat Backend ratifié
([workflow_identites_techniques_reprises.md](../../backend/backend/docs/syncup/contrats/workflow_identites_techniques_reprises.md),
« Raccord destinataire fileserver »). Aucun second système d'identité : le destinataire ne
stocke aucun secret, aucune liste de jetons, aucun cache.

- Configuration : `'identite' => reprisesVerificateurIdentiteBackend(['url' => 'https://<Backend>/api/reprises/identites/verification-destinataire', ...])`.
  Options : `delaiConnexionMs` (2000), `delaiTotalMs` (5000), `caFichier`, `proxy`
  explicite, `installationAttendue` (UUID officiel de `backend-reprises`, facultatif).
  L'URL doit être `https://` absolue ; sinon la configuration échoue au chargement.
- Chaque requête (GET compris) relaie le seul Bearer entrant par `POST` sans corps :
  curl, HTTPS seul, certificat et nom d'hôte vérifiés, aucune redirection suivie, proxy
  d'environnement ignoré, réponse bornée à 4 Kio, délais bornés.
- Justificatif absent ou hors format Backend (`sst_` + 64 hexadécimaux majuscules) :
  `401` sans appel réseau. `Authorization` est lu dans `HTTP_AUTHORIZATION`,
  `REDIRECT_HTTP_AUTHORIZATION`, sinon `apache_request_headers()` (mod_php sans
  `CGIPassAuth`).

| Réponse du point de contrôle | Effet destinataire |
| --- | --- |
| `200` + `autorise:true`, `installationId` UUID, `producteur:"backend-reprises"` (+ installation épinglée si configurée) | opération traitée |
| `401` (`jeton_invalide`, `revoquee`, `inactivite_expiree`) | `401 identite_refusee` |
| `403 producteur_interdit`, ou `200` avec un autre producteur ou une autre installation | `403 capacite_insuffisante` |
| tout autre cas : connexion, délai, TLS, `5xx`, `429`, `503 identites_inactives`, `403` d'une autre cause, redirection, JSON non conforme ou trop grand | `503 verification_identite_indisponible`, rejouable |

L'adaptateur Backend traite déjà `401`/`403` comme `identite_refusee` non rejouable et
`503` comme rejouable avec la cause du corps : aucun changement de contrat. Les échecs sont
journalisés (`[reprises] verification identite : …`) sans jamais le Bearer.
Le rejeu après perte d'ACK est indépendant du jeton : la même clé rend le reçu initial
sous un successeur après rotation ; un jeton révoqué ne peut plus relire un reçu.

### Exécuteurs d'aptitude et de filigrane (production)

- **Aptitude.** Décoder intégralement l'objet durable (`ReprisesDepot::verifierAptitude`,
  ou ffmpeg hors PHP), puis `enregistrerEtape(sha, 'aptitude', reussi|echec)`. La
  publication attend `reussi` (`aptitude_non_verifiee`, 503 rejouable) et refuse
  `echec` (`fichier_inapte_lecture`).
- **Filigrane.** L'exécuteur existant (file `watermark-<env>`) remplace le fichier public
  sur place : son hash diverge alors volontairement du dépôt. Il doit :
  - décoder intégralement le fichier filigrané avant de le substituer ;
  - puis enregistrer `enregistrerEtape(<sha256 du dépôt>, 'filigrane', reussi|echec)`,
    avec en détail le SHA-256 du fichier public produit.

  L'objet durable n'est jamais filigrané ni modifié. Le reçu de publication reste
  celui du fichier déposé.
- **Vignette.** Même principe (`vignette`).
- Ces exécuteurs ne sont pas modifiés ici. Leur raccord demande une autorisation
  séparée.

## Preuves

Le 16 décembre 2026 (mêmes images, réseau Docker interne, bases jetables supprimées) :

| Suite | PHP 7.4 SQLite | PHP 8.3 SQLite | MariaDB 10.6 (7.4 / 8.3) | Percona 5.7.44 (7.4 / 8.3) |
| --- | --- | --- | --- | --- |
| `reprises_destinataire_test.php` | 22/22 | 22/22 | 22/22 · 22/22 | 22/22 · 22/22 |
| `reprises_destinataire_identite_test.php` (TLS réel inclus) | 12/12 | 12/12 | — | — |
| `fileserver/tests/reprises/transport_test.php` | 9/9 | 9/9 | 10/10 · 10/10 | 10/10 · 10/10 |
| `reprises_destinataire_segments_test.py` (ffmpeg hôte) | 1/1 | | | |

Le test HTTP réel utilise désormais le vrai vérificateur : `php -S` lance le transport,
qui relaie le Bearer en TLS (certificat jetable, nom d'hôte vérifié) à un Backend simulé
reproduisant `IdentitesReprisesController`. Il couvre 401 absent/révoqué/expiré/invalide,
403 principal mobile, 503 Backend en panne (aucun dépôt), puis dépôt de 24 Mio avec
`post_max_size=1M` et `memory_limit=16M`, publication, rejeu sous jeton pivoté sans
doublon `Video`, et absence du Bearer dans le journal du serveur.

Exécutées localement le 15 décembre 2026 (Docker 28.1.1, ffmpeg de l'hôte). Images
`reprises-php74-mysqli:local` et `reprises-php83-mysql:local` construites hors réseau
(`docker-php-ext-install`), bases sur un réseau Docker interne.

| Suite | PHP 7.4 SQLite | PHP 8.3 SQLite | MariaDB 10.6 (7.4 / 8.3) | Percona 5.7.44 (7.4 / 8.3) |
| --- | --- | --- | --- | --- |
| `reprises_destinataire_test.php` | 22/22 | 22/22 | 22/22 · 22/22 | 22/22 · 22/22 |
| `fileserver/tests/reprises/transport_test.php` | 6/6 | 6/6 | 7/7 (7.4, HTTP réel inclus) | 7/7 (7.4, HTTP réel inclus) |

- En mode MySQL, la migration est appliquée telle quelle : tables de reprise en
  InnoDB, `Video`/`TableMatch`/`TableEvenement0`/`Clips` en MyISAM (vérifié par
  `information_schema`). Une base `reprises_jetable_*` est créée par test, puis
  supprimée (0 restante).
- Concurrence réelle : 8 processus mysqli. MariaDB a compté 15 interblocages InnoDB
  (`Innodb_deadlocks`), absorbés par le rejeu transactionnel ; Percona en signale aussi.
- Le crash après insertion `Video` est vérifié avec un vrai MyISAM : la ligne survit
  au rollback, puis est réutilisée sans doublon.
- Le parcours HTTP réel passe par `php -S`, le PATH_INFO, mysqli et curl sans suivi
  de redirection : 401 sans identité, puis dépôt, relecture, publication et
  relecture, ligne `Video` type 0 / référence 500 / chrono exact.

Mode MySQL (serveur jetable sur un réseau interne, base créée puis supprimée par test) :

```
docker run --rm --network <reseau-interne> -e REPRISES_MYSQL_HOTE=<conteneur> -e REPRISES_MYSQL_UTILISATEUR=root -e REPRISES_MYSQL_MOT_DE_PASSE=<jetable> -v "<site-web>:/app:ro" --tmpfs /tmp -w /app reprises-php74-mysqli:local php test/unit/reprises_destinataire_test.php
docker run --rm --network <reseau-interne> -e REPRISES_MYSQL_HOTE=<conteneur> ... -v "<fileserver>:/fileserver:ro" -v "<site-web>:/siteweb:ro" --tmpfs /tmp reprises-php74-mysqli:local php /fileserver/tests/reprises/transport_test.php
```

Exécutions précédentes, PHP 8.3 / SQLite :

- `reprises_destinataire_test.php` : 22 tests, 0 échec, sur trois passages
  consécutifs en montage lecture seule après génération de la fixture. Avant la
  génération, seul le test de fixture échouait, comme attendu.
- `reprises_destinataire_segments_test.py` : 1 test, OK (7,5 s). Le contrôle de
  décodage rejette un MP4 tronqué de moitié (`Invalid NAL unit size`) : il n'est
  donc pas vacuement vrai.

```
docker run --rm --pull=never --network none -v "$PWD:/app:ro" --tmpfs /tmp -w /app php:8.3-cli php test/unit/reprises_destinataire_test.php
docker run --rm --pull=never --network none -v "$PWD:/app" -e REPRISES_ECRIRE_FIXTURE=1 --tmpfs /tmp -w /app php:8.3-cli php test/unit/reprises_destinataire_test.php
python test/unit/reprises_destinataire_segments_test.py
```

Scénarios couverts :
- dépôt nominal, ACK perdu, conflit et contenu non conforme ;
- crash après l'objet et avant le reçu ;
- purge des temporaires, reçu illisible, dépôt concurrent (6 processus) ;
- indépendance des segments ;
- publication `TableEvenement0`/`Clips` et URL historique identique au reçu ;
- ACK perdu, révisions inférieures, remplacement explicite et ancien reçu préservé ;
- retrait avant et après publication ;
- crash après visibilité, après insertion `Video` et avant commit ;
- crash pendant un retrait, reçu illisible, dérivé en attente ;
- vérifications avant effet, publication concurrente (8 processus) ;
- fixture octet pour octet ;
- segments MPEG-TS réels supprimés, puis décodage intégral par ffmpeg de l'objet
  durable et du fichier publié.

Limites :
- Le schéma `Video` de la recette est une hypothèse : aucun DDL réel n'est versionné.
  Les colonnes viennent de l'inventaire Legacy, en MyISAM.
- Apache (`mod_php`, `.htaccess`, `LimitRequestBody`, exposition de `Authorization`)
  n'est pas exercé : le test HTTP utilise le serveur intégré de PHP, et l'image
  `php:7.4-apache` n'est pas présente localement.
- Le point de contrôle Backend est simulé d'après son code ; l'appel contre la vraie API
  Backend reste à faire en recette (voir le bilan du 16 décembre).
- Les exécuteurs de filigrane et de vignette ne sont pas modifiés (voir ci-dessus).
- la purge des anciens fichiers publics après un crash postérieur au commit relève
  de l'inventaire.
