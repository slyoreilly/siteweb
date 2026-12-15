#!/usr/bin/env python3
"""Inventaire analytique du patrimoine video SyncStats (lecture seule).

Moteur hors ligne : il lit des extractions TSV deja produites (base Legacy,
plateforme Web, inventaires disque) et construit un modele par video puis des
agregats. Il n'ouvre aucune connexion, n'efface et ne deplace aucun fichier, et
ne decide d'aucune conservation. Documentation : README.md du meme dossier et
syncstats-system/docs/architecture/fiabilite-stockage-video/inventaire-analytique-video.md.

Principe : une information absente vaut None (inconnue), jamais 0.
Dependances : bibliotheque standard Python 3.8+ seulement.
"""
from __future__ import annotations

import argparse
import datetime as dt
import json
import sys
from collections import Counter, defaultdict
from pathlib import Path

VERSION_SCHEMA = "1.0"

# Types Legacy confirmes dans le code (voir analyse-interface-nettoy.md, section 3.2).
NATURES = {0: "sequence_evenement", 2: "sequence_evenement_type2", 5: "clip_manuel", 10000: "integrale"}
# Dossier de service attendu par type ; les autres types sont servis depuis lookatthis/.
DOSSIER_PAR_TYPE = {10000: "vidsintegraux"}
DOSSIER_DEFAUT = "lookatthis"

COLONNES_DISQUE = ["nom", "taille", "mtime"]
COLONNES_PLATEFORME = ["cle_sync", "nb_vues_ip", "premiere_vue", "derniere_vue"]
TRANCHES_VUES = [(0, 0, "0"), (1, 1, "1"), (2, 5, "2-5"), (6, 20, "6-20"), (21, 100, "21-100"), (101, None, ">100")]
TRANCHES_ANGLES = ["1", "2", "3", "4", "5+"]

# Controles FIAB-13 (fiab-13-collecte-repetable-inventaire.md, section 4). Valeurs par
# defaut des seuils ; surchargeables par --seuils-variation cle=valeur (variables IaC).
SEUILS_VARIATION_DEFAUT = {
    "croissance_fichiers_pct": 5.0,     # hausse > 5 % des fichiers -> anomalie
    "croissance_octets_gio": 40.0,      # ou hausse > 40 Gio -> anomalie
    "baisse_fichiers_pct": 2.0,         # baisse > 2 % des fichiers -> anomalie
    "baisse_octets_gio": 15.0,          # ou baisse > 15 Gio -> anomalie
    "effondrement_fichiers_pct": 50.0,  # baisse > 50 % des fichiers -> echec
    "reference_tolerance_pct": 20.0,    # premiere execution : +/- 20 % de la reference
    "non_verifie_pct": 5.0,             # part de videos non_verifie > 5 % -> anomalie
}
GIO = 1024 ** 3
MAX_NOMS_LISTES = 1000
STATUT_CODE = {"succes": 0, "succes_avec_anomalie": 10, "echec": 20}
FICHIER_ETAT_INVENTAIRE = "etat_inventaire.json"


# ---------------------------------------------------------------------------
# Lecture des extractions
# ---------------------------------------------------------------------------

def _desechapper(valeur: str):
    """Valeur d'un TSV `mysql --batch` : NULL -> None, sequences \\t \\n \\\\ restaurees."""
    if valeur == "NULL":
        return None
    if "\\" not in valeur:
        return valeur
    sortie, i = [], 0
    while i < len(valeur):
        c = valeur[i]
        if c == "\\" and i + 1 < len(valeur):
            sortie.append({"t": "\t", "n": "\n", "0": "\0", "\\": "\\"}.get(valeur[i + 1], valeur[i + 1]))
            i += 2
        else:
            sortie.append(c)
            i += 1
    return "".join(sortie)


def lire_tsv(chemin, colonnes=None):
    """Lit un TSV. Sans `colonnes`, la premiere ligne sert d'en-tete."""
    lignes = []
    with open(chemin, encoding="utf-8", errors="replace", newline="") as f:
        entete = colonnes
        for brute in f:
            brute = brute.rstrip("\r\n")
            if not brute.strip():
                continue
            if set(brute.replace("\t", "")) <= {"-"}:  # separateur eventuel de sqlcmd
                continue
            champs = brute.split("\t")
            if entete is None:
                entete = [c.strip() for c in champs]
                continue
            champs += [None] * (len(entete) - len(champs))
            lignes.append({cle: (_desechapper(v) if isinstance(v, str) else v) for cle, v in zip(entete, champs)})
    return lignes


# ---------------------------------------------------------------------------
# Normalisations
# ---------------------------------------------------------------------------

def entier(valeur):
    if valeur is None:
        return None
    try:
        return int(str(valeur).strip())
    except ValueError:
        try:
            return int(float(str(valeur).strip()))
        except ValueError:
            return None


def normaliser_nom(nom_fichier):
    """Nom physique : sans suffixe anti-cache `?x=` ni chemin."""
    if nom_fichier is None:
        return None
    nom = str(nom_fichier).split("?")[0].strip().replace("\\", "/").split("/")[-1]
    return nom or None


def normaliser_emplacement(emplacement):
    """Hote de `Video.emplacement`, sans schema ni chemin. Vide -> ''."""
    if emplacement is None:
        return ""
    e = str(emplacement).strip().lower()
    for prefixe in ("https://", "http://"):
        while e.startswith(prefixe):
            e = e[len(prefixe):]
    return e.split("/")[0].strip()


def unite_chrono(chrono):
    """'ms', 's' ou 'inconnue' selon l'ordre de grandeur (ambiguite FIAB-08-A)."""
    if chrono is None or chrono <= 0:
        return "inconnue"
    if chrono >= 10 ** 11:
        return "ms"
    if chrono >= 10 ** 8:
        return "s"
    return "inconnue"


def date_depuis_chrono(chrono):
    unite = unite_chrono(chrono)
    if unite == "inconnue":
        return None
    secondes = chrono / 1000 if unite == "ms" else chrono
    try:
        return dt.datetime.fromtimestamp(secondes, dt.timezone.utc).replace(tzinfo=None)
    except (OverflowError, OSError, ValueError):
        return None


def lire_date(valeur):
    if valeur is None:
        return None
    texte = str(valeur).strip()
    if not texte or texte.startswith("0000-00-00"):
        return None
    if texte.lstrip("-").isdigit():
        return date_depuis_chrono(int(texte))
    texte = texte.replace("T", " ").split(".")[0]
    for format_date in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%d %H:%M", "%Y-%m-%d"):
        try:
            return dt.datetime.strptime(texte, format_date)
        except ValueError:
            continue
    return None


def _maintenant():
    return dt.datetime.now(dt.timezone.utc).replace(tzinfo=None, microsecond=0)


def _iso(date):
    return date.isoformat(sep=" ") if date else None


def tranche(valeur, bornes, inconnu="inconnu"):
    """Libelle de tranche pour des bornes croissantes, ex. [60, 180] -> '0-59', '60-179', '>=180'."""
    if valeur is None:
        return inconnu
    precedent = 0
    for borne in bornes:
        if valeur < borne:
            return f"{precedent}-{borne - 1}"
        precedent = borne
    return f">={precedent}"


def tranche_vues(valeur):
    if valeur is None:
        return "inconnu"
    for bas, haut, libelle in TRANCHES_VUES:
        if valeur >= bas and (haut is None or valeur <= haut):
            return libelle
    return "inconnu"


# ---------------------------------------------------------------------------
# Construction du modele
# ---------------------------------------------------------------------------

def cle_sequence(type_video, reference, match_cle):
    """Regroupement d'angles demontre par le code ; None si non demontre."""
    if type_video in (0, 2) and reference is not None:
        return f"evenement:{reference}"
    if type_video == 5 and reference is not None:
        return f"clip:{reference}"
    if type_video == 10000 and match_cle is not None:
        return f"integrale:{match_cle}"
    return None


def cle_plateforme(type_video, reference):
    """Cle `Events.SyncKey` de la plateforme, selon l'ETL (EventVideoSyncService)."""
    if reference is None:
        return None
    return str(reference) if type_video in (0, 2) else f"c{reference}"


def _index_matchs(matchs):
    par_id, par_ref = {}, {}
    for m in matchs:
        if m.get("match_id") not in (None, ""):
            par_id[str(m["match_id"]).strip()] = m
        if m.get("matchIdRef") not in (None, ""):
            par_ref[str(m["matchIdRef"]).strip()] = m
    return par_id, par_ref


def _lier_match(nom_match, par_id, par_ref):
    if nom_match is None or not str(nom_match).strip():
        return None, "vide"
    cle = str(nom_match).strip()
    a, b = par_id.get(cle), par_ref.get(cle)
    if a is not None and b is not None and a is not b:
        return None, "ambigu"
    if a is not None:
        return a, "match_id"
    if b is not None:
        return b, "matchIdRef"
    return None, "introuvable"


def _index_saisons(saisons):
    par_ligue = defaultdict(list)
    for s in saisons:
        debut, fin = lire_date(s.get("premierMatch")), lire_date(s.get("dernierMatch"))
        if debut is None or fin is None:
            continue
        if fin.hour == 0 and fin.minute == 0 and fin.second == 0:
            fin = fin.replace(hour=23, minute=59, second=59)
        par_ligue[str(s.get("ligueRef"))].append((debut, fin, s))
    return par_ligue


def _saison(ligue, date_match, par_ligue):
    if ligue is None or date_match is None:
        return None, "inconnue"
    candidats = [s for debut, fin, s in par_ligue.get(str(ligue), []) if debut <= date_match <= fin]
    if len(candidats) == 1:
        return candidats[0], "unique"
    if len(candidats) > 1:
        return None, f"ambigue:{len(candidats)}"
    return None, "aucune"


def construire_modele(videos, matchs=(), ligues=(), saisons=(), vues_plateforme=None,
                      disques=None, alias=None, date_reference=None):
    """Retourne (lignes du modele, fichiers des inventaires sans reference Video connue).

    disques : {"serveur:dossier": [{"nom", "taille", "mtime"}]} ; alias : {emplacement normalise: serveur}.
    vues_plateforme : None si l'export n'est pas fourni (telemetrie inconnue).
    """
    date_reference = date_reference or _maintenant()
    alias = alias or {}
    disques = disques or {}
    par_id, par_ref = _index_matchs(matchs)
    noms_ligues = {str(l.get("ID_Ligue")): l.get("Nom_Ligue") for l in ligues}
    saisons_par_ligue = _index_saisons(saisons)
    inventaires = {
        etiquette: {r["nom"]: (entier(r.get("taille")), r.get("mtime")) for r in lignes if r.get("nom")}
        for etiquette, lignes in disques.items()
    }
    plateforme = None
    if vues_plateforme is not None:
        plateforme = {str(r["cle_sync"]).strip(): r for r in vues_plateforme if r.get("cle_sync") not in (None, "")}

    modele = []
    for v in videos:
        type_video = entier(v.get("type"))
        reference = entier(v.get("reference"))
        chrono = entier(v.get("chrono"))
        match, lien = _lier_match(v.get("nomMatch"), par_id, par_ref)
        match_id = entier(match.get("match_id")) if match else None
        ligue = entier(match.get("ligueRef")) if match else None
        date_match = lire_date(match.get("date")) if match else None
        saison, statut_saison = _saison(ligue, date_match, saisons_par_ligue)
        date_creation = date_depuis_chrono(chrono)
        nom = normaliser_nom(v.get("nomFichier"))
        emplacement = normaliser_emplacement(v.get("emplacement"))
        serveur = alias.get(emplacement, emplacement)
        dossier = DOSSIER_PAR_TYPE.get(type_video, DOSSIER_DEFAUT)
        cle_disque = f"{serveur}:{dossier}"

        presence, taille = None, None
        if nom is not None and cle_disque in inventaires:
            trouve = inventaires[cle_disque].get(nom)
            presence = trouve is not None
            taille = trouve[0] if trouve else None
        copies = []
        if nom is not None:
            for etiquette, inventaire in inventaires.items():
                if etiquette == cle_disque or nom not in inventaire:
                    continue
                taille_copie = inventaire[nom][0]
                meme = None if taille is None or taille_copie is None else taille == taille_copie
                copies.append({"emplacement": etiquette, "taille_octets": taille_copie, "meme_taille": meme})

        cle_pf = cle_plateforme(type_video, reference)
        if plateforme is None:
            statut_pf, vues_pf, premiere_pf, derniere_pf = "non_fourni", None, None, None
        elif cle_pf is None or cle_pf not in plateforme:
            statut_pf, vues_pf, premiere_pf, derniere_pf = "non_synchronise", None, None, None
        else:
            r = plateforme[cle_pf]
            statut_pf = "present"
            vues_pf = entier(r.get("nb_vues_ip"))
            premiere_pf, derniere_pf = lire_date(r.get("premiere_vue")), lire_date(r.get("derniere_vue"))

        modele.append({
            "video_id": entier(v.get("videoId")),
            "nature": NATURES.get(type_video, f"type_{type_video}" if type_video is not None else "inconnue"),
            "type_legacy": type_video,
            "reference": reference,
            "cle_sequence": None,  # complete apres regroupement
            "nb_angles_sequence": None,
            "nb_videos_sequence": None,
            "cam_id": v.get("camId") if v.get("camId") not in ("",) else None,
            "angle_ok": entier(v.get("angleOk")),
            "nom_match_brut": v.get("nomMatch"),
            "lien_match": lien,
            "match_id": match_id,
            "ligue_id": ligue,
            "ligue_nom": noms_ligues.get(str(ligue)) if ligue is not None else None,
            "saison_id": entier(saison.get("saisonId")) if saison else None,
            "saison_nom": saison.get("nom") if saison else None,
            "statut_saison": statut_saison,
            "organisation": None,  # aucune notion d'organisation dans le Legacy
            "date_match": _iso(date_match),
            "chrono": chrono,
            "unite_chrono": unite_chrono(chrono),
            "date_creation": _iso(date_creation),
            "age_match_jours": (date_reference - date_match).days if date_match else None,
            "age_creation_jours": (date_reference - date_creation).days if date_creation else None,
            "nom_fichier": nom,
            "emplacement_brut": v.get("emplacement"),
            "serveur_reference": serveur or None,
            "dossier_attendu": dossier,
            "presence_fichier": presence,
            "taille_octets": taille,
            "copies_autres_emplacements": copies,
            "nb_references_fichier": None,
            "etat_legacy": v.get("etat"),
            "legacy_nb_vues": entier(v.get("nbVues")),
            "plateforme_cle_sync": cle_pf,
            "plateforme_statut": statut_pf,
            "plateforme_vues_ip_sequence": vues_pf,
            "plateforme_premiere_vue": _iso(premiere_pf),
            "plateforme_derniere_nouvelle_ip": _iso(derniere_pf),
            "compteur_consolide": None,  # non justifie : unites differentes (voir documentation)
            "statut_utilisation": None,
        })

    _completer_sequences(modele, v_par_match=_cle_match_integrale)
    _completer_partages(modele)
    for ligne in modele:
        ligne["statut_utilisation"] = statut_utilisation(ligne)

    references = defaultdict(set)
    for ligne in modele:
        if ligne["nom_fichier"]:
            references[ligne["nom_fichier"]].add(ligne["video_id"])
    sans_reference = []
    for etiquette, inventaire in inventaires.items():
        for nom, (taille, mtime) in inventaire.items():
            if nom not in references:
                sans_reference.append({"emplacement": etiquette, "nom": nom, "taille_octets": taille, "mtime": mtime})
    return modele, sans_reference


def _cle_match_integrale(ligne):
    if ligne["match_id"] is not None:
        return ligne["match_id"]
    brut = ligne["nom_match_brut"]
    return f"nomMatch:{brut}" if brut not in (None, "") else None


def _completer_sequences(modele, v_par_match):
    groupes = defaultdict(list)
    for ligne in modele:
        cle = cle_sequence(ligne["type_legacy"], ligne["reference"], v_par_match(ligne))
        ligne["cle_sequence"] = cle
        if cle is not None:
            groupes[cle].append(ligne)
    for lignes in groupes.values():
        angles = {str(l["cam_id"]) for l in lignes if l["cam_id"] is not None}
        for l in lignes:
            l["nb_angles_sequence"] = len(angles) if angles else None
            l["nb_videos_sequence"] = len(lignes)


def _completer_partages(modele):
    compte = Counter(cle_physique(l) for l in modele if cle_physique(l))
    for l in modele:
        cle = cle_physique(l)
        l["nb_references_fichier"] = compte[cle] if cle else None


def cle_physique(ligne):
    if not ligne["nom_fichier"]:
        return None
    return f"{ligne['serveur_reference'] or ''}:{ligne['dossier_attendu']}/{ligne['nom_fichier']}"


def statut_utilisation(ligne):
    """Distingue l'absence de vue de l'absence de telemetrie."""
    sources = {"legacy": ligne["legacy_nb_vues"], "plateforme": ligne["plateforme_vues_ip_sequence"]}
    disponibles = {k: n for k, n in sources.items() if n is not None}
    if any(n > 0 for n in disponibles.values()):
        return "vue"
    if not disponibles:
        return "inconnu"
    if len(disponibles) == 2:
        return "aucune_vue_connue_2_sources"
    return f"aucune_vue_connue_{next(iter(disponibles))}_seulement"


# ---------------------------------------------------------------------------
# Filtres et agregats
# ---------------------------------------------------------------------------

def age(ligne, base="match"):
    return ligne["age_match_jours"] if base == "match" else ligne["age_creation_jours"]


def filtrer(modele, age_min=None, age_max=None, base_age="match", utilisation=None,
            ligues=None, serveurs=None, natures=None, presence=None, vue_plateforme_depuis_jours=None,
            date_reference=None):
    """Critere libre, parametrable ; les lignes d'age inconnu sont exclues des filtres d'age."""
    resultat = []
    limite_recente = None
    if vue_plateforme_depuis_jours is not None:
        limite_recente = (date_reference or _maintenant()) - dt.timedelta(days=vue_plateforme_depuis_jours)
    for l in modele:
        a = age(l, base_age)
        if (age_min is not None or age_max is not None) and a is None:
            continue
        if age_min is not None and a < age_min:
            continue
        if age_max is not None and a > age_max:
            continue
        if utilisation == "vue" and l["statut_utilisation"] != "vue":
            continue
        if utilisation == "aucune_vue_connue" and not l["statut_utilisation"].startswith("aucune_vue_connue"):
            continue
        if utilisation == "aucune_vue_connue_2_sources" and l["statut_utilisation"] != "aucune_vue_connue_2_sources":
            continue
        if utilisation == "inconnu" and l["statut_utilisation"] != "inconnu":
            continue
        if ligues and l["ligue_id"] not in ligues:
            continue
        if serveurs and l["serveur_reference"] not in serveurs:
            continue
        if natures and l["nature"] not in natures:
            continue
        if presence is not None and l["presence_fichier"] is not presence:
            continue
        if limite_recente is not None:
            derniere = lire_date(l["plateforme_derniere_nouvelle_ip"])
            if derniere is None or derniere < limite_recente:
                continue
        resultat.append(l)
    return resultat


def resumer(lignes):
    """Compte et volume ; chaque fichier physique n'est compte qu'une fois."""
    fichiers = {}
    taille_inconnue = 0
    for l in lignes:
        cle = cle_physique(l)
        if l["taille_octets"] is None:
            taille_inconnue += 1
        elif cle:
            fichiers[cle] = l["taille_octets"]
    return {
        "nb_videos": len(lignes),
        "nb_sequences": len({l["cle_sequence"] for l in lignes if l["cle_sequence"]}),
        "nb_matchs": len({l["match_id"] for l in lignes if l["match_id"] is not None}),
        "nb_fichiers_taille_connue": len(fichiers),
        "octets_connus": sum(fichiers.values()),
        "nb_videos_taille_inconnue": taille_inconnue,
    }


def repartir(modele, cle):
    groupes = defaultdict(list)
    for l in modele:
        groupes[cle(l)].append(l)
    return {str(k): resumer(v) for k, v in sorted(groupes.items(), key=lambda kv: str(kv[0]))}


def analyser(modele, sans_reference=(), seuils_age=(60, 180, 365), recent_jours=30, base_age="match",
             date_reference=None, nature_donnees="inconnue"):
    date_reference = date_reference or _maintenant()
    seuils = sorted(seuils_age)
    rapport = {
        "version_schema": VERSION_SCHEMA,
        "nature_donnees": nature_donnees,
        "date_reference": _iso(date_reference),
        "parametres": {"seuils_age_jours": seuils, "recent_jours": recent_jours, "base_age": base_age},
        "avertissement": "Statistiques descriptives ; aucune regle de conservation n'est appliquee ni approuvee.",
    }
    rapport["repartition"] = {
        "global": resumer(modele),
        "par_ligue": repartir(modele, lambda l: f"{l['ligue_id']} {l['ligue_nom'] or ''}".strip() if l["ligue_id"] is not None else "inconnue"),
        "par_saison": repartir(modele, lambda l: l["saison_id"] if l["saison_id"] is not None else l["statut_saison"]),
        "par_organisation": repartir(modele, lambda l: l["organisation"] or "non_disponible_legacy"),
        "par_serveur": repartir(modele, lambda l: l["serveur_reference"] or "vide"),
        "par_nature": repartir(modele, lambda l: l["nature"]),
        "par_anciennete": repartir(modele, lambda l: tranche(age(l, base_age), seuils)),
        "par_presence": repartir(modele, lambda l: {True: "present", False: "absent", None: "non_verifie"}[l["presence_fichier"]]),
        "par_lien_match": repartir(modele, lambda l: l["lien_match"]),
        "par_unite_chrono": repartir(modele, lambda l: l["unite_chrono"]),
    }
    rapport["utilisation"] = {
        "par_statut": repartir(modele, lambda l: l["statut_utilisation"]),
        "distribution_legacy_nb_vues": dict(Counter(tranche_vues(l["legacy_nb_vues"]) for l in modele)),
        "distribution_plateforme_par_sequence": dict(Counter(
            tranche_vues(vues) for vues in {l["cle_sequence"] or f"video:{l['video_id']}": l["plateforme_vues_ip_sequence"] for l in modele}.values())),
        "statut_plateforme": dict(Counter(l["plateforme_statut"] for l in modele)),
        "anciennete_x_utilisation": {
            t: dict(Counter(l["statut_utilisation"] for l in modele if tranche(age(l, base_age), seuils) == t))
            for t in sorted({tranche(age(l, base_age), seuils) for l in modele})
        },
        "par_ligue_x_utilisation": _croiser(modele, lambda l: l["ligue_id"], lambda l: l["statut_utilisation"]),
        "par_saison_x_utilisation": _croiser(modele, lambda l: l["saison_id"], lambda l: l["statut_utilisation"]),
        "par_camera_x_utilisation": _croiser(modele, lambda l: l["cam_id"], lambda l: l["statut_utilisation"]),
    }
    rapport["multicamera"] = analyser_multicamera(modele)
    rapport["croisements"] = {}
    for seuil in seuils:
        rapport["croisements"][f"age_ge_{seuil}_aucune_vue_connue"] = resumer(
            filtrer(modele, age_min=seuil, base_age=base_age, utilisation="aucune_vue_connue"))
        rapport["croisements"][f"age_ge_{seuil}_aucune_vue_2_sources"] = resumer(
            filtrer(modele, age_min=seuil, base_age=base_age, utilisation="aucune_vue_connue_2_sources"))
        rapport["croisements"][f"age_ge_{seuil}_deja_vue"] = resumer(
            filtrer(modele, age_min=seuil, base_age=base_age, utilisation="vue"))
        rapport["croisements"][f"age_ge_{seuil}_vue_plateforme_derniers_{recent_jours}j"] = resumer(
            filtrer(modele, age_min=seuil, base_age=base_age, vue_plateforme_depuis_jours=recent_jours,
                    date_reference=date_reference))
        rapport["croisements"][f"age_ge_{seuil}_angles_jamais_vus_sequence_consultee"] = resumer(
            [l for l in angles_jamais_vus_sequences_consultees(modele)
             if age(l, base_age) is not None and age(l, base_age) >= seuil])
    rapport["fichiers_sans_reference_video_connue"] = {
        etiquette: {"nb_fichiers": len(lst), "octets_connus": sum(x["taille_octets"] or 0 for x in lst)}
        for etiquette, lst in _grouper(sans_reference, "emplacement").items()
    }
    return rapport


def _grouper(lignes, cle):
    groupes = defaultdict(list)
    for l in lignes:
        groupes[l[cle]].append(l)
    return dict(sorted(groupes.items()))


def _croiser(modele, cle_a, cle_b):
    sortie = defaultdict(Counter)
    for l in modele:
        a = cle_a(l)
        sortie["inconnue" if a is None else str(a)][cle_b(l)] += 1
    return {k: dict(v) for k, v in sorted(sortie.items())}


def _sequences(modele):
    groupes = defaultdict(list)
    for l in modele:
        if l["cle_sequence"]:
            groupes[l["cle_sequence"]].append(l)
    return groupes


def angles_jamais_vus_sequences_consultees(modele):
    """Videos a 0 vue Legacy dans une sequence multi-angle consultee (Legacy > 0 sur un angle ou plateforme > 0)."""
    resultat = []
    for lignes in _sequences(modele).values():
        if len(lignes) < 2:
            continue
        consultee = any((l["legacy_nb_vues"] or 0) > 0 for l in lignes) or any(
            (l["plateforme_vues_ip_sequence"] or 0) > 0 for l in lignes)
        if consultee:
            resultat.extend(l for l in lignes if l["legacy_nb_vues"] == 0)
    return resultat


def analyser_multicamera(modele):
    par_nb_angles = defaultdict(list)
    parts = []
    for lignes in _sequences(modele).values():
        nb = lignes[0]["nb_angles_sequence"]
        libelle = "inconnu" if nb is None else ("5+" if nb >= 5 else str(nb))
        par_nb_angles[libelle].extend(lignes)
        connues = [l["legacy_nb_vues"] for l in lignes if l["legacy_nb_vues"] is not None]
        if len(lignes) > 1 and len(connues) == len(lignes) and sum(connues) > 0:
            parts.append(max(connues) / sum(connues))
    distribution = {}
    for libelle in TRANCHES_ANGLES + ["inconnu"]:
        if libelle in par_nb_angles:
            r = resumer(par_nb_angles[libelle])
            r["nb_sequences"] = len({l["cle_sequence"] for l in par_nb_angles[libelle]})
            distribution[libelle] = r
    jamais_vus = angles_jamais_vus_sequences_consultees(modele)
    multi = [l for lignes in _sequences(modele).values() if len(lignes) > 1 for l in lignes]
    return {
        "sequences_par_nb_angles": distribution,
        "part_moyenne_angle_le_plus_vu_legacy": round(sum(parts) / len(parts), 4) if parts else None,
        "nb_sequences_multi_angles_mesurees_legacy": len(parts),
        "angles_jamais_vus_legacy_dans_sequences_consultees": resumer(jamais_vus),
        "proportion_angles_jamais_vus_parmi_videos_multi_angles": round(len(jamais_vus) / len(multi), 4) if multi else None,
    }


# ---------------------------------------------------------------------------
# Controles d'exploitation (FIAB-13) : statut propose et variations
# ---------------------------------------------------------------------------

def etat_inventaire(disques):
    """Resume des inventaires disque : {etiquette: {nb_fichiers, octets, noms}} (noms tries)."""
    etat = {}
    for etiquette, lignes in sorted(disques.items()):
        noms = {}
        for r in lignes:
            if r.get("nom"):
                noms[r["nom"]] = entier(r.get("taille"))
        etat[etiquette] = {"nb_fichiers": len(noms), "octets": sum(t for t in noms.values() if t is not None),
                           "noms": sorted(noms)}
    return etat


def lire_etat_inventaire(dossier):
    chemin = Path(dossier) / FICHIER_ETAT_INVENTAIRE
    if not chemin.is_file():
        raise SystemExit(f"--precedent : {chemin} introuvable (sortie d'une collecte reussie attendue)")
    with open(chemin, encoding="utf-8") as f:
        return json.load(f)["disques"]


def _pct(avant, apres):
    if not avant:
        return None
    return round((apres - avant) * 100.0 / avant, 4)


def _liste_bornee(noms):
    noms = sorted(noms)
    return {"nb": len(noms), "liste": noms[:MAX_NOMS_LISTES], "tronquee": len(noms) > MAX_NOMS_LISTES}


def _totaux(etat):
    return sum(e["nb_fichiers"] for e in etat.values()), sum(e["octets"] for e in etat.values())


def calculer_variations(etat_actuel, etat_precedent):
    """Variation globale (somme des inventaires fournis) et par emplacement."""
    f_av, o_av = _totaux(etat_precedent)
    f_ap, o_ap = _totaux(etat_actuel)
    noms_av = {f"{e}/{n}" for e, v in etat_precedent.items() for n in v.get("noms", [])}
    noms_ap = {f"{e}/{n}" for e, v in etat_actuel.items() for n in v["noms"]}
    par_emplacement = {}
    for etiquette in sorted(set(etat_actuel) | set(etat_precedent)):
        av, ap = etat_precedent.get(etiquette), etat_actuel.get(etiquette)
        par_emplacement[etiquette] = {
            "fichiers_precedent": av["nb_fichiers"] if av else None,
            "fichiers_actuel": ap["nb_fichiers"] if ap else None,
            "octets_precedent": av["octets"] if av else None,
            "octets_actuel": ap["octets"] if ap else None,
        }
    return {
        "reference": "precedent",
        "fichiers": {"precedent": f_av, "actuel": f_ap, "delta": f_ap - f_av, "pct": _pct(f_av, f_ap)},
        "octets": {"precedent": o_av, "actuel": o_ap, "delta": o_ap - o_av, "pct": _pct(o_av, o_ap)},
        "noms_disparus": _liste_bornee(noms_av - noms_ap),
        "noms_apparus": _liste_bornee(noms_ap - noms_av),
        "par_emplacement": par_emplacement,
    }


def _controle(nom, resultat, valeur=None, seuil=None, message=""):
    return {"nom": nom, "resultat": resultat, "valeur": valeur, "seuil": seuil, "message": message}


def evaluer_controles(modele, etat_actuel, etat_precedent=None, reference_initiale=None,
                      seuils=None, min_fichiers=None, alias=None):
    """Controles FIAB-13 section 4. Retourne le contenu de controles.json.

    resultat d'un controle : reussi, anomalie, echec ou non_applicable.
    statut_propose : echec si un controle echoue, sinon succes_avec_anomalie si une
    anomalie, sinon succes. La reference initiale ne sert que sans --precedent.
    """
    s = dict(SEUILS_VARIATION_DEFAUT)
    s.update(seuils or {})
    alias = alias or {}
    controles = []
    nb_fichiers, nb_octets = _totaux(etat_actuel)

    controles.append(_controle(
        "extraction_videos", "echec" if not modele else "reussi", len(modele), 1,
        "Extraction Video vide" if not modele else "Extraction Video non vide"))

    if not etat_actuel:
        controles.append(_controle("inventaire_vide", "non_applicable", None, 1, "Aucun inventaire disque fourni"))
    else:
        controles.append(_controle(
            "inventaire_vide", "echec" if nb_fichiers == 0 else "reussi", nb_fichiers, 1,
            "Aucun fichier dans les inventaires disque : racine erronee ou montage absent"
            if nb_fichiers == 0 else f"{nb_fichiers} fichiers inventories"))
    for etiquette, minimum in sorted((min_fichiers or {}).items()):
        present = etat_actuel.get(etiquette)
        valeur = present["nb_fichiers"] if present else None
        if present is None:
            controles.append(_controle(f"min_fichiers:{etiquette}", "echec", None, minimum,
                                       f"Inventaire {etiquette} non fourni"))
        else:
            echec = valeur < minimum
            controles.append(_controle(f"min_fichiers:{etiquette}", "echec" if echec else "reussi", valeur, minimum,
                                       f"{valeur} fichiers dans {etiquette} (minimum {minimum})"))

    variations = None
    if etat_precedent is not None:
        variations = calculer_variations(etat_actuel, etat_precedent)
        f_av, o_av = variations["fichiers"]["precedent"], variations["octets"]["precedent"]
        pct = variations["fichiers"]["pct"]
        delta_gio = round(variations["octets"]["delta"] / GIO, 3)
        baisse_pct = -pct if pct is not None and pct < 0 else 0.0
        effondrement = baisse_pct > s["effondrement_fichiers_pct"]
        controles.append(_controle(
            "effondrement", "echec" if effondrement else "reussi", pct, -s["effondrement_fichiers_pct"],
            f"Baisse de {baisse_pct:.2f} % des fichiers depuis la derniere collecte reussie ({f_av} -> {nb_fichiers})"
            if effondrement else "Pas d'effondrement"))
        croissance = (pct is None and nb_fichiers > 0) or (pct is not None and pct > s["croissance_fichiers_pct"]) \
            or delta_gio > s["croissance_octets_gio"]
        controles.append(_controle(
            "croissance", "anomalie" if croissance else "reussi",
            {"fichiers_pct": pct, "octets_gio": delta_gio},
            {"fichiers_pct": s["croissance_fichiers_pct"], "octets_gio": s["croissance_octets_gio"]},
            f"Hausse anormale depuis la derniere collecte reussie : {variations['fichiers']['delta']:+d} fichiers, "
            f"{delta_gio:+.3f} Gio" if croissance else "Croissance dans les seuils"))
        diminution = not effondrement and (baisse_pct > s["baisse_fichiers_pct"] or -delta_gio > s["baisse_octets_gio"])
        controles.append(_controle(
            "diminution", "anomalie" if diminution else "reussi",
            {"fichiers_pct": pct, "octets_gio": delta_gio},
            {"fichiers_pct": -s["baisse_fichiers_pct"], "octets_gio": -s["baisse_octets_gio"]},
            f"Baisse a expliquer (nettoyage ?) : {variations['fichiers']['delta']:+d} fichiers, {delta_gio:+.3f} Gio ; "
            f"voir variations.noms_disparus" if diminution else "Diminution dans les seuils"))
    elif reference_initiale:
        variations = {"reference": "reference_initiale", "fichiers": None, "octets": None,
                      "noms_disparus": None, "noms_apparus": None, "par_emplacement": None}
        tolerance = s["reference_tolerance_pct"]
        for cle, actuel in (("fichiers", nb_fichiers), ("octets", nb_octets)):
            attendu = reference_initiale.get(cle)
            if attendu is None:
                continue
            pct = _pct(attendu, actuel)
            variations[cle] = {"precedent": attendu, "actuel": actuel, "delta": actuel - attendu, "pct": pct}
            hors = pct is None or abs(pct) > tolerance
            controles.append(_controle(
                f"validation_initiale_{cle}", "echec" if hors else "reussi", pct, tolerance,
                f"{actuel} {cle} contre {attendu} attendus ({pct} %) : hors de +/- {tolerance} %, a examiner avant de planifier"
                if hors else f"{actuel} {cle} dans +/- {tolerance} % de {attendu}"))
    else:
        controles.append(_controle("variations", "non_applicable", None, None,
                                   "Ni --precedent ni --reference-initiale : variations non evaluees"))

    # Rattachement : part de videos dont la presence n'a pas pu etre verifiee, et
    # emplacements sans alias qui en sont la cause (valeurs a ajouter en --alias).
    sans_alias = Counter(normaliser_emplacement(l["emplacement_brut"]) for l in modele
                         if l["presence_fichier"] is None
                         and normaliser_emplacement(l["emplacement_brut"]) not in alias)
    emplacements_sans_alias = [{"emplacement": e, "nb_videos": n} for e, n in sorted(sans_alias.items())]
    part = None
    if modele:
        part = round(sum(1 for l in modele if l["presence_fichier"] is None) * 100.0 / len(modele), 4)
    if not etat_actuel or part is None:
        controles.append(_controle("rattachement", "non_applicable", part, s["non_verifie_pct"],
                                   "Aucun inventaire disque ou aucune video : presence non evaluee"))
    else:
        eleve = part > s["non_verifie_pct"]
        controles.append(_controle(
            "rattachement", "anomalie" if eleve else "reussi", part, s["non_verifie_pct"],
            f"{part:.2f} % des videos en presence non_verifie ; voir emplacements_sans_alias"
            if eleve else f"{part:.2f} % des videos en presence non_verifie"))

    resultats = {c["resultat"] for c in controles}
    statut = "echec" if "echec" in resultats else ("succes_avec_anomalie" if "anomalie" in resultats else "succes")
    return {
        "version_schema": VERSION_SCHEMA,
        "statut_propose": statut,
        "code_sortie": STATUT_CODE[statut],
        "controles": controles,
        "inventaire": {"fichiers": nb_fichiers, "octets": nb_octets,
                       "par_emplacement": {e: {"nb_fichiers": v["nb_fichiers"], "octets": v["octets"]}
                                           for e, v in etat_actuel.items()}},
        "variations": variations,
        "emplacements_sans_alias": emplacements_sans_alias,
        "part_non_verifie": part,
        "seuils": s,
    }


# ---------------------------------------------------------------------------
# Sorties
# ---------------------------------------------------------------------------

def _go(octets):
    return f"{octets / 1e9:.1f} Go"


def _markdown_controles(c):
    lignes = [f"## Statut propose : **{c['statut_propose'].upper()}**", ""]
    v = c.get("variations")
    if v and v.get("fichiers"):
        origine = "derniere collecte reussie" if v["reference"] == "precedent" else "reference initiale"
        f, o = v["fichiers"], v["octets"]
        lignes.append(f"- Variation depuis la {origine} : fichiers {f['precedent']} -> {f['actuel']} "
                      f"({f['delta']:+d}, {f['pct'] if f['pct'] is not None else 'n/d'} %)")
        if o:
            lignes.append(f"- Octets : {o['precedent']} -> {o['actuel']} ({o['delta'] / GIO:+.3f} Gio)")
        for cle, libelle in (("noms_disparus", "Noms disparus"), ("noms_apparus", "Noms apparus")):
            if v.get(cle):
                extrait = ", ".join(v[cle]["liste"][:20])
                suite = " ..." if v[cle]["nb"] > 20 else ""
                lignes.append(f"- {libelle} : {v[cle]['nb']}" + (f" ({extrait}{suite})" if extrait else ""))
    else:
        lignes.append("- Variations : non evaluees (aucune reference)")
    if c.get("part_non_verifie") is not None:
        lignes.append(f"- Part de videos en presence non_verifie : {c['part_non_verifie']:.2f} %")
    non_reussis = [x for x in c["controles"] if x["resultat"] in ("echec", "anomalie")]
    lignes.append("")
    if non_reussis:
        lignes += ["| Controle non reussi | Resultat | Valeur | Seuil | Message |", "| --- | --- | --- | --- | --- |"]
        for x in non_reussis:
            lignes.append(f"| {x['nom']} | {x['resultat']} | {x['valeur']} | {x['seuil']} | {x['message']} |")
    else:
        lignes.append("Tous les controles applicables sont reussis.")
    if c.get("emplacements_sans_alias"):
        lignes += ["", "Emplacements sans alias : " + ", ".join(
            f"`{e['emplacement'] or '(vide)'}` ({e['nb_videos']})" for e in c["emplacements_sans_alias"])]
    lignes.append("")
    return lignes


def rapport_markdown(rapport, controles=None):
    r = rapport
    g = r["repartition"]["global"]
    lignes = [
        "# Inventaire analytique video - synthese",
        "",
        f"**Nature des donnees : {r['nature_donnees'].upper()}**. Date de reference : {r['date_reference']}.",
        "",
    ]
    if controles is not None:
        lignes += _markdown_controles(controles)
    lignes += [
        f"> {r['avertissement']}",
        "",
        f"- Videos : {g['nb_videos']} ; sequences : {g['nb_sequences']} ; matchs : {g['nb_matchs']}",
        f"- Volume connu : {_go(g['octets_connus'])} ({g['nb_fichiers_taille_connue']} fichiers) ; "
        f"videos de taille inconnue : {g['nb_videos_taille_inconnue']}",
        "",
    ]
    for titre, cle in [("Par serveur", "par_serveur"), ("Par nature", "par_nature"),
                       ("Par anciennete (jours)", "par_anciennete"), ("Presence du fichier", "par_presence")]:
        lignes += [f"## {titre}", "", "| Groupe | Videos | Sequences | Volume connu | Taille inconnue |", "| --- | ---: | ---: | ---: | ---: |"]
        for k, v in r["repartition"][cle].items():
            lignes.append(f"| {k} | {v['nb_videos']} | {v['nb_sequences']} | {_go(v['octets_connus'])} | {v['nb_videos_taille_inconnue']} |")
        lignes.append("")
    lignes += ["## Utilisation", "", "| Statut | Videos | Volume connu |", "| --- | ---: | ---: |"]
    for k, v in r["utilisation"]["par_statut"].items():
        lignes.append(f"| {k} | {v['nb_videos']} | {_go(v['octets_connus'])} |")
    lignes += ["", "## Croisements parametres", "", "| Critere | Videos | Volume connu |", "| --- | ---: | ---: |"]
    for k, v in r["croisements"].items():
        lignes.append(f"| {k} | {v['nb_videos']} | {_go(v['octets_connus'])} |")
    lignes += ["", "## Multicamera", "", "| Angles | Sequences | Videos | Volume connu |", "| --- | ---: | ---: | ---: |"]
    for k, v in r["multicamera"]["sequences_par_nb_angles"].items():
        lignes.append(f"| {k} | {v['nb_sequences']} | {v['nb_videos']} | {_go(v['octets_connus'])} |")
    lignes.append("")
    return "\n".join(lignes)


def ecrire_sorties(dossier, modele, sans_reference, rapport, controles=None, etat=None):
    dossier = Path(dossier)
    dossier.mkdir(parents=True, exist_ok=True)
    if controles is not None:
        (dossier / "controles.json").write_text(json.dumps(controles, ensure_ascii=False, indent=2), encoding="utf-8")
    if etat is not None:
        (dossier / FICHIER_ETAT_INVENTAIRE).write_text(
            json.dumps({"version_schema": VERSION_SCHEMA, "disques": etat}, ensure_ascii=False), encoding="utf-8")
    with open(dossier / "videos.jsonl", "w", encoding="utf-8") as f:
        for ligne in modele:
            f.write(json.dumps(ligne, ensure_ascii=False) + "\n")
    with open(dossier / "fichiers_sans_reference.jsonl", "w", encoding="utf-8") as f:
        for ligne in sans_reference:
            f.write(json.dumps(ligne, ensure_ascii=False) + "\n")
    (dossier / "rapport.json").write_text(json.dumps(rapport, ensure_ascii=False, indent=2), encoding="utf-8")
    (dossier / "rapport.md").write_text(rapport_markdown(rapport, controles), encoding="utf-8")


def lire_modele(chemin):
    with open(chemin, encoding="utf-8") as f:
        return [json.loads(l) for l in f if l.strip()]


# ---------------------------------------------------------------------------
# Ligne de commande
# ---------------------------------------------------------------------------

def _paires(valeurs, option):
    resultat = {}
    for v in valeurs or []:
        if "=" not in v:
            raise SystemExit(f"{option} attend CLE=VALEUR : {v}")
        cle, valeur = v.split("=", 1)
        resultat[cle.strip()] = valeur.strip()
    return resultat


def _etiquette_disque(etiquette):
    return etiquette if ":" in etiquette else f"{etiquette}:{DOSSIER_DEFAUT}"


def _valeurs_numeriques(valeurs, option, cles_permises=None, conversion=float):
    """« cle=valeur[,cle=valeur] », option repetable."""
    elements = [e for v in (valeurs or []) for e in v.split(",") if e.strip()]
    resultat = {}
    for cle, valeur in _paires(elements, option).items():
        if cles_permises is not None and cle not in cles_permises:
            raise SystemExit(f"{option} : cle inconnue {cle} (permises : {', '.join(sorted(cles_permises))})")
        try:
            resultat[cle] = conversion(valeur)
        except ValueError:
            raise SystemExit(f"{option} : valeur non numerique pour {cle} : {valeur}")
    return resultat


def _date_ref(texte):
    return dt.datetime.strptime(texte, "%Y-%m-%d") if texte else _maintenant()


def main(argv=None):
    p = argparse.ArgumentParser(description="Inventaire analytique video SyncStats (lecture seule, hors ligne).")
    sous = p.add_subparsers(dest="commande", required=True)

    a = sous.add_parser("analyser", help="Construit le modele et le rapport a partir des extractions TSV.")
    a.add_argument("--videos", required=True)
    a.add_argument("--matchs")
    a.add_argument("--ligues")
    a.add_argument("--saisons")
    a.add_argument("--vues-plateforme", help="Export agrege sans en-tete (extraction_plateforme.sql).")
    a.add_argument("--disque", action="append", help="serveur:dossier=chemin.tsv (inventaire_disque.sh)")
    a.add_argument("--alias", action="append", help="emplacement=serveur, ex. syncstats.ca=ovh")
    a.add_argument("--date-reference", help="AAAA-MM-JJ (defaut : aujourd'hui UTC)")
    a.add_argument("--seuils-age", default="60,180,365")
    a.add_argument("--recent-jours", type=int, default=30)
    a.add_argument("--base-age", choices=["match", "creation"], default="match")
    a.add_argument("--nature-donnees", required=True, choices=["reelle", "synthetique"])
    a.add_argument("--sortie", required=True)
    a.add_argument("--precedent", help="Dossier --sortie de la derniere collecte reussie (contient "
                   f"{FICHIER_ETAT_INVENTAIRE}) ; variations calculees par rapport a elle.")
    a.add_argument("--reference-initiale", help="fichiers=N[,octets=N] ; premiere execution seulement "
                   "(ignoree si --precedent est fourni).")
    a.add_argument("--seuils-variation", action="append",
                   help="cle=valeur[,cle=valeur] ; cles : " + ", ".join(sorted(SEUILS_VARIATION_DEFAUT)))
    a.add_argument("--min-fichiers", action="append", help="serveur:dossier=N ; echec sous N fichiers.")

    q = sous.add_parser("requete", help="Filtre libre sur un modele deja construit.")
    q.add_argument("--modele", required=True, help="videos.jsonl")
    q.add_argument("--age-min", type=int)
    q.add_argument("--age-max", type=int)
    q.add_argument("--base-age", choices=["match", "creation"], default="match")
    q.add_argument("--utilisation", choices=["vue", "aucune_vue_connue", "aucune_vue_connue_2_sources", "inconnu"])
    q.add_argument("--ligue", type=int, action="append")
    q.add_argument("--serveur", action="append")
    q.add_argument("--nature", action="append")
    q.add_argument("--presence", choices=["present", "absent"])
    q.add_argument("--vue-plateforme-depuis-jours", type=int)
    q.add_argument("--date-reference")
    q.add_argument("--lister", action="store_true", help="Affiche aussi les identifiants (videoId, fichier).")

    args = p.parse_args(argv)
    if args.commande == "analyser":
        date_reference = _date_ref(args.date_reference)
        seuils = _valeurs_numeriques(args.seuils_variation, "--seuils-variation", set(SEUILS_VARIATION_DEFAUT))
        reference_initiale = _valeurs_numeriques([args.reference_initiale] if args.reference_initiale else [],
                                                 "--reference-initiale", {"fichiers", "octets"}, int)
        min_fichiers = {_etiquette_disque(k): v for k, v in
                        _valeurs_numeriques(args.min_fichiers, "--min-fichiers", None, int).items()}
        etat_precedent = lire_etat_inventaire(args.precedent) if args.precedent else None
        alias = {k.lower(): v for k, v in _paires(args.alias, "--alias").items()}
        disques = {_etiquette_disque(etiquette): lire_tsv(chemin, COLONNES_DISQUE)
                   for etiquette, chemin in _paires(args.disque, "--disque").items()}
        modele, sans_reference = construire_modele(
            lire_tsv(args.videos),
            matchs=lire_tsv(args.matchs) if args.matchs else (),
            ligues=lire_tsv(args.ligues) if args.ligues else (),
            saisons=lire_tsv(args.saisons) if args.saisons else (),
            vues_plateforme=lire_tsv(args.vues_plateforme, COLONNES_PLATEFORME) if args.vues_plateforme else None,
            disques=disques,
            alias=alias,
            date_reference=date_reference,
        )
        rapport = analyser(modele, sans_reference, [int(s) for s in args.seuils_age.split(",") if s.strip()],
                           args.recent_jours, args.base_age, date_reference, args.nature_donnees)
        etat = etat_inventaire(disques)
        controles = evaluer_controles(modele, etat, etat_precedent, reference_initiale or None,
                                      seuils, min_fichiers, alias)
        ecrire_sorties(args.sortie, modele, sans_reference, rapport, controles, etat)
        print(rapport_markdown(rapport, controles))
        return controles["code_sortie"]

    modele = lire_modele(args.modele)
    lignes = filtrer(modele, args.age_min, args.age_max, args.base_age, args.utilisation,
                     set(args.ligue) if args.ligue else None, set(args.serveur) if args.serveur else None,
                     set(args.nature) if args.nature else None,
                     {"present": True, "absent": False}.get(args.presence),
                     args.vue_plateforme_depuis_jours, _date_ref(args.date_reference))
    print(json.dumps(resumer(lignes), ensure_ascii=False, indent=2))
    if args.lister:
        for l in lignes:
            print(f"{l['video_id']}\t{l['nom_fichier']}\t{l['serveur_reference']}\t{l['taille_octets']}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
