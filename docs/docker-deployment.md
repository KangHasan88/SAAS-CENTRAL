# Isolated Docker deployment

This stack is intentionally separate from existing host applications.

## Isolation rules

- Compose project name must be unique to this SaaS stack; Docker prefixes its networks and volumes with that name.
- Only the web service publishes a port, bound to `127.0.0.1:18080` by default.
- MySQL and Redis are reachable only on the internal backend network.
- Existing Apache remains the only service bound to host ports 80 and 443.
- Do not add `network_mode: host`, generic `container_name` values, or host ports for MySQL and Redis.
- The runtime database account is for Central application queries only. Tenant database provisioning uses a separate, short-lived privileged workflow.

## First deployment gate

Do not run the stack until these checks pass:

1. Back up existing Apache, firewall, and database configuration.
2. Audit host firewall rules, especially the existing listener on port 3306.
3. Install Docker from its official repository during a maintenance window and verify its firewall changes.
4. Copy `.env.docker.example` to `.env.docker`, set mode `0600`, generate unique secrets, and generate `APP_KEY` with Laravel.
5. Run `docker compose config` and confirm the only published address is `127.0.0.1:18080`.
6. Build and start the stack, run migrations explicitly, then verify `curl http://127.0.0.1:18080/up`.
7. Add a dedicated Apache virtual host that proxies only the SaaS platform domain to `http://127.0.0.1:18080`.

Example Apache proxy target:

```apache
ProxyPreserveHost On
ProxyPass / http://127.0.0.1:18080/
ProxyPassReverse / http://127.0.0.1:18080/
RequestHeader set X-Forwarded-Proto "https"
```

Trust forwarded headers in Laravel only from the server's exact reverse-proxy address.
Do not configure a wildcard trusted proxy.

## Storage

The `app_storage` volume is shared by the app, queue, and scheduler containers, but
application access is segmented by `TenantStorageManager` into tenant-module roots.
For production scale, migrate each tenant-module storage assignment to an S3-compatible
bucket or locked prefix with a dedicated IAM policy. Buckets remain private and files are
delivered through authorized, short-lived signed URLs.
