# Six préconditions de buts — diagnostic et correction Backend

5 décembre 2026. Diagnostic local reproductible, aucun accès déployé.

## Preuve et portée

Artifact Backend consulté en lecture seule :
`../backend/backend/tests/SyncStats.Application.Tests/bin/Debug/net8.0/recette-sportive-49.json`.
Copie exacte des 44 opérations sélectionnées :
`test/sql/recette_sportive_backend_44.json`.
SHA-256 de l’artifact complet :
`bd213d5b94b358c9eea225a0b559a30e905bc9a7e6d6c36127632a8c5d79406e`.
Ce scénario reconstitue le match 24116 / `ref-distincte`. Il ne mesure pas
l’état actuel d’un match déployé.

Les six opérations sont `modifier_evenement`, code 0 / souscode 49 :

| eventId | Équipe | Joueur avant → attendu | Chrono natif | noSequence |
| --- | --- | --- | --- | --- |
| 1 | 71 | 104 → 101 | 1796260000001 | 10 |
| 2 | 83 | 120 → 117 | 1796260000002 | 11 |
| 3 | 71 | 104 → 101 | 1796260000003 | 12 |
| 4 | 71 | 104 → 101 | 1796260000004 | 13 |
| 5 | 83 | 120 → 117 | 1796260000005 | 14 |
| 6 | 71 | 104 → 101 | 1796260000006 | 15 |

Leurs `avant` contiennent huit colonnes : `event_id`, `match_event_id`,
`equipe_event_id`, `joueur_event_ref`, `chrono`, `code`, `souscode`, `noSequence`.
La migration v1 ajoute `publicationSportiveCle CHAR(64) NULL` et son index UNIQUE.
La vraie ligne SQL contient donc au moins neuf colonnes après migration.
La simulation Backend n’avait pas cette colonne.

## Refus PHP et absence d’effet sur les six buts

`PublicationSportive::preparer` exige que toutes les colonnes de la ligne SQL
courante soient présentes dans `avant`. Une clé JSON absente est différente
d’une clé présente à null. L’absence du marqueur provoque
`PRECONDITION_NATIVE_INCOMPLETE` **avant** INSERT du plan durable et avant UPDATE
du but. Ce contrôle de complétude est distinct du contrôle de révision : celui-ci
compare les champs corrigés et les clés protégées de cible/capture.

Les 38 autres opérations s’appliquent : quatre corrections match,
29 présences, cinq assistances. La réponse du lot est HTTP 200 avec six résultats
`intervention` ; il n’existe pas de rollback global MyISAM. Les six buts ne sont
pas corrigés et aucun plan n’est réservé pour leurs clés. Les 38 succès ne doivent
pas être réinventés ni réémis avec un nouveau contenu.

Le writer renvoie maintenant `contenuReserve: false` pour un refus dont la clé
n’a aucune ligne de journal, sous le verrou du lot. Un contenu déjà préparé ou
appliqué reste réservé : un refus de réutilisation porte `contenuReserve: true`.
Une panne technique ou une absence de réponse ne certifie jamais false.

Le banc SQL réel démontre 38/44 sur la copie brute, puis 44/44 après relecture
des six lignes et reprise des autres opérations à contenu identique. Un des buts
porte volontairement un marqueur **non NULL** : la correction doit relire sa
vraie valeur, jamais compléter arbitrairement les six marqueurs à null.

## Défaut supplémentaire de reprise côté Backend

Dans `SyncStats.Infrastructure/PublicationsSportivesLegacy.cs`, `AppliquerAsync` :

1. `Emise=true` est persisté avant envoi HTTP, ce qui protège les résultats incertains.
2. Après réception, `Emise = etat != ignoree` reste true pour tous les refus
   `intervention`, même ceux explicitement survenus avant préparation.
3. `PreparateurPublicationSportive.Regenerer` conserve intégralement toute
   correction `ancien.Emise` ; les six opérations incomplètes restent donc figées.
4. La vérification des opérations inédites enlève `avant` pour comparer les autres
   champs, mais elle **ne remplace pas** l’ancien `avant` par la relecture actuelle.

Cela ne prouve pas qu’une lecture réelle récente perde le marqueur :
`MATCH_SPORTIF_EVENEMENTS` utilise bien `SELECT E.*`, et `Modifier` côté Backend
copie le JSON avec `GetRawText()`. Le défaut démontré concerne la simulation,
les anciens plans et la reprise des refus ; il ne justifie pas une suppression
du contrôle de complétude PHP.

## Correction précise attendue

Préparer toutes les corrections depuis la lecture sportive réelle postmigration,
avec les lignes JSON natives complètes, toutes colonnes inconnues comprises.
Conserver chaînes/nombres/null tels que lus ; ne pas projeter dans un DTO fermé
à huit champs. Les fixtures Backend doivent également inclure le marqueur.

Pour une ancienne opération **jamais émise**, actualiser la précondition avant
sa première émission si les champs protégés et le champ à modifier sont encore
identiques à la lecture sur laquelle l’intention a été confirmée. Si ces champs
ont changé, conserver le blocage de révision ; ne pas le contourner en rebasant.
Conserver `eventId`, clé, valeurs et sélection/exclusion existantes.

Pour une opération **déjà émise**, le contenu demeure immuable sauf réception
vérifiée, correspondant exactement à cette clé et à ce match, d’un refus
`intervention` avec `contenuReserve: false`. Dans ce cas précis, archiver le reçu
et l’ancien contenu dans l’historique, libérer la régénération de l’opération,
relire sa cible, comparer les champs protégés puis reconstruire le `avant`
complet. Ne pas régénérer automatiquement une autre intention sportive.

Un ancien reçu sans `contenuReserve` n’autorise aucune modification. Rejouer
exactement son ancienne opération auprès du nouveau writer pour obtenir soit
son reçu durable, soit un refus certifié non réservé. Une réponse perdue, une
panne après préparation/UPDATE, un reçu appliqué ou `contenuReserve: true`
imposent toujours la même clé **et le même contenu**.

Le test Backend doit passer par la vraie persistance du plan : six refus,
38 reçus conservés, nouvelle lecture native, régénération autorisée des seuls
six contenus non réservés, six succès puis rejeu sans doublon. Ajouter des cas
marqueur non NULL, colonne native supplémentaire, champ protégé modifié et panne
avec journal préparé pour démontrer l’absence de réécriture abusive.
