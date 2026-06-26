<?php

namespace App\Services\Central;

use RuntimeException;

class RemoteModuleSecrets
{
    public function launch(): string
    {
        return $this->resolve('remote_launch_secret', 'launch');
    }

    public function provision(): string
    {
        $secret = $this->resolve('remote_provision_secret', 'provision');

        if ($this->isProduction() && hash_equals($this->launch(), $secret)) {
            throw new RuntimeException('Remote launch and provisioning secrets must be different in production.');
        }

        return $secret;
    }

    public function productionReady(): bool
    {
        try {
            return strlen($this->launch()) >= 32
                && strlen($this->provision()) >= 32
                && ! hash_equals($this->launch(), $this->provision());
        } catch (RuntimeException) {
            return false;
        }
    }

    private function resolve(string $key, string $purpose): string
    {
        $secret = (string) config("modules.{$key}", '');

        if ($secret !== '') {
            if ($this->isProduction() && strlen($secret) < 32) {
                throw new RuntimeException("Remote {$purpose} secret must contain at least 32 characters in production.");
            }

            return $secret;
        }

        if ($this->isProduction()) {
            throw new RuntimeException("Dedicated remote {$purpose} secret is required in production.");
        }

        return (string) config('app.key');
    }

    private function isProduction(): bool
    {
        return config('app.env') === 'production';
    }
}
