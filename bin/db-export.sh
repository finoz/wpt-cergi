#!/usr/bin/env bash
#
# Esporta il database locale con gli URL gia sostituiti, pronto da importare su UAT o produzione.
# Il database locale NON viene modificato: WP-CLI scrive la versione con gli URL nuovi nel file.
# (search-replace gestisce i dati serializzati: non si rompono le opzioni e i campi ACF.)
#
# Uso:
#   bin/db-export.sh https://uat.cergi.it
#   bin/db-export.sh https://uat.cergi.it http://localhost:8086   # URL di partenza esplicito
#
# Output: dist-db/cergi-AAAAMMGG-HHMM.sql  (cartella ignorata da git)
#
# ATTENZIONE: il dump contiene anche gli utenti locali con le loro password. Dopo l'import
# cambia subito la password dell'admin (o ricrealo) e non committare mai il file.

set -euo pipefail

cd "$(dirname "$0")/.."

[ -f .env ] && { set -a; . ./.env; set +a; }

NEW_URL="${1:?Uso: bin/db-export.sh https://uat.cergi.it [url-locale]}"
OLD_URL="${2:-http://localhost:${WP_PORT:-8086}}"
NEW_URL="${NEW_URL%/}"
OLD_URL="${OLD_URL%/}"

mkdir -p dist-db
OUT="dist-db/cergi-$(date +%Y%m%d-%H%M).sql"

echo "Esporto: ${OLD_URL}  ->  ${NEW_URL}"

docker compose run --rm -T wpcli search-replace "${OLD_URL}" "${NEW_URL}" \
	--all-tables --skip-columns=guid --export > "${OUT}"

echo "Fatto: ${OUT} ($(du -h "${OUT}" | cut -f1))"
echo "Ricorda: password dell'admin da cambiare dopo l'import."
