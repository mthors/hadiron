# Changelog

## Milestone 7 — Production Readiness, Security Hardening & Backup/Restore
- Added `storage:prune-expired` daily command and `config/hadiron.php` retention config
- Verified DomPDF hardening (`enable_remote = false`, `chroot`, escaped Blade output)
- Added `docker-compose.prod.yml`, non-root `Dockerfile.prod`, hardened `infrastructure/nginx/prod.conf`, and `.env.production.example`
- Added `/health` & `/api/v1/health` checks, `SecurityHeadersMiddleware`, `TrustProxies`, and `app:verify-production-config`
- Added encrypted `backup.sh`, `restore.sh`, and `deploy.sh` scripts
- Added `docs/DEPLOYMENT.md` and `docs/SECURITY.md`

## Milestone 6 — Attendance Dashboard, Reporting & Notifications
- Masked `basic_salary` in `AuditLog` for users without `view_employee_salary` and secured overtime evidence via signed URLs
- Implemented async XLSX/CSV/PDF `ReportExport` pipeline with Supervisor scoping and CSV formula neutralization
- Added Supervisor-scoped `AttendanceOverviewWidget` and `FlaggedAttendanceWidget`
- Implemented `PushNotificationChannel` (`FcmPushDriver` / `NullPushDriver`), notification API endpoints, and `attendance:check-incomplete` / `attendance:remind-upcoming-shifts` commands

## Milestone 5 — Leave Management, Overtime & Audit Logs
- Implemented Leave types, balances, requests, and two-stage/direct approval with self-approval prevention
- Implemented Overtime requests and GPS/selfie/nonce start/end punches with HR verification
- Implemented Attendance adjustments overlay and immutable `AuditLog` with sensitive-key redaction

## Milestone 4 (Backend Prep) — Mobile Discovery & Profile/Schedule Endpoints
- Added `GET /api/v1/server-info`, `GET /api/v1/employee/profile`, `GET /api/v1/employee/schedule`, and open overnight schedule resolution on `/api/v1/attendance/today`

## Milestone 3 — Scheduling, Attendance Engine & Core REST API v1
- Implemented `shifts`, `employee_schedules`, immutable `attendance_events`, `attendance_evidence`, and `attendance_records`
- Implemented Haversine geofencing, Redis single-use nonces, duplicate selfie SHA-256 check, impossible-travel check, and Filament resources

## Milestone 2 — Employee Management, Organization, Work Locations & Device Binding
- Implemented `departments`, `positions`, `work_locations`, `holidays`, `employees`, `employment_records`, and `employee_devices` (`max_active_devices = 1`)

## Milestone 1 — Foundation
- Created monorepo skeleton, Docker dev environment, Laravel 13, Filament, Sanctum, Spatie Permission (UUIDs), Pest, and Company Configuration
