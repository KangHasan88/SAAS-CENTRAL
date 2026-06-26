<?php

namespace Tests\Feature\Console;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductionReadinessCommandTest extends TestCase
{
    public function test_preflight_reports_blocking_development_configuration(): void
    {
        config([
            'app.env' => 'local',
            'app.debug' => true,
            'app.url' => 'http://31.97.106.123',
            'tenancy.base_domain' => null,
            'session.secure' => false,
            'database.default' => 'sqlite',
            'tenancy.allow_sqlite_tenant_databases' => true,
        ]);

        $this->artisan('saas:production-readiness')
            ->expectsOutputToContain('Production preflight blocked')
            ->assertFailed();
    }

    public function test_preflight_passes_hardened_configuration(): void
    {
        $this->hardenedConfiguration();
        $this->createCentralAdminTable();

        $this->artisan('saas:production-readiness')
            ->expectsOutputToContain('Notification retention command available')
            ->expectsOutputToContain('Production preflight passed')
            ->assertSuccessful();
    }

    public function test_preflight_rejects_wildcard_trusted_proxy(): void
    {
        $this->hardenedConfiguration();
        $_ENV['TRUSTED_PROXIES'] = '*';
        putenv('TRUSTED_PROXIES=*');
        $this->createCentralAdminTable();

        $this->artisan('saas:production-readiness')
            ->expectsOutputToContain('Trusted proxies explicit')
            ->expectsOutputToContain('Production preflight blocked')
            ->assertFailed();

        putenv('TRUSTED_PROXIES');
        unset($_ENV['TRUSTED_PROXIES']);
    }

    private function hardenedConfiguration(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://saas.kurmigo.id',
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'tenancy.base_domain' => 'saas.kurmigo.id',
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.driver' => 'database',
            'database.default' => 'mysql',
            'tenancy.allow_sqlite_tenant_databases' => false,
            'modules.remote_launch_secret' => str_repeat('l', 40),
            'modules.remote_provision_secret' => str_repeat('p', 40),
            'modules.remote_launch_ttl_seconds' => 120,
            'modules.remote_provision_ttl_seconds' => 300,
            'queue.default' => 'database',
            'cache.default' => 'database',
            'database.connections.mysql' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('mysql');
    }

    private function createCentralAdminTable(): void
    {
        Schema::connection('mysql')->create('users', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_central_admin')->default(false);
            $table->string('status')->default('active');
            $table->timestamp('central_mfa_confirmed_at')->nullable();
        });
    }
}
