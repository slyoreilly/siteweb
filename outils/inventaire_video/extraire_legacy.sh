#!/bin/sh
# Produit videos.tsv, matchs.tsv, ligues.tsv et saisons.tsv a partir de
# extraction_legacy.sql. Lecture seule : transaction READ ONLY, SELECT seulement.
#
# Usage : extraire_legacy.sh BASE DOSSIER_SORTIE [FICHIER_IDENTIFIANTS]
#   FICHIER_IDENTIFIANTS : fichier option MySQL ([client] user/password/host),
#   par defaut ~/.my.cnf. Ne jamais passer de mot de passe en ligne de commande.
set -eu

BASE=${1:?"base Legacy requise"}
SORTIE=${2:?"dossier de sortie requis"}
IDENTIFIANTS=${3:-"$HOME/.my.cnf"}
SQL="$(dirname "$0")/extraction_legacy.sql"

[ -r "$IDENTIFIANTS" ] || { echo "Fichier d'identifiants illisible : $IDENTIFIANTS" >&2; exit 2; }
mkdir -p "$SORTIE"

for NOM in videos matchs ligues saisons; do
    REQUETE=$(awk -v nom="$NOM" '
        /^-- @extraction / { actif = ($3 == nom); next }
        actif && !/^--/ { print }' "$SQL")
    [ -n "$REQUETE" ] || { echo "Section absente : $NOM" >&2; exit 3; }
    echo "Extraction $NOM ..." >&2
    mysql --defaults-extra-file="$IDENTIFIANTS" --batch --quick \
          --init-command="SET SESSION TRANSACTION READ ONLY" \
          "$BASE" -e "$REQUETE" > "$SORTIE/$NOM.tsv"
    echo "  $(($(wc -l < "$SORTIE/$NOM.tsv") - 1)) lignes" >&2
done
