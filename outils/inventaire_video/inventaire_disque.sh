#!/bin/sh
# Inventaire d'un dossier video : une ligne « nom<TAB>octets<TAB>mtime_epoch » par fichier.
# Lecture seule (find sans action) ; rien n'est ecrit sur l'hote inventorie.
# Meme format que le simulateur FIAB-07 (serveurnode/outils/simulation_liberation).
#
# Usage : inventaire_disque.sh /chemin/vers/lookatthis > ovh-lookatthis.tsv
#
# Contrat FIAB-13 (mandats-fiab-13-2026-12-14.md) :
#   - la racine est suivie si c'est un lien symbolique (find -P ne la suivait
#     pas : inventaire vide sans erreur) ; « racine_reelle=<chemin> » sur stderr ;
#   - TSV sur stdout ;
#   - code 2 : dossier introuvable ; code 3 : erreur de find (liste partielle) ;
#     code 4 : zero fichier (jamais un succes).
set -eu

DOSSIER=${1:?"dossier requis"}
[ -d "$DOSSIER" ] || { echo "Dossier introuvable : $DOSSIER" >&2; exit 2; }
RACINE=$(cd -P -- "$DOSSIER" && pwd -P) || { echo "Dossier inaccessible : $DOSSIER" >&2; exit 2; }
echo "racine_reelle=$RACINE" >&2

PRIORITE="nice -n 19"
if command -v ionice >/dev/null 2>&1; then
    PRIORITE="$PRIORITE ionice -c3"
fi

# Les codes de find et d'awk remontent par le descripteur 3 (sh POSIX n'a pas pipefail).
exec 5>&1
CODES=$(
    {
        {
            # shellcheck disable=SC2086
            $PRIORITE find "$RACINE/" -maxdepth 1 -type f -printf '%f\t%s\t%T@\n' && echo "find=0" >&3 || echo "find=$?" >&3
        } | awk '{ print } END { if (NR == 0) exit 4 }' >&5 && echo "awk=0" >&3 || echo "awk=$?" >&3
    } 3>&1
)
exec 5>&-

case "$CODES" in
    *awk=4*) echo "Aucun fichier dans $RACINE" >&2; exit 4 ;;
esac
case "$CODES" in
    *find=0*) ;;
    *) echo "Erreur de find dans $RACINE ($CODES) : inventaire partiel" >&2; exit 3 ;;
esac
case "$CODES" in
    *awk=0*) exit 0 ;;
    *) echo "Erreur d'ecriture de l'inventaire ($CODES)" >&2; exit 3 ;;
esac
