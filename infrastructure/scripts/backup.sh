#!/usr/bin/env bash
set -euo pipefail

: "${BACKUP_ENCRYPTION_PASSPHRASE:?BACKUP_ENCRYPTION_PASSPHRASE must be set}"

COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.prod.yml}"
BACKUP_DIR="${BACKUP_DIR:-./infrastructure/backups}"
DB_NAME="${DB_DATABASE:-hadiron}"
DB_USER="${DB_USERNAME:-hadiron}"

RETENTION_DAILY="${RETENTION_DAILY:-7}"
RETENTION_WEEKLY="${RETENTION_WEEKLY:-4}"
RETENTION_MONTHLY="${RETENTION_MONTHLY:-6}"

TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
DAY_OF_WEEK="$(date -u +%u)"
DAY_OF_MONTH="$(date -u +%d)"

if [[ "$DAY_OF_MONTH" == "01" ]]; then
    TIER="monthly"
    KEEP_COUNT="$RETENTION_MONTHLY"
elif [[ "$DAY_OF_WEEK" == "7" ]]; then
    TIER="weekly"
    KEEP_COUNT="$RETENTION_WEEKLY"
else
    TIER="daily"
    KEEP_COUNT="$RETENTION_DAILY"
fi

TARGET_DIR="${BACKUP_DIR}/${TIER}"
mkdir -p "$TARGET_DIR"

WORK_DIR="$(mktemp -d)"
trap 'rm -rf "$WORK_DIR"' EXIT

echo "[backup] Dumping PostgreSQL database (${DB_NAME})..."
docker compose -f "$COMPOSE_FILE" exec -T postgres \
    pg_dump -U "$DB_USER" -d "$DB_NAME" -Fc > "${WORK_DIR}/database.dump"

echo "[backup] Archiving private storage..."
docker compose -f "$COMPOSE_FILE" exec -T app \
    tar -czf - -C /var/www/html/storage/app/private . > "${WORK_DIR}/private_storage.tar.gz"

(
    cd "$WORK_DIR"
    sha256sum database.dump private_storage.tar.gz > SHA256SUMS
    tar -czf bundle.tar.gz database.dump private_storage.tar.gz SHA256SUMS
)

ARCHIVE_PATH="${TARGET_DIR}/hadiron_${TIER}_${TIMESTAMP}.tar.gz.enc"

echo "[backup] Encrypting archive to ${ARCHIVE_PATH}..."
openssl enc -aes-256-cbc -pbkdf2 -salt \
    -in "${WORK_DIR}/bundle.tar.gz" \
    -out "$ARCHIVE_PATH" \
    -pass env:BACKUP_ENCRYPTION_PASSPHRASE

sha256sum "$ARCHIVE_PATH" > "${ARCHIVE_PATH}.sha256"

# Optional off-site upload hook:
# rclone copy "$ARCHIVE_PATH" "s3:hadiron-backups/${TIER}/" --transfers 2
# rclone copy "${ARCHIVE_PATH}.sha256" "s3:hadiron-backups/${TIER}/"

echo "[backup] Applying retention rotation (${TIER}: keep ${KEEP_COUNT})..."
mapfile -t EXISTING_FILES < <(ls -1t "${TARGET_DIR}"/hadiron_"${TIER}"_*.tar.gz.enc 2>/dev/null || true)
if (( ${#EXISTING_FILES[@]} > KEEP_COUNT )); then
    for OLD_FILE in "${EXISTING_FILES[@]:KEEP_COUNT}"; do
        rm -f "$OLD_FILE" "${OLD_FILE}.sha256"
    done
fi

echo "[backup] Completed: ${ARCHIVE_PATH}"
