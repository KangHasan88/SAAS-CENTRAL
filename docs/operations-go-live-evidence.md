# Operations Go-Live Evidence

Collect these outputs during the controlled go-live window. Do not paste secrets,
passwords, private keys, signed payloads, or database credentials into evidence.

## Current Safe Evidence

- Central backup created with `php8.3 artisan saas:central-backup`.
- Full application suite passed with `php8.3 artisan test`.
- Public HTTPS IP smoke checked Central login and Central guest redirect.
- Apache vhost preflight remains blocked by an existing unrelated SSL vhost:
  `api-bmp.kurmigo.id` references a missing/empty certificate.

## Required Before DNS Mapping

1. MySQL DBA creates the dedicated Central database and least-privilege user.
2. Apply `CENTRAL_MYSQL_*` values, run `migrate --database=central_mysql`, dry-run
   `saas:central-migrate`, then execute with exact `--confirm`.
3. Enroll MFA for every active Central admin.
4. Set production env values and dedicated remote module secrets.
5. Install supervised queue worker and scheduler from `deploy/supervisor/*.example`.
6. Fix existing Apache baseline, then pass `deploy/apache/preflight-saas-vhost.sh`.
7. Register DNS for `saas.kurmigo.id` and `*.saas.kurmigo.id`.
8. Issue TLS for base and wildcard domain, enable SaaS vhost, then run full smoke
   for Central, tenant portal, embedded module, remote module callbacks, queue,
   scheduler, backup, and existing applications.
