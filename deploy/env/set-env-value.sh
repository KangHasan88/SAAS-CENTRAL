#!/usr/bin/env bash
set -euo pipefail

project_dir="${PROJECT_DIR:-/var/www/kurmigo-usahaup}"
key="${1:?key is required}"
value="${2:?value is required}"
env_file="$project_dir/.env"

[[ -f "$env_file" ]] || { echo ".env not found: $env_file" >&2; exit 1; }
[[ "$key" =~ ^[A-Z0-9_]+$ ]] || { echo "Invalid env key: $key" >&2; exit 1; }

backup="$project_dir/.env.backup-${key}-$(date +%Y%m%d-%H%M%S)"
cp "$env_file" "$backup"
chmod 600 "$backup" 2>/dev/null || true

if grep -q "^${key}=" "$env_file"; then
    sed -i "s|^${key}=.*|${key}=${value}|" "$env_file"
else
    printf '\n%s=%s\n' "$key" "$value" >> "$env_file"
fi

cd "$project_dir"
php8.3 artisan config:clear >/dev/null

echo "$key updated."
echo "Env backup: $backup"
