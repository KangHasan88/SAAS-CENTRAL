#!/usr/bin/env bash
set -euo pipefail

project_dir="${PROJECT_DIR:-/var/www/kurmigo-usahaup}"
env_file="$project_dir/.env"

[[ -f "$env_file" ]] || { echo ".env not found: $env_file" >&2; exit 1; }

backup="$project_dir/.env.backup-remote-secrets-$(date +%Y%m%d-%H%M%S)"
cp "$env_file" "$backup"
chmod 600 "$backup" 2>/dev/null || true

launch="$(php8.3 -r 'echo bin2hex(random_bytes(32));')"
provision="$(php8.3 -r 'echo bin2hex(random_bytes(32));')"

set_env() {
    local key="$1"
    local value="$2"

    if grep -q "^${key}=" "$env_file"; then
        sed -i "s|^${key}=.*|${key}=${value}|" "$env_file"
    else
        printf '\n%s=%s\n' "$key" "$value" >> "$env_file"
    fi
}

set_env MODULE_REMOTE_LAUNCH_SECRET "$launch"
set_env MODULE_REMOTE_PROVISION_SECRET "$provision"

cd "$project_dir"
php8.3 artisan config:clear >/dev/null

launch_length="$(php8.3 artisan tinker --execute='echo strlen(config("modules.remote_launch_secret"));')"
provision_length="$(php8.3 artisan tinker --execute='echo strlen(config("modules.remote_provision_secret"));')"
distinct="$(php8.3 artisan tinker --execute='echo config("modules.remote_launch_secret") !== config("modules.remote_provision_secret") ? "yes" : "no";')"

echo "Remote secrets updated."
echo "Launch secret length: $launch_length"
echo "Provision secret length: $provision_length"
echo "Secrets distinct: $distinct"
echo "Env backup: $backup"
