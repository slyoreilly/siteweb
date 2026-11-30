# Suppression de la configuration d'instance Legacy — identité canonique

> **Mise à jour ultérieure du 29 novembre 2026 — verrous de déploiement retirés.**
> Après la présente note, à la demande du propriétaire, l'attestation de destination
> (`PUBLICATION_DESTINATION_APPROUVEE_SHA256`), la vérification d'empreinte et
> l'indicateur d'écritures autorisées (`LEGACY_PUBLICATION_ECRITURES_AUTORISEES`)
> ont été retirés du code. Les mentions ci-dessous les décrivant comme « conservés »
> ou « inchangés » sont caduques : il n'existe plus de `ECRITURES_BLOQUEES` ni de
> `DESTINATION_NON_APPROUVEE`. L'identité d'instance canonique (`legacy-principal`),
> l'authentification, la validation, l'idempotence et le journal restent en place.

Date : 29 novembre 2026. Périmètre : `site-web` seulement. Aucun commit, push,
déploiement, accès à une base déployée ou publication réelle. Les agents n'ont
aucun accès aux environnements déployés.

## Objectif atteint

Le protocole de publication v2 fonctionne désormais **sans** `LEGACY_PUBLICATION_INSTANCE`,
sans nouvelle variable d'environnement, sans sélection de base, sans sélecteur
d'instance et sans configuration manuelle supplémentaire. Le serveur continue
d'utiliser sa connexion MySQL habituelle (`scriptsphp/defenvvar.php`).

`GET /api/getPublicationDestination.php` ne renvoie plus
`503 DESTINATION_NON_CONFIGUREE` en l'absence de variable : il répond
`200 {"version":"destination-publication-v1","instance":"legacy-principal"}`
dès que l'authentification et la connexion SQL réussissent.

## Valeur canonique retenue : `legacy-principal`

Définie comme constante de protocole `PUBLICATION_INSTANCE_CANONIQUE` dans
`api/lib/publication_activation.php`.

Justification (choix sur preuve, pas inventé) :

- **Aucune valeur durable n'était déjà figée** dans le code, les contrats ou les
  migrations. Les seules valeurs présentes sont des *fixtures de test* :
  `fixture-locale` (réservée, gardée par `PublicationMoteurLocal` et par le
  garde-fou Backend `Instance != "fixture-locale"`), `instance-privee`,
  `instance-serveur`, `autre-instance`. Aucune ne constitue une identité de
  production réutilisable.
- Les tables de journal v2 (`publications_equipes_legacy`,
  `destinations_equipes_legacy`) sont créées par la **migration 055 non encore
  appliquée** : aucune ligne déployée n'épingle de valeur d'instance.
- La valeur n'est dérivée ni du nom de la base MySQL, ni du DNS, ni de l'URL, ni
  du port, ni de l'environnement, ni d'un champ navigateur. Elle est fixe et
  stable au redémarrage, redéploiement et à la reprise d'une commande.

Le Backend **découvre** cette identité via la route existante
(`GET /api/admin/publications-legacy/destination` → route PHP) et l'utilise telle
quelle : Backend et Legacy partagent donc automatiquement la même identité stable.

## Fichiers modifiés

| Fichier | Changement |
| --- | --- |
| `api/lib/publication_activation.php` | Ajout de `PUBLICATION_INSTANCE_CANONIQUE = 'legacy-principal'`. `publicationInstanceConfiguree()` ne lève plus `DESTINATION_NON_CONFIGUREE` : elle retourne une valeur serveur explicite valide si présente (fixtures), sinon l'identité canonique. |
| `scriptsphp/chargeSecrets.php` | Retrait du chargement de `LEGACY_PUBLICATION_INSTANCE` (`.env.php` et environnement). Le chargeur ne gère plus que le secret `LEGACY_MATCH_ACTIF_TOKEN`, inchangé. |
| `api/getPublicationVerification.php` | Suppression du `try/catch` autour de `publicationInstanceConfiguree()` (ne peut plus lever). Les autres validations (auth, SQL, paramètres, destination) sont inchangées. |
| `api/sync/publication-equipe.php` | Suppression de l'appel désormais inutile à `publicationInstanceConfiguree()`. Mapping d'erreur : `DESTINATION_NON_CONFIGUREE` retiré (`DESTINATION_NON_APPROUVEE` l'a été ensuite, voir le bandeau). |
| `api/lib/publication_lecture.php` | Mapping d'erreur `publicationErreur()` : `DESTINATION_NON_CONFIGUREE` retiré (`DESTINATION_NON_APPROUVEE` l'a été ensuite, voir le bandeau). |
| `docs_configuration_legacy_token.md` | Remplacement de la section d'instance par « Identité de destination (plus aucune configuration) ». Suppression des instructions demandant au propriétaire de définir la variable ; consigne de retrait d'une variable résiduelle. |
| `test/unit/legacy_token_test.py` | `test_chargement_instance_publication` remplacé par `test_identite_canonique_sans_instance` (canonique sans env, repli sur valeur blanche, override fixture honoré). |
| `test/unit/publication_activation_sql_test.php` | Sous-test « configuration absente » adapté (absence → identité canonique). Les sous-tests d'attestation et d'activation ont ensuite été retirés avec les verrous ; voir le bandeau. |

## Dépendances à `LEGACY_PUBLICATION_INSTANCE` supprimées

- Exigence `getenv('LEGACY_PUBLICATION_INSTANCE')` obligatoire → supprimée.
- `503 DESTINATION_NON_CONFIGUREE` sur absence de variable → supprimé des chemins
  actifs (fonction, route de vérification, route de publication, mapping de
  lecture).
- Chargement de la variable par `scriptsphp/chargeSecrets.php` → supprimé.
- Documentation demandant de configurer la variable → supprimée.

La variable reste lue par `publicationInstanceConfiguree()` **uniquement** comme
override serveur optionnel réservé aux fixtures isolées ; elle n'est plus requise,
plus chargée et une valeur blanche/malformée est ignorée au profit de la canonique.

## Garanties du protocole v2 préservées (inchangées)

- Colonnes/champs `instance` des journaux PostgreSQL (migration 055), destinations,
  références joueurs, commandes, reçus et clés d'idempotence : intacts.
- Les sept instructions SQL du moteur, marqueurs MyISAM, journaux InnoDB, reçus,
  reprise, verrouillage, déduplication et conventions de création : non touchés.
- Rejet d'une instance divergente **dans une commande** :
  `publicationValiderPlanV2()` continue d'exiger `Destination.Instance === instance`
  serveur (sinon `PLAN_V2_INVALIDE`, 422).
- Authentification Bearer et version de protocole : inchangés. Le contrôle de
  destination `PUBLICATION_DESTINATION_APPROUVEE_SHA256`, le blocage
  `ECRITURES_BLOQUEES` et `LEGACY_PUBLICATION_ECRITURES_AUTORISEES` ont ensuite été
  **retirés** (voir le bandeau). Une indisponibilité réelle reste signalée en 503 ;
  aucune erreur transformée en 200.

## Tests

| Validation demandée | État |
| --- | --- |
| Absence de `LEGACY_PUBLICATION_INSTANCE` → identité canonique | Couverte par `test_identite_canonique_sans_instance` (non exécutée ici) |
| Découverte 200 + identité canonique | Couverte par la fixture SQL `publication_activation_sql_test.php` (non exécutée ici) |
| Mauvais jeton (401), SQL indisponible, instance divergente, dédup, reprise, reçu final | Couvertes par les tests v2 existants, inchangés (non exécutés ici) |
| Rejet NON_CONFIGUREE supprimé → NON_APPROUVEE | Fixture SQL adaptée (non exécutée ici) |

**Validations non effectuées (signalées) :** PHP CLI est **absent** de la machine ;
le test Python se contente alors de se signaler *ignoré* (3 skipped, confirmé). Les
images Docker `mariadb:10.6` et `php:8.3-cli` **ne sont pas locales** (le runner
utilise `--pull=never` hors réseau) : `publication_v2_mariadb_test.py` et
`publication_activation_sql_test.php` n'ont pas pu être exécutés ici. La syntaxe
des fichiers PHP a été relue manuellement (aucun lint PHP possible).

## Risques et compatibilité des données historiques

- **`personne_references` (PostgreSQL Backend)** : une finalisation v2 écrit
  `domaine = 'legacy:{instance}'`. Si des lignes **actives** `legacy:%` existaient
  déjà avec une autre valeur d'instance, utiliser `legacy-principal` créerait un
  espace de noms parallèle. Les écritures v2 n'ayant **jamais** été activées ni
  déployées, ce risque est a priori nul, mais ne peut être confirmé sans inspecter
  la base déployée. Requête **en lecture seule** destinée au propriétaire :

  ```sql
  SELECT split_part(domaine, ':', 2) AS instance, count(*)
  FROM personne_references
  WHERE statut = 'active' AND type_reference = 'joueur' AND domaine LIKE 'legacy:%'
  GROUP BY 1 ORDER BY 2 DESC;
  ```

  Résultat vide ou uniquement `legacy-principal` → compatible. Toute autre valeur
  exige une réconciliation administrative explicite, jamais une réécriture
  silencieuse.
- **Attestation de destination** : `PUBLICATION_DESTINATION_APPROUVEE_SHA256` et
  `publicationEmpreinteDestination()` ont été **retirés** (voir le bandeau). La
  publication ne vérifie plus que la base connectée correspond à une destination
  approuvée : le propriétaire doit s'assurer autrement que la connexion déployée
  (`scriptsphp/defenvvar.php`) pointe bien vers l'installation Legacy voulue.

## Modifications attendues côté Backend / Legacy

- **Backend** : l'identité est déjà obtenue par découverte de la route PHP ; aucune
  valeur à coder en dur. Conserver la validation stricte version/instance et
  l'attestation de l'origine liée à l'instance **découverte** (`legacy-principal`).
  Retirer toute sélection indépendante dans `PublicationControleeLegacy:Instances`.
- **SyncUp** : aucun champ d'instance à saisir (déjà prévu par le mandat SyncUp).

## Vérifications minimales du propriétaire (après déploiement autorisé)

1. Confirmer qu'aucun serveur ne définit `LEGACY_PUBLICATION_INSTANCE`
   (`defenvvar.php`, `.env.php`, environnement du processus).
2. `GET /api/getPublicationDestination.php` avec le bon Bearer →
   `200 {"version":"destination-publication-v1","instance":"legacy-principal"}`.
   Bearer absent/incorrect → 401. Secret absent → 503 `service_non_configure`.
3. Exécuter la requête SQL en lecture seule ci-dessus sur la base Backend déployée
   pour confirmer l'absence d'instance historique divergente.
4. Vérifier que le Backend découvre `legacy-principal` et l'atteste dans son code
   avant toute autorisation d'écriture.
