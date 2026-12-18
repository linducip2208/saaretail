#!/usr/bin/env bash
# Restore backup terenkripsi ke database scratch/non-produksi dulu; verifikasi lalu cutover.
set -euo pipefail
BACKUP_FILE="${1:?backup file required}"
TARGET_DB="${2:?target database required}"
ENC_KEY_FILE="${BACKUP_KEY_FILE:?BACKUP_KEY_FILE required}"
openssl enc -d -aes-256-cbc -pbkdf2 -pass "file:${ENC_KEY_FILE}" -in "$BACKUP_FILE" \
  | gunzip | mysql --defaults-extra-file="${MYSQL_CNF_FILE:?MYSQL_CNF_FILE required}" "$TARGET_DB"
COUNT=$(mysql --defaults-extra-file="${MYSQL_CNF_FILE}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${TARGET_DB}'")
[ "$COUNT" -gt 0 ] || { echo "restore_failed: no tables" >&2; exit 1; }
echo "restore_ok db=${TARGET_DB} tables=${COUNT}"
