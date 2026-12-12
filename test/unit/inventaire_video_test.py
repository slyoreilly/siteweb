"""Tests de l'inventaire analytique video (donnees SYNTHETIQUES uniquement).

Execution : python -m unittest test/unit/inventaire_video_test.py  (depuis site-web)
Aucun acces reseau ni base reelle ; les requetes SQL sont executees sur SQLite
en memoire pour verifier leurs colonnes et leur semantique.
"""
import datetime as dt
import io
import json
import re
import sqlite3
import sys
import tempfile
import unittest
from contextlib import redirect_stdout
from pathlib import Path

RACINE = Path(__file__).resolve().parents[2]
OUTIL = RACINE / "outils" / "inventaire_video"
sys.path.insert(0, str(OUTIL))
import inventaire_video as iv  # noqa: E402

REF = dt.datetime(2026, 12, 11)


def ms(date):
    return int(date.replace(tzinfo=dt.timezone.utc).timestamp() * 1000)


def video(video_id, nom, match="10", cam="1", type_video=0, reference=500, emplacement="syncstats.ca",
          vues=0, chrono=None):
    return {"videoId": str(video_id), "nomFichier": nom, "nomMatch": match, "camId": cam,
            "chrono": str(chrono if chrono is not None else ms(dt.datetime(2026, 1, 10))),
            "type": str(type_video), "reference": None if reference is None else str(reference),
            "emplacement": emplacement, "nbVues": None if vues is None else str(vues), "etat": None, "angleOk": "0"}


MATCHS = [
    {"match_id": "10", "matchIdRef": "1700000000001", "ligueRef": "7", "date": "2026-01-10 19:00:00"},
    {"match_id": "11", "matchIdRef": "1700000000002", "ligueRef": "7", "date": "2026-11-01 19:00:00"},
    {"match_id": "12", "matchIdRef": "1700000000003", "ligueRef": "8", "date": "2025-06-01 19:00:00"},
]
LIGUES = [{"ID_Ligue": "7", "Nom_Ligue": "Ligue A"}, {"ID_Ligue": "8", "Nom_Ligue": "Ligue B"}]
SAISONS = [
    {"saisonId": "70", "ligueRef": "7", "nom": "2025-2026", "premierMatch": "2025-09-01", "dernierMatch": "2026-06-30"},
    {"saisonId": "71", "ligueRef": "7", "nom": "2026-2027", "premierMatch": "2026-09-01", "dernierMatch": "2027-06-30"},
    {"saisonId": "80", "ligueRef": "8", "nom": "ete", "premierMatch": "2025-05-01", "dernierMatch": "2025-08-31"},
    {"saisonId": "81", "ligueRef": "8", "nom": "series", "premierMatch": "2025-05-15", "dernierMatch": "2025-06-15"},
]


def construire(videos, **kw):
    kw.setdefault("matchs", MATCHS)
    kw.setdefault("ligues", LIGUES)
    kw.setdefault("saisons", SAISONS)
    kw.setdefault("date_reference", REF)
    modele, sans_ref = iv.construire_modele(videos, **kw)
    return {l["video_id"]: l for l in modele}, modele, sans_ref


class LectureEtNormalisationTest(unittest.TestCase):
    def test_tsv_mysql_batch_null_et_echappements(self):
        with tempfile.TemporaryDirectory() as d:
            chemin = Path(d) / "v.tsv"
            chemin.write_text("videoId\tnomFichier\tetat\n1\ta\\tb.mp4\tNULL\n\n", encoding="utf-8")
            self.assertEqual(iv.lire_tsv(chemin), [{"videoId": "1", "nomFichier": "a\tb.mp4", "etat": None}])

    def test_tsv_sans_entete_et_separateur_sqlcmd(self):
        with tempfile.TemporaryDirectory() as d:
            chemin = Path(d) / "p.tsv"
            chemin.write_text("----\t----\n500\t3\t2026-01-01 10:00:00\t2026-02-01 10:00:00\n", encoding="utf-8")
            lignes = iv.lire_tsv(chemin, iv.COLONNES_PLATEFORME)
            self.assertEqual(lignes[0]["cle_sync"], "500")
            self.assertEqual(lignes[0]["nb_vues_ip"], "3")

    def test_nom_physique_sans_suffixe_anticache(self):
        self.assertEqual(iv.normaliser_nom("123_4.mp4?x=9876"), "123_4.mp4")
        self.assertEqual(iv.normaliser_nom("/lookatthis/abc.mp4"), "abc.mp4")
        self.assertIsNone(iv.normaliser_nom(""))
        self.assertIsNone(iv.normaliser_nom(None))

    def test_emplacement_normalise_sans_alias_implicite(self):
        self.assertEqual(iv.normaliser_emplacement("http://fileserver.sm.syncstats.ca/"), "fileserver.sm.syncstats.ca")
        self.assertEqual(iv.normaliser_emplacement("https://http://X.ca"), "x.ca")
        self.assertEqual(iv.normaliser_emplacement(None), "")
        self.assertEqual(iv.normaliser_emplacement("5.39.81.14"), "5.39.81.14")

    def test_unite_chrono_ambigue_signalee(self):
        self.assertEqual(iv.unite_chrono(1765000000000), "ms")
        self.assertEqual(iv.unite_chrono(1765000000), "s")
        self.assertEqual(iv.unite_chrono(42), "inconnue")
        self.assertEqual(iv.unite_chrono(None), "inconnue")

    def test_tranches_parametrables(self):
        self.assertEqual(iv.tranche(59, [60, 180]), "0-59")
        self.assertEqual(iv.tranche(60, [60, 180]), "60-179")
        self.assertEqual(iv.tranche(400, [60, 180]), ">=180")
        self.assertEqual(iv.tranche(None, [60]), "inconnu")


class ModeleTest(unittest.TestCase):
    def test_rattachement_match_par_id_puis_reference_externe(self):
        par_id, _, _ = construire([
            video(1, "a.mp4", match="10"),
            video(2, "b.mp4", match="1700000000002"),
            video(3, "c.mp4", match="10abc"),
            video(4, "d.mp4", match=""),
        ])
        self.assertEqual((par_id[1]["lien_match"], par_id[1]["match_id"]), ("match_id", 10))
        self.assertEqual((par_id[2]["lien_match"], par_id[2]["match_id"]), ("matchIdRef", 11))
        self.assertEqual((par_id[3]["lien_match"], par_id[3]["match_id"]), ("introuvable", None))
        self.assertEqual(par_id[4]["lien_match"], "vide")
        self.assertEqual(par_id[1]["ligue_nom"], "Ligue A")

    def test_rattachement_ambigu_non_tranche(self):
        matchs = MATCHS + [{"match_id": "99", "matchIdRef": "10", "ligueRef": "8", "date": "2025-01-01"}]
        par_id, _, _ = construire([video(1, "a.mp4", match="10")], matchs=matchs)
        self.assertEqual((par_id[1]["lien_match"], par_id[1]["match_id"]), ("ambigu", None))

    def test_saison_unique_ambigue_ou_absente(self):
        par_id, _, _ = construire([
            video(1, "a.mp4", match="10"), video(2, "b.mp4", match="11"), video(3, "c.mp4", match="12"),
        ], matchs=MATCHS, saisons=SAISONS[:1] + SAISONS[2:])
        self.assertEqual((par_id[1]["saison_id"], par_id[1]["statut_saison"]), (70, "unique"))
        self.assertEqual((par_id[2]["saison_id"], par_id[2]["statut_saison"]), (None, "aucune"))
        self.assertEqual((par_id[3]["saison_id"], par_id[3]["statut_saison"]), (None, "ambigue:2"))

    def test_organisation_jamais_inventee(self):
        par_id, _, _ = construire([video(1, "a.mp4")])
        self.assertIsNone(par_id[1]["organisation"])

    def test_sequences_et_angles_selon_type_et_reference(self):
        par_id, _, _ = construire([
            video(1, "e1c1.mp4", cam="1", reference=500), video(2, "e1c2.mp4", cam="2", reference=500),
            video(3, "e1c2b.mp4", cam="2", reference=500),
            video(4, "clip.mp4", type_video=5, reference=500, cam="1"),
            video(5, "raw1.mp4", type_video=10000, reference=None, cam="1"),
            video(6, "raw2.mp4", type_video=10000, reference=None, cam="3"),
            video(7, "x.mp4", type_video=7, reference=500),
            video(8, "y.mp4", type_video=0, reference=None),
        ])
        self.assertEqual(par_id[1]["cle_sequence"], "evenement:500")
        self.assertEqual((par_id[1]["nb_angles_sequence"], par_id[1]["nb_videos_sequence"]), (2, 3))
        self.assertEqual(par_id[4]["cle_sequence"], "clip:500")  # meme reference, autre espace de noms
        self.assertEqual(par_id[4]["nb_angles_sequence"], 1)
        self.assertEqual(par_id[5]["cle_sequence"], "integrale:10")
        self.assertEqual(par_id[5]["nb_angles_sequence"], 2)
        self.assertIsNone(par_id[7]["cle_sequence"])
        self.assertIsNone(par_id[8]["cle_sequence"])
        self.assertEqual(par_id[7]["nature"], "type_7")

    def test_presence_taille_copies_et_alias(self):
        disques = {
            "ovh:lookatthis": [{"nom": "a.mp4", "taille": "100", "mtime": "1"}, {"nom": "orphelin.mp4", "taille": "7", "mtime": "1"}],
            "sidney:lookatthis": [{"nom": "a.mp4", "taille": "100", "mtime": "1"}, {"nom": "b.mp4", "taille": "50", "mtime": "1"}],
            "sidney:vidsintegraux": [{"nom": "raw.mp4", "taille": "900", "mtime": "1"}],
        }
        par_id, _, sans_ref = construire([
            video(1, "a.mp4?x=1234", emplacement="5.39.81.14"),
            video(2, "b.mp4", emplacement="http://fileserver.sm.syncstats.ca"),
            video(3, "manquant.mp4", emplacement="fileserver.sm.syncstats.ca"),
            video(4, "c.mp4", emplacement="syncstats.com"),
            video(5, "raw.mp4", type_video=10000, reference=None, emplacement="fileserver.sm.syncstats.ca"),
        ], disques=disques, alias={"5.39.81.14": "ovh", "fileserver.sm.syncstats.ca": "sidney"})
        self.assertEqual((par_id[1]["presence_fichier"], par_id[1]["taille_octets"]), (True, 100))
        self.assertEqual(par_id[1]["copies_autres_emplacements"],
                         [{"emplacement": "sidney:lookatthis", "taille_octets": 100, "meme_taille": True}])
        self.assertEqual((par_id[2]["serveur_reference"], par_id[2]["presence_fichier"]), ("sidney", True))
        self.assertEqual((par_id[3]["presence_fichier"], par_id[3]["taille_octets"]), (False, None))
        self.assertEqual((par_id[4]["presence_fichier"], par_id[4]["taille_octets"]), (None, None))  # non inventorie
        self.assertEqual((par_id[5]["dossier_attendu"], par_id[5]["taille_octets"]), ("vidsintegraux", 900))
        self.assertEqual(sans_ref, [{"emplacement": "ovh:lookatthis", "nom": "orphelin.mp4", "taille_octets": 7, "mtime": "1"}])

    def test_fichier_partage_compte_une_seule_fois(self):
        disques = {"ovh:lookatthis": [{"nom": "a.mp4", "taille": "100", "mtime": "1"}]}
        par_id, modele, _ = construire([video(1, "a.mp4", emplacement="ovh"), video(2, "a.mp4?x=55", emplacement="ovh")],
                                       disques=disques)
        self.assertEqual(par_id[1]["nb_references_fichier"], 2)
        r = iv.resumer(modele)
        self.assertEqual((r["nb_videos"], r["octets_connus"], r["nb_fichiers_taille_connue"]), (2, 100, 1))

    def test_vues_absentes_distinguees_de_zero(self):
        vues_pf = [{"cle_sync": "500", "nb_vues_ip": "0", "premiere_vue": None, "derniere_vue": None},
                   {"cle_sync": "c600", "nb_vues_ip": "4", "premiere_vue": "2026-01-01 10:00:00", "derniere_vue": "2026-12-01 10:00:00"}]
        par_id, _, _ = construire([
            video(1, "a.mp4", reference=500, vues=0),
            video(2, "b.mp4", type_video=5, reference=600, vues=0),
            video(3, "c.mp4", reference=501, vues=0),
            video(4, "d.mp4", reference=502, vues=None),
        ], vues_plateforme=vues_pf)
        self.assertEqual((par_id[1]["plateforme_statut"], par_id[1]["plateforme_vues_ip_sequence"]), ("present", 0))
        self.assertEqual(par_id[1]["statut_utilisation"], "aucune_vue_connue_2_sources")
        self.assertEqual(par_id[2]["statut_utilisation"], "vue")
        self.assertEqual(par_id[2]["plateforme_derniere_nouvelle_ip"], "2026-12-01 10:00:00")
        self.assertEqual((par_id[3]["plateforme_statut"], par_id[3]["statut_utilisation"]),
                         ("non_synchronise", "aucune_vue_connue_legacy_seulement"))
        self.assertEqual(par_id[4]["statut_utilisation"], "inconnu")
        self.assertIsNone(par_id[1]["compteur_consolide"])
        sans_export, _, _ = construire([video(1, "a.mp4", vues=0)])
        self.assertEqual(sans_export[1]["plateforme_statut"], "non_fourni")

    def test_anciennete_depuis_match_et_creation(self):
        par_id, _, _ = construire([video(1, "a.mp4", match="10", chrono=ms(dt.datetime(2026, 1, 9))),
                                   video(2, "b.mp4", match="zzz", chrono=1765000000)])
        self.assertEqual(par_id[1]["age_match_jours"], 334)
        self.assertEqual(par_id[1]["age_creation_jours"], 336)
        self.assertIsNone(par_id[2]["age_match_jours"])
        self.assertEqual(par_id[2]["unite_chrono"], "s")


class AgregatsTest(unittest.TestCase):
    def setUp(self):
        disques = {"ovh:lookatthis": [{"nom": f"v{i}.mp4", "taille": str(i * 10), "mtime": "1"} for i in range(1, 9)]}
        vues_pf = [{"cle_sync": "500", "nb_vues_ip": "2", "premiere_vue": "2026-01-11 00:00:00", "derniere_vue": "2026-12-05 00:00:00"},
                   {"cle_sync": "501", "nb_vues_ip": "0", "premiere_vue": None, "derniere_vue": None}]
        self.par_id, self.modele, self.sans_ref = construire([
            video(1, "v1.mp4", match="10", cam="1", reference=500, vues=5, emplacement="ovh"),
            video(2, "v2.mp4", match="10", cam="2", reference=500, vues=0, emplacement="ovh"),
            video(3, "v3.mp4", match="10", cam="3", reference=500, vues=0, emplacement="ovh"),
            video(4, "v4.mp4", match="10", cam="1", reference=501, vues=0, emplacement="ovh"),
            video(5, "v5.mp4", match="11", cam="1", reference=502, vues=3, emplacement="ovh"),
            video(6, "v6.mp4", match="12", cam="1", reference=503, vues=0, emplacement="ovh"),
            video(7, "v7.mp4", match="zzz", cam="1", reference=504, vues=0, emplacement="ovh"),
        ], disques=disques, vues_plateforme=vues_pf)

    def test_filtres_parametrables_et_age_inconnu_exclu(self):
        anciens = iv.filtrer(self.modele, age_min=180, utilisation="aucune_vue_connue")
        # 2 et 3 : 0 vue Legacy, mais leur sequence 500 est vue sur la plateforme (compteur
        # par sequence) ; on ne peut donc pas les declarer « sans vue connue ».
        self.assertEqual(sorted(l["video_id"] for l in anciens), [4, 6])
        self.assertEqual(sorted(l["video_id"] for l in iv.filtrer(self.modele, age_min=60, utilisation="aucune_vue_connue_2_sources")), [4])
        self.assertEqual(sorted(l["video_id"] for l in iv.filtrer(self.modele, age_min=365, utilisation="vue")), [])
        self.assertEqual(sorted(l["video_id"] for l in iv.filtrer(self.modele, age_max=59)), [5])
        recents = iv.filtrer(self.modele, age_min=180, vue_plateforme_depuis_jours=30, date_reference=REF)
        self.assertEqual(sorted(l["video_id"] for l in recents), [1, 2, 3])

    def test_multicamera_et_angles_jamais_vus(self):
        jamais = iv.angles_jamais_vus_sequences_consultees(self.modele)
        self.assertEqual(sorted(l["video_id"] for l in jamais), [2, 3])
        mc = iv.analyser_multicamera(self.modele)
        self.assertEqual(mc["sequences_par_nb_angles"]["3"]["nb_sequences"], 1)
        self.assertEqual(mc["sequences_par_nb_angles"]["1"]["nb_sequences"], 4)
        self.assertEqual(mc["angles_jamais_vus_legacy_dans_sequences_consultees"]["octets_connus"], 50)
        self.assertEqual(mc["part_moyenne_angle_le_plus_vu_legacy"], 1.0)
        self.assertAlmostEqual(mc["proportion_angles_jamais_vus_parmi_videos_multi_angles"], 2 / 3, places=4)

    def test_rapport_complet_et_etiquete(self):
        rapport = iv.analyser(self.modele, self.sans_ref, seuils_age=[60, 180], recent_jours=30,
                              date_reference=REF, nature_donnees="synthetique")
        g = rapport["repartition"]["global"]
        self.assertEqual((g["nb_videos"], g["nb_sequences"], g["nb_matchs"], g["octets_connus"]), (7, 5, 3, 280))
        self.assertEqual(rapport["repartition"]["par_organisation"], {"non_disponible_legacy": iv.resumer(self.modele)})
        self.assertIn("age_ge_180_angles_jamais_vus_sequence_consultee", rapport["croisements"])
        self.assertEqual(rapport["fichiers_sans_reference_video_connue"]["ovh:lookatthis"], {"nb_fichiers": 1, "octets_connus": 80})
        self.assertIn("SYNTHETIQUE", iv.rapport_markdown(rapport))
        json.dumps(rapport)  # serialisable


class ExtractionsSqlTest(unittest.TestCase):
    """Les requetes livrees s'executent et produisent les colonnes attendues par le moteur."""

    def sections(self):
        texte = (OUTIL / "extraction_legacy.sql").read_text(encoding="utf-8")
        blocs = re.split(r"^-- @extraction (\w+)\s*$", texte, flags=re.M)
        return {blocs[i]: "\n".join(l for l in blocs[i + 1].splitlines() if not l.startswith("--")).strip()
                for i in range(1, len(blocs), 2)}

    def test_lecture_seule(self):
        for fichier in ("extraction_legacy.sql", "extraction_plateforme.sql"):
            code = "\n".join(l for l in (OUTIL / fichier).read_text(encoding="utf-8").splitlines() if not l.strip().startswith("--"))
            self.assertIsNone(re.search(r"\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|CREATE|REPLACE|GRANT)\b", code, re.I), fichier)
        for script in ("inventaire_disque.sh", "extraire_legacy.sh"):
            code = (OUTIL / script).read_text(encoding="utf-8")
            self.assertIsNone(re.search(r"\b(rm|unlink|mv|rsync|scp)\b|-delete", code), script)

    def test_requetes_legacy_sur_schema_synthetique(self):
        bd = sqlite3.connect(":memory:")
        self.addCleanup(bd.close)
        bd.executescript("""
            CREATE TABLE Video (videoId INTEGER, nomFichier TEXT, nomMatch TEXT, camId TEXT, proprioId INT, chrono INTEGER,
                eval REAL, nbEval INT, nbVues INTEGER, etat TEXT, angleOk INT, tagPrincipal TEXT, type INTEGER,
                reference INTEGER, emplacement TEXT, emplacementArchive TEXT, nomThumbnail TEXT);
            CREATE TABLE TableMatch (match_id INTEGER, matchIdRef TEXT, ligueRef INTEGER, date TEXT, eq_dom INT, eq_vis INT);
            CREATE TABLE Ligue (ID_Ligue INTEGER, Nom_Ligue TEXT, Horaire TEXT);
            CREATE TABLE TableSaison (saisonId INTEGER, ligueRef INTEGER, nom TEXT, typeSaison INT, premierMatch TEXT,
                dernierMatch TEXT, saisonActive INT);
            INSERT INTO Video VALUES (1,'a.mp4?x=1','10','1',NULL,1767999600000,0,0,4,NULL,0,NULL,0,500,'syncstats.ca',NULL,NULL);
            INSERT INTO TableMatch VALUES (10,'1700000000001',7,'2026-01-10 19:00:00',1,2);
            INSERT INTO Ligue VALUES (7,'Ligue A','');
            INSERT INTO TableSaison VALUES (70,7,'2025-2026',1,'2025-09-01','2026-06-30',1);
        """)
        resultats = {}
        for nom, requete in self.sections().items():
            curseur = bd.execute(requete)
            colonnes = [c[0] for c in curseur.description]
            resultats[nom] = [{k: (None if v is None else str(v)) for k, v in zip(colonnes, ligne)} for ligne in curseur]
        self.assertEqual(set(resultats), {"videos", "matchs", "ligues", "saisons"})
        modele, _ = iv.construire_modele(resultats["videos"], resultats["matchs"], resultats["ligues"],
                                         resultats["saisons"], date_reference=REF)
        self.assertEqual((modele[0]["match_id"], modele[0]["ligue_nom"], modele[0]["saison_id"], modele[0]["legacy_nb_vues"]),
                         (10, "Ligue A", 70, 4))

    def test_requete_plateforme_zero_vue_et_non_synchronise(self):
        requete = (OUTIL / "extraction_plateforme.sql").read_text(encoding="utf-8")
        requete = re.sub(r"CONVERT\(varchar\(19\), (.+?), 120\)", r"\1", requete)
        requete = requete.replace("SET NOCOUNT ON;", "").replace("dbo.", "")
        bd = sqlite3.connect(":memory:")
        self.addCleanup(bd.close)
        bd.executescript("""
            CREATE TABLE Events (EventID INTEGER, SyncKey TEXT);
            CREATE TABLE EventViews (EventViewID INTEGER, ClientIp TEXT, [TimeStamp] TEXT, EventID INTEGER);
            INSERT INTO Events VALUES (1,'500'),(2,'c600'),(3,NULL);
            INSERT INTO EventViews VALUES (1,'ip1','2026-01-01 10:00:00',2),(2,'ip2','2026-02-01 10:00:00',2),(3,'ip3','2026-03-01',3);
        """)
        lignes = {r[0]: r[1:] for r in bd.execute(requete)}
        self.assertEqual(lignes, {"500": (0, None, None), "c600": (2, "2026-01-01 10:00:00", "2026-02-01 10:00:00")})
        self.assertNotIn("ClientIp", re.sub(r"--.*", "", (OUTIL / "extraction_plateforme.sql").read_text(encoding="utf-8")))


class LigneDeCommandeTest(unittest.TestCase):
    def test_analyser_puis_requeter(self):
        with tempfile.TemporaryDirectory() as d:
            d = Path(d)
            (d / "videos.tsv").write_text(
                "videoId\tnomFichier\tnomMatch\tcamId\tchrono\ttype\treference\templacement\tnbVues\tetat\tangleOk\n"
                f"1\ta.mp4?x=3\t10\t1\t{ms(dt.datetime(2026, 1, 10))}\t0\t500\tsyncstats.ca\t0\tNULL\t0\n"
                f"2\tb.mp4\t10\t2\t{ms(dt.datetime(2026, 1, 10))}\t0\t500\tsyncstats.ca\t2\tNULL\t0\n", encoding="utf-8")
            (d / "matchs.tsv").write_text("match_id\tmatchIdRef\tligueRef\tdate\n10\t17\t7\t2026-01-10 19:00:00\n", encoding="utf-8")
            (d / "ovh.tsv").write_text("a.mp4\t2000000000\t1700000000.0\nb.mp4\t1000000000\t1700000000.0\n", encoding="utf-8")
            sortie = d / "sortie"
            with redirect_stdout(io.StringIO()) as texte:
                iv.main(["analyser", "--videos", str(d / "videos.tsv"), "--matchs", str(d / "matchs.tsv"),
                         "--disque", f"ovh={d / 'ovh.tsv'}", "--alias", "syncstats.ca=ovh",
                         "--date-reference", "2026-12-11", "--nature-donnees", "synthetique", "--sortie", str(sortie)])
            self.assertIn("3.0 Go", texte.getvalue())
            for fichier in ("videos.jsonl", "rapport.json", "rapport.md", "fichiers_sans_reference.jsonl"):
                self.assertTrue((sortie / fichier).exists(), fichier)
            with redirect_stdout(io.StringIO()) as texte:
                iv.main(["requete", "--modele", str(sortie / "videos.jsonl"), "--age-min", "300",
                         "--utilisation", "aucune_vue_connue", "--date-reference", "2026-12-11"])
            resume = json.loads(texte.getvalue())
            self.assertEqual((resume["nb_videos"], resume["octets_connus"]), (1, 2000000000))


if __name__ == "__main__":
    unittest.main()
