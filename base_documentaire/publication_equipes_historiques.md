# T112 — Équipes historiques et abonnements équipe-ligue

Livraison locale du 30 novembre 2026, propriétaire `agent-siteweb` selon
`../syncstats-system/AGENTS_REGISTRY.md`. Aucun changement Backend, SyncUp,
CI/CD, schéma ou déploiement. L'activation existante du writer est conservée.

## Contrat de lecture à relayer à agent-backend

Le consommateur actuel est
`backend/backend/src/SyncStats.Infrastructure/HttpClients.PublicationLegacyClient.cs` :
il attend un tableau saisonnier. Ce tableau reste la réponse par défaut.

Pour le nouveau parcours, appeler :

`GET /api/getPublicationEquipes.php?ligueId=1&saisonId=2&mode=historique&page=1&taillePage=10&recherche=texte`

La saison est obligatoire, doit appartenir à la ligue. `page` commence à 1,
`taillePage` vaut 10 par défaut, maximum 100. `recherche` est une sous-chaîne
littérale, maximum 200 octets ; sa comparaison suit la collation Legacy.

L'enveloppe `equipes-historiques-v1` contient `equipes`, `page`, `taillePage`,
`total`, `aSuivante`, `listeExhaustive`, `ecrituresAutorisees=false`.
L'exhaustivité concerne le filtre demandé et n'est vraie que si tout son résultat
tient dans la première page. Le tri est nom puis ID. Aucun regroupement par nom.
Les tables MyISAM peuvent évoluer entre deux pages ou entre comptage et lecture :
les totaux ne constituent pas un instantané verrouillé. Recharger après mutation.

Chaque équipe conserve `id`, `nom`, `ligueId`, `saisonId`, et expose
`participationHistorique`, `saisonCouverte`, tous ses `abonnements`
(`permission`, `debut`, `fin`) dans cette ligue, et `abonnementEquipeLigue`.
Une association historique de permission 0 à 30 et de période valide est requise
pour proposer l'équipe. Les périodes non admissibles restent dans le diagnostic.
Aucune division ni classe n'est inférée.

`abonnementEquipeLigue.effet` vaut `reutilisation`, `extension`, `creation` ou
`refus`. `diagnostic` explique un refus ; `periode` décrit la couverture prévue.
`index` est un indice interne dans les périodes lues, jamais un identifiant stable
ou une autorisation. Le Backend doit conserver l'ID explicite de l'équipe.

Pour la lecture autoritative préalable au plan :

`GET /api/getPublicationVerification.php?ligueId=1&saisonId=2&equipeId=10&joueurIds=7&version=verification-historique-v1`

Sans équipe : conserver `creerEquipe=1`. La réponse ajoute la même décision
`abonnementEquipeLigue`. Les groupes SQL restent complets et inchangés ; la
révision utilise un domaine de hachage distinct `verification-historique-v1`.
Sans ce paramètre, la vérification v1 et sa révision sont conservées.
Aucune recherche, sélection ou prévisualisation n'écrit.

## Contrat d'écriture à relayer à agent-backend

Le nouveau plan porte `Version=publication-equipe-v3-historique` et un booléen
obligatoire `Destination.CreerAbonnementEquipeLigue`. Tous les autres champs et
l'enveloppe (octets exacts, SHA-256, clé d'idempotence) suivent le protocole v2.
Utiliser la révision de `verification-historique-v1`.

- Équipe sélectionnée : `EquipeId` explicite et `CreerEquipe=false`.
- Autoriser un nouvel abonnement : `CreerAbonnementEquipeLigue=true`.
- Sans cette autorisation : réutilisation/extension possibles, création refusée
  avant toute écriture de la nouvelle opération.
- Nouvelle équipe : action distincte, `EquipeId=null`, `CreerEquipe=true`,
  `CreerAbonnementEquipeLigue=true`.

La création équipe-ligue utilise début de saison, fin `2050-01-01 00:00:00`,
permission de création configurée (30 dans le moteur actuel). Une saison qui
nécessiterait une fin au-delà de 2050 est refusée si un nouvel abonnement est
nécessaire. Une ligne admissible qui intersecte la saison est réutilisée ou
étendue aux bornes extrêmes ; sa permission est conservée. Une ligne suffisante
ne reçoit aucun UPDATE, et n'est pas étendue à 2050. Des périodes disjointes
restent distinctes. Une collision avec une autre ligne, même future ou de
permission non admissible, refuse l'effet. Plusieurs lignes qui intersectent la
saison, une date inexploitable ou une référence hors contexte entraînent un refus.
Les comparaisons v3 équipe-ligue conservent les secondes fractionnelles.

La décision est recalculée sous les verrous existants à chaque exécution/reprise.
Les étapes, preuves et marqueurs demeurent durables. Pour v3, les paramètres de
l'étape équipe-ligue ajoutent `[CreerAbonnementEquipeLigue, finConventionnelle]` ;
la clé technique de cette association reçoit le préfixe `historique-v3:` afin de
ne pas réinterpréter les empreintes de création v2. Les clés d'identité et les
abonnements joueur-équipe ne changent pas. Une reprise retrouve l'INSERT marqué
avant de confirmer l'étape. La réconciliation des dates équivalentes utilise
également cet espace de clés pour les plans v3.

Les plans v2, leurs révisions, paramètres d'étapes, marqueurs et reçus conservent
leur comportement antérieur. Aucun journal existant n'est migré ni réécrit.
Une commande v2 ne gagne pas la capacité de créer un abonnement pour une équipe
historique ; préparer une nouvelle commande v3 explicite.

## Relais SyncUp

Adapter le Backend dans son dépôt : nouveaux DTO d'enveloppe et de décision,
paramètres de recherche/page, vérification explicite, génération/empreinte du
plan v3 et choix indépendant d'autorisation d'abonnement. Ne pas basculer les
anciennes reprises vers v3. Transmettre les diagnostics sans repli de création.

Adapter SyncUp dans son dépôt : environ dix destinations par page, recherche
textuelle côté serveur, sélection unique par ID, indication de couverture et
effet prévu, autorisation explicite de nouvel abonnement lors de confirmation.
Un refus bloque la publication. Aucun appel d'écriture lors de la sélection.
La création d'équipe reste une action distincte ; un homonyme n'est pas un repli.

## Validation locale

Commande reproductible :

`python test/unit/publication_v2_mariadb_test.py --image percona:5.7.44-48`

Le lanceur exige une image locale, contrôle la version exacte, utilise une base
`publication_test_*` et des conteneurs jetables sans réseau extérieur. Les tests
additionnels sont `publication_historique_sql_test.php` et
`publication_historique_lecture_sql_test.php`, intégrés à la suite existante.
Ils couvrent retour après expiration/absence prolongée, 2050, conservation et
extension, refus de collision et permission, répétition, interruption juste après
INSERT équipe-ligue, homonymes, contexte erroné, absence de propagation 2050 aux
joueurs, nouvelle équipe explicitement autorisée, recherche/page et lectures
sans écriture. La même exécution inclut les commandes v2 et réconciliations
préexistantes. Une interruption de processus PHP n'est pas un crash électrique.

Résultat final du 30 novembre 2026 : **520 vérifications SQL/HTTP réussies**
sur **Percona Server 5.7.44-48**, tables métier MyISAM et journaux InnoDB,
`innodb_page_size=16384`, `innodb_flush_log_at_trx_commit=2`.
Les régressions exécutées dans le même lanceur passent : 55 vérifications du
destinataire, 13 de lecture, 31 de recherche, 24 de vérification et 9 unitaires
historiques. La réconciliation v3 est également exercée avec le parcours de refus,
interruption avant COMMIT, audit puis reprise sans doublon. Les 8 tests SQLite de
vérification et 9 de recherche passent séparément. `git diff --check` passe.
