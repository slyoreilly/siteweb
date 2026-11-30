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
echo "$total vérifications unitaires historiques réussies.\n";
