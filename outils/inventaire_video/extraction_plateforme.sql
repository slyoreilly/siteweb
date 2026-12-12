-- Export agrege des visionnements de la plateforme Web (SQL Server, lecture seule).
-- Une ligne par evenement synchronise (Events.SyncKey), y compris ceux sans vue
-- (nb_vues_ip = 0) : l'absence d'une cle signifie « non synchronise », pas « zero vue ».
-- Aucune adresse IP n'est exportee.
-- Sens des valeurs (SyncStatsLive, CalendarController.GetEventAndVideos) :
--   nb_vues_ip   = nombre d'adresses IP distinctes ayant ouvert l'evenement ;
--   derniere_vue = date de la derniere PREMIERE ouverture par une nouvelle IP
--                  (borne inferieure du dernier visionnement reel).
-- Schema : adapter « dbo » si la base utilise un autre schema.
-- Execution suggeree (sans en-tete, separateur tabulation) :
--   sqlcmd -S <serveur> -d <base> -E -h -1 -W -s "<TAB>" -i extraction_plateforme.sql -o vues_plateforme.tsv
SET NOCOUNT ON;

SELECT e.SyncKey AS cle_sync,
       COUNT(v.EventViewID) AS nb_vues_ip,
       CONVERT(varchar(19), MIN(v.[TimeStamp]), 120) AS premiere_vue,
       CONVERT(varchar(19), MAX(v.[TimeStamp]), 120) AS derniere_vue
FROM dbo.Events e
LEFT JOIN dbo.EventViews v ON v.EventID = e.EventID
WHERE e.SyncKey IS NOT NULL AND e.SyncKey <> ''
GROUP BY e.SyncKey;
