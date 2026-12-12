-- Extractions Legacy pour l'inventaire analytique video (lecture seule).
-- Chaque section commence par une ligne « -- @extraction <nom> » et produit le
-- fichier <nom>.tsv via extraire_legacy.sh (mysql --batch, en-tete inclus).
-- Requetes volontairement simples : aucune jointure lourde sur la production ;
-- les rattachements sont faits hors ligne par inventaire_video.py.
-- Colonnes confirmees par le code legacy (getMatchEnCours.php, getVideoEtContexte.php,
-- getReferencesVideosParLigue.php, modifierligue.php, gestion des saisons).

-- @extraction videos
SELECT videoId, nomFichier, nomMatch, camId, chrono, type, reference,
       emplacement, nbVues, etat, angleOk
FROM Video;

-- @extraction matchs
SELECT match_id, matchIdRef, ligueRef, date
FROM TableMatch;

-- @extraction ligues
SELECT ID_Ligue, Nom_Ligue
FROM Ligue;

-- @extraction saisons
SELECT saisonId, ligueRef, nom, typeSaison, premierMatch, dernierMatch, saisonActive
FROM TableSaison;
