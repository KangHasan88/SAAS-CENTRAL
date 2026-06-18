<?php

namespace App\Tenancy;

use App\Models\Central\TenantModule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

class TenantStorageManager
{
    private const ALLOWED_DRIVERS = ['local'];

    private ?string $activeDisk = null;

    public function __construct(
        private readonly TenantContext $context,
        private readonly FilesystemManager $filesystems,
    ) {}

    public function disk(string $moduleKey): FilesystemAdapter
    {
        $assignment = TenantModule::query()
            ->with(['module', 'storage'])
            ->where('tenant_id', $this->context->tenant()->getKey())
            ->whereHas('module', fn ($query) => $query
                ->where('key', $moduleKey)
                ->where('is_available', true))
            ->first();

        if (! $assignment?->grantsAccess() || ! $assignment->storage?->isReady()) {
            throw (new ModelNotFoundException)->setModel(TenantModule::class);
        }

        if (! in_array($assignment->storage->driver, self::ALLOWED_DRIVERS, true)) {
            throw new InvalidArgumentException('Unsupported tenant storage driver.');
        }

        if (! preg_match('/^[a-z0-9][a-z0-9_-]{1,49}$/', $moduleKey)) {
            throw new InvalidArgumentException('Invalid module key.');
        }

        $this->forget();

        $disk = 'tenant_'.hash('sha256', $assignment->tenant_id.':'.$moduleKey);
        $root = rtrim(config('tenancy.local_storage_root'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.$assignment->tenant_id
            .DIRECTORY_SEPARATOR.$moduleKey;

        Config::set("filesystems.disks.{$disk}", [
            'driver' => 'local',
            'root' => $root,
            'serve' => false,
            'throw' => true,
            'report' => true,
        ]);

        $this->activeDisk = $disk;

        return $this->filesystems->disk($disk);
    }

    public function forget(): void
    {
        if ($this->activeDisk === null) {
            return;
        }

        $this->filesystems->forgetDisk($this->activeDisk);
        Config::set("filesystems.disks.{$this->activeDisk}", null);
        $this->activeDisk = null;
    }
}
