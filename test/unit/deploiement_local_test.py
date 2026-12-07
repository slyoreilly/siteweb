"""Contrôles hors réseau des véritables scripts, sans PHP, SQL ou cible distante."""
from pathlib import Path
import hashlib
import os
import shutil
import subprocess
import tempfile
import unittest

RACINE = Path(__file__).resolve().parents[2]
BASH = os.environ.get('BASH_TESTS') or shutil.which('bash')
if os.name == 'nt' and not os.environ.get('BASH_TESTS'):
    BASH = r'C:\Program Files\Git\bin\bash.exe'
FICHIERS = [
    'db/2026-12-05_publication_sportive.sql',
    'db/2026-12-05_penalites_officielles.sql',
    'outils/migrer_publication_sportive.php',
    'api/lib/migration_publication_sportive.php',
    'api/lib/penalites_officielles.php',
]


class LivraisonLocale(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory(prefix='livraison-locale-')
        self.addCleanup(self.temp.cleanup)
        self.dossier = Path(self.temp.name)
        for fichier in FICHIERS + [
            'deploiement/deploy-prod.sh', 'deploiement/scriptTransfert.sh',
            'deploiement/preparer-lot-sportif.sh',
        ]:
            cible = self.dossier / fichier
            cible.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(RACINE / fichier, cible)
        self.bin = self.dossier / 'bin'
        self.bin.mkdir()
        # Interdire les effets réels même si un futur changement les réintroduit.
        for commande in ['curl', 'lftp', 'ssh', 'scp', 'docker', 'php', 'mysql', 'mariadb']:
            fichier = self.bin / commande
            fichier.write_text('#!/usr/bin/env bash\necho EFFET_INTERDIT >&2\nexit 97\n')
            fichier.chmod(0o755)
        git = self.bin / 'git'
        git.write_text('#!/usr/bin/env bash\ncase "$*" in *status*) exit 0;; *) echo revision-factice;; esac\n')
        git.chmod(0o755)
        # Une simulation ne doit pas même sourcer la configuration.
        (self.dossier / '.env.transfert').write_text('echo SECRET_CHARGE >&2\nexit 96\n')
        self.sentinelle = self.dossier / 'scriptsphp/defenvvar.php'
        self.sentinelle.parent.mkdir()
        self.sentinelle.write_text('SECRET_SENTINELLE')

    def executer(self, script, *arguments, entree=''):
        # PATH POSIX dans Bash, pour que les doublures précèdent les outils réels.
        commande = 'export PATH="$PWD/bin:$PATH"; export TMPDIR="$PWD"; bash "$@"'
        resultat = subprocess.run(
            [BASH, '--noprofile', '--norc', '-c', commande, 'test', script, *arguments],
            cwd=self.dossier, input=entree.encode('utf-8'), capture_output=True, timeout=20,
        )
        resultat.stdout = resultat.stdout.decode('utf-8')
        resultat.stderr = resultat.stderr.decode('utf-8')
        return resultat

    def doubler_livraison(self, transfert=0, smoke=0):
        for nom, code in [('scriptTransfert.sh', transfert), ('smoke-tests.sh', smoke)]:
            script = self.dossier / 'deploiement' / nom
            script.write_text(f'#!/usr/bin/env bash\necho {nom} >> "$PWD/trace"\nexit {code}\n')
            script.chmod(0o755)
        curl = self.bin / 'curl'
        curl.write_text('#!/usr/bin/env bash\necho rapport >> "$PWD/trace"\necho version-factice\n')
        curl.chmod(0o755)

    def test_livraison_normale_conserve_le_parcours(self):
        self.doubler_livraison()
        resultat = self.executer('deploiement/deploy-prod.sh', entree='oui\n')
        self.assertEqual(resultat.returncode, 0, resultat.stderr)
        self.assertIn('schéma sportif v1/v2', resultat.stdout)
        self.assertEqual((self.dossier / 'trace').read_text().splitlines(),
                         ['scriptTransfert.sh', 'smoke-tests.sh', 'rapport'])
        self.assertIn('SUCCESS', (self.dossier / 'deploiement/deploy-history.log').read_text())

    def test_echecs_interdisent_le_rapport_et_success(self):
        for transfert, smoke, attendu in [(42, 0, ['scriptTransfert.sh']),
                                          (0, 43, ['scriptTransfert.sh', 'smoke-tests.sh'])]:
            with self.subTest(transfert=transfert, smoke=smoke):
                (self.dossier / 'trace').unlink(missing_ok=True)
                self.doubler_livraison(transfert, smoke)
                resultat = self.executer('deploiement/deploy-prod.sh', entree='oui\n')
                self.assertEqual(resultat.returncode, transfert or smoke)
                self.assertEqual((self.dossier / 'trace').read_text().splitlines(), attendu)
                self.assertFalse((self.dossier / 'deploiement/deploy-history.log').exists())

    def test_refus_des_prerequis_interdit_le_transfert(self):
        self.doubler_livraison()
        resultat = self.executer('deploiement/deploy-prod.sh', entree='non\n')
        self.assertEqual(resultat.returncode, 0, resultat.stderr)
        self.assertFalse((self.dossier / 'trace').exists())
        self.assertFalse((self.dossier / 'deploiement/deploy-history.log').exists())

    def test_simulations_sans_connexion_secrets_ni_ecriture(self):
        for script in ['deploy-prod.sh', 'scriptTransfert.sh']:
            resultat = self.executer('deploiement/' + script, '--dry-run')
            self.assertEqual(resultat.returncode, 0, resultat.stderr)
            self.assertNotIn('EFFET_INTERDIT', resultat.stderr)
            self.assertNotIn('SECRET', resultat.stdout + resultat.stderr)
        self.assertFalse((self.dossier / '.deploy-version.json').exists())
        self.assertFalse((self.dossier / 'deploiement/deploy-history.log').exists())
        self.assertEqual(self.sentinelle.read_text(), 'SECRET_SENTINELLE')

    def test_lot_canonique_prive_sans_configuration(self):
        resultat = self.executer('deploiement/preparer-lot-sportif.sh')
        self.assertEqual(resultat.returncode, 0, resultat.stderr)
        lot, = self.dossier.glob('siteweb-migrations.*')
        presents = {p.relative_to(lot).as_posix() for p in lot.rglob('*') if p.is_file()}
        self.assertEqual(presents, set(FICHIERS + ['REVISION', 'SHA256SUMS']))
        for fichier in FICHIERS:
            self.assertEqual((lot / fichier).read_bytes(), (RACINE / fichier).read_bytes())
        for ligne in (lot / 'SHA256SUMS').read_text().splitlines():
            # GNU utilise « * » pour les fichiers binaires sous Windows.
            empreinte, fichier = ligne[:64], ligne[66:]
            self.assertEqual(empreinte, hashlib.sha256((lot / fichier).read_bytes()).hexdigest())
        self.assertEqual(self.sentinelle.read_text(), 'SECRET_SENTINELLE')

    def test_ressource_absente_arrete_la_preparation(self):
        (self.dossier / FICHIERS[0]).unlink()
        resultat = self.executer('deploiement/preparer-lot-sportif.sh')
        self.assertNotEqual(resultat.returncode, 0)
        self.assertIn('Ressource canonique absente', resultat.stderr)
        self.assertFalse(list(self.dossier.glob('siteweb-migrations.*')))

    def test_transport_conserve_configuration_et_lot_prive(self):
        lftp = self.bin / 'lftp'
        lftp.write_text('#!/usr/bin/env bash\ncat > "$PWD/transport"\n')
        lftp.chmod(0o755)
        for mode in ['controlled', 'full']:
            with self.subTest(mode=mode):
                (self.dossier / '.env.transfert').write_text(
                    'DEPLOY_HOST=cible-factice\nDEPLOY_USER=compte-factice\n'
                    f'DEPLOY_PASSWORD=secret-factice\nDEPLOY_MODE={mode}\n')
                resultat = self.executer('deploiement/scriptTransfert.sh')
                self.assertEqual(resultat.returncode, 0, resultat.stderr)
                commandes = (self.dossier / 'transport').read_text()
                if mode == 'full':
                    for exclusion in ['db/', 'db/**', 'outils/', 'outils/**',
                                      'scriptsphp/defenvvar.php', '.env.*']:
                        self.assertIn('--exclude-glob ' + exclusion, commandes)
                else:
                    self.assertIn('--exclude-glob defenvvar.php scriptsphp', commandes)
                    self.assertNotIn(' outils ', commandes)
                    self.assertNotIn(' db ', commandes)
                self.assertNotIn('secret-factice', resultat.stdout + resultat.stderr)
                self.assertEqual(self.sentinelle.read_text(), 'SECRET_SENTINELLE')
                self.assertFalse((self.dossier / '.deploy-version.json').exists())

    def test_syntaxe_bash(self):
        for script in (RACINE / 'deploiement').glob('*.sh'):
            resultat = subprocess.run([BASH, '-n', str(script)], capture_output=True, text=True)
            self.assertEqual(resultat.returncode, 0, resultat.stderr)


if __name__ == '__main__':
    unittest.main()
