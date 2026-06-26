# Security Release Checklist

Every item needs an owner, dated evidence, and reviewer approval before public go-live.
`saas:production-readiness` is required evidence but does not replace operational review.

| Area | Required control | Owner | Evidence/date | Status |
|---|---|---|---|---|
| Environment | Production mode, debug off, current PHP 8.3 | Platform | `saas:production-readiness` output 2026-06-22 | Implemented |
| Secrets | Dedicated 32+ character launch/provision secrets; different values | Security | VPS `.env` generated values, never raw values | Implemented |
| Signing | Launch TTL 30-300s; provisioning/health TTL 60-900s | Backend | Config-cache output and signature tests | Pending |
| HTTPS | Base/wildcard certificate, HTTP redirect, HSTS after validation | Platform | TLS scan and HTTPS smoke report | Blocked by DNS/TLS |
| Proxy | Only exact reverse-proxy addresses trusted | Platform | `TRUSTED_PROXIES` gate; wildcard rejected | Implemented |
| Session | Secure, HttpOnly, SameSite lax/strict, database/Redis store | Backend | Preflight output and browser evidence | Pending |
| CSRF | Browser routes protected; exceptions only verify/provision/health callbacks | Backend | Route/bootstrap review and feature tests | Implemented |
| Throttling | Central/tenant login and all service callbacks rate limited | Backend | Route test evidence | Implemented |
| Authorization | Tenant, user, module entitlement, expiry, DB/storage readiness fail closed | Backend | Tenant boundary suite | Implemented |
| Audit | Launch, lifecycle, provisioning, health, auth, and transaction metadata logged | Backend | Audit feature tests | Implemented |
| Redaction | Password, token, signature, credential, DSN, DB/storage refs removed recursively | Security | Audit redaction test | Implemented |
| Notification retention | Notification inbox retention command registered; old read notifications archived before purge | Operations | `saas:notification-retention --days=180` dry-run output | Implemented |
| Database | Dedicated Central DB/user; runtime cannot create DB/grant privileges | DBA | `central_mysql` cutover and scoped runtime user 2026-06-22 | Implemented |
| Tenant DB | Dedicated DB/user per embedded tenant-module in production | DBA | Provisioning evidence | Pending |
| Storage | Private isolated bucket/prefix and scoped credentials per tenant-module | Platform | IAM policy and access test | Pending |
| Uploads | Type/size validation, authorization, malware scan, private delivery | Security | Upload security test | Not started |
| Queue | Supervised worker, retry limits, dead-letter/failed-job handling | Platform | Supervisor status and failure drill | Pending |
| Scheduler | Scheduler runs every minute with monitoring | Platform | Cron/supervisor evidence | Pending |
| Backup | Encrypted backup, retention, off-host copy, successful restore drill | Platform/DBA | Restore report and checksum | Partial |
| MFA | Central privileged administrators require MFA | Security | Feature tests passed; admin enrollment still required before go-live | Pending enrollment |
| Dependencies | Current Composer audit, SAST, and secret scan clean | Security | CI reports | Blocked by old host Composer |
| Headers | CSP, frame, content-type, referrer, permissions policy reviewed | Security | Header scan | Pending |
| Existing apps | Apache configtest and smoke checks pass before/after graceful reload | Platform | Existing-app smoke report | Blocked by existing SSL vhost |
| Incident response | Contacts, severity, key rotation, tenant notification, rollback runbook | Operations | Approved runbook and exercise date | Not started |

## Required automated commands

```bash
php8.3 artisan saas:production-readiness
php8.3 artisan saas:notification-retention --days=180
php8.3 artisan test
bash deploy/apache/preflight-saas-vhost.sh saas.kurmigo.id /var/www/kurmigo-usahaup/public
```

Never mark a pending or blocked item complete without attaching evidence. Never put
secret values, password hashes, database credentials, tokens, or signed payloads in evidence.
