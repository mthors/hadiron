#!/usr/bin/env bash
set -euo pipefail

if [[ $# -lt 1 ]]; then
    echo "Usage: $0 <path-to-encrypted-backup.tar.gz.enc>" >&2
    exit 1
fi

BACKUP_FILE="$1"
if [[ ! -f "$BACKUP_FILE" ]]; then
    echo "Backup file not found: $BACKUP_FILE" >&2
    exit 1
fi

: "${BACKUP_ENCRYPTION_PASSPHRASE:?BACKUP_ENCRYPTION_PASSPHRASE must be set}"

COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.prod.yml}"
DB_NAME="${DB_DATABASE:-hadiron}"
DB_USER="${DB_USERNAME:-hadiron}"

if [[ -f "${BACKUP_FILE}.sha256" ]]; then
    echo "[restore] Verifying outer archive checksum..."
    sha256sum -c "${BACKUP_FILE}.sha256"
fi

WORK_DIR="$(mktemp -d)"
trap 'rm -rf "$WORK_DIR"' EXIT

echo "[restore] Decrypting archive..."
openssl enc -d -aes-256-cbc -pbkdf2 \
    -in "$BACKUP_FILE" \
    -out "${WORK_DIR}/bundle.tar.gz" \
    -pass env:BACKUP_ENCRYPTION_PASSPHRASE

tar -xzf "${WORK_DIR}/bundle.tar.gz" -C "$WORK_DIR"

echo "[restore] Verifying inner payload checksums..."
(
    cd "$WORK_DIR"
    sha256sum -c SHA256SUMS
)

echo "[restore] Restoring PostgreSQL database (${DB_NAME})..."
docker compose -f "$COMPOSE_FILE" exec -T postgres \
    pg_restore -U "$DB_USER" -d "$DB_NAME" --clean --if-exists --no-owner < "${WORK_DIR}/database.dump"

echo "[restore] Restoring private storage..."
docker compose -f "$COMPOSE_FILE" exec -T app \
    tar -xzf - -C /var/www/html/storage/app/private < "${WORK_DIR}/private_storage.tar.gz"

echo "[restore] Completed successfully."
