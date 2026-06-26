<?php

namespace App\Services\Central;

class TenantDefaultDomain
{
    public function baseDomain(): ?string
    {
        $baseDomain = strtolower(trim((string) config('tenancy.base_domain', '')));
        $baseDomain = trim($baseDomain, '.');

        return $baseDomain !== '' ? $baseDomain : null;
    }

    public function forSlug(string $slug): ?string
    {
        $baseDomain = $this->baseDomain();

        if ($baseDomain === null) {
            return null;
        }

        return strtolower(trim($slug, '.')).'.'.$baseDomain;
    }
}
