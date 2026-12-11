# Changelog

All notable changes to ASAB SOFT Smart Factory ERP. Format based on [Keep a Changelog](https://keepachangelog.com/).

## [1.0.0-phase02] — 2026-12-10

### Added — PH02-01 Commercial licensing (platform)
- Factory legal/commercial data (city, contact person/phone/email), licence type (trial/standard/professional/enterprise/custom), start/end dates, max users, enabled modules.
- Statuses trial / active / suspended / expired / inactive; *effective* status derived from the end date; reason required for suspend/deactivate; renew; days remaining; filters and real statistics; immutable `tenant_license_events` log.
- Backend enforcement: `ResolveTenant` blocks non-operational factories with an explanatory page (no data is deleted); `module:` middleware and `Gate::before` block unlicensed modules; user limit enforced on invite and reactivation.
- `erp:licenses:expire` (scheduled daily 00:15). No prices, no payment gateway.
- Phase 01 factories (all licence columns NULL) stay active, unlimited, with every module.

### Added — PH02-02 Organization & technical structure (F12)
- Org units (directorate/department/section/unit) with manager, job titles, positions with reporting lines and responsibilities; interactive org chart (expand/collapse/search); cycle prevention (`PreventsCycles`).
- Facility hierarchy branch → site → building → hall → production line → work center → station with enforced type order and technical owner; technical documents/SOPs with versions and attachments.
- Common lifecycle on every entity: list/search/filter, create, show, edit, activate/deactivate, archive (soft delete), restore, change history, confirm dialogs.

### Added — PH02-03 HR (F04)
- Employee file; Employee ≠ User (link existing member or invite new user); photo and documents.
- Contracts (renewal, attachments, expiry alerts); basic salary, allowances, deductions behind `salary.*` / `contracts.*` sensitive permissions; salary values masked in the audit viewer.
- Attendance (in/out, late with grace, early leave, absent, overtime, incomplete, on leave), overnight shifts, work days, breaks, assignments, roster, daily/monthly views, immutable corrections, report + CSV export, self-service clock. `device_ref` prepared for biometric devices — **no device integration**.
- Leaves: types, balances, request/approve/reject (reason)/cancel, overlap and balance checks (incl. pending), history, calendar, manager approval limited to own reports.

### Added — PH02-04 Correspondence & archive (F05)
- Nine types, per-factory unique reference numbers (`document_sequences`, row lock), full workflow draft → registered → assigned → received → in_progress → awaiting_reply → replied → closed → archived, assignment to unit/employee, receipt proof, reassignment, replies, links, overdue view, timeline, print, CSV export.
- Confidentiality normal / internal / confidential / top secret enforced in list, show, search, export, print, attachments and assignments (`CorrespondenceAccess`).
- Private attachments (`AttachmentService`): size/MIME/extension validation, executable blocking, SHA-256, controller download with identity/factory/permission/confidentiality checks.

### Added — PH02-05/06/07
- Permission groups per module; `sensitive_permissions`; new role templates hr_manager, department_manager, correspondence_officer, employee; `admin` template is now `*-sensitive`.
- `RoleTemplateSynchronizer` + `erp:sync-role-templates`: idempotent; grants existing roles only never-offered **non-sensitive** permissions (tracked in `tenant_permission_rollouts`), so permissions removed by a factory are not re-added.
- UI: 9-group sidebar, locked/upcoming items (no fake screens), breadcrumbs, toasts, confirm modal, empty/loading states.
- `Phase02DemoSeeder` (idempotent) + accounts hr@aluminum.test, corr@aluminum.test, hr@foods.test; `erp:demo:reset-passwords`.
- 95 new tests (212 total, 1221 assertions).

### Changed
- Suspending/deactivating a factory now requires a reason.
- Demo settings read through `config('erp.demo.*')` (works with `config:cache`); production seeding requires `ERP_SEED_DEMO=true` and a strong `ERP_DEMO_PASSWORD`.
- **Dev dependency:** `laravel/pint` pinned to `v1.30.4` (`^1.24 <1.30.5`) and `config.platform.php = 8.2.0`. Reason: the Phase 01 lock had Pint v1.32.3 which requires PHP ≥ 8.3, so `composer install` failed on PHP 8.2 although the project declares `^8.2`. Only Pint changed in `composer.lock`; no runtime package changed. `package-lock.json` unchanged.
- CI matrix PHP 8.2/8.3; added upgrade-path job (Phase 01 → current on MySQL without fresh) and an audit job.

### Fixed
- `TranslationCoverageTest` skipped every string ending with "." (Phase 01 test bug) — now only dynamic prefixes are skipped.

### Database
- 4 new migrations (`2026_12_10_000100…000400`); no Phase 01 migration was modified.

## [1.0.0-phase01] — 2026-12-09

### Added — Phase 01: Foundation & Tenancy (F15)
- Laravel 12 project (framework v12.69.3, skeleton v12.12.2), PHP 8.2+.
- Multi-tenant core: `tenants`, `memberships`, path-based factory resolution (`/f/{slug}`), strict fail-closed `TenantScope`, `BelongsToTenant` trait (auto `tenant_id`, cross-tenant write guard), per-request context reset.
- Database-level isolation: composite `(tenant_id, id)` foreign keys on `membership_role`.
- Authentication: login (throttled), logout, self-service signup creating user + factory, password reset (no account enumeration), email verification, account deactivation.
- RBAC: permission catalog in `config/erp.php`, per-factory roles (locked owner, admin, manager, viewer + custom), policies for memberships, roles and tenants, `Gate::before` bound to the current factory.
- Member management: invite (set-password link for new users), edit roles/title, suspend/reactivate, remove, search/filter; owner and self protections.
- Factory settings: profile + regional preferences (locale, timezone, currency, date format, fiscal year start, week start).
- Append-only audit log (auth events + model changes with old/new values, secrets redacted) with per-factory viewer and filters.
- Platform operator area: create/edit/suspend factories.
- Bilingual UI (Arabic RTL default, English LTR), light/dark/system theme without flash, responsive shell, factory switcher, custom bilingual error pages (403/404/419/429/500/503), security headers.
- Demo seed: two isolated factories (Modern Aluminum, United Foods), platform operator, a consultant in both factories.
- 117 automated tests (463 assertions), Pint, GitHub Actions CI (PHP 8.3/8.4 × SQLite/MySQL 8.0).

### Removed
- `laravel/sail`, `laravel/pail` dev dependencies from the default skeleton.
