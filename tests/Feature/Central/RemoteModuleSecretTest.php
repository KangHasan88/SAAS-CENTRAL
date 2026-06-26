<?php

namespace Tests\Feature\Central;

use App\Services\Central\RemoteModuleProvisioningSigner;
use App\Services\Central\RemoteModuleSecrets;
use App\Services\Tenant\RemoteModuleLaunchSigner;
use RuntimeException;
use Tests\TestCase;

class RemoteModuleSecretTest extends TestCase
{
    public function test_development_can_fallback_to_application_key(): void
    {
        config([
            'app.env' => 'local',
            'app.key' => 'development-key',
            'modules.remote_launch_secret' => null,
            'modules.remote_provision_secret' => null,
        ]);

        $payload = app(RemoteModuleLaunchSigner::class)->sign(['expires' => now()->addMinute()->timestamp]);
        $this->assertNotEmpty($payload['signature']);
    }

    public function test_production_requires_dedicated_remote_secrets(): void
    {
        config([
            'app.env' => 'production',
            'modules.remote_launch_secret' => null,
            'modules.remote_provision_secret' => null,
        ]);

        $this->expectException(RuntimeException::class);
        app(RemoteModuleLaunchSigner::class)->sign(['expires' => now()->addMinute()->timestamp]);
    }

    public function test_production_rejects_shared_launch_and_provision_secret(): void
    {
        config([
            'app.env' => 'production',
            'modules.remote_launch_secret' => str_repeat('s', 40),
            'modules.remote_provision_secret' => str_repeat('s', 40),
        ]);

        $this->expectException(RuntimeException::class);
        app(RemoteModuleProvisioningSigner::class)->sign(['expires' => now()->addMinute()->timestamp]);
    }

    public function test_distinct_production_secrets_are_ready(): void
    {
        config([
            'app.env' => 'production',
            'modules.remote_launch_secret' => str_repeat('l', 40),
            'modules.remote_provision_secret' => str_repeat('p', 40),
        ]);

        $this->assertTrue(app(RemoteModuleSecrets::class)->productionReady());
    }
}
