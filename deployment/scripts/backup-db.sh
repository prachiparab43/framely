#!/usr/bin/env bash
set -euo pipefail

# Uses ~/.my.cnf (chmod 600) so database credentials are never hardcoded in scripts or CLI args.
# Example /root/.my.cnf:
#   [client]
#   user=framely_backup
#   password=YOUR_STRONG_BACKUP_PASSWORD
#   host=127.0.0.1

BACKUP_DIR="/var/backups/framely"
DB_NAME="social_media"
RETENTION_DAYS=14
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

mysqldump --single-transaction --routines --triggers --quick --no-tablespaces "${DB_NAME}" | gzip -9 > "${OUT_FILE}"
chmod 600 "${OUT_FILE}"

# Remove backups older than RETENTION_DAYS
find "${BACKUP_DIR}" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"${RETENTION_DAYS}" -delete

echo "Backup created: ${OUT_FILE}"
