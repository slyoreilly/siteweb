<?php
declare(strict_types=1);
// Scénarios supplémentaires exécutés par la suite Percona/MyISAM isolée.
function historiqueFixture(int $n, string $debut, string $fin): array {
    global $bd;
    $p=planFixture($n); if (in_array($n,[24414,24415],true)) $p['NomEquipe']='Homonyme historique';
    [$s,$r]=moteurFixture()->executer(commandeFixture($p,'historique-source-'.$n));
    exigerFixture($s===200,'Préparation historique');
    $eq=$r['EquipeId'];
    $bd->query("UPDATE abonEquipeLigue SET debutAbon='$debut',finAbon='$fin',permission=10 WHERE equipeId=$eq");
    $p['Version']=PUBLICATION_VERSION_HISTORIQUE;
    $p['Destination']['EquipeId']=$eq; $p['Destination']['CreerEquipe']=false;
    $p['Destination']['CreerAbonnementEquipeLigue']=true;
    return revisionFixture($p);
}
foreach ([['2024-01-01','2024-12-31'],['2010-01-01','2011-01-01'],
    ['2025-01-01','2028-01-01'],['2025-01-01','2026-06-01']] as $i=>[$debut,$fin]) {
    $p=historiqueFixture(24400+$i,$debut,$fin);$eq=$p['Destination']['EquipeId'];
    $avant=$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq")->fetch_all(MYSQLI_ASSOC);
    if ($i===2) $p['Destination']['CreerAbonnementEquipeLigue']=false;
    $nombre=compteFixture('TableEquipe'); $c=commandeFixture($p,'historique-retour-'.$i);
    if ($i===1) exigerFixture(terminerFixture(cliFixture($c,'insert:equipe-ligue'))[0]===86,'Interruption après INSERT abonnement historique');
    [$s,$r]=moteurFixture()->executer($c);
    exigerFixture($s===200 && $r['EquipeId']===$eq && compteFixture('TableEquipe')===$nombre,'Identité historique conservée '.jsonFixture($r));
    $apres=$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC);
    if($i<2) {
        exigerFixture(count($apres)===2 && $avant[0]===$apres[0],'Périodes disjointes préservées');
        exigerFixture($apres[1]['debutAbon']==='2026-01-01 00:00:00' && $apres[1]['finAbon']===PUBLICATION_FIN_EQUIPE_LIGUE && $apres[1]['permission']==='30','Convention de création équipe-ligue');
    } elseif($i===2) exigerFixture($avant===$apres,'Couverture suffisante : aucune modification');
    else exigerFixture(count($apres)===1 && $apres[0]['debutAbon']==='2025-01-01 00:00:00' && $apres[0]['finAbon']==='2026-12-31 23:59:59' && $apres[0]['permission']==='10','Extension monotone sans imposer 2050');
    $ab=$r['Joueurs'][0]['InscriptionId'];
    exigerFixture($bd->query("SELECT finAbon FROM abonJoueurEquipe WHERE abonJouEq=$ab")->fetch_row()[0]==='2026-12-31 23:59:59','Joueur jamais prolongé à 2050');
    exigerFixture(moteurFixture()->executer($c)===[200,$r] && $apres===$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC),'Reprise et répétition sans doublon');
}
$p=historiqueFixture(24410,'2020-01-01','2020-12-31');$eq=$p['Destination']['EquipeId'];
$p['Destination']['CreerAbonnementEquipeLigue']=false;
$avant=compteFixture('sync_publication_operations');
exigerFixture(moteurFixture()->executer(commandeFixture($p,'historique-sans-autorisation'))[0]===409 && compteFixture('sync_publication_operations')===$avant,'Autorisation indépendante requise avant tout effet');
$p['Destination']['CreerAbonnementEquipeLigue']=true;
$bd->query("INSERT INTO abonEquipeLigue (equipeId,ligueId,permission,debutAbon,finAbon) VALUES ($eq,1,10,'2030-01-01','2031-01-01')");
$p=revisionFixture($p);$avant=compteFixture('abonEquipeLigue');
[$s,$diagnostic]=moteurFixture()->executer(commandeFixture($p,'collision-2050'));
exigerFixture($s===409 && $diagnostic['detail']==='COLLISION_PERIODES_EQUIPE' && compteFixture('abonEquipeLigue')===$avant,'Collision future 2050 diagnostiquée sans effet');
$p=historiqueFixture(24411,'2026-01-01','2026-12-31 23:59:59');$eq=$p['Destination']['EquipeId'];
$bd->query("INSERT INTO abonEquipeLigue (equipeId,ligueId,permission,debutAbon,finAbon) VALUES ($eq,1,10,'2026-03-01','2026-09-01')");
$p=revisionFixture($p);
exigerFixture(moteurFixture()->executer(commandeFixture($p,'historique-multiple'))[0]===409,'Abonnements contradictoires refusés');
$p=historiqueFixture(24412,'2026-01-01','2026-12-31 23:59:59');$eq=$p['Destination']['EquipeId'];
$bd->query("UPDATE abonEquipeLigue SET permission=50 WHERE equipeId=$eq");$p=revisionFixture($p);
exigerFixture(moteurFixture()->executer(commandeFixture($p,'historique-permission'))[0]===409,'Permission non admissible refusée');
$p=historiqueFixture(24413,'2020-01-01','2020-12-31');
$p['Destination']['LigueId']=2;$p['CleEquipe']='equipe:'.$p['EquipeId'].':ligue:2:saison:2';$p=revisionFixture($p);
exigerFixture(moteurFixture()->executer(commandeFixture($p,'historique-mauvaise-ligue'))[0]===409,'Mauvaise ligue/saison refusée');
// Deux noms identiques restent deux destinations explicites distinctes.
$p=historiqueFixture(24414,'2020-01-01','2020-12-31');$eq=$p['Destination']['EquipeId'];

$q=historiqueFixture(24415,'2020-01-01','2020-12-31');$autre=$q['Destination']['EquipeId'];

$p=revisionFixture($p);[$s,$r]=moteurFixture()->executer(commandeFixture($p,'historique-homonyme'));
exigerFixture($s===200 && $r['EquipeId']===$eq && $eq!==$autre,'Homonyme jamais substitué '.jsonFixture($r));
// Nouvelle équipe v3 : la convention ne touche que son abonnement équipe-ligue.
$p=planFixture(24416);$p['Version']=PUBLICATION_VERSION_HISTORIQUE;$p['Destination']['CreerAbonnementEquipeLigue']=true;$p=revisionFixture($p);
$c=commandeFixture($p,'nouvelle-v3');exigerFixture(moteurFixture()->executer($c)[0]===200,'Nouvelle équipe explicitement autorisée v3');
exigerFixture(publicationDecisionEquipeLigue([],['debut'=>'2051-01-01','fin'=>'2052-01-01'])['diagnostic']==='SAISON_HORS_CONVENTION_2050','Saison future au-delà de 2050 refusée');

// ─── Mandat réutilisation Legacy malgré anomalies historiques ──────────────────
// Cas réel 1 — Équipe 1859 (abonnement 2707) : période inversée (bornes valides),
// permission 30, entièrement antérieure à la saison cible. Intervalle prouvé vide :
// l'équipe est réutilisée par création conventionnelle jusqu'en 2050. La ligne
// historique inversée n'est ni supprimée ni modifiée. Reprise et répétition idempotentes.
$p=historiqueFixture(24420,'2023-11-30','2023-11-29');$eq=$p['Destination']['EquipeId'];
$bd->query("UPDATE abonEquipeLigue SET permission=30 WHERE equipeId=$eq");
$avant=$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC);
$p['Destination']['CreerAbonnementEquipeLigue']=true;$p=revisionFixture($p);
$nombre=compteFixture('TableEquipe');$c=commandeFixture($p,'historique-1859-inversee');
exigerFixture(terminerFixture(cliFixture($c,'insert:equipe-ligue'))[0]===86,'1859 : interruption après INSERT abonnement historique');
[$s,$r]=moteurFixture()->executer($c);
exigerFixture($s===200 && $r['EquipeId']===$eq && compteFixture('TableEquipe')===$nombre,'1859 : équipe Legacy réutilisée, aucune création d\'équipe '.jsonFixture($r));
$apres=$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC);
exigerFixture(count($apres)===2 && $avant[0]===$apres[0],'1859 : période inversée historique strictement conservée');
exigerFixture($apres[1]['debutAbon']==='2026-01-01 00:00:00' && $apres[1]['finAbon']===PUBLICATION_FIN_EQUIPE_LIGUE && $apres[1]['permission']==='30','1859 : couverture conventionnelle jusqu\'en 2050');
exigerFixture(moteurFixture()->executer($c)===[200,$r] && $apres===$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC),'1859 : reprise et répétition sans doublon');

// Cas réel 2 — Équipe 2350 (abonnement 3115) : une seule ligne couvre déjà la saison
// jusqu'en 2050 ; l'abonnement 3333, antérieur, chevauche l'ancienne couverture.
// Réutilisation pure : aucune modification de période, aucune collision ; idempotente.
$p=historiqueFixture(24421,'2020-01-01','2050-01-01');$eq=$p['Destination']['EquipeId'];
$bd->query("INSERT INTO abonEquipeLigue (equipeId,ligueId,permission,debutAbon,finAbon) VALUES ($eq,1,10,'2021-01-01','2022-01-01')");
$p['Destination']['CreerAbonnementEquipeLigue']=false;$p=revisionFixture($p);
$avant=$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC);
$c=commandeFixture($p,'historique-2350-chevauchement');
[$s,$r]=moteurFixture()->executer($c);
exigerFixture($s===200 && $r['EquipeId']===$eq,'2350 : réutilisation autorisée malgré chevauchement historique antérieur '.jsonFixture($r));
$apres=$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC);
exigerFixture($avant===$apres,'2350 : aucune modification des périodes historiques');
exigerFixture(moteurFixture()->executer($c)===[200,$r] && $apres===$bd->query("SELECT * FROM abonEquipeLigue WHERE equipeId=$eq ORDER BY abonEqLig")->fetch_all(MYSQLI_ASSOC),'2350 : répétition idempotente');

require __DIR__ . '/publication_historique_lecture_sql_test.php';
