"""Lecture du fichier final après suppression des segments (environnement local jetable).

Hôte : ffmpeg/ffprobe produisent des segments MPEG-TS réels (comme MediaMTX) et
l'artefact de coupe. Conteneur php:8.3-cli hors réseau : dépôt et publication
via test/unit/reprises_destinataire_cli.php. Les segments et l'artefact sont
ensuite supprimés ; le fichier durable et le fichier publié doivent rester
décodables intégralement et conformes au SHA-256 du reçu.

    python test/unit/reprises_destinataire_segments_test.py
"""
from pathlib import Path
import hashlib
import json
import shutil
import subprocess
import tempfile
import unittest

RACINE = Path(__file__).resolve().parents[2]
CLIP = '3f2a9c1e-4b7d-4e21-9a55-0c6d8e1f2a3b'


def executer(*args, verifier=True):
    return subprocess.run(args, text=True, encoding='utf-8', capture_output=True, check=verifier)


def decode_integralement(fichier: Path) -> str:
    """Chaîne vide si ffmpeg décode toute la vidéo sans erreur."""
    r = executer('ffmpeg', '-v', 'error', '-nostdin', '-i', str(fichier), '-map', '0:v:0', '-f', 'null', '-',
                 verifier=False)
    return r.stderr.strip() if r.returncode == 0 else (r.stderr.strip() or f'code {r.returncode}')


class SegmentsSupprimes(unittest.TestCase):
    def setUp(self):
        if shutil.which('ffmpeg') is None or shutil.which('docker') is None:
            self.skipTest('ffmpeg et docker requis')
        self.env = Path(tempfile.mkdtemp(prefix='reprises-segments-'))
        self.addCleanup(shutil.rmtree, self.env, True)

    def php(self, *args):
        r = executer('docker', 'run', '--rm', '--pull=never', '--network', 'none',
                     '-v', f'{RACINE}:/app:ro', '-v', f'{self.env}:/env', '-w', '/app', 'php:8.3-cli',
                     'php', 'test/unit/reprises_destinataire_cli.php', *args, verifier=False)
        sortie = json.loads(r.stdout.strip().splitlines()[-1])
        self.assertTrue(sortie['ok'], f'{args[0]} : {sortie} {r.stderr}')
        return sortie['recu']

    def test_lecture_apres_suppression_des_segments(self):
        segments = self.env / 'mediamtx' / 'segments'
        segments.mkdir(parents=True)
        executer('ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'testsrc=size=640x360:rate=30', '-t', '9',
                 '-c:v', 'libx264', '-g', '30', '-pix_fmt', 'yuv420p', '-f', 'segment', '-segment_time', '3',
                 '-reset_timestamps', '1', str(segments / 'seg%03d.ts'))
        liste = self.env / 'mediamtx' / 'liste.txt'
        liste.write_text(''.join(f"file '{s.as_posix()}'\n" for s in sorted(segments.glob('*.ts'))), 'utf-8')
        artefact = self.env / 'artefact' / 'clip.mp4'
        artefact.parent.mkdir()
        executer('ffmpeg', '-v', 'error', '-f', 'concat', '-safe', '0', '-i', str(liste), '-c', 'copy',
                 '-movflags', '+faststart', str(artefact))
        octets = artefact.read_bytes()
        sha = hashlib.sha256(octets).hexdigest()

        self.php('init', '/env')
        demande = {'cleDepot': f'depot:{CLIP}:r1', 'clipId': CLIP, 'revisionRendu': 1,
                   'artefactId': '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d', 'sha256': sha, 'taille': len(octets),
                   'fichier': '/env/artefact/clip.mp4'}
        (self.env / 'depot.json').write_text(json.dumps(demande), 'utf-8')
        recu = self.php('depot', '/env', '/env/depot.json')
        self.assertEqual((sha, len(octets), True), (recu['sha256'], recu['taille'], recu['lectureVerifiee']))

        # Expiration de l'intégrale : segments MediaMTX et artefact local disparaissent.
        shutil.rmtree(self.env / 'mediamtx')
        shutil.rmtree(self.env / 'artefact')

        objet = self.env / 'durable' / 'objets' / sha[:2] / f'{sha}.mp4'
        self.assertEqual(sha, hashlib.sha256(objet.read_bytes()).hexdigest())
        self.assertEqual('', decode_integralement(objet))
        self.php('etape', '/env', sha, 'aptitude', 'reussi')

        publication = {
            'clePublication': f'pub:{CLIP}:f1:r1', 'clipId': CLIP, 'revisionFait': 1, 'revisionRendu': 1,
            'replayId': '7d0e5b2a-1c3f-4a8e-9b6d-2e4f6a8c0b1d',
            'matchNatif': {'instance': 'legacy-local', 'table': 'TableMatch', 'id': '10'},
            'cameraNative': {'instance': 'legacy-local', 'table': 'Camera', 'id': '2'},
            'evenementNatif': {'instance': 'legacy-local', 'table': 'TableEvenement0', 'id': '500'},
            'chronoUnixMs': 1765800123000, 'operation': 'publication',
            'depot': {k: recu[k] for k in ('cleDepot', 'referenceDurable', 'sha256', 'taille', 'lectureVerifiee',
                                           'verifieUtc')},
            'clePublicationPrecedente': None,
        }
        (self.env / 'publication.json').write_text(json.dumps(publication), 'utf-8')
        recu_pub = self.php('publier', '/env', '/env/publication.json')
        self.assertEqual('publie', recu_pub['etat'])
        public = self.env / 'lookatthis' / recu_pub['fichier']['nomFichier']
        self.assertEqual(sha, hashlib.sha256(public.read_bytes()).hexdigest())
        self.assertEqual('', decode_integralement(public))
        duree = float(executer('ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of',
                               'default=nw=1:nk=1', str(public)).stdout)
        self.assertAlmostEqual(9.0, duree, delta=0.2)


if __name__ == '__main__':
    unittest.main(verbosity=2)
