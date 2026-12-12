#!/bin/sh
# Inventaire d'un dossier video : une ligne « nom<TAB>octets<TAB>mtime_epoch » par fichier.
# Lecture seule (find sans action). Meme format que le simulateur FIAB-07
# (serveurnode/outils/simulation_liberation). Lancer hors tournoi.
#
# Usage : inventaire_disque.sh /chemin/vers/lookatthis > sidney-lookatthis.tsv
set -eu

DOSSIER=${1:?"dossier requis"}
[ -d "$DOSSIER" ] || { echo "Dossier introuvable : $DOSSIER" >&2; exit 2; }

PRIORITE="nice -n 19"
if command -v ionice >/dev/null 2>&1; then
    PRIORITE="$PRIORITE ionice -c3"
fi
# shellcheck disable=SC2086
exec $PRIORITE find "$DOSSIER" -maxdepth 1 -type f -printf '%f\t%s\t%T@\n'
