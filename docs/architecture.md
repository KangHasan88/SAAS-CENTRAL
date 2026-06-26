# SaaS Platform Architecture

## Data boundaries

- The Central database stores identity, tenant registry, module catalog, entitlements, domains, encrypted connection metadata, billing, and audit events.
- Each tenant and module pair receives a dedicated database, a dedicated least-privilege database user, and an isolated storage root.
- Module code must obtain its connection through `TenantDatabaseManager`; it must never accept a connection name, tenant ID, or database name from request input.
- Cross-tenant analytics must use an explicit export pipeline. Tenant databases are never joined from an HTTP request.

## Request boundary

1. Resolve a tenant from an exact, verified host record.
2. Reject inactive or suspended tenants without revealing whether they exist.
3. Authenticate the principal and authorize the requested action.
4. Check the module entitlement using the tenant context. Missing assignments deny access.
5. Connect to the database registered for that exact tenant-module assignment.
6. Purge dynamic connections after jobs and long-running worker tasks.

Storage access follows the same boundary. Module code must resolve a disk through
`TenantStorageManager`; raw host paths and disk names must never come from a request.
Local storage uses a deterministic `<tenant UUID>/<module key>` root. Production
object storage should use a dedicated bucket or a locked prefix with scoped credentials.

## Security baseline

- Central administration requires a separate authenticated guard, MFA, rate limits, and explicit policies before Central UI routes are added.
- Database credentials are encrypted using the application key and excluded from serialization and logs.
- Production secrets belong in a secret manager; `.env` must not be distributed or committed.
- Provisioned database users receive access to one database only. Runtime users must not have `CREATE DATABASE`, grant, or server administration privileges.
- Storage credentials must be scoped to one tenant-module bucket or prefix. Direct public buckets are prohibited; downloads use short-lived signed URLs after authorization.
- Audit events are append-only. Passwords, tokens, document contents, and database credentials are prohibited in audit payloads.
- Host forwarding is trusted only from explicitly configured reverse proxy addresses. Never trust every proxy on an internet-facing deployment.
- Queued jobs must carry a signed tenant/module reference and re-resolve the entitlement before switching connections.
- Backups, restore tests, retention, key rotation, dependency scanning, SAST, and incident response are release requirements, not post-launch tasks.

## Module lifecycle

The Central `modules.is_available` switch is the platform kill switch. `tenant_modules.is_enabled` is the tenant entitlement. Both must allow access, the assignment must not be disabled, and its expiry must be in the future.

## Development provisioning

Native development uses isolated SQLite files under `database/tenants/<tenant UUID>/<module>.sqlite` plus isolated storage roots under `storage/app/tenants/<tenant UUID>/<module>`. This is intentionally limited to non-production environments. Production provisioning must create real server-side databases and scoped storage credentials through a separate privileged workflow; the Laravel runtime account remains unprivileged.
