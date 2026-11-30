# Configuration du jeton des routes Legacy

> **Mise à jour du 29 novembre 2026 — verrous de déploiement retirés.** À la
> demande du propriétaire, l'attestation de destination
> (`PUBLICATION_DESTINATION_APPROUVEE_SHA256`), la vérification d'empreinte de
> destination et l'indicateur d'écritures autorisées
> (`LEGACY_PUBLICATION_ECRITURES_AUTORISEES`) ont été retirés du code. La
> publication (GET comme POST) s'exécute désormais sans attestation ni activation ;
> il n'existe plus de réponse `503 ECRITURES_BLOQUEES` ni `DESTINATION_NON_APPROUVEE`.
> L'authentification Bearer, la validation des paramètres et identités, l'idempotence,
> le journal durable, la protection anti-doublons et les contrôles d'accès sont
> conservés. Les passages ci-dessous décrivant ces verrous comme actifs sont caducs.

Les deux routes chargent `scriptsphp/chargeSecrets.php` avant `getenv()` et
avant toute connexion SQL. `defenvvar.php` et son modèle utilisent le même
chargeur. Le jeton n'a aucune valeur par défaut et ne reprend aucun autre secret.

## Configuration DEV et PROD

Sur chaque serveur, configurez `LEGACY_MATCH_ACTIF_TOKEN` dans l'environnement
du processus PHP (PHP-FPM, Apache ou conteneur), ou ajoutez à `.env.php` à la
racine du site, fichier privé ignoré par Git :

```php
<?php
putenv('LEGACY_MATCH_ACTIF_TOKEN=EXEMPLE_FICTIF_A_REMPLACER');
```

Remplacez cette valeur fictive par un secret dédié fourni par votre gestionnaire
de secrets. Le chargeur accepte aussi un tableau retourné par `.env.php` avec
la clé `LEGACY_MATCH_ACTIF_TOKEN`. Une variable du processus déjà définie est
prioritaire, même vide. Ne combinez pas ces deux méthodes de configuration.
Utilisez des secrets distincts en DEV et PROD et configurez le même secret dans
le client serveur correspondant. Ne mettez jamais le secret dans le navigateur.

Le fichier privé ne doit produire aucune sortie. Restreignez ses permissions au
compte de service et interdisez son accès HTTP dans la configuration du serveur.
Une valeur absente ou blanche renvoie 503 ; un Bearer absent ou incorrect renvoie
401. Une authentification correcte laisse ensuite s'appliquer la validation et
les requêtes SQL existantes.

## Identité de destination de publication (plus aucune configuration)

`GET /api/getPublicationDestination.php` et `getPublicationVerification.php`
n'exigent plus aucune configuration d'instance. L'identité de destination est
désormais **résolue par le protocole** : la constante `PUBLICATION_INSTANCE_CANONIQUE`
(valeur `legacy-principal`) définie dans `api/lib/publication_activation.php`, lue
par `publicationInstanceConfiguree()`. Il n'existe qu'une seule installation
Legacy cible dans ce flux ; cette identité n'est dérivée ni du nom de la base
MySQL, ni du DNS, ni de l'URL, ni du port, ni de l'environnement, ni d'un champ
navigateur, et reste stable au redémarrage, redéploiement et à la reprise.

- Ne définissez **aucune** variable `LEGACY_PUBLICATION_INSTANCE` : elle n'est
  plus requise, plus chargée par `scriptsphp/chargeSecrets.php`, et son absence
  ne provoque plus de 503. `getPublicationDestination.php` répond désormais
  `200 {"version":"destination-publication-v1","instance":"legacy-principal"}`
  dès que l'authentification et la connexion SQL habituelle réussissent.
- Le Backend découvre cette identité par la route existante
  (`GET /api/admin/publications-legacy/destination`) et l'utilise telle quelle :
  Backend et Legacy partagent donc automatiquement la même identité stable. Le
  code Backend doit attester cette destination (`legacy-principal`) comme avant ;
  seule la valeur à attester est maintenant fixée par le protocole.
- `fixture-locale` reste réservée aux fixtures de test isolées. Un processus peut
  encore fournir une valeur serveur explicite via `LEGACY_PUBLICATION_INSTANCE`
  (uniquement pour ces fixtures) ; une valeur blanche ou malformée est ignorée au
  profit de l'identité canonique. Aucune requête HTTP ne peut influencer la
  résolution.

Les autres validations sont inchangées : authentification Bearer, connexion SQL
et version du protocole. Le contrôle de destination
(`PUBLICATION_DESTINATION_APPROUVEE_SHA256`) a été **retiré** (voir le bandeau en
tête) : il n'y a plus d'erreur `DESTINATION_NON_APPROUVEE`. Une indisponibilité
réelle (secret absent, SQL en échec) reste signalée en 503 ; les anciennes erreurs
de configuration `DESTINATION_NON_CONFIGUREE` et de déploiement `ECRITURES_BLOQUEES`
ont disparu.

## Déploiement manuel

1. Livrez les deux routes et `scriptsphp/chargeSecrets.php` ensemble.
2. Ajoutez `require_once __DIR__ . '/chargeSecrets.php';` au début du
   `scriptsphp/defenvvar.php` privé de chaque serveur (déjà ajouté localement).
   Ce fichier est ignoré par Git et exclu du transfert : le modèle ne le remplace
   pas automatiquement. Conservez ses autres réglages. Si un serveur définissait
   `LEGACY_PUBLICATION_INSTANCE` (dans `defenvvar.php` ou `.env.php`), **retirez-la** :
   elle n'est plus nécessaire et une valeur divergente désynchroniserait l'identité
   partagée avec le Backend.
3. Configurez le secret privé (jeton) selon les instructions ci-dessus. Le
   transfert exclut déjà `.env.*`. Rechargez le service PHP si son environnement
   a changé.
4. Vérifiez les deux URL avec un Bearer incorrect (401), puis avec le bon Bearer
   et un `arenaId` de test valide. Vérifiez que `getPublicationDestination.php`
   renvoie 200 avec `"instance":"legacy-principal"` sans aucune configuration
   d'instance. Ne journalisez pas les en-têtes contenant le secret.

## Origine de l'omission et validation

L'ajout initial des routes a introduit `getenv()` sans modifier le modèle de
configuration. `defenvvar.php` n'était chargé qu'après l'authentification, dans
le rappel SQL. Les anciens tests couvraient les contrats métier et SQL, pas
le chargement des secrets ni les refus d'authentification. Aucun chargeur
`.env.php` n'était présent dans cette copie du dépôt ; la configuration déployée
non versionnée doit donc être vérifiée lors du déploiement.

`python test/unit/legacy_token_test.py [chemin-vers-php]` exécute les vraies routes
dans une copie temporaire avec des jetons fictifs, en DEV et PROD, pour les deux
formats privés, la priorité de l'environnement et les refus 401/503. Un Bearer
valide atteint la validation 400 sans connexion SQL. Un cas dédié vérifie que
`publicationInstanceConfiguree()` retourne l'identité canonique `legacy-principal`
sans aucune variable `LEGACY_PUBLICATION_INSTANCE`, honore une valeur serveur
explicite valide (fixtures) et ignore une valeur blanche au profit de la canonique.
Sans PHP CLI, le test est explicitement signalé comme ignoré.
