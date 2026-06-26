# SaaS Project Status

Last crosscheck: 2026-06-26

This document is the execution source of truth. Every completed change must update
its item and tests. Work continues from the highest unfinished priority without
requiring the product owner to repeat earlier requirements.

Status legend: `[DONE]`, `[PARTIAL]`, `[BLOCKED]`, `[TODO]`.

## P0 - Required before public domain go-live

- `[DONE]` Laravel 12 platform foundation runs with PHP 8.3.
- `[DONE]` Central authentication, administrator creation, permissions, and throttled login.
- `[DONE]` Verified host-based tenant resolution; unknown/inactive tenant fails closed.
- `[DONE]` Central SQLite online backup with integrity check, row counts, SHA-256, and mode 0600.
- `[DONE]` Guarded Central migration tooling: dry-run, distinct target, empty-target gate,
  exact database confirmation, transaction rollback, and row-count verification.
- `[DONE]` Production readiness command: `php8.3 artisan saas:production-readiness`.
- `[DONE]` Read-only Apache vhost collision/baseline gate.
- `[BLOCKED]` Existing Apache baseline is invalid because the enabled
  `api-bmp.kurmigo.id` SSL vhost references a missing/empty certificate. SaaS vhost
  activation and every Apache reload remain prohibited until the existing issue is
  resolved separately.
- `[DONE]` Dedicated Central MySQL target `kurmigo_usahaup_central` is prepared through
  the separate `central_mysql` connection and the runtime user is scoped to the Central
  schema only.
- `[DONE]` Central SQLite backup evidence exists:
  `storage/app/backups/central/central-20260622-015604-kighje4q.sqlite` with verified
  SHA-256 `ee2a7b32ce3bc3e11432aec2092f443626dd1dbfabfb7ebda982844296cd1ce8`.
  Central business data has been copied into `central_mysql` and row counts matched.
- `[DONE]` Production environment is set: `APP_ENV=production`, `APP_DEBUG=false`,
  `SAAS_BASE_DOMAIN=saas.kurmigo.id`, and `TENANT_SQLITE_DATABASES=false`.
- `[TODO]` Switch `APP_URL` to `https://saas.kurmigo.id` during DNS/TLS cutover. The
  app currently remains reachable by IP for preparation, but preflight now blocks public
  go-live until `APP_URL` host matches `SAAS_BASE_DOMAIN`.
- `[PARTIAL]` Queue worker and scheduler supervisor templates exist under
  `deploy/supervisor/`; installation/activation still waits for the controlled
  production cutover window.
- `[DONE]` Production enforces different dedicated remote launch/provision secrets of at
  least 32 characters, refuses fallback to `APP_KEY`, and VPS `.env` now has dedicated
  generated secrets.
- `[DONE]` Trusted proxy handling is explicit through `TRUSTED_PROXIES`; production
  preflight rejects wildcard proxy trust.
- `[TODO]` Replace manual domain verification with real DNS ownership/resolution verification.
- `[TODO]` Register DNS records for `saas.kurmigo.id` and `*.saas.kurmigo.id`.
- `[TODO]` Issue TLS covering the base and wildcard tenant domain, then enable a separate
  SaaS vhost only after both Apache safety gates pass.
- `[TODO]` Run HTTPS go-live smoke tests for Central, tenant portal, embedded module,
  remote module, callbacks, queue, scheduler, backup, and existing applications.

## P1 - Central control plane

- `[DONE]` Tenant registry, edit flow, domain records, lifecycle, activation, suspension,
  and reactivation guards.
- `[DONE]` Unlimited module registry; modules are data-driven rather than limited to
  HRIS, DMS, and Koperasi.
- `[DONE]` Platform-wide module availability and per-tenant module enable/disable toggle.
- `[DONE]` Per-feature toggles inside a module can be declared in manifest JSON and render
  as consistent tenant-scoped toggle cards with server-side key validation.
- `[DONE]` Embedded and remote deployment metadata, health path, launch path, manifest,
  and registry UI.
- `[DONE]` Tenant users: invite/create, activate/suspend, reset password, forced initial
  password change, tenant-scoped identity, and tenant roles.
- `[DONE]` Central audit viewer, filters, request metadata, and nested sensitive-value redaction.
- `[DONE]` Operational dashboard shows pending remote callbacks, failed provisioning,
  remote health, and tenant-module assignments requiring action.
- `[DONE]` Central MFA supports encrypted TOTP enrollment, throttled login challenge,
  one-time recovery codes, replay prevention, audited enable/disable, and a production gate.
- `[DONE]` Audit logs are append-only in the application layer, exportable as filtered
  CSV, and removable only through guarded archive-before-purge retention tooling.
- `[TODO]` Billing/subscription enforcement beyond entitlement expiry and settings.

## P1 - Tenant access and entitlement

- `[DONE]` Tenant login, logout audit, password change, active-user enforcement, and role middleware.
- `[DONE]` Reusable `TenantModuleEntitlement` guard checks active tenant, available module,
  enabled assignment, disabled timestamp, expiry, provisioned DB, and ready storage.
- `[DONE]` Tenant dashboard lists only granted and ready modules, explains embedded
  versus remote launch behavior, highlights expiring access, and shows entitlement
  guard status in user-facing language.
- `[DONE]` Embedded modules enter internal tenant pages; remote modules use short-lived signed launch URLs.
- `[DONE]` Every remote launch records tenant, module, tenant user, time, IP, request ID,
  and user agent through Central audit.
- `[DONE]` Remote launch blocks modules whose last health status is `down`; degraded/unknown
  remain visible so operations can recover without falsely removing tenant entitlement.
- `[DONE]` Tenant-branded 403/503 module error pages provide clear recovery guidance for
  not-ready, expired, unavailable, and remote-down states.
- `[DONE]` Reserved tenant slug/domain policy blocks platform names such as central,
  admin, api, www, and the base SaaS domain from tenant registration/update.

## P1 - Tenant-module data isolation

- `[DONE]` Each embedded tenant-module receives a deterministic isolated SQLite DB and
  storage root during native development.
- `[DONE]` Dynamic DB connections are resolved from the assignment, never request input,
  and are purged after use.
- `[DONE]` Tenant database credentials and storage configuration are encrypted at rest.
- `[DONE]` Boundary tests cover cross-tenant DB/storage access and expired entitlements.
- `[PARTIAL]` Remote modules can provision their own DB/storage and return signed references.
  Production orchestration and secret delivery are not yet automated.
- `[TODO]` Production embedded provisioning must create a dedicated DB/user and isolated
  object-storage bucket/prefix for every tenant-module using a privileged out-of-process worker.
- `[TODO]` Backup, restore, retention, quota, and monitoring policy per tenant-module DB/storage.

## P1 - Remote module integration

- `[DONE]` Signed launch context and Central introspection endpoint with TTL, tenant user,
  role, entitlement, and tamper checks.
- `[DONE]` Signed provisioning callback supports succeeded/failed and idempotent final state.
- `[DONE]` Signed health callback supports healthy/degraded/down and ignores stale updates.
- `[DONE]` Remote callbacks are throttled and are the only narrowly scoped CSRF exceptions.
- `[DONE]` Starter kit provides signature helpers, launch/provision/health handlers, HTTPS
  callback client with timeout/retry behavior, and standalone `.env.example`.
- `[DONE]` Remote health-down launch guard and tenant-friendly failure page.
- `[TODO]` Secret rotation/versioning and per-module asymmetric signing option.
- `[DONE]` Retry/dead-letter workflow lets operators resend remote provisioning payloads
  or manually fail timed-out callbacks with audit evidence.

## P1 - Generic module transactions

- `[DONE]` Generic isolated `module_transactions` schema in every embedded tenant-module DB.
- `[DONE]` Create, list, detail, edit draft, submit, approve, and reject lifecycle.
- `[DONE]` Creator/admin authorization, server-owned transitions, concurrency-safe status update,
  tenant admin approval, and metadata-only Central audit.
- `[DONE]` Shared transaction pages have cards, filters, responsive table controls, actions,
  workflow, dynamic status badges, polished empty states, and pagination.
- `[TODO]` Module-specific validation, permissions, workflows, numbering, and reports.
- `[DONE]` Attachments use tenant-module storage with owner/admin authorization,
  private download routes, quota checks, audit metadata, and security scan hook.

## P2 - Existing module integration

- `[PARTIAL]` Koperasi has a module definition and initial core schema installer. Full operational
  controllers, permissions, transactions, reports, and UI are not ported.
- `[PARTIAL]` DMS has a definition, generic transaction areas, module contract metadata
  for permissions/numbering/reports, and tenant UI visibility. Existing standalone
  business schema, models, and deep workflows are not ported.
- `[PARTIAL]` HRIS has a definition and generic transaction areas. Employee, attendance,
  leave, payroll, and document workflows are not ported.
- `[DONE]` Define a repeatable adapter/version contract for every future embedded or remote module,
  including navigation, transaction areas, permissions, workflow states, numbering, and reports.
- `[TODO]` Inventory and integrate additional modules without hardcoding the platform to the
  three initial examples.

## P2 - UI and product consistency

- `[DONE]` Current Central and tenant shell use the agreed Inter font, navy palette, compact
  cards, tables, buttons, icons, badges, and responsive layout baseline.
- `[DONE]` Tenant modules display as separate cards and Central module deployment fields are visible.
- `[PARTIAL]` UI consistency is strong on implemented screens. Tenant transaction
  filters, status summaries, empty states, pagination, and responsive controls are
  implemented; full automated screenshot/browser regression coverage remains unfinished.
- `[DONE]` Confidential product name is hidden from public UI copy while development continues.
- `[TODO]` Automated screenshot/visual regression suite for critical Central and tenant journeys.

## P2 - Mobile applications

- `[TODO]` Mobile architecture, API authentication, device/session security, API versioning,
  offline strategy, push notifications, and application framework have not started.
- `[TODO]` Mobile APIs must reuse tenant/module entitlement and storage boundaries rather than
  bypassing the web control plane.

## P2 - Security and operations

- `[DONE]` Password hashing, CSRF on browser routes, callback signature verification, route
  throttling, encrypted secrets, audit redaction, and fail-closed tenant boundaries.
- `[DONE]` Security release checklist centralizes owner/evidence/status requirements, while
  production preflight automates environment, session, secret, TTL, DB, queue, and cache gates.
- `[TODO]` Dependency audit on a current system Composer; current host Composer is too old.
- `[TODO]` SAST, secret scanning, file upload scanning, CSP/security headers review, and rate-limit tuning.
- `[PARTIAL]` Central MFA is implemented and enforced by preflight; remaining security
  operations are admin enrollment, key rotation, session revocation, backup restore drills,
  incident response, monitoring/alerting, log retention, and disaster recovery evidence.
- `[TODO]` Full pre-release smoke suite proving existing vhosts/applications remain healthy.

## Automatic execution order

Unless the product owner changes priority, continue in this order:

1. `[DONE]` Tenant portal remote-health guard and proper module error pages.
2. `[DONE]` Central operational monitor for failed/pending/action-required items.
3. `[DONE]` Transaction list filters, badge mapping, empty state, pagination, and responsive QA.
4. `[DONE]` Runnable remote module starter kit and dedicated secret enforcement.
5. `[DONE]` Production security release checklist and automated checks.
6. Dedicated Central MySQL target, dry-run migration, restore test, and controlled cutover.
7. Queue/scheduler supervision, DNS/TLS/vhost go-live, and existing-app smoke tests.
8. Module-specific Koperasi, DMS, and HRIS integration.
9. Mobile API and application foundation.

Items blocked by external credentials, DNS, certificates, or maintenance windows do not
stop independent work below them; their blocked reason remains recorded here.
