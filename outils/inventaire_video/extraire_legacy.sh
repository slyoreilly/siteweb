#!/bin/sh
# Produit videos.tsv, matchs.tsv, ligues.tsv et saisons.tsv a partir de
# extraction_legacy.sql. Lecture seule : transaction READ ONLY, SELECT seulement.
#
# Usage : extraire_legacy.sh BASE DOSSIER_SORTIE [FICHIER_IDENTIFIANTS]
#   FICHIER_IDENTIFIANTS : fichier option MySQL ([client] user/password/host),
#   par defaut ~/.my.cnf. Ne jamais passer de mot de passe en ligne de commande.
#
# Contrat FIAB-13 (mandats-fiab-13-2026-12-14.md), dans cet ordre :
#   1. SORTIE/droits.txt = SHOW GRANTS FOR CURRENT_USER(), avant toute extraction ;
#      code 5 si un droit autre que USAGE ou SELECT apparait (ou si aucun droit
#      n'est lisible : on ne peut alors rien prouver) ;
#   2. code 6 si SELECT DATABASE() differe de BASE ;
#   3. code 7 si une extraction ne contient aucune ligne de donnees.
# Autres codes : 2 identifiants illisibles ; 3 section SQL absente ;
# code de mysql si le client echoue.
set -eu

BASE=${1:?"base Legacy requise"}
SORTIE=${2:?"dossier de sortie requis"}
IDENTIFIANTS=${3:-"$HOME/.my.cnf"}
SQL="$(dirname "$0")/extraction_legacy.sql"

[ -r "$IDENTIFIANTS" ] || { echo "Fichier d'identifiants illisible : $IDENTIFIANTS" >&2; exit 2; }
mkdir -p "$SORTIE"

mysql_lecture() {
    mysql --defaults-extra-file="$IDENTIFIANTS" --batch --quick \
          --init-command="SET SESSION TRANSACTION READ ONLY" "$@"
}

# 1. Droits du compte, avant toute extraction.
mysql_lecture --skip-column-names -e "SHOW GRANTS FOR CURRENT_USER()" > "$SORTIE/droits.txt"
# Chaque ligne « GRANT <droits> ON <objet> TO ... » ; tout ce qui n'est pas
# USAGE ou SELECT (y compris ALL, un role, PROXY ou WITH GRANT OPTION) est refuse.
REFUS=$(awk '
    { n++ }
    !/^GRANT / || !/ ON / { print "ligne non reconnue : " $0; next }
    / WITH GRANT OPTION/ { print "WITH GRANT OPTION"; }
    {
        droits = $0
        sub(/^GRANT /, "", droits)
        sub(/ ON .*/, "", droits)
        gsub(/\([^)]*\)/, "", droits)
        k = split(droits, liste, ",")
        for (i = 1; i <= k; i++) {
            d = liste[i]
            gsub(/^[ \t]+|[ \t]+$/, "", d)
            if (toupper(d) != "USAGE" && toupper(d) != "SELECT") print d
        }
    }
    END { if (n == 0) print "aucun droit lisible" }' "$SORTIE/droits.txt")
if [ -n "$REFUS" ]; then
    echo "Compte refuse : droit autre que USAGE/SELECT ($(echo "$REFUS" | tr '\n' ';')). Voir $SORTIE/droits.txt" >&2
    exit 5
fi
echo "Droits : USAGE/SELECT seulement" >&2

# 2. Base effectivement lue.
BASE_LUE=$(mysql_lecture --skip-column-names "$BASE" -e "SELECT DATABASE()" | tr -d '\r')
if [ "$BASE_LUE" != "$BASE" ]; then
    echo "Base inattendue : SELECT DATABASE() = '$BASE_LUE', attendu '$BASE'" >&2
    exit 6
fi
echo "Base : $BASE_LUE" >&2

# 3. Extractions.
for NOM in videos matchs ligues saisons; do
    REQUETE=$(awk -v nom="$NOM" '
        /^-- @extraction / { actif = ($3 == nom); next }
        actif && !/^--/ { print }' "$SQL")
    [ -n "$REQUETE" ] || { echo "Section absente : $NOM" >&2; exit 3; }
    echo "Extraction $NOM ..." >&2
    mysql_lecture "$BASE" -e "$REQUETE" > "$SORTIE/$NOM.tsv"
    LIGNES=$(awk 'NR > 1 && NF { n++ } END { print n + 0 }' "$SORTIE/$NOM.tsv")
    echo "  $LIGNES lignes" >&2
    if [ "$LIGNES" -eq 0 ]; then
        echo "Extraction vide : $NOM" >&2
        exit 7
    fi
done
