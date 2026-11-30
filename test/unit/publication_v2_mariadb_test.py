"""MariaDB/MyISAM jetable, aucun port publié, aucun accès réseau extérieur.

Images locales requises : mariadb:10.6, php:8.3-cli (compilateur et sources PHP).
Le dépôt est monté en lecture seule. Seules les deux ressources nommées par ce
processus sont arrêtées dans finally. Aucune configuration applicative chargée.
"""
import pathlib
import argparse
import re
import subprocess
import time
import uuid


def executer(*args, entree=None, verifier=True):
    resultat = subprocess.run(args, input=entree, text=True, encoding='utf-8',
                              capture_output=True, check=False)
    if verifier and resultat.returncode:
        raise RuntimeError(resultat.stderr or resultat.stdout or 'Commande locale échouée')
    return resultat


def main():
    arguments = argparse.ArgumentParser(description=__doc__)
    arguments.add_argument('--image', default='mariadb:10.6',
                           help='Image déjà locale : mariadb:10.6 ou percona:5.7[.44-48]')
    image = arguments.parse_args().image
    if not re.fullmatch(r'(mariadb:10\.6|percona:5\.7(?:\.44-48)?)', image):
        raise ValueError('Image locale autorisée attendue')
    percona = image.startswith('percona:')
    executer('docker', 'image', 'inspect', image)
    suffixe = uuid.uuid4().hex[:12]
    base = 'publication_test_' + suffixe
    nom_bd, nom_php = base + '_bd', base + '_php'
    racine = pathlib.Path(__file__).resolve().parents[2]
    crees = []
    try:
        executer('docker', 'run', '--rm', '-d', '--pull=never', '--network', 'none',
                 '--name', nom_bd, '-e', 'MYSQL_ROOT_PASSWORD=fixture-publication', image,
                 '--innodb-flush-log-at-trx-commit=2',
                 '--sql-mode=NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION',
                 '--innodb-file-per-table=ON')
        crees.append(nom_bd)
        client = ['docker', 'exec', '-i', nom_bd, 'mysql' if percona else 'mariadb', '--protocol=TCP', '-h127.0.0.1', '-uroot', '-pfixture-publication']
        for _ in range(100):
            if executer(*client, entree='SELECT 1;', verifier=False).returncode == 0:
                break
            time.sleep(.3)
        else:
            raise RuntimeError('Base jetable indisponible')
        sql = ("SET SESSION innodb_strict_mode=ON; SET SESSION sql_mode='NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION';\n"
               f'CREATE DATABASE {base} CHARACTER SET utf8mb4; USE {base};\n')
        sql += (racine / 'test/sql/publication_v2_fixture.sql').read_text(encoding='utf-8')
        executer(*client, entree=sql)
        historiques = {}
        for table, pk in [('TableEquipe', 'equipe_id'), ('TableJoueur', 'joueur_id'),
                          ('abonEquipeLigue', 'abonEqLig'), ('abonJoueurEquipe', 'abonJouEq')]:
            colonnes = executer(*client, entree=f'USE {base}; SHOW COLUMNS FROM {table};').stdout
            noms = [ligne.split('\t')[0] for ligne in colonnes.splitlines()[1:]]
            projection = ','.join('`' + nom + '`' for nom in noms)
            lecture = f'USE {base}; SELECT {projection} FROM {table} ORDER BY {pk};'
            index = (f"SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS "
                     f"WHERE TABLE_SCHEMA='{base}' AND TABLE_NAME='{table}' AND COLUMN_NAME<>'syncCreationPublication' "
                     'ORDER BY INDEX_NAME,SEQ_IN_INDEX;')
            historiques[table] = (lecture, executer(*client, entree=lecture).stdout,
                                  index, executer(*client, entree=index).stdout)
        migration = (racine / 'test/sql/publication_v2_migration_proposee.sql').read_text(encoding='utf-8')
        if len(re.findall(r'^ALTER TABLE\b', migration, re.M)) != 4 or len(re.findall(r'^CREATE TABLE\b', migration, re.M)) != 3:
            raise RuntimeError('Sept instructions DDL attendues : quatre ALTER et trois CREATE')
        executer(*client, entree=f'USE {base}; SET SESSION innodb_strict_mode=ON;\n' + migration)
        for table, (lecture, donnees, index, index_avant) in historiques.items():
            if executer(*client, entree=lecture).stdout != donnees or executer(*client, entree=index).stdout != index_avant:
                raise RuntimeError('Migration ayant modifié les données ou index historiques : ' + table)
        print('Sept instructions DDL : données, PK et index historiques préservés.', flush=True)
        executer(*client, entree=f'USE {base};\n' +
                 (racine / 'test/sql/publication_reconciliation_migration.sql').read_text(encoding='utf-8'))
        for fichier in ['publication_v2_verifications.sql', 'publication_v2_apres_migration.sql']:
            executer(*client, entree=f'USE {base};\n' +
                     (racine / 'test/sql' / fichier).read_text(encoding='utf-8'))
        print('Scripts de vérification SQL exécutés sur la fixture migrée.', flush=True)
        version = executer(*client, entree='SELECT VERSION(), @@sql_mode, @@innodb_page_size, @@innodb_flush_log_at_trx_commit;')
        print(version.stdout, end='', flush=True)
        if percona and '5.7.44-48' not in version.stdout:
            raise RuntimeError('La validation cible exige Percona 5.7.44-48 exactement')
        # Réexécution délibérément refusée dès la première colonne existante.
        reprise = executer(*client, entree=f'USE {base};\n' +
                           (racine / 'test/sql/publication_v2_migration_proposee.sql').read_text(encoding='utf-8'),
                           verifier=False)
        if reprise.returncode == 0 or '1060' not in reprise.stderr:
            raise RuntimeError('La réexécution DDL doit être refusée sans --force')
        print('Réexécution intégrale refusée avec 1060 ; aucune étape ignorée silencieusement.', flush=True)
        executer('docker', 'run', '--rm', '-d', '--pull=never', '--network', 'container:' + nom_bd,
                 '--name', nom_php, '--mount', f'type=bind,source={racine},target=/projet,readonly',
                 '--mount', f'type=bind,source={racine / "test/unit/publication_secrets_fixture.php"},target=/projet/.env.php,readonly',
                 'php:8.3-cli', 'sleep', '3600')
        crees.append(nom_php)
        compilation = executer('docker', 'exec', nom_php, 'docker-php-ext-install', 'mysqli')
        print('Extension mysqli compilée dans le conteneur jetable.', flush=True)
        resultat = executer('docker', 'exec', '-w', '/projet', nom_php, 'php',
                            'test/unit/publication_v2_sql_test.php', base, verifier=False)
        print(resultat.stdout, end='')
        print(resultat.stderr, end='')
        if resultat.returncode:
            raise RuntimeError(f'Tests PHP : code {resultat.returncode}')
        # Régressions existantes, sans configuration ni réseau déployés.
        for fichier in ['publication_destinataire_test.php', 'publication_lecture_test.php', 'publication_recherche_test.php', 'publication_v2_verification_unit_test.php', 'publication_historique_test.php']:
            r = executer('docker', 'exec', '-w', '/projet', nom_php, 'php', '-n', 'test/unit/' + fichier)
            print(r.stdout, end='')
    finally:
        for nom in reversed(crees):
            executer('docker', 'stop', '-t', '2', nom, verifier=False)


if __name__ == '__main__':
    main()
