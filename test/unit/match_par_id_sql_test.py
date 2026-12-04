"""Exécute la requête de production sur SQLite en mémoire, sans accès Legacy."""
from pathlib import Path
import re
import sqlite3
import unittest


class ConsultationMatch(unittest.TestCase):
    def test_identifiant_exact_et_lecture_seule(self):
        source = (Path(__file__).resolve().parents[2] /
                  'api/lib/match_par_id.php').read_text(encoding='utf-8')
        requete = re.search(r'const REQUETE_MATCH_PAR_ID = "([^"]+)";', source)[1]
        with sqlite3.connect(':memory:') as bd:
            bd.executescript('''
                CREATE TABLE TableMatch (match_id INTEGER PRIMARY KEY,
                    matchIdRef TEXT, eq_dom INTEGER, eq_vis INTEGER,
                    ligueRef INTEGER, arenaId INTEGER, date TEXT);
                INSERT INTO TableMatch VALUES
                    (24116, 'autre-reference', 71, 83, 19, 6, '2026-12-02 19:50:00'),
                    (9, '24116', 1, 2, 3, NULL, '2030-01-01 12:00:00');
            ''')
            bd.execute('PRAGMA query_only = ON')
            attendu = (24116, 'autre-reference', 71, 83, 19, 6, '2026-12-02 19:50:00')
            self.assertEqual([attendu], bd.execute(requete, (24116,)).fetchall())
            self.assertEqual([], bd.execute(requete, (42,)).fetchall())
            # Pas de jointure supprimant les matchs incomplets, ni de borne temporelle.
            self.assertEqual((9, '24116', 1, 2, 3, None, '2030-01-01 12:00:00'),
                             bd.execute(requete, (9,)).fetchone())
            self.assertEqual([], bd.execute(requete, ('24116 OR 1=1',)).fetchall())


if __name__ == '__main__':
    unittest.main()
