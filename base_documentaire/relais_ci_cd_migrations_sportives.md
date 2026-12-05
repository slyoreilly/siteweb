# Prompt de relais — agent-ci-cd : migrations sportives dans la livraison habituelle

Vous êtes agent-ci-cd / infrastructure selon le registre SyncStats. Préparez uniquement
les changements locaux de votre domaine autorisé. Aucun commit même local, push,
changement de branche, déploiement, accès aux systèmes déployés ou modification d’un
autre dépôt. Si le pipeline canonique est dans un autre dépôt, restez dans votre
dépôt de travail et préparez le raccordement nécessaire sans toucher les autres.
Toujours vouvoyer. Aucun paramètre de fonctionnalité ou activation manuelle.

Contexte : site-web livre les pénalités officielles v2 avec catalogue HQ/Legacy dans
le code. Dès le schéma normal installé, la capacité est disponible. Le propriétaire
ne veut pas d’une fonctionnalité expérimentale nécessitant une configuration ou des
INSERT de correspondance à chaque ligue.

Preuves locales, sans exécution des scripts réseau :

- `site-web/deploiement/deploy-prod.sh` n’a que transfert, smoke tests, rapport et
  historique ; pas de phase SQL. Même --dry-run appelle les smoke tests réseau.
- `site-web/deploiement/scriptTransfert.sh`, branche controlled, transfère api/
  et scriptsphp/ mais omet db/ et outils/. Le seul transfert ne suffit pas.
- Deux ressources SQL canoniques : `db/2026-12-05_publication_sportive.sql` puis
  `db/2026-12-05_penalites_officielles.sql`.
- Point d’entrée applicatif : `php outils/migrer_publication_sportive.php` ; il
  utilise la connexion d’installation existante, sans drapeau ni argument.
  Bibliothèques nécessaires : `api/lib/migration_publication_sportive.php` et
  `api/lib/penalites_officielles.php`.

Correction demandée : intégrer le lot SQL et ce point d’entrée à la phase normale
de migration de chaque livraison de site-web, avec les privilèges gérés du canal
de migration habituel. Ne pas inventer un compte ou un secret dans les fichiers
applicatifs. Acheminer les ressources du lot et conserver la configuration existante
sans la publier. Ne pas exposer un endpoint HTTP d’installation. Si le transport
FTPS ne permet pas l’exécution SQL, utiliser l’étape d’exécution administrée du
pipeline canonique ; ne pas demander à l’administrateur sportif d’exécuter du SQL.

Ordre : sauvegarde cohérente MyISAM/InnoDB et fenêtre habituelle, installation du
lot de migration, migrations v1 puis v2, arrêt de promotion si code de sortie non
nul, promotion applicative puis smoke fonctionnel de capacité. Les DDL peuvent
valider implicitement ; ne pas promettre de rollback transactionnel MyISAM.
L’ALTER de TableEvenement0 peut verrouiller/reconstruire la table. Un retour de code
conserve les journaux et faits officiels ; pas de DROP automatique.

Le lanceur fourni est répétable, sérialisé par GET_LOCK et refuse des index
incompatibles. Le SQL nu est destiné à une exécution ordonnée une fois ; préférer
le lanceur ou le registre de migrations administré existant, sans divergence de
sources ni copie de schéma dans les fixtures. Aucun catalogue de correspondances
à alimenter : les projections sont livrées avec le PHP.

Validation locale attendue : simulation sans réseau ni DDL, ordre d’exécution,
échec de migration empêchant promotion, v1 déjà installée, base historique,
répétition sans perte, transport des ressources, configuration existante préservée,
et smoke utilisant les cinq couples natifs 4/1,4/3,4/4,4/10,4/27 et la capacité
HQ 2026–2027. Une absence de couple natif est un écart technique précis, jamais
une valeur à inventer ni un drapeau d’activation à ajouter.

Le banc PHP/MariaDB jetable site-web démontre l’installation locale et le writer
49/49 ; cela ne prouve pas l’intégration à votre pipeline. Livrer cette dernière
avec ses tests locaux et ses limites, sans exécuter de livraison ni contacter une
cible. Voir `site-web/base_documentaire/publication_sportive_migrations.md`.
