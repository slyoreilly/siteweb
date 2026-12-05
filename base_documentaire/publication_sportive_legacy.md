# Publication sportive Legacy — contrat destinataire v1

Complément v2 livré sans paramètre d'activation, validé sur banc SQL réel :
[pénalités officielles sans capture — extension v2](penalites_officielles_sans_capture.md).
Les résultats historiques ci-dessous concernent exclusivement v1.

Livraison locale du 5 décembre 2026. Aucun commit, push, changement de branche,
déploiement ou accès aux systèmes déployés. Seul `site-web` est modifié.

## Périmètre et responsabilités

Registre canonique consulté : `../syncstats-system/AGENTS_REGISTRY.md`, propriétaire
`agent-siteweb` pour les identifiants et écritures Legacy. Contrats Backend lus :
`../backend/backend/docs/syncup/contrats/workflow_rapprochement_sportif_legacy.md`,
`workflow_securite_publication_legacy.md` et livraison du rapprochement lot 2.
Le lot 2 ne livrait aucun writer sportif : cette API est un **nouveau contrat**
destinataire à raccorder par Backend, sans modification de ce dernier dépôt.

La feuille officielle fait autorité. Le writer ne déduit aucune identité, aucun
rapprochement d'événements, aucune période ni aucun horaire depuis cette feuille.
Backend contrôle les droits administratifs, la feuille confirmée, sa révision,
la correspondance de match courante et les identités confirmées ; il prépare les
opérations natives après revue. Une différence sportive ordinaire n'est jamais
une erreur technique. Une proposition non confirmée demande une intervention
uniquement pour son opération. Un joueur n'a pas à être déjà présent dans
l'alignement bénévole pour corriger un but ou ajouter sa présence.

## Transport et commande

`POST /api/sync/publication-sportive.php`, JSON UTF-8, Bearer serveur existant
`LEGACY_MATCH_ACTIF_TOKEN`, `Cache-Control: no-store`. Ne pas exposer ce secret
au navigateur. La connexion est celle de `defenvvar.php`, comme les autres routes
Legacy ; aucune origine ou connexion reçue du client. L'authentification précède
toute connexion. Le writer utilise une connexion dédiée autocommit.

Maximum 1 Mio et 300 opérations par demande. Exemple d'application individuelle :

```json
{
  "version": "publication-sportive-v1",
  "matchLegacyId": 1,
  "matchIdRef": "ref",
  "operations": [{
    "cle": "feuille-42:buteur-ligne-1:v1",
    "action": "modifier_evenement",
    "confirmee": true,
    "eventId": 1,
    "avant": {
      "event_id": "1", "match_event_id": "ref", "equipe_event_id": "71",
      "joueur_event_ref": "101", "chrono": "1796260000001",
      "code": "0", "souscode": "49", "noSequence": "1"
    },
    "valeurs": {"joueur_event_ref": 102}
  }]
}
```

`avant` est la **ligne native complète** relue, colonnes supplémentaires comprises,
depuis `matchNatif` ou `evenements` de la lecture sportive. SQL chaînes/nombres
sont comparés comme chaînes, null reste distinct. La précondition porte sur les
champs corrigés et les clés de cible/capture ; deux corrections de champs distincts
peuvent ainsi partager la même lecture initiale. Un retrait vérifie toute la ligne.
La référence `matchIdRef` doit
être exactement celle de `TableMatch.match_id` ; aucune utilisation du `matchId`
natif comme clé. Une référence d'événements absente ou partagée par plusieurs
matchs demande une intervention sur les opérations événementielles.

Chaque opération possède une `cle` stable (ASCII alphanumérique, `:`, `_`, `-`,
128 caractères maximum), `action`, `confirmee: true`, `valeurs`, éventuellement
`dependances: [cle, ...]`. Clé durable par match. Backend doit conserver le contenu
de chaque opération dès la première émission ayant préparé une écriture ; le
SHA-256 porte sur sa sérialisation PHP avec clés d'objets triées récursivement
(hors `decision`), les listes gardent leur ordre.
Ce n'est pas le protocole `planJson` de publication d'équipes.

- Omettre `selection` applique toutes les opérations proposées.
- `selection: [cle1, cle3]` applique seulement ces corrections ; `[]` n'applique rien.
- Une opération seule permet l'application individuelle.
- `decision: "exclure"` ignore volontairement la correction, sans la consommer.
- Une proposition ignorée, incertaine ou refusée avant préparation reste éditable.
- Pour refuser un rapprochement d'événements, exclure sa correction ; une autre
  proposition peut désigner un autre `eventId`, ou proposer un ajout indépendant.
  Aucun événement n'est rapproché implicitement par le writer.
- Reprendre plus tard avec les mêmes opérations, ou seulement les restantes.
  Les propositions non émises et ignorées restent conservées côté Backend.

## Opérations natives

| Action | Cible et champs autorisés |
| --- | --- |
| `modifier_match` | `avant` de TableMatch ; `score_dom`, `score_vis` entiers non négatifs ; `alignementDom`, `alignementVis` JSON texte contenant une liste d'IDs joueurs ; `gardienDom`, `gardienVis` IDs joueurs existants. |
| `modifier_evenement` | `eventId` exact et `avant` ; événements codes 0, 1, 3, 4 ou retirés 15 ; modification du `joueur_event_ref`, `equipe_event_id`, `souscode`. |
| `retirer_evenement` | `eventId` exact et `avant` ; passage au code 15. `valeurs` peut être omis. Aucun DELETE. |
| `ajouter_evenement` | `valeurs` complet : `code` 0 (but), 3 (présence/gardien) ou 4 (pénalité), `joueur_event_ref`, `equipe_event_id`, `souscode`, `chrono`, `noSequence`, tous entiers non négatifs. Exige `conventionsNativesConfirmees: true`. |
| `ajouter_assistance` | `butId` exact ou `butOperation` désignant une création de but, avec dépendance explicite sur cette clé ; `valeurs: {"joueur_event_ref": 102}`. Hérite du chrono, équipe, séquence et souscode du but. Code 1. |

Les joueurs doivent exister ; aucune création nominative et aucun filtre T112.
L'équipe doit appartenir au match. Un nouveau code/souscode ou un souscode modifié
doit exister dans `EventType` ou `EventTypeDetail`. Pas d'invention de nomenclature.
Les autres natures ne sont pas activées par cette version ; leur opération reçoit
`intervention`, sans empêcher les autres corrections.

Conventions vérifiées dans le code réel :

- `syncscript/dechargeMatchs_2.php`, branche but : but et assistances ont mêmes
  `chrono`, `noSequence`, `souscode`, équipe ; la lecture des passes utilise le
  chrono du but. Aucun rang d'assistance stocké dans ces colonnes.
- Même fichier, branche `remove` : `UPDATE ... SET code=15 WHERE event_id=...`.
  `scriptsphp/updateEquipeMatch.php` emploie également 15 pour retirer des passes.
- `scriptsphp/statsMatch.php` : présence code 3 / souscode 0, gardien souscode 5.
- `api/upsertEvenements.php` : colonnes natives d'insertion et ID canonique SQL.
  Son DELETE et sa réécriture de chrono ne sont pas repris pour cette publication.
- `api/lib/matchs_lecture_sportive.php` et `scriptsphp/ajouteVideos.php` : vidéos
  rattachées aux IDs d'événements ; chrono utilisé aussi pour retrouver une capture.

## Dépendances et résultats

Les dépendances sont exécutées avant leur opération, même si les lignes arrivent
dans l'ordre inverse. Elles ne sont jamais sélectionnées implicitement. Une
dépendance absente, exclue, échouée ou cyclique produit `intervention` sur les
seules opérations dépendantes. Une dépendance déjà appliquée peut être incluse
avec son contenu initial pour rejouer son reçu, sans réécriture.

Une assistance ajoutée dépend réellement du but cible actif. Le retrait d'un but
refuse de laisser des assistances actives au même chrono : il renvoie l'ID à
traiter (`ASSISTANCE_A_TRAITER_EXPLICITEMENT:<id>`). Prévoir leurs retraits et les
déclarer comme dépendances du retrait du but. Un changement d'équipe/souscode de
but exige également le traitement explicite des assistances de ce chrono. Les
chronos partagés par plusieurs buts restent un arbitrage humain ; pas de cascade
destructive ni de suppression de toutes les passes supposées liées.

Les alignements, présences, participants et pointage peuvent être appliqués
séparément. Le pointage officiel n'est pas recalculé à partir des événements
bénévoles incomplets. Aucune exigence d'égalité score/nombre de buts ni de présence
préalable du joueur dans l'alignement. Aucun appel HTTP de recalcul ou de vidéo.

Réponse HTTP 200 pour un lot traité, y compris partiel :

```json
{"version":"publication-sportive-v1","matchLegacyId":1,"operations":[
  {"cle":"buteur","etat":"appliquee","motif":null,"cibleId":1,"rejouee":false},
  {"cle":"passe","etat":"ignoree","motif":"NON_SELECTIONNEE"},
  {"cle":"identite","etat":"intervention","motif":"IDENTITE_LEGACY_A_CONFIRMER"},
  {"cle":"penalite","etat":"echouee","motif":"ECHEC_TECHNIQUE_REPRENDRE_MEME_CLE"}
]}
```

`appliquee` inclut le reçu rejoué ; `ignoree` n'a aucun effet ni réservation ;
`intervention` précise une incertitude, précondition modifiée ou limite technique ;
`echouee` indique une panne technique avec effets éventuellement présents.
**Toujours reprendre la même clé et le même contenu après une panne.**
401 authentification, 405 méthode, 413 taille, 422 enveloppe invalide, 409 cible
de match modifiée/journal incompatible, 503 indisponibilité globale. Un échec de
connexion/verrou/journal empêche nécessairement l'écriture de toute la demande.

## Reprise et préservation

Migration additive : `db/2026-12-05_publication_sportive.sql`.
Installation répétable par `php outils/migrer_publication_sportive.php` ; voir
les [migrations du déploiement normal](publication_sportive_migrations.md).
Elle n'a été appliquée qu'aux bases de test jetables. Le journal doit être InnoDB.
Tables métier verrouillées WRITE et catalogues READ pendant le lot ; un autre
writer SQL doit attendre. Chaque opération écrit et valide son plan durable
`preparee` avant une unique instruction métier, puis passe à `appliquee`.
Les plans/empreintes restent conservés. Aucun rollback MyISAM prétendu.

Après interruption, si la cible correspond à l'état final journalisé, le writer
finalise le reçu sans réécrire ; si elle correspond à l'état initial, il reprend
l'instruction ; sinon, intervention. Une nouvelle clé ne peut pas contourner un
plan préparé sur la même cible. Un ID d'événement créé est réservé dans le plan
avant INSERT, sous verrou ; l'allocation respecte le compteur AUTO_INCREMENT SQL,
les événements présents et les IDs déjà réservés, sans réutiliser les anciens IDs
supprimés lorsque le compteur les a dépassés.
Un marqueur de création `publicationSportiveCle` (SHA-256 match/clé, index unique)
est inséré dans la même instruction que le nouvel événement. La migration ajoute
cette colonne nullable à TableEvenement0 ; les événements historiques et autres
writers gardent NULL. Une capture concurrente qui utiliserait l'ID réservé après
interruption provoque un conflit, même si ses valeurs sportives sont identiques :
elle ne porte pas le marqueur du plan. Aucun écrasement ni rapprochement implicite.

Pour les mises à jour/retraits : aucun changement de `event_id`, `chrono`,
`noSequence`, `match_event_id`. Aucune écriture dans Video, Clips,
DemandeAjoutVideo ou autres associations audiovisuelles. Les lignes natives et
vidéos d'un événement retiré restent consultables. Les ajouts n'ont aucune vidéo
créée ou copiée automatiquement.

## Limites et arbitrages à soumettre

1. Une heure/période de feuille ne fournit pas un chrono Unix de capture.
   Une pénalité officielle absente sans chrono ni correspondance attestée relève
   de l'intégration technique, jamais d'une demande de saisie administrateur.
   Voir l'extension v2 proposée ci-dessus ; ne pas envoyer sa commande à v1.
   La séquence 0 est une convention historique, pas une information métier
   manquante. Les présences 3/0 et gardiens 3/5 peuvent partager le chrono natif
   de début de match (`dechargeMatchs_2.php:667–706`). Un nouveau but sans capture
   reste hors convention attestée. Le booléen de confirmation ne calcule aucun
   instant ; ne jamais utiliser l'heure de publication comme chrono de capture.
2. Legacy ne distingue pas première/deuxième assistance dans cette représentation.
   Publier les participants ; conserver le rang officiel côté Backend.
3. Cette version corrige les présences sportives code 3 et les alignements du
   lecteur sportif existant. La table récente `Presences` de `upsertPresences.php`
   est un modèle distinct ; sa synchronisation avec les observations code 3 n'est
   pas imposée sans règle validée. Les temps de gardien et autres natures restent
   hors activation tant que leurs équivalences ne sont pas établies.
4. `calculeUnMatch.php` reconstruit score/statut depuis les événements et GameValue,
   avec règle de fusillade ; une exécution ultérieure peut remplacer le pointage
   officiel si tous les événements ne sont pas corrigés. Arbitrage nécessaire sur
   la priorité durable de la feuille face aux futurs recalculs/synchronisations.
   Cette livraison ne change ni ces règles ni les writers bénévoles.
5. MyISAM ne garantit pas la résistance à une panne matérielle ni un instantané
   global hors verrou. La reprise couvre les interruptions de processus/requête ;
   les journaux durables, tables métier et sauvegardes doivent rester cohérents.
   Aucun test de coupure électrique, de charge ou sur données déployées.

## Validation locale reproductible

`python test/unit/publication_sportive_mariadb_test.py`

Images déjà locales `mariadb:10.6` et `php:8.3-cli`, `--pull=never`, aucun port,
base sans réseau externe, PHP partageant uniquement son espace réseau, dépôt
monté en lecture seule. Extension mysqli compilée dans le conteneur jetable.
Les deux seuls conteneurs créés sont supprimés en fin de test.

Couverture SQL réelle MyISAM/InnoDB : application complète et sélective,
individuelle, exclusion et reprise de proposition éditée, proposition incertaine,
identité inconnue isolée, clés immuables, pannes avant/après UPDATE et après INSERT,
reprise sans doublon, dépendances en ordre inverse/non sélectionnées/échouées,
cycles, concurrence, impossibilité de contourner une opération préparée,
préservation des IDs/chronos et de plusieurs associations vidéo y compris nulles,
clips et sources brutes, retrait du but et de ses assistances sans DELETE.

Compatibilité MySQL 5.7 : même lanceur avec `--image percona:5.7.44-48`.
Recette finale réussie sur MariaDB **10.6.28** et Percona **5.7.44-48** : pour
chaque moteur, **48 vérifications SQL**, **10 vérifications HTTP** et
**68 vérifications de régression** (13 lecture, 55 destinataire), toutes réussies.
Les contrôles de syntaxe PHP et d'espaces en fin de ligne passent également.
La migration (journal et colonne de provenance) exige une revue d'installation ;
son ALTER sur MyISAM peut verrouiller/reconstruire la table. Aucun ALTER exécuté
hors bases jetables par cette livraison.
