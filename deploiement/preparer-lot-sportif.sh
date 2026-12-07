#!/usr/bin/env bash
# Préparation locale uniquement ; ni connexion ni configuration d'installation.
set -Eeuo pipefail
umask 077

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
fichiers=(
  db/2026-12-05_publication_sportive.sql
  db/2026-12-05_penalites_officielles.sql
  outils/migrer_publication_sportive.php
  api/lib/migration_publication_sportive.php
  api/lib/penalites_officielles.php
)

cd "$ROOT_DIR"
for fichier in "${fichiers[@]}"; do
  [[ -f "$fichier" && ! -L "$fichier" ]] || {
    echo "Ressource canonique absente ou lien symbolique : $fichier" >&2
    exit 1
  }
done

# Le répertoire temporaire est privé. Ne jamais placer ce lot dans public_html.
base_temp=$(cd "${TMPDIR:-/tmp}" && pwd -P)
lot=$(mktemp -d "$base_temp/siteweb-migrations.XXXXXXXX")
termine=false
nettoyer() {
  if [[ "$termine" != true && "$lot" == "$base_temp"/siteweb-migrations.* && ! -L "$lot" ]]; then
    rm -rf -- "$lot"
  fi
}
trap nettoyer EXIT
for fichier in "${fichiers[@]}"; do
  mkdir -p "$lot/$(dirname "$fichier")"
  cp -- "$fichier" "$lot/$fichier"
done
git rev-parse HEAD > "$lot/REVISION"
if [[ -n "$(git status --porcelain -- "${fichiers[@]}")" ]]; then
  echo "Sources de migration modifiées localement ; les empreintes font foi." >> "$lot/REVISION"
fi
(cd "$lot"; sha256sum "${fichiers[@]}" REVISION > SHA256SUMS)
termine=true
printf 'Lot privé préparé : %s\n' "$lot"
echo "Aucun secret inclus. Vérifier SHA256SUMS après acheminement privé."
