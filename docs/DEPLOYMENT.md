# Production Deployment Guide

This guide covers deploying Hadiron on a Linux VPS using Docker (or Podman) with PostgreSQL 16, Redis 7, Nginx, and Let's Encrypt TLS.

## 1. Host Prerequisites & Firewall

1. Install Docker Engine + Docker Compose v2 (or Podman with `podman-compose` / Docker socket).
2. Configure the host firewall to allow only SSH (22), HTTP (80), and HTTPS (443):
   ```bash
   # UFW (Ubuntu/Debian)
   sudo ufw allow 22/tcp
   sudo ufw allow 80/tcp
   sudo ufw allow 443/tcp
   sudo ufw enable

   # firewalld (RHEL/Fedora)
   sudo firewall-cmd --permanent --add-service=ssh
   sudo firewall-cmd --permanent --add-service=http
   sudo firewall-cmd --permanent --add-service=https
   sudo firewall-cmd --reload
   ```
   PostgreSQL (`5432`) and Redis (`6379`) are **not** published in `docker-compose.prod.yml` and remain isolated on the internal Docker network.

## 2. Environment Configuration

1. Copy `.env.production.example` to `.env.production`:
   ```bash
   cp .env.production.example .env.production
   ```
2. Generate a strong `APP_KEY`, `DB_PASSWORD`, `REDIS_PASSWORD`, and `BACKUP_ENCRYPTION_PASSPHRASE`:
   ```bash
   openssl rand -base64 32
   ```
3. Set `APP_URL=https://your-domain.example`, `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`.

## 3. TLS Certificates (Let's Encrypt / Certbot)

1. Obtain initial certificates before starting HTTPS, or mount `/var/www/certbot` for HTTP-01 challenge:
   ```bash
   sudo certbot certonly --standalone -d your-domain.example
   sudo ln -s /etc/letsencrypt/live/your-domain.example /etc/letsencrypt/live/hadiron
   ```
2. Set up Certbot renewal with a reload hook for `hadiron_prod_nginx`.

## 4. Initial Boot & First Admin User

1. Build and start the production stack:
   ```bash
   docker compose -f docker-compose.prod.yml up -d --build
   ```
2. Run migrations and seeders:
   ```bash
   docker compose -f docker-compose.prod.yml exec app php artisan migrate --force
   docker compose -f docker-compose.prod.yml exec app php artisan db:seed --class=RolesAndPermissionsSeeder --force
   docker compose -f docker-compose.prod.yml exec app php artisan db:seed --class=LeaveTypesSeeder --force
   ```
3. Create the initial Company Administrator user via `php artisan tinker`:
   ```php
   $user = App\Models\User::create([
       'name' => 'Admin',
       'email' => 'admin@your-domain.example',
       'password' => Illuminate\Support\Facades\Hash::make('STRONG_PASSWORD'),
       'status' => 'active',
   ]);
   $user->assignRole('Company Administrator');
   ```
4. Verify production configuration and health:
   ```bash
   docker compose -f docker-compose.prod.yml exec app php artisan app:verify-production-config
   curl -fsS https://your-domain.example/health
   ```

## 5. Automated Backups & Restore Testing

1. Store `BACKUP_ENCRYPTION_PASSPHRASE` securely (e.g., `/etc/hadiron/backup.env` with `chmod 600`).
2. Schedule daily encrypted backups via cron (02:00 UTC):
   ```cron
   0 2 * * * root set -a; . /etc/hadiron/backup.env; set +a; /opt/hadiron/infrastructure/scripts/backup.sh >> /var/log/hadiron-backup.log 2>&1
   ```
   Retention defaults: **7 daily**, **4 weekly**, **6 monthly** archives.
3. **Restore Test Procedure** (run quarterly on a staging host):
   ```bash
   BACKUP_ENCRYPTION_PASSPHRASE="..." ./infrastructure/scripts/restore.sh /path/to/hadiron_daily_YYYYMMDDTHHMMSSZ.tar.gz.enc
   ```

## 6. Release Upgrades & Rollback

- **Upgrade:** Run `./infrastructure/scripts/deploy.sh` (enters maintenance mode, builds/starts containers, runs `migrate --force`, rebuilds caches, restarts queues, verifies config, exits maintenance mode, and checks `/health`).
- **Rollback:** Check out the previous release tag, run `docker compose -f docker-compose.prod.yml up -d --build`, restore the pre-upgrade database backup if a destructive migration ran, and run `php artisan queue:restart`.

## 7. Free Demo Deployment (Render + Neon + Upstash)

For a portfolio showcase or free demo, deploy the single-container image on **Render** (Docker Web Service) paired with **Neon** (PostgreSQL) and **Upstash** (Redis):

1. **Render Web Service (Docker):**
   - Dockerfile path: `infrastructure/docker/render/Dockerfile`
   - Docker build context: `.` (repository root)
   - Health check path: `/health`
2. **Environment Variables on Render:**
   ```env
   APP_NAME=Hadiron
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:YOUR_GENERATED_KEY
   APP_URL=https://your-service.onrender.com
   APP_TIMEZONE=UTC
   HADIRON_DEMO_MODE=true

   DB_CONNECTION=pgsql
   DB_HOST=your-neon-host.neon.tech
   DB_PORT=5432
   DB_DATABASE=neondb
   DB_USERNAME=neondb_owner
   DB_PASSWORD=YOUR_NEON_PASSWORD
   DB_SSLMODE=require

   REDIS_CLIENT=phpredis
   REDIS_URL=rediss://default:YOUR_UPSTASH_TOKEN@your-upstash-host.upstash.io:6379
   REDIS_SCHEME=tls

   SESSION_DRIVER=redis
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=redis
   QUEUE_CONNECTION=sync
   ```
   > **Note:** Render's free tier has an ephemeral disk and no separate background worker process. Setting `HADIRON_DEMO_MODE=true` automatically runs `DemoSeeder` on startup to regenerate placeholder demo selfies, and `QUEUE_CONNECTION=sync` executes exports and notifications inline.
