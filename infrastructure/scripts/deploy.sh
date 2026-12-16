#!/usr/bin/env bash
set -euo pipefail

COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.prod.yml}"
HEALTH_URL="${HEALTH_URL:-https://127.0.0.1/health}"

echo "[deploy] Entering maintenance mode..."
docker compose -f "$COMPOSE_FILE" exec -T app php artisan down --retry=60 || true

echo "[deploy] Building and starting updated containers..."
docker compose -f "$COMPOSE_FILE" build --pull
docker compose -f "$COMPOSE_FILE" up -d

echo "[deploy] Running database migrations..."
docker compose -f "$COMPOSE_FILE" exec -T app php artisan migrate --force --no-interaction

echo "[deploy] Rebuilding Laravel caches..."
docker compose -f "$COMPOSE_FILE" exec -T app php artisan optimize:clear
docker compose -f "$COMPOSE_FILE" exec -T app php artisan config:cache
docker compose -f "$COMPOSE_FILE" exec -T app php artisan route:cache
docker compose -f "$COMPOSE_FILE" exec -T app php artisan view:cache

echo "[deploy] Restarting queue workers..."
docker compose -f "$COMPOSE_FILE" exec -T app php artisan queue:restart

echo "[deploy] Verifying production configuration..."
docker compose -f "$COMPOSE_FILE" exec -T app php artisan app:verify-production-config

echo "[deploy] Exiting maintenance mode..."
docker compose -f "$COMPOSE_FILE" exec -T app php artisan up

echo "[deploy] Checking health endpoint (${HEALTH_URL})..."
curl -fsSk "$HEALTH_URL"
echo ""
echo "[deploy] Deployment completed successfully."
