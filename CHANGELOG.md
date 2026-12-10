# Changelog

All notable changes to ASAB SOFT Smart Factory ERP. Format based on [Keep a Changelog](https://keepachangelog.com/).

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
