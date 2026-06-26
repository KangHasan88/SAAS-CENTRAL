<?php

namespace Tests\Feature\Tenancy;

use App\Models\Central\Tenant;
use App\Services\Central\TenantUserManager;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantUserResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantUserBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_user_emails_are_unique_inside_tenant_only(): void
    {
        $alpha = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $beta = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta', 'status' => 'active']);
        $manager = app(TenantUserManager::class);

        $alphaUser = $manager->invite($alpha, ['name' => 'Budi', 'email' => 'BUDI@example.test']);
        $betaUser = $manager->invite($beta, ['name' => 'Budi Beta', 'email' => 'budi@example.test']);

        $this->assertSame('budi@example.test', $alphaUser->email);
        $this->assertSame('budi@example.test', $betaUser->email);
        $this->assertNotSame($alphaUser->tenant_id, $betaUser->tenant_id);
    }

    public function test_tenant_user_resolver_is_scoped_to_current_tenant_context(): void
    {
        $alpha = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $beta = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta', 'status' => 'active']);
        $manager = app(TenantUserManager::class);
        $alphaUser = $manager->activate($manager->invite($alpha, ['name' => 'Sari Alpha', 'email' => 'sari@example.test']));
        $manager->activate($manager->invite($beta, ['name' => 'Sari Beta', 'email' => 'sari@example.test']));

        $context = app(TenantContext::class);
        $context->set($alpha);

        try {
            $resolved = app(TenantUserResolver::class)->activeByEmail('SARI@example.test');

            $this->assertNotNull($resolved);
            $this->assertSame($alphaUser->getKey(), $resolved->getKey());
            $this->assertSame($alpha->getKey(), $resolved->tenant_id);
        } finally {
            $context->forget();
        }
    }

    public function test_suspended_tenant_user_is_not_resolved(): void
    {
        $tenant = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $manager = app(TenantUserManager::class);
        $tenantUser = $manager->activate($manager->invite($tenant, ['name' => 'Suspended', 'email' => 'off@example.test']));
        $tenantUser->forceFill(['status' => 'suspended', 'suspended_at' => now()])->save();

        $context = app(TenantContext::class);
        $context->set($tenant);

        try {
            $this->assertNull(app(TenantUserResolver::class)->activeByEmail('off@example.test'));
        } finally {
            $context->forget();
        }
    }

    public function test_tenant_user_credentials_are_validated_inside_current_tenant_only(): void
    {
        $alpha = Tenant::query()->create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $beta = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta', 'status' => 'active']);
        $manager = app(TenantUserManager::class);
        $alphaUser = $manager->activate($manager->invite($alpha, [
            'name' => 'Tenant Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));
        $manager->activate($manager->invite($beta, [
            'name' => 'Tenant Admin Beta',
            'email' => 'admin@example.test',
            'password' => 'BetaStrongPass123!',
        ]));

        $context = app(TenantContext::class);
        $context->set($alpha);

        try {
            $resolver = app(TenantUserResolver::class);

            $this->assertSame($alphaUser->getKey(), $resolver->activeByCredentials('admin@example.test', 'AlphaStrongPass123!')?->getKey());
            $this->assertNull($resolver->activeByCredentials('admin@example.test', 'BetaStrongPass123!'));
            $this->assertNull($resolver->activeByCredentials('admin@example.test', 'wrong-password'));
        } finally {
            $context->forget();
        }
    }
}
