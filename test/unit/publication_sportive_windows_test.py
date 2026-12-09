"""Banc portable Windows jetable : aucun service installé, aucune base existante."""
from pathlib import Path
import argparse
import os
import socket
import subprocess
import tempfile
import time


def main():
    arguments = argparse.ArgumentParser(description=__doc__)
    arguments.add_argument('--php', type=Path, required=True)
    arguments.add_argument('--mariadb', type=Path, required=True, help='Racine de la distribution portable')
    choix = arguments.parse_args()
    racine = Path(__file__).resolve().parents[2]
    php = choix.php.resolve(strict=True)
    maria = choix.mariadb.resolve(strict=True)
    masque = subprocess.CREATE_NO_WINDOW

    def executer(*commande, entree=None, environnement=None):
        resultat = subprocess.run(commande, input=entree, text=True, encoding='utf-8',
                                  errors='replace', capture_output=True, cwd=racine,
                                  env=environnement, creationflags=masque, timeout=120)
        if resultat.returncode:
            raise RuntimeError(resultat.stdout + resultat.stderr)
        print(resultat.stdout, end='', flush=True)
        return resultat

    with tempfile.TemporaryDirectory(prefix='sportif-sql-') as temporaire:
        dossier = Path(temporaire)
        if not dossier.resolve().is_relative_to(Path(tempfile.gettempdir()).resolve()) or not dossier.name.startswith('sportif-sql-'):
            raise RuntimeError('Répertoire jetable hors du périmètre temporaire attendu')
        with socket.socket() as allocation:
            allocation.bind(('127.0.0.1', 0))
            port = allocation.getsockname()[1]
        donnees = dossier / 'donnees'
        executer(str(maria/'bin/mariadb-install-db.exe'), '--datadir='+str(donnees),
                 '--password=fixture-sportive', '--port='+str(port))
        ini = dossier / 'php.ini'
        ini.write_text(f'extension_dir="{php.parent / "ext"}"\nextension=php_mysqli.dll\n'
                       f'mysqli.default_port={port}\n', encoding='utf-8')
        environnement = dict(os.environ, PHPRC=str(ini))
        client = [str(maria/'bin/mariadb.exe'), '--no-defaults', '--protocol=TCP',
                  '--host=127.0.0.1', '--port='+str(port), '--user=root',
                  '--password=fixture-sportive', '--connect-timeout=1', '--default-character-set=utf8mb4']
        with (dossier/'mariadb.log').open('w', encoding='utf-8') as journal:
            serveur = subprocess.Popen([str(maria/'bin/mariadbd.exe'), '--no-defaults',
                '--basedir='+str(maria), '--datadir='+str(donnees), '--bind-address=127.0.0.1',
                '--port='+str(port), '--skip-name-resolve', '--console'], stdout=journal, stderr=subprocess.STDOUT,
                creationflags=masque)
            try:
                for _ in range(100):
                    if serveur.poll() is not None:
                        raise RuntimeError((dossier/'mariadb.log').read_text(encoding='utf-8', errors='replace'))
                    try:
                        tentative = subprocess.run(client, input='SELECT 1;', text=True,
                            capture_output=True, creationflags=masque, timeout=2)
                    except subprocess.TimeoutExpired:
                        time.sleep(.2)
                        continue
                    if tentative.returncode == 0:
                        break
                    time.sleep(.2)
                else:
                    raise RuntimeError('Base jetable indisponible')
                executer(*client, entree='SELECT VERSION();')
                executer(*client, entree='CREATE DATABASE sportif; USE sportif;'+
                    (racine/'test/sql/publication_sportive_fixture.sql').read_text(encoding='utf-8')+
                    (racine/'db/2026-12-05_publication_sportive.sql').read_text(encoding='utf-8'))
                for fichier in ['api/lib/publication_sportive.php','api/lib/penalites_officielles.php',
                                'api/lib/migration_publication_sportive.php','outils/migrer_publication_sportive.php','api/lib/matchs_lecture_sportive.php',
                                'api/sync/capacites-sportives.php','test/unit/penalites_officielles_sql_test.php']:
                    executer(str(php), '-l', fichier, environnement=environnement)
                for fichier in ['publication_gardiens_sql_test.php', 'publication_sportive_sql_test.php', 'publication_sportive_routes_test.php',
                                'penalites_officielles_sql_test.php', 'penalites_officielles_routes_test.php',
                                'publication_generique_routes_test.php']:
                    executer(str(php), 'test/unit/'+fichier, environnement=environnement)
                # Les doubles mysqli des tests de lecture exigent l'absence de l'extension native.
                ini.write_text(f'extension_dir="{php.parent / "ext"}"\nextension=php_pdo_sqlite.dll\n', encoding='utf-8')
                for fichier in ['matchs_sportifs_test.php','matchs_sportifs_routes_test.php',
                                'publication_lecture_test.php','publication_destinataire_test.php']:
                    executer(str(php), 'test/unit/'+fichier, environnement=environnement)
            finally:
                # Arrêt de notre seul processus, sans service ni processus préexistant.
                if serveur.poll() is None:
                    try:
                        subprocess.run(client+['--execute=SHUTDOWN'], capture_output=True,
                                       creationflags=masque, timeout=5)
                    except subprocess.TimeoutExpired:
                        pass
                    try:
                        serveur.wait(timeout=10)
                    except subprocess.TimeoutExpired:
                        serveur.terminate()
                        serveur.wait(timeout=10)


if __name__ == '__main__':
    main()
