<?php

namespace App\Services\Tenant;

use App\Models\Central\TenantModule;

final readonly class TenantModuleAccessDecision
{
    private function __construct(
        public bool $allowed,
        public ?TenantModule $assignment,
        public int $status,
        public string $reason,
        public string $title,
        public string $message,
        public string $guidance,
        public string $icon,
    ) {}

    public static function allow(TenantModule $assignment): self
    {
        return new self(true, $assignment, 200, 'ready', 'Modul siap', 'Modul siap digunakan.', '', 'bi-check-circle');
    }

    public static function deny(
        string $reason,
        int $status,
        string $title,
        string $message,
        string $guidance,
        string $icon = 'bi-exclamation-circle',
        ?TenantModule $assignment = null,
    ): self {
        return new self(false, $assignment, $status, $reason, $title, $message, $guidance, $icon);
    }

    public function assignmentIfAllowed(): ?TenantModule
    {
        return $this->allowed ? $this->assignment : null;
    }
}
