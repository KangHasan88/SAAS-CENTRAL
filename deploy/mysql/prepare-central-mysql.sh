#!/usr/bin/env bash
set -euo pipefail

project_dir="${PROJECT_DIR:-/var/www/kurmigo-usahaup}"
admin_user="${MYSQL_ADMIN_USER:?MYSQL_ADMIN_USER is required}"
admin_password="${MYSQL_ADMIN_PASSWORD:?MYSQL_ADMIN_PASSWORD is required}"
db_name="${CENTRAL_DB_NAME:-kurmigo_usahaup_central}"
db_user="${CENTRAL_DB_USER:-kurmigo_usahaup}"
db_password="${CENTRAL_DB_PASSWORD:-}"

[[ "$db_name" =~ ^[A-Za-z0-9_]+$ ]] || { echo "Invalid CENTRAL_DB_NAME" >&2; exit 1; }
[[ "$db_user" =~ ^[A-Za-z0-9_]+$ ]] || { echo "Invalid CENTRAL_DB_USER" >&2; exit 1; }
[[ -d "$project_dir" ]] || { echo "Project dir not found: $project_dir" >&2; exit 1; }
[[ -f "$project_dir/.env" ]] || { echo ".env not found in $project_dir" >&2; exit 1; }

if [[ -z "$db_password" ]]; then
    db_password="$(php8.3 -r 'echo bin2hex(random_bytes(24));')"
fi

sql_escape() {
    printf "%s" "$1" | sed "s/'/''/g"
}

tmp_cnf="$(mktemp)"
trap 'rm -f "$tmp_cnf"' EXIT
chmod 600 "$tmp_cnf"
cat > "$tmp_cnf" <<CNF
[client]
user=$admin_user
password=$admin_password
host=localhost
CNF

escaped_password="$(sql_escape "$db_password")"

mysql --defaults-extra-file="$tmp_cnf" <<SQL
CREATE DATABASE IF NOT EXISTS \`$db_name\`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$db_user'@'localhost'
    IDENTIFIED BY '$escaped_password';
ALTER USER '$db_user'@'localhost'
    IDENTIFIED BY '$escaped_password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
    ON \`$db_name\`.*
    TO '$db_user'@'localhost';
FLUSH PRIVILEGES;
SQL

cd "$project_dir"
env_backup=".env.backup-central-mysql-$(date +%Y%m%d-%H%M%S)"
cp .env "$env_backup"
chmod 600 "$env_backup" 2>/dev/null || true

set_env() {
    local key="$1"
    local value="$2"
    if grep -q "^${key}=" .env; then
        sed -i "s|^${key}=.*|${key}=${value}|" .env
    else
        printf '\n%s=%s\n' "$key" "$value" >> .env
    fi
}

set_env CENTRAL_MYSQL_HOST 127.0.0.1
set_env CENTRAL_MYSQL_PORT 3306
set_env CENTRAL_MYSQL_DATABASE "$db_name"
set_env CENTRAL_MYSQL_USERNAME "$db_user"
set_env CENTRAL_MYSQL_PASSWORD "$db_password"

php8.3 artisan config:clear
php8.3 artisan migrate --database=central_mysql --force

runtime_cnf="$(mktemp)"
trap 'rm -f "$tmp_cnf" "$runtime_cnf"' EXIT
chmod 600 "$runtime_cnf"
cat > "$runtime_cnf" <<CNF
[client]
user=$db_user
password=$db_password
host=127.0.0.1
database=$db_name
CNF

# The schema migration records target migration rows. The Central data copy will
# import the source migration rows, so the target migration table must be empty.
mysql --defaults-extra-file="$runtime_cnf" -e "DELETE FROM migrations;"

php8.3 artisan saas:central-migrate central_mysql

echo "Central MySQL target is prepared. Runtime password was written only to .env."
echo "Env backup: $project_dir/$env_backup"
