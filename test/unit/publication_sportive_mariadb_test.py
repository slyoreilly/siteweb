"""Tests MyISAM/InnoDB jetables ; images locales, aucun port ni réseau externe."""
from pathlib import Path
import argparse
import subprocess
import time
import uuid

def executer(*args, entree=None, verifier=True):
    r = subprocess.run(args, input=entree, text=True, encoding='utf-8', capture_output=True)
    if verifier and r.returncode:
        raise RuntimeError(r.stdout + r.stderr)
    return r

def main():
    arguments=argparse.ArgumentParser(description=__doc__)
    arguments.add_argument('--image', choices=['mariadb:10.6','percona:5.7.44-48'],default='mariadb:10.6')
    image=arguments.parse_args().image
    racine = Path(__file__).resolve().parents[2]
    nom = 'sportif-test-' + uuid.uuid4().hex[:12]
    crees = []
    try:
        executer('docker','run','--rm','-d','--pull=never','--network','none','--name',nom,
                 '-e','MYSQL_ROOT_PASSWORD=fixture-sportive',image)
        crees.append(nom)
        client=['docker','exec','-i',nom,'mysql' if image.startswith('percona:') else 'mariadb',
                '--protocol=TCP','-h127.0.0.1','-uroot','-pfixture-sportive']
        for _ in range(100):
            if executer(*client,entree='SELECT 1;',verifier=False).returncode == 0:
                break
            time.sleep(.3)
        else:
            raise RuntimeError('Base locale indisponible')
        print(executer(*client,entree='SELECT VERSION();').stdout,end='',flush=True)
        executer(*client,entree='CREATE DATABASE sportif; USE sportif;'+
                 (racine/'test/sql/publication_sportive_fixture.sql').read_text(encoding='utf-8')+
                 (racine/'db/2026-12-05_publication_sportive.sql').read_text(encoding='utf-8'))
        php=nom+'-php'
        executer('docker','run','--rm','-d','--pull=never','--network','container:'+nom,'--name',php,
                 '--mount',f'type=bind,source={racine},target=/projet,readonly',
                 '--mount',f'type=bind,source={racine / "test/unit/publication_secrets_fixture.php"},target=/projet/.env.php,readonly',
                 'php:8.3-cli','sleep','3600')
        crees.append(php)
        executer('docker','exec',php,'docker-php-ext-install','mysqli')
        for fichier in ['api/lib/publication_sportive.php','api/lib/penalites_officielles.php',
                        'api/lib/migration_publication_sportive.php','outils/migrer_publication_sportive.php','api/lib/matchs_lecture_sportive.php',
                        'api/sync/publication-sportive.php','api/sync/capacites-sportives.php',
                        'test/unit/publication_sportive_sql_test.php','test/unit/penalites_officielles_sql_test.php']:
            print(executer('docker','exec','-w','/projet',php,'php','-l',fichier).stdout,end='',flush=True)
        print(executer('docker','exec','-w','/projet',php,'php','test/unit/publication_gardiens_sql_test.php').stdout,end='',flush=True)
        print(executer('docker','exec','-w','/projet',php,'php','test/unit/publication_sportive_sql_test.php').stdout,end='',flush=True)
        print(executer('docker','exec','-w','/projet',php,'php','test/unit/publication_sportive_routes_test.php').stdout,end='',flush=True)
        print(executer('docker','exec','-w','/projet',php,'php','test/unit/penalites_officielles_sql_test.php').stdout,end='',flush=True)
        print(executer('docker','exec','-w','/projet',php,'php','test/unit/penalites_officielles_routes_test.php').stdout,end='',flush=True)
        print(executer('docker','exec','-w','/projet',php,'php','test/unit/publication_generique_routes_test.php').stdout,end='',flush=True)
        for fichier in ['publication_lecture_test.php', 'publication_destinataire_test.php']:
            print(executer('docker','exec','-w','/projet',php,'php','-n','test/unit/'+fichier).stdout,end='',flush=True)
    finally:
        for conteneur in reversed(crees):
            executer('docker','stop','-t','2',conteneur,verifier=False)

if __name__ == '__main__':
    main()
