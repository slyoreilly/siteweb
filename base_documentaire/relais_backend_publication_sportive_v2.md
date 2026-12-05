# Prompt de relais — agent-backend : publication sportive v2 opérationnelle

Vous êtes agent-backend, propriétaire du dépôt Backend selon
`../syncstats-system/AGENTS_REGISTRY.md`. Travaillez exclusivement dans votre dépôt.
Toujours vouvoyer et privilégier le français. Aucun commit Git même local, aucun
push, changement de branche, déploiement, accès aux systèmes déployés ou modification
d’un autre dépôt. Vous pouvez lire les fichiers site-web pour raccorder le contrat.
Ne créez pas de variable d’activation, de catalogue à saisir ni d’attestation
technique pour l’administrateur. Terminez l’implémentation et les tests locaux.

## Objectif et preuves disponibles

Rendre opérationnelle la recette SyncUp du match à 29 joueurs : deux alignements,
deux gardiens, 29 présences, six buteurs, cinq assistances, cinq pénalités ; total
49 corrections prêtes, présélectionnées et applicables. Nouvelle préparation et
application sans ajout ni doublon. L’administrateur ne fournit aucun chrono Unix,
souscode ou séquence. Les six buts gardent leurs IDs/captures/vidéos.

Le vrai writer site-web et sa vraie lecture PHP ont réussi une recette collective
49/49 sur MariaDB 10.6.25 / PHP 8.3.37, MyISAM/InnoDB, avec les correspondances
HQ/Legacy livrées. Ce n’est pas encore une preuve du parcours Backend/PostgreSQL.
Aucun système déployé n’a été consulté. L’artifact de votre ancienne simulation
s’applique à 38/44 brut, puis 44/44 après relecture de six préconditions incomplètes.

Lire d’abord ces livrables site-web :

- `base_documentaire/penalites_officielles_sans_capture.md` : contrat opérationnel.
- `base_documentaire/diagnostic_six_preconditions_buts.md` : cause et reprise sûre.
- `base_documentaire/publication_sportive_migrations.md` : installation normale.
- `api/lib/penalites_officielles.php`, `api/lib/publication_sportive.php` et
  `api/sync/capacites-sportives.php` : code destinataire faisant foi.
- `test/unit/penalites_officielles_sql_test.php` et `penalites_officielles_routes_test.php` :
  effets SQL/HTTP, pannes, préconditions et recette collective.

## 1. Négociation automatique du contrat

Ajouter la consultation serveur authentifiée, no-store, de
`GET /api/sync/capacites-sportives.php?matchLegacyId=<id>` via les LegacyOptions
existantes, avec les mêmes protections URL/TLS/token et limites de réponse que
les clients de lecture/publication. Aucun secret n’est exposé au navigateur.

La capacité retourne `versions`, `penalitesOfficielles`, `motifsPrisEnCharge`,
`lecture: penalitesOfficielles`, `typeIdentifiant: penalite_officielle`, le match
et éventuellement un motif technique. La liste contient les couples
catégorie/code officiels, le souscode natif, le catalogue et la nature de projection.
Après migration normale, v2 est disponible sans paramètre. Les cinq souscodes sont
A53→10, A61→3, A80→27, A52→1, A44→4. A61/A80 sont des projections de famille,
pas une invitation à perdre leurs codes officiels.

Avant migration, ou sur une ancienne route absente, conserver la publication v1
des opérations natives disponibles. Les pénalités sans capture restent une limite
d’intégration technique. Un timeout/401/503 de capacité ne doit pas être assimilé
à une identité ambiguë, ni autoriser l’émission d’une commande v2 non négociée.
Conserver les opérations déjà émises ; ne pas les réécrire pendant une panne.
La préparation v2 doit utiliser les capacités courantes du match et persister la
version de transport retenue avec le lot/plan pour une reprise cohérente.

`HttpClients.PublicationSportiveLegacy.cs` impose actuellement v1 dans l’enveloppe
et la validation de réponse : rendre le contrat choisi explicite dans l’interface
`IPublicationSportiveLegacy`, le client et ses doubles. Envoyer v2 lorsqu’une
commande officielle est incluse. Valider la même version dans la réponse, l’ID
du match et l’ensemble exact des clés/reçus. Conserver les limites 300 opérations /
1 Mio, dépendances, application individuelle, partielle et exclusion.

## 2. Préparer les pénalités officielles sans saisie technique

Dans `SyncStats.Application/PublicationSportiveLegacy.cs`, étendre les entrées de
`Preparer`/`Regenerer` avec les capacités et la provenance officielle contrôlées.
Ne pas réutiliser `ValeursNativesSportives.Creation` pour cette nouvelle commande.
Pour une pénalité officielle sans capture, avec équipe/joueur confirmés et
catégorie/code présents dans les motifs pris en charge, construire :

```json
{
  "cle": "<clé stable actuelle de la correction>",
  "action": "ajouter_penalite_officielle",
  "confirmee": true,
  "valeurs": {
    "joueur_event_ref": 103,
    "equipe_event_id": 71,
    "categorieOfficielle": "MINEURE",
    "codeOfficiel": "A53",
    "periodeOfficielle": "1",
    "tempsOfficiel": "07:00"
  },
  "source": {
    "type": "feuille_acroform_confirmee",
    "matchBackendId": "<UUID Plan.MatchId>",
    "empreinteOfficielle": "<SHA-256 officiel du plan confirmé>",
    "ligne": "<numéro de ligne officiel positif>"
  }
}
```

Le writer attend exactement les six champs de valeurs. Les codes/catégories/
périodes sont des chaînes ASCII majuscules/chiffres/`_:-` de 1 à 32 caractères ;
le temps reste `MM:SS`. Cette livraison couvre les cinq codes `MINEURE` de la
recette pour le sport Legacy 1 et l’édition HQ 2026–2027. La résolution d’édition
côté site-web est bornée aux dates natives `[2026-07-01,2027-07-01[` ; aucun champ
catalogue, activation, chrono, souscode ou noSequence n’est fourni par Backend.

Utiliser les faits de la feuille déjà confirmée et les identités déjà résolues,
sans réimport du PDF ni recherche nominative implicite. A80 peut désigner le
joueur inscrit sur la feuille pour la pénalité de banc ; ne pas en inférer une
faute personnelle différente. Préserver les rôles d’équipes inversés.
La provenance entre dans le contenu immuable de l’opération et son empreinte.

L’opération complète devient `PRETE`, sélectionnée sauf exclusion conservée.
Ne pas créer d’intervention de joueur quand l’identité est confirmée. Un code
absent de la capacité doit exposer le motif précis, avec responsable technique,
sans champ de chrono Unix ou de souscode dans l’interface administrateur.
Conserver les ajouts/corrections de capture v1 lorsqu’ils ont de vraies valeurs
natives attestées ; ne pas convertir rétroactivement une opération déjà réservée.

## 3. Lire les faits v2 et éviter les doublons de préparation

`getMatchSportif.php` ajoute `penalitesOfficielles`, distinct d’`evenements` et
`penalites`. Les lignes portent `penalite_id`, `matchLegacyId`, `match_event_id`,
équipe/joueur, faits officiels exacts, contexte et souscode, `sourceJson`, `source`,
`natureHorodatage: sans_capture`, `typeIdentifiant: penalite_officielle`.
L’absence du groupe sur une ancienne installation se traite comme absence de
cette capacité, pas comme cinq événements vidéo à créer.

Étendre `RapprochementSportifLegacy.Comparer`, le lecteur/désérialiseur et les DTO
utiles pour rapprocher explicitement les faits officiels et leur provenance.
Une ligne déjà relue pour le même match Backend/Legacy, empreinte, équipe, ligne,
catégorie/code, joueur, période et temps est conforme : aucune nouvelle opération.
Ne pas synthétiser un code 4 / event_id / chrono pour l’injecter dans les
algorithmes de capture ni dans l’ordre d’association des buts.
Une provenance/révision différente ou une divergence après un reçu appliqué
requiert une décision de révision explicite ; aucune nouvelle clé de remplacement
automatique ne doit dupliquer un fait déjà journalisé.

Conserver `typeCible: penalite_officielle` dans le reçu et le modèle de cible.
`cibleId` est le `penalite_id` de la table officielle, jamais un EventComId. Il est
BIGINT : les validations qui utilisent actuellement `Entier` Int32 pour les cibles
doivent accepter les IDs Int64 positifs sans tronquer ni convertir en ID de vidéo.
Les IDs match/joueur/équipe natifs conservent leurs contraintes existantes.
Aucun appel de recalcul ni écriture vidéo lors de la publication ou relecture.

## 4. Réparer les six préconditions et les anciens plans en sécurité

La simulation de `RecetteCorrectionsSportivesTests.cs` omettait la colonne native
`publicationSportiveCle`, ajoutée par la migration v1. Le PHP exige `avant` complet
et refuse les six buts avant préparation ; la lecture réelle utilise `SELECT E.*`.
Préserver le JSON natif complet, colonnes inconnues et null compris. Ne pas ajouter
un `publicationSportiveCle:null` universel : la valeur réelle peut être non nulle.

Le code d’application actuel compare les opérations inédites après avoir retiré
`avant`, puis émet encore le contenu de l’ancien plan. Corriger ce parcours : pour
une opération jamais réservée, relire la ligne, contrôler les champs protégés
(event_id, match_event_id, chrono, noSequence, code, equipe_event_id) et les valeurs
initiales des champs corrigés, puis actualiser seulement la précondition complète
si l’intention/cible confirmée reste identique. Une vraie divergence ne se contourne
pas par un rebasage aveugle.

Le writer renvoie maintenant `contenuReserve:false` pour un refus `intervention`
sans journal sous sa clé, ou true si une réservation existe. Étendre le client pour
valider ce champ booléen optionnel ; absent = inconnu, jamais false implicite.
Les autres contrôles de match/clé/version/réponse restent obligatoires.

Backend fige actuellement `Emise=true` pour tout reçu non ignoré, puis `Regenerer`
conserve cet ancien contenu. Autoriser sa régénération uniquement après reçu
validé `intervention` + `contenuReserve:false`, en conservant reçu/contenu précédents
dans l’historique de révision. Les opérations appliquées, préparées, en échec
technique, `contenuReserve:true` ou sans réponse restent absolument immuables.
Pour un ancien reçu sans ce champ, rejouer d’abord l’ancienne opération identique
au nouveau writer ; ne pas la modifier avant ce diagnostic certain.

Après refus définitif non réservé, relire et actualiser la précondition des seuls
six buts avec les mêmes clés/valeurs/eventId, si leurs champs protégés sont inchangés.
Conserver les 38 succès et leurs reçus tels quels. Augmenter la version des règles
pour régénérer les plans historiques concernés, conserver les exclusions/sélections,
l’ID du plan et les opérations émises incertaines. Ne pas se limiter à un compteur
visuel ou à la régénération d’un plan fraîchement créé.

## 5. Validation à terminer dans Backend

Adapter les doubles aux véritables lignes SQL (marqueur nullable/non nul et colonne
supplémentaire), aux reçus v2 typés et au groupe de lecture officiel. Ne pas faire
passer la preuve avec un simulateur qui ignore les préconditions.

Exécuter au minimum :

- Préparation pure : 49 prêtes/présélectionnées, sans convention ni saisie technique.
- Persistance PostgreSQL : ancien plan 4/49, GET et application directe le régénèrent ;
  exclusions conservées, résultat incertain non modifié, reçus réservés intacts.
- Six préconditions : refus avant préparation, 38 succès, reçu non réservé,
  relecture réelle, réparation des seuls six refus, nouveau marqueur non NULL,
  colonne inconnue, puis 44 succès ; champ protégé changé = blocage maintenu.
- Destination PHP/MySQL réelle : lot 49, sélection individuelle/partielle, dépendances,
  panne avant/après INSERT/UPDATE, reprise exacte sans doublon et sans nouvelle clé.
- Relecture : cinq codes HQ exacts, provenance/catégorie/période/temps intacts,
  29 présences, six buteurs et cinq assistances ; seconde préparation sans ajout.
- IDs/chronos/séquences/vidéos des six buts inchangés ; aucun calcul ni flux vidéo émis.
- Capacité absente/incomplète/autre sport/autre édition : limitation technique précise,
  44 opérations natives encore applicables, aucune demande de chrono/souscode.
- Swagger complet et tests HTTP/contrat v1/v2, IDs BIGINT typés ; pas d’incohérence
  entre transport versionné et opérations réellement conservées pour une reprise.

Pour la preuve croisée, exécuter le writer dans un banc isolé avec le code site-web
monté en lecture seule, ou faire exécuter la destination par son propriétaire ;
aucune modification de site-web depuis ce mandat. Si un environnement empêche un
parcours, livrer le test et distinguer son blocage d’un succès. Ne pas revendiquer
49/49 de bout en bout sur la seule réussite du destinataire ou d’un double.

## Sortie attendue

Livrer les modifications Backend, tests exécutés et résultats précis, les changements
éventuels de schéma/plan persisté, la négociation automatique, la reprise des six
refus, et le parcours SyncUp sans paramètre expérimental. Mettre à jour vos contrats
qui présentent encore le complément site-web comme non implémenté. La phase SQL
normale côté site-web est décrite dans son relais CI/CD ; ne pas ajouter d’activation
Backend en compensation d’une migration manquante. Aucune opération Git ni déploiement.
