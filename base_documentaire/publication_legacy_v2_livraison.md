# Destinataire Legacy récupérable v2 — livraison préparée le 28 novembre 2026

> **Mise à jour du 29 novembre 2026 — verrous de déploiement retirés.** À la
> demande du propriétaire, le blocage `503 ECRITURES_BLOQUEES` (section
> « Composants et activation »), l'attestation de destination
> (`PUBLICATION_DESTINATION_APPROUVEE_SHA256`) et l'indicateur
> `LEGACY_PUBLICATION_ECRITURES_AUTORISEES` ont été retirés du code. La publication
> (GET et POST) ne dépend plus d'une attestation ni d'une activation ; le moteur,
> l'authentification, la validation, l'idempotence, le journal, l'anti-doublons et
> les contrôles d'accès décrits plus bas sont inchangés.

Actualisation Percona 5.7 : voir [la livraison finale](publication_v2_percona57_livraison.md)
et [la procédure actualisée](publication_v2_deploiement.md). Le bilan de 236
vérifications ci-dessous est celui de la livraison précédente ; le nouveau bilan
est de 251 vérifications SQL/HTTP avec le réglage de durabilité 2.

Le moteur local implémente `publication-equipe-v2-recuperable`. Cette livraison
remplace les passages prospectifs v1/v2 du rapport précédent pour l'exécution
locale. Le contrat Backend du 27 novembre reste la référence d'échange.
Aucun commit, push, déploiement, accès SQL déployé ou migration déployée.

## Composants et activation

`api/lib/publication_commande.php` vérifie les octets exacts de `planJson` avant
parsing et possède un validateur v2 distinct. `api/lib/publication_moteur.php`
exécute les cinq types d'étapes, conserve les intentions, marqueurs et reçus.
Il réutilise la lecture exacte et sa révision, sans recherche nominative.
`api/sync/publication-equipe.php` expose la même logique GET/POST uniquement
au serveur PHP CLI de test avec capacité injectée par `auto_prepend_file`.
Le constructeur exige une base `publication_test_{12 hex}` et l'instance
`fixture-locale`. Le lanceur utilise exclusivement 127.0.0.1 dans un espace
réseau Docker sans réseau extérieur ni port publié, dépôt monté en lecture seule.

Sous Apache/FPM et sans cette injection explicite dans un processus CLI local,
la route authentifiée renvoie toujours 503 `ECRITURES_BLOQUEES`. Aucun interrupteur
d'environnement, paramètre de requête ou fichier de configuration applicative
ne permet l'activation. La future activation déployée nécessite un changement
de code distinct et une autorisation explicite. La bibliothèque locale n'est
pas un writer de production déjà prêt à activer par configuration.

## Contrat HTTP

Authentification existante : Bearer interservices `LEGACY_MATCH_ACTIF_TOKEN` ;
401 si invalide, 503 si absent. Aucun Bearer utilisateur ni HCR interprété.

POST : `{cleIdempotence,empreinte,planJson}` ; chaîne exacte UTF-8 conservée,
SHA-256 hexadécimal majuscule. Validation de version, UUID non nuls, clés stables,
instance fixe, destination exclusive ID/création, identités explicites, sélection
distincte triée, champs et limites. Les dates officielles et la révision sont
relues sous verrou. Une clé déjà enregistrée exige empreinte ET octets identiques.
Les valeurs de permission sont fournies explicitement au constructeur : 30 pour
les deux créations, conformément aux INSERT historiques examinés. Les anciennes
inscriptions synthétiques à 10 restent réutilisables sans modification. La validation
métier pour l'activation reste requise ; voir la procédure de déploiement.

GET : `?cleIdempotence=…&empreinte=…` ; 404 uniquement après un SELECT réussi
établissant l'absence du journal ; ceci ne prouve pas l'absence d'effets MyISAM
après panne système avec le réglage 2. Erreur SQL/stockage = 503. 409 pour empreinte
différente ou conflit durable ; 202 contient toutes les étapes préparées et
confirmées, avec `en_cours` ou `partielle`. Les ID préparés sont nuls ; une étape
confirmée garde ses ID. Un effet dont le reçu manque reste préparé jusqu'au POST
de reprise : GET n'effectue aucune écriture métier.

200 final : `{CleIdempotence,Empreinte,Instance,LigueId,SaisonId,EquipeId,
Termine:true,Joueurs:[{JoueurId,LegacyId,InscriptionId}]}`. Le document est
enregistré avant réponse ; une réponse perdue se récupère sans réexécution.
Entrée invalide : 422 ; méthode incorrecte : 405. Erreur de stockage ou interruption
non traitable : résultat incertain/503, jamais ACK de succès.

## Grammaire des étapes et sérialisation

Les clés sont matérialisées par Legacy depuis le plan inchangé :

| Clé | Type | Paramètres ordonnés |
| --- | --- | --- |
| `equipe` | equipe | `[CleEquipe,EquipeIdLegacyOuNull,CreerEquipe,NomEquipe]` |
| `equipe-ligue` | equipe-ligue | `[CleEquipe,LigueId,SaisonId,periode,permissionCreation]` |
| `identite:{JoueurId}` | identite | `[CleIdentite,LegacyIdOuNull,CreerIdentite,Nom,Prenom]` |
| `joueur-equipe:{JoueurId}` | joueur-equipe | `[CleIdentite,CleEquipe,LigueId,SaisonId,periode,permissionCreation]` |
| `attributs:{JoueurId}` | attributs | `[CleIdentite,avant,NumeroOuNull,PositionOuNull]` |

UUID minuscules au format D ; `periode` = objet ordonné `{debut,fin}`, dates
SQL exactes ; `avant` = objet ordonné `{numero,position}`, chaînes ou null.
JSON compact UTF-8, aucun espace ajouté, Unicode et `/` non échappés,
`JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`.
L'empreinte est SHA-256 majuscule des octets de ce JSON durable.
Ce JSON appartient à Legacy ; il ne resérialise jamais `planJson` .NET.
`test/sql/publication_v2_vecteurs.json` fournit les cinq chaînes exactes et leurs
SHA-256 ainsi que les quatre marqueurs de création, pour une équipe créée (42)
et une identité créée (84). Backend peut vérifier les octets avec
`SHA256.HashData(Encoding.UTF8.GetBytes(parametresJson))` sans resérialisation.
Les références symboliques évitent de changer les paramètres quand un ID
inconnu est obtenu. L'ordre durable encode les dépendances : équipe,
équipe-ligue, puis identité/inscription/attributs pour chaque UUID sélectionné.
Le contexte et les paramètres sont immuables et revérifiés à la reprise.

`equipe-ligue` confirme `legacyId=équipe`, `inscriptionId=abonEquipeLigue`.
`joueur-equipe` confirme joueur et inscription. `attributs` est toujours présente,
même sans effet, avec ID joueur et inscription nulle. Backend conserve les clés
et empreintes opaques sans devoir reproduire cette sérialisation.

## Stockage, reprise et concurrence

Le DDL proposé est dans `test/sql/publication_v2_migration_proposee.sql`, hors
auto-migration. Les tables techniques sont InnoDB ; aucun moteur métier modifié.
Clés binaires, aucune expiration, plan exact en BLOB, contexte avant écriture,
états et identifiants durables. La table de clés contient les condensats opaques,
leur empreinte de création et leur ID ; aucun registre canonique supplémentaire.
Son unicité inverse porte uniquement sur les identités, via une colonne générée
nullable ; elle ne bloque pas la réutilisation d'une inscription globale dans
deux ligues auxquelles la même équipe appartient.
Le POST direct n'utilise pas `sync_inbox`, donc aucun couplage à son ACK.

Les quatre INSERT métier portent `syncCreationPublication=UNHEX(SHA256(type +
NUL + instance + NUL + cleOpaque))` dans la même instruction. L'index UNIQUE
protège cette fenêtre même si le processus s'arrête avant l'écriture du registre
ou de l'étape appliquée. À la reprise, l'effet est retrouvé par marqueur, comparé,
puis confirmé ; un effet disparu ou divergent devient un conflit. Une clé de
création ne peut pas servir avec des paramètres différents. Aucun effacement
compensatoire ni rollback métier MyISAM. Une création retrouvée doit encore
correspondre à ses champs de création. Les noms servent à comparer une preuve
technique déjà retrouvée, jamais à rechercher une identité.

Les inscriptions utilisent les tuples décimaux du contrat. Une seule inscription
couvrant toute la saison, avec permission valide, est réutilisée sans changer ses
dates ; recouvrement partiel, dates invalides ou multiplicité = conflit. Une
équipe explicite sans abonnement cible est refusée. Les autres appartenances
ne sont jamais modifiées ; aucune écriture sur `abonJoueurLigue`.

Les attributs non nuls comparent l'état avant capturé sous verrou à l'état actuel,
puis utilisent un UPDATE avec comparaison SQL `<=>`. La reprise accepte l'état
après attendu sans refaire l'UPDATE et conserve les valeurs avant/après. Une étape
déjà appliquée refuse toute divergence des attributs autorisés. Les champs nuls
sont préservés, y compris s'ils changent entre les appels. Comme toute comparaison
de valeurs sans version historique, un cycle concurrent avant→autre→avant entre
deux processus ne peut être distingué d'un état avant inchangé ; le pilote exige
donc l'exclusion des writers historiques durant les reprises.

`LOCK TABLES` sérialise les publications et bloque les INSERT/UPDATE historiques
sur les quatre tables pendant vérification, création, comparaison et reçus.
Les autres tables de lecture et les trois tables de journal sont également
verrouillées. Chaque intention InnoDB est commitée par autocommit avant l'effet
MyISAM ; aucune transaction longue censée annuler MyISAM. Une session perdue
arrête le traitement. Ce verrouillage global est coûteux et doit être validé
avec les triggers, tables indirectes et privilèges réels. Il ne protège pas
contre un script historique qui reprend APRÈS libération et ferme une affiliation.
Une fenêtre de maintenance bloquant ces writers est requise pour le premier
pilote, avec traitement des commandes partielles avant réouverture.

## Préparation sur le schéma confirmé

Les quatre tables métier de la fixture reproduisent les colonnes, défauts, PK et
index confirmés par le propriétaire de `syncsta1_900`, sans conversion MyISAM.
Le moteur renseigne tous les champs obligatoires et distingue les attributs
initiaux modifiables de la preuve immuable de création à la reprise. La position
est limitée à deux caractères avant toute écriture. Les valeurs absentes restent
techniques : aucun renseignement personnel n'est fabriqué, notamment ni année
2000 ni sexe M déduit du défaut SQL.

La [procédure de déploiement](publication_v2_deploiement.md) contient la matrice
complète des champs et preuves historiques, les permissions 30, les vérifications
SQL restantes, la sauvegarde restaurée, les sept étapes DDL manuelles, la reprise
après application partielle, les conditions d'activation et l'arrêt/reprise des
commandes. Les scripts `test/sql/publication_v2_verifications.sql` et
`test/sql/publication_v2_apres_migration.sql` sont en lecture seule.

Les marqueurs sont BINARY(32) NULL avec UNIQUE ; les identifiants métier du
journal sont INT signés, les journaux InnoDB/DYNAMIC. La réexécution intégrale
est volontairement refusée au lieu de masquer un schéma incompatible. Aucun DDL
n'est chargé par la route HTTP.

L'activation reste interdite. La version/configuration connue est Percona 5.7.44-48,
avec flush_log_at_trx_commit=2. Restent la répétition sur clone, les privilèges,
la sauvegarde restaurée, l'acceptation des conventions (logo=blanc, sexe vide),
la vérification des fichiers 16/95, la politique de réconciliation après panne
système et le mandat pilote distinct. Aucun changement Backend/SyncUp.

## Tests reproductibles et limites

Résultat final : **236 vérifications SQL/HTTP réelles réussies** sur MariaDB
10.6.28 (pages InnoDB 16384 octets), tables métier MyISAM et journaux InnoDB ; **59 vérifications destinataire,
13 vérifications du socle PHP et 31 scénarios de recherche réussis** ; **17 tests
SQLite de lecture réussis** (8 vérifications exactes, 9 recherches), rejoués localement.
`git diff --check` sans erreur. Les scripts SQL de vérification avant/après ont été exécutés sur la fixture
migrée ; la réexécution DDL a été refusée avec 1060.
Les conteneurs jetables sont arrêtés et supprimés
par le lanceur après exécution. Aucun test ignoré dans ces commandes.

`python test/unit/publication_v2_mariadb_test.py` crée MariaDB 10.6 et PHP 8.3
jetables, compile mysqli depuis les sources embarquées sans téléchargement,
applique le DDL uniquement dans la base aléatoire de test et arrête les deux
conteneurs dans `finally`. Les images doivent déjà être présentes.

Les interruptions sont des sorties de processus PHP après chaque INSERT, après
UPDATE et avant/après reçu ; les autres tests utilisent deux processus simultanés,
de vraies requêtes SQL et la route HTTP du dépôt. Aucun crash machine, coupure
électrique, corruption MyISAM, durabilité de production, ni transport Backend réel
n'est démontré. La fixture reproduit les structures métier communiquées ; les tables auxiliaires
et la collation locale ne constituent pas une copie complète du schéma déployé.

| Scénarios | Vérification locale |
| --- | --- |
| Équipe, identité et inscriptions créées | SQL MyISAM réel, IDs et reçu final complets |
| Équipe et identité existantes, inscription réutilisée | IDs exacts conservés, aucun rapprochement nominatif |
| Plusieurs sélections et nouvelle commande | IDs déjà créés réutilisés, aucun double INSERT |
| Arrêt après chacun des quatre INSERT, après UPDATE, avant/après reçu | Nouveau processus, GET 202/200, reprise puis répétition stable, comptes métier uniques |
| Marqueurs uniques | Quatre INSERT SQL en collision rejetés avec 1062 ; index supprimé = refus avant effet |
| Deux processus simultanés, même clé ou deux clés | Reçus cohérents, mêmes IDs et inscriptions |
| Deux commandes avec attributs incompatibles | Conflit de la seconde, valeur de la première conservée |
| Révision modifiée avant effet, période ambiguë, saison absente, permission invalide | Aucun succès annoncé ; conflit |
| Attributs modifiés avant application ou après confirmation | 409, ancienne valeur jamais réappliquée |
| Valeurs nulles | Numéro et position courants préservés, même après interruption |
| Affiliations dans deux équipes/ligues et non sélectionné | Comparaison intégrale des lignes avant/après, aucune clôture |
| Même équipe dans deux ligues | Inscription globale réutilisée sans doublon |
| Writer historique indépendant | Requête SQL en attente pendant LOCK TABLES, libérée après publication |
| Effet marqué altéré | Reprise en conflit, aucune recréation |
| HTTP réel | POST/GET 200, progression 202, absence 404, conflit 409, secret 401, entrée 400/422, stockage manquant 503 |
| Production | Sous-processus sur route sans capacité locale : secret valide = 503, secret invalide = 401 |
