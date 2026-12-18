#!/usr/bin/env bash
# Backup terenkripsi untuk satu database tenant/product (contoh; kredensial via option-file).
set -euo pipefail
DB_NAME="${1:?database name required}"
OUT_DIR="${2:-backups}"
ENC_KEY_FILE="${BACKUP_KEY_FILE:?BACKUP_KEY_FILE required}"
STAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$OUT_DIR"
mysqldump --single-transaction --routines --events --defaults-extra-file="${MYSQL_CNF_FILE:?MYSQL_CNF_FILE required}" "$DB_NAME" \
  | gzip | openssl enc -aes-256-cbc -salt -pbkdf2 -pass "file:${ENC_KEY_FILE}" -out "${OUT_DIR}/${DB_NAME}_${STAMP}.sql.gz.enc"
echo "backup_ok ${OUT_DIR}/${DB_NAME}_${STAMP}.sql.gz.enc"
