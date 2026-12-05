# Pénalités officielles sans capture — contrat v2

5 décembre 2026. Propriétaire : agent-siteweb. Fonctionnalité livrée localement,
non déployée. Aucune variable d’activation, aucun catalogue à saisir par ligue,
aucune attestation technique à demander à l’administrateur sportif.

## Disponibilité normale

La version `publication-sportive-v2` est disponible dès que les migrations normales
v1/v2 sont installées. Le writer v1 reste compatible. Le code n’utilise plus
`LEGACY_PENALITES_OFFICIELLES_V2` ; l’ancienne table de configuration proposée
`sync_motifs_officiels` a été abandonnée avant déploiement.

Les correspondances sont versionnées dans `api/lib/penalites_officielles.php` et
livrées avec les fichiers applicatifs. Elles ne nécessitent aucun INSERT de
configuration par ligue. Le contexte vient de `TableMatch.ligueRef`,
`Ligue.sportId` et `TableMatch.date`, jamais d’un champ fourni librement au POST.
Le sport natif 1 désigne le hockey dans `Sport.java` de SyncStatsRef.

L’édition livrée est `HQ:2026-2027:legacy-v1`. Le routage applicatif de cette édition
est borné aux dates natives du 1er juillet 2026 inclus au 1er juillet 2027 exclu.
Il s’agit du périmètre de prise en charge de cette livraison, pas d’une affirmation
sur les dates de toutes les compétitions HQ. Les autres éditions/sports reçoivent
un refus technique précis ; ils ne sont pas activables par un administrateur.
Une extension de couverture passe par une livraison habituelle du catalogue.

## Correspondances réelles et preuves

Source primaire consultée le 5 décembre 2026 :
[codification HQ 2026–2027](https://media.publicationsports.com/509/1f19753d-3609-6396-bbc5-0242ac120003),
liée par la [page officielle HQ](https://www.hockey.qc.ca/fr/fichiers.html).
Pages 1–2 : codes 44, 52, 53, 61, 80 ; lettre A = mineure ou mineure de banc.
La table ci-dessous paraphrase les familles d’infractions.

| Code HQ | Famille officielle | Code/souscode Legacy retenu | Nature de la projection |
| --- | --- | --- | --- |
| A53 | Trébuchement | 4/10, Trébucher | Directe |
| A61 | Comportement antisportif, abus envers les officiels ou simulation | 4/3, Conduite anti-sportive | Famille Legacy plus large ; aucune infraction précise inférée |
| A80 | Surnombre sur la glace | 4/27, Changement illégal | Famille Legacy de substitution irrégulière |
| A52 | Accrochage | 4/1, Accrocher | Directe |
| A44 | Contact contre la bande | 4/4, Donner de la bande | Directe |

Les nombres Legacy proviennent de `api/getMatchEnCours.php:379–431`,
`stats2/sommaire2JSON.php` et
`../syncstatsref/syncstatsref/syncStatsLibrary/src/main/java/com/syncstats/syncstatslib/Punition.java`,
`Motif.getNom` (cas 1, 3, 4, 10, 27). Ce sont des souscodes métier, jamais des
EventTypeId/EventTypeDetailId ni des chiffres obtenus en supprimant le A.

A61 et A80 sont des **projections contractuelles vers des familles Legacy**,
pas des équivalences bijectives des nomenclatures. A61 couvre plusieurs
comportements dans la feuille HQ : le code ne permet pas d’en déduire lequel.
Pour A80, les règles de substitution et de surnombre sont reliées par Hockey
Canada, règles 6.1 et 10.7 ; voir le [livre 2026–2028](https://cdn.hockeycanada.ca/hockey-canada/Hockey-Programs/Officiating/Downloads/2026-28-hc-rulebook-e.pdf),
disponible depuis les [ressources officielles](https://www.hockeycanada.ca/en-ca/hockey-programs/officiating/downloads).
Le libellé Legacy 27 ne permet pas de reconstituer A80 à lui seul.

Cette perte de précision de la projection est compensée par la conservation
sans perte du code, de la catégorie, de la période, du temps et de la provenance
**officiels**. Le code officiel est la donnée à afficher et à comparer. Ne pas
reconstruire une feuille HQ à partir du seul souscode.

Chaque nouvelle insertion vérifie encore la présence réelle du couple
4/souscode dans EventType ou EventTypeDetail de la base courante, comme v1.
Sans ce couple : `CORRESPONDANCE_OFFICIELLE_NON_ATTESTEE:A53`, par exemple.
Aucune ligne de catalogue natif n’est fabriquée par la migration ou le POST.
Les catalogues déployés n’ont pas été consultés ; cette vérification est exécutée
à l’installation fonctionnelle et à l’utilisation via la capacité/le writer.
Les tests locaux utilisent désormais les cinq vrais souscodes, sans 900–904 fictifs.

## Commande et capacité

`POST /api/sync/publication-sportive.php`, même Bearer serveur, limites et
protection `no-store`. Enveloppe `version: publication-sportive-v2` avec les mêmes
`matchLegacyId`, `matchIdRef`, `operations`, `selection` et `dependances` que v1.

```json
{
  "cle": "sport:plan:penalite:1",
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
    "matchBackendId": "00000000-0000-0000-0000-000000000001",
    "empreinteOfficielle": "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa",
    "ligne": "1"
  }
}
```

`valeurs` contient exactement ces six champs. La catégorie prise en charge pour
les cinq codes est `MINEURE`, telle que la recette HQ la fournit, y compris A80
qui est réglementairement une mineure de banc. Les codes/catégories/périodes
restent des chaînes ASCII de 1 à 32 caractères majuscules/chiffres/`_:-` ; temps
strictement `MM:SS`. Source : UUID Backend, SHA-256 hexadécimal et ligne positive,
conservés sans normalisation. Aucun chrono ni souscode n’est demandé au client.

`GET /api/sync/capacites-sportives.php?matchLegacyId=24116` annonce les versions
installées, `penalitesOfficielles`, les `motifsPrisEnCharge`, la `lecture` et le
`typeIdentifiant`. Après migration, v2 est annoncée automatiquement. La liste
est filtrée par sport, édition et couples natifs présents. Un catalogue natif
incomplet n’est pas présenté comme cinq correspondances disponibles.

Sans migration, la capacité reste v1 avec
`motif: MIGRATION_PUBLICATION_SPORTIVE_V2_REQUISE`. Ce diagnostic d’installation
ne demande aucun paramètre d’activation. La lecture historique reste disponible.
Les autres refus sont `CODE_OFFICIEL_NON_PRIS_EN_CHARGE:<code>:<categorie>`,
`SPORT_PENALITE_OFFICIELLE_NON_PRIS_EN_CHARGE` ou `CATALOGUE_HQ_NON_PRIS_EN_CHARGE`.
Les refus d’intégration par opération portent `categorie: limite_integration`
et `responsable: agent-siteweb` ; aucune ambiguïté de joueur ni saisie Unix.

## Représentation et garanties

Les mécanismes Legacy ont été examinés avant l’ajout :
`dechargeMatchs_2.php:201–232` et `upsertEvenements.php` reçoivent le chrono réel
et le motif du producteur ; `punitions` du tableau de bord est aussi une table
opérationnelle de capture avec chrono/état actif. Les lecteurs historiques
consomment ce chrono directement. Une date de début de match ou 0 y créerait
une fausse capture, interprétable par des consommateurs vidéo.

Seuls les faits sans capture sont donc conservés dans la table additive
`sync_penalites_officielles`. Aucun nouvel événement de capture n’est ajouté
à TableEvenement0. `penalite_id` est canonique dans cet espace explicite ; le
reçu `typeCible: penalite_officielle` empêche de le traiter comme un EventComId.
Journal, SHA-256 d’opération, marqueur unique, réservation d’ID sous verrou,
ordre des dépendances et reprise avant/après INSERT réutilisent le writer v1.
La séquence technique 0 reste celle des producteurs Legacy.

`getMatchSportif.php` ajoute le groupe `penalitesOfficielles` lorsque le schéma
est installé. Chaque fait expose ses colonnes natives, `source` décodée,
`natureHorodatage: sans_capture`, `typeIdentifiant: penalite_officielle`.
Les joueurs concernés sont résolus. Le groupe reste distinct d’`evenements`
et des `penalites` capturées ; aucun faux event_id/chrono ne doit être reconstruit.

Aucun appel de recalcul ni écriture audiovisuelle. Un calcul historique ne
réécrit pas la table additive. Les IDs des faits officiels ne sont jamais
utilisés dans les jointures vidéo sur TableEvenement0. Les anciens sommaires
et statistiques qui ne lisent que TableEvenement0 ne consomment pas ce nouveau
groupe ; le raccordement SyncUp doit explicitement utiliser la lecture v2.
Aucune refonte générale de ces consommateurs n’est incluse.

## Livrables et validation

- [Diagnostic précis des six préconditions](diagnostic_six_preconditions_buts.md).
- [Prompt complet pour agent-backend](relais_backend_publication_sportive_v2.md).
- [Migrations et intégration au déploiement normal](publication_sportive_migrations.md).

Le banc portable Windows PHP 8.3.37 / MariaDB 10.6.25 a exécuté la recette SQL
MyISAM/InnoDB : artifact brut 38/44, relecture native 44/44, puis un second match
vierge avec **49 opérations présélectionnées et appliquées ensemble**, deuxième
application sans doublon, cinq codes HQ exacts et souscodes `[10,3,27,1,4]` relus,
IDs/chronos/séquences et vidéos des six buts préservés. Ce test appelle le vrai
writer et la vraie lecture PHP, avec les correspondances livrées.

```text
python test/unit/publication_sportive_windows_test.py --php CHEMIN/php.exe --mariadb CHEMIN/mariadb-10.6.25-winx64
python test/unit/publication_sportive_mariadb_test.py
python test/unit/publication_sportive_mariadb_test.py --image percona:5.7.44-48
```

La recette PHP constitue une preuve du destinataire, pas de la préparation
Backend v2 qui reste à réaliser dans son dépôt. La recette commune PostgreSQL /
Backend / PHP et la vérification des catalogues effectivement installés restent
à exécuter par leurs propriétaires, sans être transformées en tâches de saisie
pour l’administrateur. Aucun déploiement ni accès déployé n’a eu lieu ici.

Résultats de la dernière exécution locale : **114 contrôles** de recette,
préconditions, pénalités et migrations ; **12 contrôles HTTP v2/capacité** ;
48 contrôles SQL v1 et 10 HTTP v1 ; lecture sportive SQL/contrat et 19 contrôles
de ses routes ; 68 contrôles de régression sans base (13 lecture, 55 destinataire).
Tout est réussi. Les syntaxes PHP/Python et `git diff --check` passent.
MySQL/Percona 5.7 n’a pas été exécuté pour cette révision ; les résultats présents
portent sur MariaDB 10.6.25. La première tentative a été arrêtée par une erreur
de syntaxe dans une chaîne SQL de fixture ; elle a été corrigée avant ces exécutions.
