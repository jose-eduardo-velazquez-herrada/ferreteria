#!/usr/bin/env bash

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
CNF_FILE="$PROJECT_ROOT/config/mysql-backup.cnf"
BACKUP_DIR="$PROJECT_ROOT/backups"

DB_NAME="ferreteria"
TIMESTAMP="$(date +"%Y%m%d_%H%M%S")"
BACKUP_FILE="$BACKUP_DIR/${DB_NAME}_backup_${TIMESTAMP}.sql"
TMP_FILE="${BACKUP_FILE}.tmp"

mkdir -p "$BACKUP_DIR"

if [[ ! -f "$CNF_FILE" ]]; then
    echo "[ERROR] No se encontro el archivo de configuracion: $CNF_FILE"
    exit 1
fi

trap 'rm -f "$TMP_FILE"' EXIT

mysqldump --defaults-extra-file="$CNF_FILE" \
    --single-transaction \
    --skip-lock-tables \
    --no-tablespaces \
    --routines \
    --triggers \
    --events \
    --hex-blob \
    --databases "$DB_NAME" > "$TMP_FILE"

if [[ ! -s "$TMP_FILE" ]]; then
    echo "[ERROR] El respaldo generado esta vacio."
    exit 1
fi

mv "$TMP_FILE" "$BACKUP_FILE"
trap - EXIT

echo "[OK] $BACKUP_FILE"