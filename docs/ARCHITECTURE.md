# Architecture

> **Status:** Placeholder — Milestone 1 (Foundation)

## Pattern
Modular Monolith under `backend/app/Domain/{Identity,Organization,Employees,Scheduling,Attendance,Leave,Overtime,Reporting,Notifications,Audit}`.

## Stack
- **Backend:** PHP 8.3+, Laravel 13, Filament, Laravel Sanctum, Spatie Laravel Permission, Pest PHP
- **Database & Cache:** PostgreSQL 16 (UUID primary keys, UTC timestamps), Redis 7
- **Mobile:** Flutter (communicates exclusively via `/api/v1`)
- **Infrastructure:** Docker Compose (`nginx`, `app`, `queue`, `scheduler`, `postgres`, `redis`)
