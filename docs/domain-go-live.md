# Domain go-live gate

Run this before public DNS is pointed at the SaaS server:

```bash
php8.3 artisan saas:production-readiness
```

Before migrating the Central database, create a verified online SQLite snapshot:

```bash
php8.3 artisan saas:central-backup
```

Keep both the snapshot and its JSON manifest. Compare manifest row counts after importing
into the dedicated Central MySQL database, and test a restore before switching `DB_CONNECTION`.

Create a dedicated Central database and runtime user with a DBA account. Use the template
below as the reviewable starting point, then store the real password outside the repository:

```bash
deploy/mysql/central-database.sql.example
deploy/mysql/central-env.example
```

Apply the `CENTRAL_MYSQL_*` values to `.env` first. Keep `DB_CONNECTION=sqlite` while
the migration target is prepared, so the running app continues using the current database.
Then create the schema on the target connection:

```bash
php8.3 artisan migrate --database=central_mysql --force
```

After the dedicated target connection is configured and migrated, inspect it without writes:

```bash
php8.3 artisan saas:central-migrate central_mysql
```

Execution requires both an explicit flag and the exact target database name:

```bash
php8.3 artisan saas:central-migrate central_mysql --execute --confirm=kurmigo_usahaup_central
```

The tool refuses the source connection, a same-database target, a non-MySQL/PostgreSQL
production target, missing schemas, and any target containing Central business data.
Only after backup, dry-run, execute, and row-count verification pass should the controlled
cutover set `DB_CONNECTION=central_mysql`.

Before creating or enabling an Apache vhost, run the read-only baseline gate:

```bash
bash deploy/apache/preflight-saas-vhost.sh saas.kurmigo.id /var/www/kurmigo-usahaup/public
```

It must pass against the existing Apache configuration. A failed baseline blocks all
SaaS vhost activation and Apache reloads; existing vhost issues must be resolved separately.

The command must pass before switching traffic. The deployment operator must also complete these external checks:

1. Move the Central database from SQLite to MySQL or PostgreSQL and verify a restore from backup.
2. Run queue workers under a process supervisor and run Laravel scheduler every minute.
3. Create `saas.kurmigo.id` and wildcard `*.saas.kurmigo.id` DNS records to the intended public entry point.
4. Issue a TLS certificate covering both names and redirect HTTP to HTTPS.
5. Set only the actual reverse proxy addresses as trusted proxies.
6. Verify `/up`, Central login, tenant login, module access, queue processing, and backup monitoring through HTTPS.

Do not enable secure cookies while the team still relies on plain HTTP access by IP. Apply the production environment values during the controlled HTTPS cutover.
