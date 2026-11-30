# Publication Legacy v2 utilisable — livraison locale et relais

> **Mise à jour du 29 novembre 2026 — verrous de déploiement retirés.** À la
> demande du propriétaire, l'attestation de destination
> (`PUBLICATION_DESTINATION_APPROUVEE_SHA256`), la vérification d'empreinte et
> l'indicateur d'écritures autorisées (`LEGACY_PUBLICATION_ECRITURES_AUTORISEES`)
> ont été retirés du code côté `site-web`. Les deux conditions décrites plus bas
> (« Implantation PHP préparée ») ne s'appliquent donc plus : GET et POST
> s'exécutent sans attestation ni activation, sans `ECRITURES_BLOQUEES` ni
> `DESTINATION_NON_APPROUVEE`. Authentification, validation, idempotence, journal,
> anti-doublons et contrôles d'accès restent en place. Les mandats Backend/SyncUp
> décrits ici ne sont pas modifiés par ce retrait.

Date : 28 novembre 2026. Périmètre modifié : `site-web` seulement. Aucun commit,
push, déploiement, accès à une base déployée ou publication réelle.
Les dépôts voisins ont été examinés en lecture seule ; leur implantation reste
à faire par leurs responsables. Le parcours utilisateur complet n'est donc pas
encore livré. Cette note complète les procédures précédentes : leurs affirmations
« aucun réglage ne permet l'activation » décrivent le code antérieur.

## Origine exacte de la destination

- Backend : `backend/src/SyncStats.Api/Program.cs`, section `Legacy` vers
  `LegacyOptions` ; les recherches utilisent `HttpPublicationLegacyClient` et
  ses `BaseUrl`, `Token`, `TimeoutSeconds`. Ne pas lire les fichiers de secrets.
- Le client contrôlé utilise actuellement une **autre** section,
  `PublicationControleeLegacy.Instances`, dictionnaire vers `LegacyOptions`.
  C'est la duplication à supprimer au profit du même objet `legacyOptions`.
- PHP : `scriptsphp/defenvvar.php` sélectionne la connexion historique selon
  `WORK_ENV`. Le writer utilise ce même fournisseur, sans nouvelle connexion
  configurable par HTTP et sans recopier le nom de la base dans ses fichiers.
- L'identifiant logique existe déjà : `LEGACY_PUBLICATION_INSTANCE`, lu par
  `getPublicationVerification.php`. Il est désormais validé par la fonction
  commune `publicationInstanceConfiguree()` et découvert via
  `GET /api/getPublicationDestination.php` (Bearer, GET seulement, no-store).
  Réponse : `{"version":"destination-publication-v1","instance":"…"}`.
  Aucun serveur, base ou secret n'est exposé. Aucune valeur d'instance entrante
  n'influence cette résolution. Absence : HTTP 503 `DESTINATION_NON_CONFIGUREE`.

## Implantation PHP préparée

`PublicationMoteur` réutilise intégralement le protocole récupérable existant.
Sa factory `pourDestinationConfiguree()` vérifie l'identité effective de la
connexion avant de construire le moteur. `PublicationMoteurLocal` reste un
adaptateur de fixture avec les contraintes historiques de base et d'instance.
Les permissions de création restent 30/30. Aucun changement de conventions,
d'INSERT, de marqueur, de journal, de verrou, de reprise ou d'affiliation.

Deux conditions indépendantes permettent les POST du chemin configuré :

1. `PUBLICATION_DESTINATION_APPROUVEE_SHA256` dans
   `api/lib/publication_activation.php` : attestation fixée **dans le code revu**,
   vide dans cette livraison. Elle couvre serveur SQL (`@@hostname`), port SQL,
   transport mysqli (`host_info`), base effectivement sélectionnée et instance.
   C'est un contrôle d'identité de la connexion existante, pas une seconde
   configuration de destination. Aucun réglage ne remplace ce condensat.
2. `LEGACY_PUBLICATION_ECRITURES_AUTORISEES=1` : autorisation d'exploitation du
   premier POST, absente dans cette livraison. Toute autre valeur bloque les POST.

L'attestation doit être établie dans le futur mandat de déploiement à partir de
la connexion historique approuvée, jamais calculée automatiquement puis acceptée
au démarrage. Utiliser `publicationEmpreinteDestination()` avec les quatre champs
SQL/transport et l'instance approuvée ; faire revoir les valeurs avant d'inscrire
le condensat. Un changement de serveur, port, transport, base ou instance exige
une nouvelle revue de code. Ce contrôle ne remplace pas la sécurité du réseau
et ne distingue pas deux serveurs dont toutes ces identités ont été clonées.

Sans attestation ou sans autorisation POST : 503 `ECRITURES_BLOQUEES`.
Attestation différente : 503 `DESTINATION_NON_APPROUVEE`. Instance absente :
503 `DESTINATION_NON_CONFIGUREE`. Aucune saisie manuelle n'est proposée.
Une fois l'attestation installée, les GET de reçus restent disponibles même
lorsque les POST sont suspendus. Les consultations/recherches de publication
vérifient aussi l'attestation lorsqu'elle est installée. La vérification de
prévisualisation conserve `ecrituresAutorisees=false` : une lecture ne constitue
jamais une permission de publication.

L'authentification Bearer précède toute connexion du writer. Les autorisations
d'administrateur global demeurent la responsabilité du Backend ; PHP fait
confiance à l'identité interservices authentifiée. Le secret interservices ne
doit jamais être envoyé à SyncUp.

## Mandat précis pour agent Backend

Respecter les consignes du dépôt Backend. Aucun déploiement, secret réel,
migration déployée ou publication réelle. Fichiers concernés :

- `backend/src/SyncStats.Api/Program.cs` ;
- `SyncStats.Infrastructure/HttpClients.PublicationLegacyClient.cs` et
  `HttpClients.PublicationControleeLegacy.cs` ;
- `SyncStats.Application/PublicationControleeLegacy.cs` ;
- `SyncStats.Api/Controllers/PublicationControleeLegacyController.cs` et
  `PublicationLegacyController.cs` ;
- tests Application/Integration existants `Publication*Legacy*` et
  `backend/tests/publication_legacy_http_local.py`.

Faire consommer au client contrôlé le même `LegacyOptions` que les recherches.
Supprimer le dictionnaire indépendant comme mécanisme de sélection. Appeler le
nouveau GET PHP depuis cette origine, avec le même secret et les protections
HTTP existantes (TLS, redirections interdites, délais et limites de taille).
Valider strictement version/instance ; erreur de configuration explicite si
la destination est absente ou illisible. Une résolution n'autorise aucun POST.
Prévoir une attestation dans le code de l'origine Backend approuvée, liée à
l'instance découverte : modifier seulement `Legacy.BaseUrl` ne doit pas pouvoir
rediriger des publications. Réutiliser les protections HTTP existantes.

La résolution commune doit précéder la construction de toute nouvelle demande,
prévisualisation, confirmation, lecture de références ou ouverture de journal.
Retirer l'instance du DTO public de saisie ou la rendre serveur seulement.
La destination interne signée et les clés des registres gardent l'instance.
Exposer à SyncUp une métadonnée de destination issue du serveur si ses
vérifications de réponse en ont besoin ; jamais un choix éditable.
Pour les anciennes routes de reçu/reprise avec instance dans l'URL, rejeter
toute valeur différente de la destination serveur. Ne pas réécrire l'instance
d'une ancienne commande journalisée, son plan ou son empreinte. Une commande
ancienne incompatible exige une réconciliation, jamais une nouvelle clé cachée.

Lever la restriction `!ecritureLocale || Instance != "fixture-locale"` dans
`ExecuterAsync` au profit d'une autorisation explicite POST, séparée du
déploiement et liée à l'origine attestée. Garder les contrôles version,
empreinte SHA256 et égalité plan/planJson. Préserver le destinataire de secours
`DestinatairePublicationLegacyBloque` pour une DI non configurée ; le chemin
normal est le client HTTP existant. Préserver toutes les autorités globales,
révisions, correspondances durables, journaux PostgreSQL, confirmations et
reprises. Les nouveaux codes de configuration doivent donner HTTP 503 avec
un message exploitable, pas 400 demandant de saisir une instance.

Tester le circuit .NET → PHP → MyISAM/InnoDB → PostgreSQL avec les composants
locaux existants. Masquer `.env.php` dans les montages PHP de ce lanceur comme
dans le lanceur `site-web` livré ici. L'application réelle de la migration 055
reste **non confirmée** ; ne pas la supposer exécutée ni l'appliquer à distance.

## Mandat précis pour agent SyncUp

Fichiers : `web/src/pages/PrevisualisationPublicationLegacyPage.jsx`,
`web/src/components/PublicationControleeLegacy.jsx`,
`web/src/utils/publicationControleeLegacy.js`, client API associé et tests
`web/tests/publication-legacy.test.js`, `publication-controlee-legacy.test.js`.

Retirer l'état `instanceLegacy`, la section de saisie, libellé, placeholder,
aide, validation `.trim()`, réinitialisations liées à la saisie et dépendance
de clé React. Corriger le message générique demandant « une instance autorisée »
dans `VuePublicationControleeLegacy`. Consommer la destination serveur convenue
avec Backend ; aucun remplacement arbitraire dans le navigateur.

Les conditions actuelles exactes de `publicationPrete` sont : instance non
vide ; saison > 0 ; ligue choisie ; équipe cible ou création explicite ; au
moins un joueur inclus ; lectures membres et équipe canonique terminées sans
erreur ; lecture des joueurs Legacy terminée sans erreur sauf création ; aucun
conflit de joueur canonique dans le différentiel. Le bouton ajoute aussi
`occupe`, `emissionDemandee` et `stockageInvalide` comme causes de désactivation.
La période « inscriptions actives aujourd'hui » donne `saisonSelectionneeId=null`
et ne satisfait pas la saison précise requise par le protocole : afficher
explicitement « Choisissez une saison précise pour publier ».

Construire une liste française des prérequis manquants à partir de ces mêmes
conditions ; retirer seulement la saisie d'instance. Vérifier que la ligue,
la saison et l'équipe choisies existent toujours dans les lectures courantes,
que les correspondances sont valides et que la destination serveur est résolue.
Afficher les raisons de tout bouton désactivé (chargement, absence, conflit,
suivi déjà émis, stockage), en incluant le bouton final et les reprises.
Le seul texte générique actuel ne permet pas de savoir quoi corriger.

### Brouillon automatique à implanter

Créer un utilitaire léger versionné et ses tests. Clé proposée :
`syncup_brouillon_publication_legacy_v1:${equipeId}` ; stocker ligue/saison dans
le document et utiliser une clé de contexte supplémentaire si plusieurs
brouillons de saison sont conservés. Conserver uniquement IDs, booléens et
décisions : ligue, saison, cible/création d'équipe, tuples de correspondances
`[joueurCanoniqueId, legacyIdOuNull]`, joueurs inclus/exclus, création d'identité
explicitement décidée. Préserver la différence entre correspondance absente et
`null` qui autorise une création. Aucun nom, profil de candidat, jeton, secret,
plan serveur, reçu ou confirmation persistée dans le brouillon.

Hydrater avant l'effet de sauvegarde pour ne pas écraser le brouillon initial.
Isoler le changement d'équipe avant toute écriture de stockage. Recharger
ligues/saisons/équipes/membres/joueurs et vérifier les IDs externes par les
lectures exactes du serveur, même hors de l'équipe cible. Une correspondance
introuvable doit être signalée et bloquante, jamais convertie silencieusement
en création. Les choix de joueurs supprimés sont invalidés. Recalculer le
différentiel ; ne restaurer aucune préparation ou confirmation. Message discret
« Vos choix précédents ont été restaurés ». Action « Recommencer » qui efface
uniquement ce brouillon et réinitialise les choix. Une erreur localStorage doit
être expliquée. Effacer le brouillon après succès confirmé, y compris quand le
succès est découvert par consultation ou reprise.

Attention : `ParcoursPublicationLegacy` conserve déjà un **suivi de commande**
sous `syncup_publication_legacy_v2:${equipeId}`. Il sert à retrouver la clé après
émission incertaine ; ce n'est pas le brouillon de choix. Ne pas le supprimer
lors de « Recommencer », ne pas transformer son plan en choix approuvés et ne
pas permettre qu'un brouillon contourne une commande partielle/incertaine.

## Recette et premier essai après autorisation distincte

Commande locale `site-web` : `python test/unit/publication_v2_mariadb_test.py`.
Images déjà locales uniquement, réseau extérieur absent, ports hôte absents,
source montée en lecture seule et `.env.php` masqué par un fichier sans secret.
La copie de test attestée est éphémère dans le conteneur. Le dépôt conserve
son attestation vide et aucune autorisation réelle n'est installée.

Les tests SQL/HTTP existants couvrent succès, partialité, interruptions de
processus, reprise déterministe, conflits, répétition de clé, lectures de
reçus et conservation des affiliations multiples. Les nouveaux tests couvrent
le chemin configuré (sans injection de moteur local), découverte automatique,
INSERT réels de fixture, répétition, suspension POST avec GET conservé, refus
d'autre instance/base, configuration absente et authentification.
Les tests sans SQL comparent aussi serveur, port, transport et attestation.
Les résultats d'exécution sont rapportés dans le compte rendu de livraison.

Recette restant obligatoire côté SyncUp/Backend : absence de champ d'instance,
résolution automatique, bouton expliqué et activable, sauvegarde/restauration,
isolation entre équipes, correspondance périmée, suppression après succès,
interdiction pour non-administrateurs, erreur réseau et circuit complet local.
Les tests PHP ne prouvent pas ces scénarios de navigateur ou d'autorité Backend.

Pour le futur premier essai réel, le propriétaire devra : terminer les deux
relais, valider le circuit complet local et la version cible Percona sur clone ;
confirmer la migration PostgreSQL 055 et les sept étapes Legacy déjà annoncées,
sans rejouer aveuglément le DDL ; vérifier droits, sauvegarde restaurée et
politique de panne MyISAM/InnoDB décrits dans `publication_v2_deploiement.md` ;
faire attester l'origine Backend et la connexion PHP dans un changement de code
revu ; déployer sous mandat distinct avec POST désactivés ; vérifier les lectures
et la prévisualisation ; autoriser ensuite explicitement le pilote et les POST.
La clé initiale, le plan exact et les reçus doivent être conservés. En cas de
partialité ou perte de connexion, consulter puis reprendre la même commande.
En cas de conflit ou panne système, arrêter pour réconciliation ; aucune
suppression compensatoire ou fermeture d'affiliation historique.
