# Security Architecture & Controls

Hadiron enforces defense-in-depth across database schema, application domain logic, API endpoints, and infrastructure.

## 1. Identity, RBAC & Data Access
- **UUID Primary Keys:** All domain tables (`users`, `companies`, `employees`, `roles`, `permissions`, `attendance_events`, `leave_requests`, `overtime_requests`, `audit_logs`, `report_exports`, `notifications`) use UUID primary keys to prevent sequential ID enumeration.
- **Role-Based Access Control (Spatie Permission):** Five V1 roles (`System Administrator`, `Company Administrator`, `HR Administrator`, `Supervisor`, `Employee`) with Laravel Policies registered in `AppServiceProvider`.
- **Supervisor Scoping:** `Supervisor` access to employees, schedules, attendance records, leave requests, overtime requests, dashboard widgets, and report exports is strictly scoped to direct reports and employees in departments they supervise.
- **Salary Privacy:** `EmploymentRecord::$hidden` excludes `basic_salary` from serialization. Viewing/editing `basic_salary` requires explicit `view_employee_salary` / `manage_employee_salary` permissions (withheld from `System Administrator` and `Supervisor`). `AuditLog::maskValuesFor()` masks `basic_salary` as `"[RESTRICTED]"` for users lacking `view_employee_salary`.
- **Self-Approval Prevention:** `ReviewLeaveRequestAction`, `ReviewOvertimeRequestAction`, `VerifyOvertimeRecordAction`, and `ReviewAttendanceAdjustmentAction` forbid users from approving or verifying their own requests.

## 2. Device Binding & Authentication
- **Single Active Device (`max_active_devices = 1`):** Enforced both in `RegisterDeviceAction` / `ApproveDeviceAction` and by a PostgreSQL partial unique index (`employee_devices_one_active_per_employee_idx`).
- **Inactive Account Lockout:** Inactive/suspended/terminated users are blocked from Filament (`User::canAccessPanel()`), login (`/api/v1/auth/login`), and existing Sanctum tokens (`Sanctum::authenticateAccessTokensUsing()`). `DeactivateEmployeeAction` revokes all Sanctum tokens and active devices immediately.
- **Rate Limiting:** `/api/v1/auth/login` is throttled at 5 req/min per IP+identifier; `/api/v1/attendance/clock-in`, `clock-out`, and overtime `start`/`end` are throttled at 10 req/min per user; `/api/v1/server-info` is throttled at 30 req/min per IP.

## 3. Attendance & Overtime Integrity
- **Immutable Event Log:** `attendance_events` has no `updated_at` and is never silently overwritten or deleted. Approved `attendance_adjustments` are applied as deterministic overlays in `RecalculateAttendanceRecordAction`.
- **Authoritative Server Timestamps:** `server_recorded_at` uses server UTC time (`now()`); `client_captured_at` is diagnostic only.
- **Anti-Replay & Anti-Spoofing:**
  - Single-use Redis `challenge_nonce` (120s TTL, consumed via atomic `DEL`).
  - Duplicate selfie SHA-256 checksum rejection per employee.
  - Mock location flag (`is_mock_location`) rejection.
  - Impossible-travel speed check (>120 km/h) against prior accepted coordinates.
  - Conservative geofence math (`distance + gps_accuracy_meters <= geofence_radius_meters`) with optional `ACCEPTED_FLAGGED` indoor fallback.

## 4. Private Storage, Exports & Hardening
- **Private Disk & Signed URLs:** Selfies, leave attachments, overtime evidence, and report exports are stored on the `private` disk (`storage/app/private`). Access is granted only via temporary signed URLs guarded by Policies (`AttendanceEvidencePolicy`, `LeaveRequestPolicy`, `OvertimeRequestPolicy`, `ReportExportPolicy`) and `auth`/`auth:sanctum` middleware.
- **CSV/XLSX Formula Injection Protection:** `GenerateReportExportJob::neutralizeFormula()` prefixes string cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with `'`.
- **DomPDF Hardening:** `enable_remote` is `false`, `chroot` is restricted to `base_path()`, and Blade templates use `{{ }}` auto-escaping exclusively.
- **Audit Logs & Redaction:** `AuditLoggerService` recursively redacts `password`, `password_confirmation`, `token`, `access_token`, `secret`, `selfie`, `challenge_nonce`, and `storage_path` before persisting immutable `audit_logs`.
- **Infrastructure & Backups:** Production PostgreSQL and Redis are not exposed to the host; Nginx enforces HTTPS, HSTS, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `client_max_body_size 2M`, and `server_tokens off`. Backups are encrypted with AES-256-CBC + PBKDF2 (`openssl enc`).
