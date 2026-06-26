<?php

namespace App\Services\Central;

class TenantReservedNamePolicy
{
    public function slugs(): array
    {
        return collect(config('tenancy.reserved_slugs', []))
            ->map(fn (string $slug): string => $this->normalizeLabel($slug))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function isReservedSlug(string $slug): bool
    {
        return in_array($this->normalizeLabel($slug), $this->slugs(), true);
    }

    public function reservedHostReason(?string $host): ?string
    {
        $host = $this->normalizeHost((string) $host);

        if ($host === '') {
            return null;
        }

        $baseDomain = $this->normalizeHost((string) config('tenancy.base_domain', ''));

        if ($baseDomain !== '' && $host === $baseDomain) {
            return 'Domain tenant tidak boleh sama dengan base domain SaaS.';
        }

        if ($baseDomain !== '' && str_ends_with($host, '.'.$baseDomain)) {
            $label = substr($host, 0, -strlen('.'.$baseDomain));

            if (! str_contains($label, '.') && $this->isReservedSlug($label)) {
                return 'Subdomain ini reserved untuk sistem SaaS.';
            }
        }

        return null;
    }

    private function normalizeHost(string $host): string
    {
        return trim(strtolower($host), '. ');
    }

    private function normalizeLabel(string $label): string
    {
        return trim(strtolower($label));
    }
}
