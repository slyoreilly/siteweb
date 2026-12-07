"""Expériences exclusivement synthétiques ; serveur neuf lié à 127.0.0.1."""
from pathlib import Path
import subprocess, tempfile, socket, time, json, statistics

racine=Path(__file__).resolve().parents[2]
sortie=Path(__file__).resolve().parent
maria=Path(r'C:\Users\HP\AppData\Local\Temp\sportif-mariadb-fn1v909f\mariadb-10.6.25-winx64')
masque=subprocess.CREATE_NO_WINDOW
preuves={}
def lancer(arguments, entree=None):
    return subprocess.run([str(x) for x in arguments],input=entree,text=True,encoding='utf-8',errors='replace',capture_output=True,creationflags=masque,timeout=150)

with tempfile.TemporaryDirectory(prefix='audit-legacy-') as temporaire:
    dossier=Path(temporaire)
    with socket.socket() as allocation:
        allocation.bind(('127.0.0.1',0)); port=allocation.getsockname()[1]
    initialisation=lancer([maria/'bin/mariadb-install-db.exe','--datadir='+str(dossier/'donnees'),'--password=audit-local','--port='+str(port)])
    if initialisation.returncode: raise RuntimeError(initialisation.stderr)
    client=[maria/'bin/mariadb.exe','--no-defaults','--protocol=TCP','--host=127.0.0.1','--port='+str(port),'--user=root','--password=audit-local','--default-character-set=utf8mb4','--batch']
    def sql(texte, verifier=True):
        resultat=lancer(client,texte)
        if verifier and resultat.returncode: raise RuntimeError(resultat.stdout+resultat.stderr)
        return dict(code=resultat.returncode,sortie=resultat.stdout,erreur=resultat.stderr)
    with (dossier/'journal.log').open('w') as journal:
        serveur=subprocess.Popen([str(maria/'bin/mariadbd.exe'),'--no-defaults','--basedir='+str(maria),'--datadir='+str(dossier/'donnees'),'--bind-address=127.0.0.1','--port='+str(port),'--skip-name-resolve','--console'],stdout=journal,stderr=subprocess.STDOUT,creationflags=masque)
        try:
            for _ in range(80):
                if sql('SELECT 1',False)['code']==0: break
                time.sleep(.2)
            preuves['version']=sql('SELECT VERSION(),@@sql_mode,@@key_buffer_size;')
            schema='''CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY,
match_event_id VARCHAR(100),equipe_event_id INT,joueur_event_ref INT,chrono BIGINT,code INT,souscode INT,noSequence INT,
KEY ix_match(match_event_id,code,souscode,chrono)) ENGINE=MyISAM;'''
            sql('CREATE DATABASE avant; CREATE DATABASE apres; USE avant;'+schema+'USE apres;'+schema+
                (racine/'db/2026-12-05_publication_sportive.sql').read_text(encoding='utf-8')+
                (racine/'db/2026-12-05_penalites_officielles.sql').read_text(encoding='utf-8'))
            # Même parcours de capture, correction, vidéo et agrégat dans les deux états.
            parcours='''INSERT INTO TableEvenement0 (match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence)
VALUES ('ref',71,101,100000,0,0,1),('ref',71,102,100000,1,0,1),('ref',83,103,100001,4,2,2);
CREATE TABLE Video(videoId INT,reference INT,type INT) ENGINE=MyISAM;
INSERT INTO Video VALUES(10,1,0);
UPDATE TableEvenement0 SET joueur_event_ref=104 WHERE event_id=1;
SELECT e.event_id,e.code,e.souscode,e.joueur_event_ref,v.videoId FROM TableEvenement0 e LEFT JOIN Video v ON v.reference=e.event_id ORDER BY e.event_id;
SELECT code,COUNT(*) FROM TableEvenement0 GROUP BY code;
DELETE FROM TableEvenement0 WHERE event_id=2;
SELECT event_id,code,joueur_event_ref FROM TableEvenement0 ORDER BY event_id;'''
            for etat in ['avant','apres']: preuves['parcours_'+etat]=sql('USE '+etat+';'+parcours)
            assert preuves['parcours_avant']==preuves['parcours_apres']
            preuves['insertion_positionnelle_avant']=sql("USE avant; INSERT INTO TableEvenement0 VALUES(20,'ref',71,101,120000,0,0,3)",False)
            preuves['insertion_positionnelle_apres']=sql("USE apres; INSERT INTO TableEvenement0 VALUES(20,'ref',71,101,120000,0,0,3)",False)
            preuves['json_champs']=sql('USE apres; SELECT * FROM TableEvenement0 LIMIT 1')
            preuves['marqueur_upsert']=sql("USE apres; UPDATE TableEvenement0 SET publicationSportiveCle=REPEAT('a',64) WHERE event_id=1; INSERT INTO TableEvenement0(event_id,code) VALUES(1,0) ON DUPLICATE KEY UPDATE code=VALUES(code); SELECT event_id,publicationSportiveCle FROM TableEvenement0 WHERE event_id=1;")
            # Le journal conserve une application alors qu'une voie historique retire sa cible.
            preuves['journal_orphelin']=sql("USE apres; INSERT INTO sync_publication_sportive(matchId,cle,empreinte,tableCible,cibleId,planJson,etat) VALUES(1,'test',REPEAT('b',64),'TableEvenement0',1,'{}','appliquee'); DELETE FROM TableEvenement0 WHERE event_id=1; SELECT j.etat,j.cibleId,e.event_id FROM sync_publication_sportive j LEFT JOIN TableEvenement0 e ON e.event_id=j.cibleId;")
            preuves['rollback_mixte']=sql("USE apres; START TRANSACTION; INSERT INTO TableEvenement0(match_event_id,code) VALUES('rollback',0); INSERT INTO sync_publication_sportive(matchId,cle,empreinte,tableCible,cibleId,planJson,etat) VALUES(2,'rollback',REPEAT('c',64),'TableEvenement0',999,'{}','preparee'); ROLLBACK; SELECT COUNT(*) AS evenement_restant FROM TableEvenement0 WHERE match_event_id='rollback'; SELECT COUNT(*) AS journal_restant FROM sync_publication_sportive WHERE matchId=2; SHOW WARNINGS;")
            preuves['null_unique']=sql("USE apres; INSERT INTO TableEvenement0(match_event_id,code) VALUES('nulls',0),('nulls',1); SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='nulls' AND publicationSportiveCle IS NULL;")
            # Essai de charge : schéma représentatif, sans prétendre reproduire les 49/11 Mo réels.
            for etat in ['avant','apres']:
                sql('USE '+etat+'; TRUNCATE TABLE TableEvenement0; INSERT INTO TableEvenement0(event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) SELECT seq,CONCAT(\'match-\',FLOOR(seq/100)),1+MOD(seq,2),1+MOD(seq,2000),1796000000000+seq,MOD(seq,5),MOD(seq,38),MOD(seq,100) FROM seq_1_to_650000;')
            preuves['catalogue']=sql('''CREATE DATABASE catalogue; USE catalogue;
CREATE TABLE EventType(Code INT,Subcode INT,SportID INT) ENGINE=MyISAM;
INSERT INTO EventType VALUES(4,0,1);
CREATE TABLE EventTypeDetail(EventTypeDetailId INT AUTO_INCREMENT PRIMARY KEY,Code INT,Subcode INT,SportID INT,
Description TEXT,GameValue FLOAT NULL,PlayerValue FLOAT NULL,CreatedAt DATETIME,UpdatedAt DATETIME,CreatedBy VARCHAR(64),UpdatedBy VARCHAR(64)) ENGINE=MyISAM;'''+
                (racine/'db/2026-12-06_catalogue_penalites_legacy.sql').read_text(encoding='utf-8')+
                '''SELECT COUNT(*) AS nombre,MIN(Subcode),MAX(Subcode),COUNT(DISTINCT Subcode),SUM(GameValue IS NULL),SUM(PlayerValue IS NULL) FROM EventTypeDetail WHERE Code=4;
SELECT Subcode,Description FROM EventTypeDetail ORDER BY Subcode;''',False)
            # Si le script local échoue, garder l'erreur et tester séparément ses seules données.
            # Cette fixture synthétique ne constitue pas une correction de migration.
            catalogue_source=(racine/'db/2026-12-06_catalogue_penalites_legacy.sql').read_text(encoding='utf-8')
            preuves['catalogue_donnees']=sql('USE catalogue;'+catalogue_source.split('-- Contrôle du schéma réel')[0]+'''
SELECT COUNT(*) AS nombre,MIN(Subcode),MAX(Subcode),COUNT(DISTINCT Subcode) FROM tmp_catalogue_penalites_legacy;
SELECT Subcode,Description FROM tmp_catalogue_penalites_legacy ORDER BY Subcode;''')
            sql('CREATE DATABASE sportif; USE sportif;'+(racine/'test/sql/publication_sportive_fixture.sql').read_text(encoding='utf-8')+
                (racine/'db/2026-12-05_publication_sportive.sql').read_text(encoding='utf-8'))
            php=Path(r'C:\Users\HP\AppData\Local\Temp\sportif-php-tw287gs9\php\php.exe')
            scenario='''require $argv[1]; mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$bd=new mysqli('127.0.0.1','root','audit-local','sportif',(int)$argv[2]);
$avant=$bd->query('SELECT * FROM TableEvenement0 WHERE event_id=3')->fetch_assoc();
$demande=['version'=>'publication-sportive-v1','matchLegacyId'=>1,'matchIdRef'=>'ref','operations'=>[
['cle'=>'preuve-rejeu','action'=>'modifier_evenement','confirmee'=>true,'eventId'=>3,'avant'=>$avant,'valeurs'=>['joueur_event_ref'=>102]]]];
$moteur=new PublicationSportive($bd); $premier=$moteur->publier($demande);
$bd->query('DELETE FROM TableEvenement0 WHERE event_id=3');
$rejeu=$moteur->publier($demande);
echo json_encode(['premier'=>$premier,'rejeu_apres_suppression'=>$rejeu,'cible_presente'=>$bd->query('SELECT COUNT(*) n FROM TableEvenement0 WHERE event_id=3')->fetch_assoc()]);'''
            resultat=lancer([php,'-n','-d','extension_dir='+str(php.parent/'ext'),'-d','extension=php_mysqli.dll','-r',scenario,str(racine/'api/lib/publication_sportive.php'),str(port)])
            preuves['rejeu_php_reel']=dict(code=resultat.returncode,sortie=resultat.stdout,erreur=resultat.stderr)
            assert resultat.returncode==0
            mesures={}
            for etat in ['avant','apres']:
                mesures[etat]={}
                operations={
                    'insertion_10000':"INSERT INTO TableEvenement0(match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) SELECT 'charge',71,101,1796000000000+seq,0,0,seq FROM seq_1_to_10000;",
                    'lecture_etoile_1000':"SELECT * FROM TableEvenement0 WHERE event_id BETWEEN 10000 AND 10999;",
                    'lecture_explicite_1000':"SELECT event_id,code,chrono FROM TableEvenement0 WHERE event_id BETWEEN 10000 AND 10999;",
                    'mise_a_jour_10000':"UPDATE TableEvenement0 SET souscode=MOD(souscode+1,38) WHERE event_id BETWEEN 20000 AND 29999;",
                    'suppression_10000':"DELETE FROM TableEvenement0 WHERE match_event_id='suppression';"}
                for nom,requete in operations.items():
                    valeurs=[]
                    for repetition in range(3):
                        if nom=='suppression_10000':
                            sql("USE "+etat+"; INSERT INTO TableEvenement0(match_event_id,code) SELECT 'suppression',0 FROM seq_1_to_10000;")
                        debut=time.perf_counter(); sql('USE '+etat+';'+requete); valeurs.append(time.perf_counter()-debut)
                    mesures[etat][nom]=dict(secondes=valeurs,mediane=statistics.median(valeurs))
                sql("USE "+etat+"; DELETE FROM TableEvenement0 WHERE match_event_id='charge';")
                mesures[etat]['stockage']=sql("SELECT TABLE_ROWS,DATA_LENGTH,INDEX_LENGTH,ROW_FORMAT FROM information_schema.TABLES WHERE TABLE_SCHEMA='"+etat+"' AND TABLE_NAME='TableEvenement0';")
                mesures[etat]['plan']=sql("USE "+etat+"; EXPLAIN SELECT * FROM TableEvenement0 WHERE match_event_id='match-100' AND code=0; EXPLAIN SELECT COUNT(*) FROM TableEvenement0 WHERE code=4;")
            preuves['mesures']=mesures
            verrou=subprocess.Popen([str(x) for x in client]+['--unbuffered','--skip-column-names'],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True,creationflags=masque)
            verrou.stdin.write("LOCK TABLES apres.TableEvenement0 WRITE; SELECT 'verrou_acquis'; DO SLEEP(1); UNLOCK TABLES;\n"); verrou.stdin.close()
            assert verrou.stdout.readline().strip()=='verrou_acquis'
            debut=time.perf_counter(); lecture=sql('SELECT event_id FROM apres.TableEvenement0 WHERE event_id=1;'); attente=time.perf_counter()-debut
            verrou.wait(timeout=10)
            preuves['verrou_myisam']=dict(attente_lecture_secondes=attente,resultat=lecture)
            (sortie/'resultats_experimentaux.json').write_text(json.dumps(preuves,ensure_ascii=False,indent=2),encoding='utf-8')
            print('Parcours avant/après identiques ; preuves et mesures enregistrées.',flush=True)
        finally:
            if serveur.poll() is None:
                sql('SHUTDOWN',False)
                try: serveur.wait(timeout=10)
                except subprocess.TimeoutExpired: serveur.terminate(); serveur.wait(timeout=10)
