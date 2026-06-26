#!/usr/bin/env bash
set -euo pipefail

domain="${1:-saas.kurmigo.id}"
document_root="${2:-/var/www/kurmigo-usahaup/public}"
enabled_sites="${APACHE_ENABLED_SITES:-/etc/apache2/sites-enabled}"

fail() {
    printf 'BLOCKED: %s\n' "$1" >&2
    exit 1
}

[[ "$domain" =~ ^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$ ]] || fail "Invalid SaaS domain: $domain"
[[ -d "$enabled_sites" ]] || fail "Apache enabled-sites directory was not found: $enabled_sites"
[[ -d "$document_root" ]] || fail "SaaS document root was not found: $document_root"

printf '%s\n' 'Checking existing Apache configuration before any SaaS vhost change...'
baseline_output="$(apache2ctl configtest 2>&1)" || {
    printf '%s\n' "$baseline_output" >&2
    fail 'Existing Apache baseline is invalid. Do not add, enable, reload, or restart any SaaS vhost.'
}

conflict_pattern="^[[:space:]]*(ServerName|ServerAlias)[[:space:]]+([^#[:space:]]+[[:space:]]+)*((\\*\\.)?${domain//./\\.})([[:space:]]|$)"
conflicts="$(grep -RHEi "$conflict_pattern" "$enabled_sites" 2>/dev/null || true)"

if [[ -n "$conflicts" ]]; then
    printf '%s\n' "$conflicts" >&2
    fail "An enabled vhost already claims $domain or *.$domain"
fi

printf 'READY: Apache baseline is valid and no enabled vhost claims %s or *.%s.\n' "$domain" "$domain"
printf '%s\n' 'This preflight made no filesystem or service changes.'
