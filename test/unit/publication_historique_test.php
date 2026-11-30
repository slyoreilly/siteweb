<?php
declare(strict_types=1);
require_once __DIR__ . '/../../api/lib/publication_verification.php';
$total=0;
function exigerHistorique(bool $ok,string $message):void {global $total;if(!$ok)throw new RuntimeException($message);++$total;}
$saison=['debut'=>'2026-01-01 00:00:00.000000','fin'=>'2026-12-31 23:59:59.000000'];
$ligne=static fn($debut,$fin,$permission=10)=>['debut'=>$debut,'fin'=>$fin,'permission'=>$permission];
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2020-01-01','2021-01-01')],$saison)['effet']==='creation','Historique expiré');
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2025-01-01','2028-01-01')],$saison)['effet']==='reutilisation','Couverture large');
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2026-01-01','2026-06-01')],$saison)['effet']==='extension','Extension');
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2020-01-01','2021-01-01'),$ligne('2030-01-01','2031-01-01',50)],$saison)['diagnostic']==='COLLISION_PERIODES_EQUIPE','Collision avec permission future non admissible');
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2026-01-01','2026-12-31',-1)],$saison)['effet']==='refus','Permission négative');
exigerHistorique(publicationDecisionEquipeLigue([$ligne(null,'2027-01-01')],$saison)['effet']==='refus','Période inexploitable');
exigerHistorique(!publicationIntersectionEquipeLigue($ligne('2026-01-01 00:00:00.000001','2026-01-01 00:00:00.123000'),$ligne('2026-01-01 00:00:00.123001','2027-01-01')),'Écart microseconde conservé');
exigerHistorique(publicationIntersectionEquipeLigue($ligne('2026-01-01','2026-01-01 00:00:00.123000'),$ligne('2026-01-01 00:00:00.123','2027-01-01')),'Borne fractionnelle équivalente');
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2020-01-01','2021-01-01'),$ligne('2022-01-01','2023-01-01')],$saison)['effet']==='creation','Plusieurs historiques disjoints préservés');

// ─── Mandat « réutilisation Legacy malgré anomalies historiques » ──────────────

// Cas réel 1 — Équipe 1859, abonnement 2707 : période inversée (bornes valides),
// permission 30, entièrement antérieure à la saison cible. Intervalle prouvé vide :
// ni couverture ni collision possible. L'équipe est réutilisée par création
// conventionnelle jusqu'en 2050, sans toucher la ligne historique.
$d1859 = publicationDecisionEquipeLigue([$ligne('2023-11-30','2023-11-29',30)], $saison);
exigerHistorique($d1859['effet']==='creation' && $d1859['diagnostic']===null
    && $d1859['periode']['fin']===PUBLICATION_FIN_EQUIPE_LIGUE,
    '1859 : période inversée antérieure ignorée → création jusqu\'en 2050');

// Cas réel 2 — Équipe 2350, abonnement 3115 : une seule ligne couvre déjà la saison
// jusqu'en 2050 ; l'abonnement 3333, antérieur, chevauche l'ancienne couverture.
// Réutilisation pure : aucune modification de période, aucune collision avec la saison.
$d2350 = publicationDecisionEquipeLigue([$ligne('2020-01-01','2050-01-01'),$ligne('2021-01-01','2022-01-01')], $saison);
exigerHistorique($d2350['effet']==='reutilisation' && $d2350['diagnostic']===null,
    '2350 : couverture suffisante réutilisée malgré chevauchement historique antérieur');

// Contre-exemple — période invalide susceptible de toucher la saison (date zéro) :
// vacuité non démontrable → refus conservé.
exigerHistorique(publicationDecisionEquipeLigue([$ligne('0000-00-00','2026-06-01')], $saison)['diagnostic']==='PERIODE_EQUIPE_INEXPLOITABLE',
    'Contre-exemple : date zéro couvrant la saison refusée');

// Contre-exemple — borne absente, même d'apparence antérieure : absence de collision
// non démontrable → refus conservé.
exigerHistorique(publicationDecisionEquipeLigue([$ligne(null,'2020-01-01')], $saison)['diagnostic']==='PERIODE_EQUIPE_INEXPLOITABLE',
    'Contre-exemple : borne absente refusée');

// Contre-exemple — plusieurs abonnements couvrent réellement la saison → refus.
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2025-01-01','2027-01-01'),$ligne('2026-06-01','2028-01-01')], $saison)['diagnostic']==='ABONNEMENTS_EQUIPE_MULTIPLES',
    'Contre-exemple : plusieurs abonnements simultanément applicables');

// Contre-exemple — collision introduite par une EXTENSION : la ligne étendue heurte
// une ligne antérieure qui ne touchait pas la saison → protection conservée.
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2025-06-01','2026-06-01'),$ligne('2025-07-01','2025-09-01',50)], $saison)['diagnostic']==='COLLISION_PERIODES_EQUIPE',
    'Contre-exemple : collision introduite par une extension');

// Contre-exemple — collision introduite par une CRÉATION sur la fenêtre jusqu'en 2050 :
// aucun historique ne couvre la saison mais une ligne future heurte la période créée.
exigerHistorique(publicationDecisionEquipeLigue([$ligne('2020-01-01','2021-01-01'),$ligne('2030-01-01','2031-01-01',50)], $saison)['diagnostic']==='COLLISION_PERIODES_EQUIPE',
    'Contre-exemple : collision introduite par une création jusqu\'en 2050');

// Garde-fou — une période inversée dont la vacuité est prouvée ne crée jamais, à elle
// seule, d'« historique admissible » fantôme couvrant la saison : elle reste écartée.
exigerHistorique(!publicationIntersectionEquipeLigue($ligne('2023-11-30','2023-11-29',30), $saison),
    'Garde-fou : une période vide ne peut intersecter la saison');

echo "$total vérifications unitaires historiques réussies.\n";
