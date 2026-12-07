#!/usr/bin/env bash

set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"

mode_simulation="false"
if [[ "${1:-}" == "--dry-run" ]]; then
  mode_simulation="true"
fi

echo ""
echo "=== DEPLOIEMENT PROD ==="

COMMIT=$(git -C "${ROOT_DIR}" rev-parse --short HEAD)
BRANCH=$(git -C "${ROOT_DIR}" rev-parse --abbrev-ref HEAD)

echo "Commit : $COMMIT"
echo "Branche : $BRANCH"

if [[ "$mode_simulation" == "true" ]]; then
  echo "Simulation locale : aucun transfert, smoke réseau, rapport distant ou historique."
  bash "${SCRIPT_DIR}/scriptTransfert.sh" --dry-run
  echo "Puis, en livraison réelle : smoke tests, rapport et historique après succès seulement."
  exit 0
fi

echo ""
# FTPS ne peut pas exécuter les migrations. Cette confirmation administrative
# reste nécessaire tant qu'aucun canal SQL automatisé n'est raccordé.
echo "Prérequis : sauvegarde cohérente restaurée et schéma sportif v1/v2 vérifié sur la cible."
echo "Voir base_documentaire/publication_sportive_migrations.md avant le transfert."
read -p "Confirmez-vous ces prérequis et le transfert PROD ? (oui/non) : " REP

[[ "$REP" == "oui" ]] || exit 0

echo ""
echo "1/4 Transfert"

if [[ "$mode_simulation" == "true" ]]; then
  "${SCRIPT_DIR}/scriptTransfert.sh" --dry-run
else
  "${SCRIPT_DIR}/scriptTransfert.sh"
fi

echo ""
echo "2/4 Smoke tests"

"${SCRIPT_DIR}/smoke-tests.sh"

echo ""
echo "3/4 Rapport"

echo ""
echo "Version :"
curl -s https://syncstats.com/.deploy-version.json

echo ""

echo "Verifier rapidement :"

echo "https://syncstats.com"
echo "https://syncstats.com/admin"
echo "https://syncstats.com/api"

echo ""
echo "4/4 Historique"

if [[ "$mode_simulation" == "false" ]]; then
  echo "$(date -u) $COMMIT SUCCESS" >> "${SCRIPT_DIR}/deploy-history.log"
fi

echo ""
echo "DEPLOIEMENT TERMINE"
