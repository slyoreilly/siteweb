# Reprises serveur — destinataire authentifié et préparation de la recette intégrée

16 décembre 2026. Responsable : agent-siteweb. Complète le
[contrat destinataire](reprises_destinataire_legacy.md). Travail **local et jetable**
uniquement : aucun commit, push, déploiement, accès à un système déployé ni base de
production. Les dépôts Backend, ETL et infraascode ont été lus sans modification. Les
mécanismes restent désactivés par défaut (`actif = false`, `identite = null`).

## 1. Ce qui a changé

| Dépôt | Fichier | Changement |
| --- | --- | --- |
| site-web | `api/lib/reprises_destinataire_identite.php` (nouveau) | Vérificateur `ReprisesVerificationIdentite` et fabrique `reprisesVerificateurIdentiteBackend()` : relais du Bearer au point de contrôle Backend, fermé sur panne. |
| site-web | `test/unit/reprises_destinataire_identite_test.php`, `reprises_identite_support.php`, `reprises_identite_backend_simule.php` (nouveaux) | 12 tests, dont 4 en TLS réel (curl) contre un Backend simulé reproduisant `IdentitesReprisesController`. |
| fileserver | `syncscript/reprises/transport.php` | Issues d'identité 401 / 403 `capacite_insuffisante` / 503 `verification_identite_indisponible` ; `reprisesTransportServeur()` (repli `apache_request_headers()`). |
| fileserver | `syncscript/reprisesTransport.php` | Utilise `reprisesTransportServeur()`. |
| fileserver | `syncscript/reprises/config.exemple.php` | Exemple commenté du vérificateur ; reste inactif. |
| fileserver | `syncscript/reprises/lib/` + `MANIFESTE.sha256` | Copie conforme, 5 fichiers (identité ajoutée). |
| fileserver | `tests/reprises/transport_test.php` | +3 tests purs ; test HTTP réel avec le vrai vérificateur TLS, PUT de 24 Mio. |

Le dépôt durable, la publication, les reçus, les clés et la migration du 15 décembre sont
**inchangés** (manifeste identique pour les quatre fichiers existants). Aucun réencodage
n'est introduit.

## 2. Authentification : qualification

Contrat : Backend `POST /api/reprises/identites/verification-destinataire`, seul
`backend-reprises` admis, lecture fraîche (aucun cache). Détail du raccord dans le
[contrat destinataire](reprises_destinataire_legacy.md#authentification-du-destinataire-16-décembre).

| Cas demandé | Réponse destinataire | Preuve locale |
| --- | --- | --- |
| Appel correctement authentifié | traité ; une vérification Backend par requête | identité « appel authentifié », « TLS réel : nominal » ; HTTP réel (dépôt, publication) |
| Justificatif absent / mal formé | 401, sans appel réseau | identité « justificatif absent ou mal formé » ; HTTP réel « sans identité » |
| Invalide, expiré, révoqué | 401 `identite_refusee` | identité (exécuteur + TLS réel) ; HTTP réel révoqué / expiré / invalide |
| Révocation entre deux requêtes | 401 dès la requête suivante | « TLS réel : révocation visible immédiatement » |
| Mécanisme de vérification indisponible | 503 `verification_identite_indisponible`, rejouable ; rien n'est lu ni déposé | 14 cas simulés + 7 modes TLS réels (coupure, 500, `identites_inactives`, 307, réponse géante, non JSON, délai) ; certificat non approuvé, nom d'hôte faux, port fermé ; HTTP réel « Backend en panne » |
| Capacités insuffisantes | 403 `capacite_insuffisante` | `producteur_interdit` (principal mobile), autre producteur, installation épinglée différente ; HTTP réel principal mobile |
| Rejeu après perte d'ACK | même clé, reçu initial, y compris sous le successeur après rotation ; jeton révoqué refusé même en lecture | transport « rejeu … jeton pivoté, puis révoqué » ; HTTP réel « rejeu publication sous jeton pivoté », un seul `Video` |
| Secret jamais journalisé | journal sans aucune partie du jeton | identité « Bearer jamais journalisé » ; HTTP réel (journal `php -S`) |

Durcissements vérifiés : HTTPS obligatoire dès la configuration ; aucune redirection
suivie ; proxy d'environnement ignoré (contre-épreuve : sans cette neutralisation, curl
passe par `https_proxy`) ; délais bornés (toutes les pannes résolues en moins de 2,5 s avec
`delaiTotalMs=1500`) ; réponse bornée à 4 Kio.

## 3. Parcours de publication : qualification

| Étape | Preuve |
| --- | --- |
| 1. Réception de l'artefact Backend | PUT binaire, `Content-Length` = taille, `X-Reprises-Demande` ; 24 Mio en HTTP réel. |
| 2. Intégrité | SHA-256 incrémental, taille bornée, relecture intégrale ; `contenu_non_conforme` sur hash faux. |
| 3. Conservation durable | copie réelle puis `rename` atomique ; crash avant reçu, reçu illisible, concurrence 6 processus. |
| 4. Publication compatible | `Video` type 0 (`TableEvenement0`) ou 5 (`Clips`), `nomMatch`, `camId`, `chrono`, `emplacement`, `nomFichier` déterministe ; MyISAM réel. |
| 5. Confirmation | reçu `publie` scellé, relu par GET ; rejeu identique. |
| 6. Remplacement / retrait | `UPDATE` du même `videoId` ; `DELETE` + fichier public retiré, objet durable conservé ; barrière avant publication. |
| Source temporaire disparue | `reprises_destinataire_segments_test.py` : segments MPEG-TS réels supprimés, puis décodage ffmpeg intégral de l'objet durable et du fichier publié (OK, 16 déc.). |

Matrice du 16 décembre : destinataire 22/22 et transport 10/10 sur MariaDB 10.6 et
Percona 5.7.44, sous PHP 7.4 (mysqli) et 8.3 ; SQLite 22/22 et 9/9 ; identité 12/12 sous
7.4 et 8.3. Aucune base `reprises_jetable_*` ni conteneur restant.

## 4. Compatibilité opérationnelle

### Vérifié localement

- **PHP 7.4 et mysqli** : toute la matrice ; curl et openssl présents dans l'image PHP 7.4 officielle.
- **Tables MyISAM et InnoDB** : moteurs réels vérifiés ; interblocages InnoDB absorbés ;
  insertion `Video` MyISAM survivant au rollback, puis réutilisée sans doublon.
- **Taille des requêtes côté PHP** : un PUT de 24 Mio passe avec `post_max_size=1M`,
  `upload_max_filesize=1M` et `memory_limit=16M`. Le corps PUT est lu en flux
  (`php://input`), il n'est pas soumis à `post_max_size`. La limite applicative reste
  `tailleMax` (512 Mio).
- **Routage** : PATH_INFO sans réécriture, avec le serveur intégré de PHP.

### Hypothèses non vérifiables sans environnement de recette autorisé

| Hypothèse | Pourquoi elle reste ouverte | Contrôle de recette proposé |
| --- | --- | --- |
| Apache/mod_php transmet PATH_INFO à `reprisesTransport.php` | l'image `php:7.4-apache` est absente localement (téléchargement non autorisé ici) | GET `…/reprisesTransport.php/reprises/v1/depots/x` → 401 JSON (pas 404 Apache) |
| `Authorization` visible de PHP | mod_php peut le masquer sans `CGIPassAuth` ; repli `apache_request_headers()` codé mais non exercé sous Apache | requête avec un justificatif révoqué → 401 venant du Backend (une ligne au journal Backend), pas un refus local |
| `syncscript/reprises/.htaccess` (`Require all denied`) honoré | `AllowOverride All` figure dans `000-default.conf` du rôle, non exécuté | GET `/syncscript/reprises/lib/reprises_destinataire_commun.php` → 403 |
| `LimitRequestBody` ≥ `tailleMax` | non fixé dans le rôle ; défaut Apache : 1 Gio depuis 2.4.53, illimité avant | PUT de 512 Mio accepté ; 512 Mio + 1 refusé par `tailleMax` (422) |
| Corps PUT lu en flux par mod_php | le serveur intégré met le corps en mémoire hors `memory_limit` : la preuve ne couvre que le moteur PHP | dépôt de 512 Mio avec `memory_limit` par défaut, mémoire du processus observée |
| `max_execution_time` (30 s) suffisant | sur Linux, temps CPU ; hachage + relecture d'un fichier de 512 Mio non mesurés sous Apache, avec xdebug 2.8 chargé par l'image | chronométrer un dépôt de 512 Mio |
| Schéma réel de `Video` | aucun DDL versionné ; recette sur l'inventaire Legacy | `SHOW CREATE TABLE Video` sur copie autorisée, comparé à `reprisesTestSchemaSqlite` / MySQL |
| Base portant `Video` et sa version | le rôle déclare `mariadb:latest` (`syncsta1_901`) ; testé sur 10.6 et Percona 5.7 seulement | version et moteur de la base cible ; présence d'une table `Videos` (l'ETL la préférerait à `Video`) |
| Durabilité après coupure d'alimentation | PHP 7.4 n'a pas `fsync()` | accepter la limite, ou exécuter le dépôt sous PHP ≥ 8.1 |
| Appel au vrai Backend | simulé d'après `IdentitesReprisesController` et `PostgresIdentitesReprises.VerifierAsync` | premier appel de recette : 200 avec le justificatif de service, 401 avec un justificatif révoqué |

Aucune modernisation de PHP, de Legacy ni du fileserver n'a été entreprise.

## 5. Compatibilité ETL (lecture de `syncstatsdataservice`, sans modification)

Code lu : `EventVideoSyncService.cs`, `PlanificationEventVideo.cs`,
`docs/compatibilite_eventvideo_clip_replay.md`.

| Opération destinataire | Lecture ETL | Compatibilité |
| --- | --- | --- |
| Publication : `INSERT Video` (`type` 0/5, `reference`, `chrono`, `emplacement`, `nomFichier`) | `WHERE reference IS NOT NULL AND chrono > now − 31 j` ; type 0 → `reference`, autre → `c<reference>` dans `Events.SyncKey` ; URL `https://{emplacement}/lookatthis/{nomFichier}` | compatible ; URL identique au champ `fichier.url` du reçu |
| Remplacement : `UPDATE` du même `videoId`, `nomFichier` changé | même SyncKey, `VideoUrl` différente → `UPDATE` de la ligne `EventVideos` | compatible (cas « rendu remplacé sur place » des tests ETL) |
| Retrait : `DELETE` physique | `videoId` absent de l'inventaire → `IsActive = 0`, sans résurrection ; garde-fou > 50 % | compatible |
| Publication après retrait (révision de fait supérieure) | nouveau `videoId` → nouvelle ligne `EventVideos` | compatible |

Réponses aux questions ouvertes de l'ETL : (1) le retrait reste un `DELETE` physique ;
(2) aucun préenregistrement pour les reprises (`etat` NULL, ligne écrite après la
visibilité du fichier) ; (3) le remplacement conserve le même `videoId` : pas de seconde ligne.

Points d'attention pour agent-etl :
- `chrono` NULL n'est **jamais projeté**. Le destinataire accepte `chronoUnixMs` nul
  (facultatif dans le contrat). Backend doit donc toujours le fournir pour une publication
  ou un remplacement ; sinon la reprise reste invisible dans `EventVideos`.
- Une reprise dont le fait date de plus de 31 jours n'est pas projetée (comportement historique).
- Si la base contient `Videos` et `Video`, l'ETL lit `Videos`, alors que le destinataire écrit `Video`.
- Coût de l'inventaire exhaustif (`SELECT videoId FROM Video` à chaque cycle) : estimation
  toujours attendue de l'ETL sur une copie autorisée.

## 6. Prérequis à prendre en charge par agent-ci-cd

Aucune modification de `infraascode`. Constats tirés de `roles/fileserver` :
`php:7.4-apache`, HTTP sur le port 80 (publié en 5005), `Options Indexes` et
`AllowOverride All` sur `/var/www`, `scriptsphp/` monté **dans** la racine web, xdebug
chargé, `mysqli.default_port = 3308`.

| Sujet | Prérequis |
| --- | --- |
| Configuration privée | Fichier hors racine web (ex. `/etc/reprises/config.php`, lecture seule), désigné par `REPRISES_CONFIG` (variable du conteneur). Champs : `actif`, `identite`, `racineDurable`, `tailleMax`, `racinePublique`, `emplacement`, `instance` (= `ReferenceNativeReprise.Instance` Backend), `aptitudeRequise`, `connexion`, `demandeDerives`. |
| Identité | `url` HTTPS du point de contrôle Backend joignable **depuis** le conteneur fileserver ; CA (`caFichier`) si certificat interne ; proxy seulement s'il est qualifié ; `installationAttendue` = UUID officiel de `backend-reprises` (recommandé). Côté Backend : `IdentitesReprises:Actives=true`, principal `backend-reprises` provisionné par l'admin global, fournisseur persistant du justificatif et rotation atomique. |
| TLS entrant | L'adaptateur Backend exige HTTPS : un frontal TLS devant le port 80 du fileserver. Il ne doit pas réécrire le PATH_INFO, doit transmettre `Authorization`, `Content-Length`, `X-Reprises-Demande`, sans tampon ni limite inférieure à 512 Mio. Valeur Backend : `ProductionReprises__DestinataireBase=https://<hôte>/syncscript/reprisesTransport.php/`. |
| Volume durable | Volume dédié hors `/var/www/html` (`racineDurable`), propriétaire `www-data`, `tmp/` et `objets/` sur le même système de fichiers ; marge disque ≥ `tailleMax` × transferts simultanés + croissance (les highlights n'expirent pas ici). Sauvegarde restic à décider. |
| Fichiers publics | `lookatthis/` (montage existant) inscriptible par `www-data` ; fichier temporaire `.<nom>.tmp` dans le même répertoire. |
| Base Legacy | Application de `db/2026-12-15_reprises_destinataire.sql` (additive, InnoDB) sur la base qui porte `Video`, par le processus normal ; compte mysqli avec `SELECT/INSERT/UPDATE/DELETE` sur `Video`, `RepriseLegacy*`, et `SELECT` sur `TableMatch`, `TableEvenement0`, `Clips`. |
| Apache / PHP | `LimitRequestBody` ≥ 512 Mio (ou non fixé avec Apache ≥ 2.4.53) ; `max_execution_time` à mesurer (voir § 4) ; `post_max_size` sans effet sur PUT. |
| Aptitude | Exécuteur produisant l'étape `aptitude` (ffmpeg absent de l'image fileserver), ou décision explicite `aptitudeRequise=false` (voir § 7). |
| Dérivés | `demandeDerives` laissé `null` (aucun filigrane, dérivés `en_attente`) ou raccordé à la file `watermark-<env>` existante, qui réencode comme pour `videoUpload.php`. Dans ce cas l'exécuteur doit renseigner l'étape `filigrane`. |
| Journaux | `[reprises] …` dans le journal d'erreurs Apache ; aucun secret. |

## 7. Bilan

### Fonctionnalités terminées
- Authentification du destinataire raccordée au point de contrôle Backend ratifié :
  refus 401, capacité 403, indisponibilité 503 rejouable, fermé dans tous les cas
  incertains, sans second système d'identité ni cache.
- Transport, dépôt, publication, remplacement, retrait, reçus et idempotence préservés et requalifiés.
- Documentation des prérequis ETL et CI/CD.

### Preuves locales obtenues
Voir §§ 2 à 4 : 22/22, 12/12, 9/9 ou 10/10 selon la suite, sur SQLite, MariaDB 10.6 et
Percona 5.7.44 sous PHP 7.4 et 8.3 ; TLS réel ; HTTP réel ; segments réels et ffmpeg.

### Limites restantes
- Apache/mod_php non exercé (§ 4), point de contrôle Backend simulé.
- Schéma réel de `Video` et version de la base cible non confirmés.
- Pas de `fsync()` sous PHP 7.4.
- Exécuteurs de filigrane et de vignette non raccordés ; nettoyage des anciens fichiers
  publics après un crash postérieur au commit laissé à l'inventaire.

### Véritables blocages pour le premier match expérimental
1. **Étape d'aptitude en production.** Avec `aptitudeRequise=true`, toute publication
   reste en `503 aptitude_non_verifiee` tant qu'un exécuteur ne renseigne pas l'étape, et
   ffmpeg n'est pas dans l'image fileserver. Décision attendue du fondateur : un exécuteur
   (agent-ci-cd, sous autorisation), ou `aptitudeRequise=false` pour la recette. Dans ce
   second cas, on s'appuie sur la validation MP4 du moteur A Backend : le décodage intégral
   n'est alors plus garanti.
2. **Exploitation** (agent-ci-cd, autorisation distincte) : frontal TLS, volume durable,
   migration, configuration privée et justificatif persistant de `backend-reprises`.
   Sans eux, le destinataire reste correctement fermé (`503 transport_inactif` ou `401`).

Aucun blocage applicatif côté siteweb.

### Prérequis de recette terrain
1. Configuration privée hors racine web, `actif=true` sur l'environnement de recette uniquement.
2. Contrôles Apache du § 4 (PATH_INFO, `Authorization`, `.htaccess`, 512 Mio, durée).
3. Premier appel réel au point de contrôle Backend : 200 avec le service, 401 avec un justificatif révoqué, 503 Backend arrêté.
4. `SHOW CREATE TABLE Video` et version de la base sur copie autorisée.
5. Un parcours complet : dépôt → aptitude → publication → projection ETL → remplacement → retrait.
6. Mécanisme historique maintenu en parallèle (recette en miroir).

## 8. Relais proposé (non envoyé)

```text
Destinataire : agent-etl. Responsable : agent-siteweb.
Objet : reprises — confirmation de consommation des publications du destinataire.
Références : site-web/base_documentaire/reprises_destinataire_recette_2026-12-16.md (§ 5) ;
site-web/base_documentaire/reprises_destinataire_legacy.md.
1. Confirmer, sur votre code, la lecture du § 5 : remplacement = UPDATE du même videoId
   avec nomFichier changé ; retrait = DELETE physique ; aucun préenregistrement (etat NULL).
2. Confirmer l'effet de chrono NULL (jamais projeté) et dire s'il faut exiger chronoUnixMs
   côté Backend pour toute publication.
3. Dire si une table Videos peut coexister avec Video sur la base cible.
4. Estimer le coût de SELECT videoId FROM Video par cycle sur une copie autorisée.
Aucun accès à la production, aucun déploiement, aucun relais automatique.
```
