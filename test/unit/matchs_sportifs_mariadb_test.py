"""SELECT préparés réels sur MariaDB local jetable, hors réseau et sans port."""
from pathlib import Path
import json
import re
import subprocess
import time
import uuid

RACINE = Path(__file__).resolve().parents[2]


def executer(*args, entree=None, verifier=True):
    return subprocess.run(args, input=entree, text=True, encoding='utf-8',
                          capture_output=True, check=verifier)


def litteral(valeur):
    if valeur is None:
        return 'NULL'
    if isinstance(valeur, int):
        return str(valeur)
    return "'" + valeur.replace("'", "''") + "'"


def main():
    vecteurs = json.loads(executer('docker', 'run', '--rm', '--pull=never', '--network', 'none',
        '--read-only', '-v', f'{RACINE}:/app:ro', '-w', '/app', 'php:8.3-cli',
        'php', 'test/unit/matchs_sportifs_vecteurs.php').stdout)
    fixture = (RACINE / 'test/unit/matchs_sportifs_fixture.php').read_text(encoding='utf-8')
    schema = re.search(r"<<<'SQL'\n(.*?)\nSQL", fixture, re.S)[1]
    nom = 'lecture-sportive-test-' + uuid.uuid4().hex[:12]
    executer('docker', 'run', '--rm', '--detach', '--pull=never', '--network', 'none',
             '--name', nom, '--env', 'MARIADB_ROOT_PASSWORD=fixture-isolee',
             '--tmpfs', '/var/lib/mysql', 'mariadb:10.6')
    try:
        client = ['docker', 'exec', '-i', nom, 'mariadb', '-uroot', '-pfixture-isolee',
                  '--default-character-set=utf8mb4', '--batch', '--raw', '--skip-column-names']
        for _ in range(60):
            if executer(*client, entree='SELECT 1;', verifier=False).returncode == 0:
                break
            time.sleep(0.5)
        else:
            raise RuntimeError('MariaDB locale indisponible')
        for moteur in ['InnoDB', 'MyISAM']:
            base = 'fixture_' + moteur.lower()
            executer(*client, entree=f'CREATE DATABASE {base} CHARACTER SET utf8mb4; USE {base};'
                     f'SET default_storage_engine={moteur};' + schema)
            for sql, types, valeurs, attendu in vecteurs:
                variables = ','.join(f'@p{i}' for i in range(len(valeurs)))
                preparation = ''.join(f'SET @p{i}={litteral(v)};' for i, v in enumerate(valeurs))
                resultat = executer(*client, entree=f"USE {base}; SET sql_mode='NO_BACKSLASH_ESCAPES';"
                    'START TRANSACTION READ ONLY;' + preparation + f'PREPARE lecture FROM {litteral(sql)};'
                    f'EXECUTE lecture USING {variables}; DEALLOCATE PREPARE lecture; ROLLBACK;').stdout
                lignes = [ligne.split('\t') for ligne in resultat.splitlines()]
                normalise = [[str(v) if v is not None else 'NULL' for v in ligne.values()] for ligne in attendu]
                assert lignes == normalise, (moteur, sql, lignes, normalise)
        print(f'{len(vecteurs) * 2} requêtes préparées MariaDB 10.6 : OK (InnoDB et MyISAM).')
    finally:
        executer('docker', 'stop', '--time', '2', nom)


if __name__ == '__main__':
    main()
