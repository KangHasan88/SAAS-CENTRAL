<?php

final class RemoteModuleClient
{
    public function __construct(
        private readonly string $centralBaseUrl,
        private readonly int $timeoutSeconds = 10,
        private readonly int $retries = 3,
    ) {
        if (! str_starts_with($centralBaseUrl, 'https://')) {
            throw new InvalidArgumentException('Central base URL must use HTTPS.');
        }
    }

    public function provisioningCallback(array $signedPayload): array
    {
        return $this->post('/module-provisioning/callback', $signedPayload);
    }

    public function healthCallback(array $signedPayload): array
    {
        return $this->post('/module-health/callback', $signedPayload);
    }

    public function verifyLaunch(array $signedLaunchPayload): array
    {
        return $this->post('/module-launch/verify', $signedLaunchPayload);
    }

    private function post(string $path, array $payload): array
    {
        $lastError = 'Callback failed.';

        for ($attempt = 1; $attempt <= $this->retries; $attempt++) {
            $curl = curl_init(rtrim($this->centralBaseUrl, '/').$path);
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                CURLOPT_CONNECTTIMEOUT => $this->timeoutSeconds,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
            ]);
            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $lastError = curl_error($curl) ?: "Central returned HTTP {$status}.";
            curl_close($curl);

            if ($body !== false && $status >= 200 && $status < 300) {
                return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
            }

            if ($status >= 400 && $status < 500) {
                break;
            }

            usleep(200000 * $attempt);
        }

        throw new RuntimeException($lastError);
    }
}
