"""Contrat SQL de lecture sur SQLite en mémoire, sans connexion applicative.

La requête est portable ; NOW() est simulé. Ceci ne remplace pas une validation
MySQL/PHP, notamment pour les types DATETIME et le fuseau de la connexion.
"""
import pathlib
import re
import sqlite3

racine = pathlib.Path(__file__).resolve().parents[2]
source = (racine / 'scriptsphp/getAbonnementsEquipesSaison.php').read_text(encoding='utf-8')
requete = re.search(r'\$sql = "(.*?)";', source, re.S).group(1)
base = sqlite3.connect(':memory:')
base.row_factory = sqlite3.Row
base.create_function('NOW', 0, lambda: '2026-12-03 12:00:00')
base.executescript('''
CREATE TABLE TableSaison (saisonId INTEGER, ligueRef INTEGER, premierMatch TEXT, dernierMatch TEXT);
CREATE TABLE TableEquipe (equipe_id INTEGER, nom_equipe TEXT);
CREATE TABLE abonEquipeLigue (abonEqLig INTEGER, equipeId INTEGER, ligueId INTEGER,
    permission INTEGER, debutAbon TEXT, finAbon TEXT);
INSERT INTO TableSaison VALUES (12,9,'2026-01-01 00:00:00','2027-01-01 00:00:00');
INSERT INTO TableEquipe VALUES (1,'Aigles');
''')
lignes = [
    (1, 1, 9, 30, '2026-01-01 00:00:00', '2026-05-06 12:00:00'),  # expiré, visible
    (2, 1, 9, 30, '2026-05-06 12:00:00', '2027-01-01 00:00:00'),  # valide
    (3, 1, 9, 31, '2026-01-01 00:00:00', '2027-01-01 00:00:00'),  # permission exclue
    (4, 1, 9, 30, '2026-12-04 00:00:00', '2027-01-01 00:00:00'),  # futur
    (5, 1, 9, 30, '2025-01-01 00:00:00', '2025-12-31 00:00:00'),  # hors saison
    (6, 1, 10, 30, '2026-01-01 00:00:00', '2027-01-01 00:00:00'), # autre ligue
    (7, 1, 9, 30, '2026-01-01 00:00:00', '2026-12-03 12:00:00'), # borne incluse
    (8, 1, 9, 30, '2026-01-01 00:00:00', '2050-01-01 00:00:00'), # date réelle
    (9, 2, 9, 30, '2026-01-01 00:00:00', '2027-01-01 00:00:00'), # équipe manquante
]
base.executemany('INSERT INTO abonEquipeLigue VALUES (?,?,?,?,?,?)', lignes)
resultat = {ligne['abonEqLig']: dict(ligne) for ligne in base.execute(requete, (9, 12))}
assert set(resultat) == {1, 2, 3, 4, 7, 8, 9}
assert resultat[1]['expire'] == 1 and resultat[1]['valide'] == 0
assert resultat[2]['valide'] == 1
assert resultat[3]['valide'] == 0
assert resultat[4]['valide'] == 0
assert resultat[7]['valide'] == 1 and resultat[7]['expire'] == 0
assert resultat[8]['finAbon'] == '2050-01-01 00:00:00'
assert resultat[9]['nom'] is None
assert not list(base.execute(requete, (10, 12)))
assert not list(base.execute(requete, (9, 999)))
print('Lecture SQL vérifiée : saison, ligue, expiration, permission, futur, borne incluse et dates réelles.')
