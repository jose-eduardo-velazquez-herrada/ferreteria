#!/usr/bin/env bash

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"

if [[ $# -lt 1 ]]; then
    echo "Uso: $0 <ruta_al_archivo_backup.sql>"
    exit 1
fi

BACKUP_FILE="$1"

if [[ ! -f "$BACKUP_FILE" && -f "$PROJECT_ROOT/$BACKUP_FILE" ]]; then
    BACKUP_FILE="$PROJECT_ROOT/$BACKUP_FILE"
fi

if [[ ! -f "$BACKUP_FILE" || ! -s "$BACKUP_FILE" ]]; then
    echo "[ERROR] Archivo no encontrado o vacio: $BACKUP_FILE"
    exit 1
fi

read -r -p "Restaurar 'ferreteria' desde '$BACKUP_FILE'? (s/N): " CONFIRMACION

if [[ ! "$CONFIRMACION" =~ ^[sS]$ ]]; then
    echo "[CANCELADO]"
    exit 0
fi

read -r -p "Usuario MySQL [root]: " DB_ADMIN
DB_ADMIN=${DB_ADMIN:-root}

mysql -u "$DB_ADMIN" -p --host=127.0.0.1 --port=3306 < "$BACKUP_FILE"

echo "[OK]"