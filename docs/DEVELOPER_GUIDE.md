# Developer Guide — ASAB SOFT Smart Factory ERP

## 1. Tenancy model

- One database, every factory-owned table has `tenant_id`.
- Requests to factory pages use `/f/{tenant-slug}/...` and the `tenant` middleware (`ResolveTenant`):
  1. loads the tenant by slug, 2. requires an **active membership** (else **404**), 3. requires the tenant to be active (else 403),
  4. sets `TenantContext`, sets `URL::defaults(['tenant' => slug])`, removes the `tenant` route parameter.
- `ResolveTenant` is registered in the middleware priority list **before** `SubstituteBindings`, so implicit route-model binding of tenant models is already scoped: an id from another factory resolves to 404.
- `TenantScope` is **fail-closed**: with no context, queries return no rows. Use `Model::withoutTenancy()` only in platform/console code.
- `BelongsToTenant` fills `tenant_id` on create and throws `MissingTenantException` when writing a row for another factory or changing `tenant_id`.
- Background jobs/console: wrap work in `app(TenantContext::class)->run($tenant, fn () => ...)`.

### Adding a tenant-owned table (checklist)
```php
$table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
$table->unique(['tenant_id', 'id']);            // parent key for composite FKs
// child referencing a same-tenant parent:
$table->foreign(['tenant_id', 'parent_id'])->references(['tenant_id', 'id'])->on('parents');
```
Model: `use BelongsToTenant, Auditable;` — add an isolation test (404 cross-tenant binding + listing).

## 2. Authorization

- Permissions: `config/erp.php` → `permissions` (group => keys). Labels: `lang/{ar,en}/permissions.php` + `permission_groups.php` (a unit test enforces labels exist).
- Any catalog key is a Gate ability: `Gate::authorize('members.invite')`, `@can('audit.view')`. `Gate::before` resolves it from the user's membership **in the current factory**; without a factory context it is denied.
- Model rules live in Policies (`MembershipPolicy`, `RolePolicy`, `TenantPolicy`) and always check `sameTenant()`.
- Owners (`memberships.is_owner`) implicitly hold all permissions; the `owner` role is a locked system role.

## 3. Audit

- `Auditable` trait logs `<name>.created|updated|deleted` with old/new values; hidden attributes and passwords/tokens are never written.
- Custom events: `app(AuditLogger::class)->log('module.event', $model, $old, $new, $meta)`.
- `audit_logs` rows are immutable (model refuses update/delete). Add Arabic/English labels in `lang/*/audit.php`.

## 4. UI conventions

- Layout components: `<x-layouts.app>` (authenticated) and `<x-layouts.guest>`.
- Use logical Tailwind utilities (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`, `text-start`) so RTL/LTR work without duplication; use `rtl:` only for transforms/icons.
- Dark mode: class strategy (`dark:`). The theme is applied in `<head>` before paint.
- Every UI string goes through `__()` and must exist in `lang/ar.json` — `TranslationCoverageTest` fails otherwise.
- Forms: `x-input`, `x-select`; buttons: `.btn .btn-primary|secondary|ghost|danger`; cards: `.card`.

## 5. Local mail

`MAIL_MAILER=log` → reset/verification links are written to `storage/logs/laravel.log`.

## 6. Deployment notes (preliminary — full CloudPanel guide is Phase 08)

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force            # syncs permission catalog; demo data skipped in production
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, real SMTP, `ERP_ALLOW_REGISTRATION` as required, HTTPS (HSTS header is sent on secure requests).
After adding new permissions in a release, run `php artisan db:seed --force` (idempotent) so the `permissions` table is synced.
Queue worker (for future mail/jobs): `php artisan queue:work --tries=3`.

> Note: new permission keys are granted automatically to owners (implicit), but existing factories' `admin` roles keep their stored permission set. When a later phase adds permissions, ship a migration or command that grants them to the intended existing roles.
