<?php

namespace App\Services\Tenant;

use App\Models\Central\TenantModule;
use App\Models\Central\TenantUser;
use App\Tenancy\TenantDatabaseManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantModuleTransactionStore
{
    public function __construct(
        private readonly TenantDatabaseManager $tenantDatabases,
        private readonly DatabaseManager $database,
    ) {}

    public function list(TenantModule $assignment, string $sectionKey, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->usingConnection($assignment, function (string $connection) use ($sectionKey, $filters, $perPage): LengthAwarePaginator {
            $search = trim((string) ($filters['q'] ?? ''));
            $status = $filters['status'] ?? null;
            $paginator = $this->database->connection($connection)
                ->table('module_transactions')
                ->where('section_key', $sectionKey)
                ->when($status, fn ($query, string $status) => $query->where('status', $status))
                ->when($search !== '', function ($query) use ($search): void {
                    $escaped = addcslashes($search, '%_\\');
                    $query->where(function ($query) use ($escaped): void {
                        $query->where('reference', 'like', "%{$escaped}%")
                            ->orWhere('payload', 'like', "%{$escaped}%");
                    });
                })
                ->latest('created_at')
                ->paginate($perPage)
                ->withQueryString();

            $paginator->setCollection($paginator->getCollection()->map(function (object $transaction): object {
                    $transaction->payload = json_decode((string) $transaction->payload, true) ?: [];

                    return $transaction;
                }));

            return $paginator;
        });
    }

    public function statusSummary(TenantModule $assignment, string $sectionKey, array $filters = []): array
    {
        return $this->usingConnection($assignment, function (string $connection) use ($sectionKey, $filters): array {
            $search = trim((string) ($filters['q'] ?? ''));
            $query = $this->database->connection($connection)
                ->table('module_transactions')
                ->where('section_key', $sectionKey)
                ->when($search !== '', function ($query) use ($search): void {
                    $escaped = addcslashes($search, '%_\\');
                    $query->where(function ($query) use ($escaped): void {
                        $query->where('reference', 'like', "%{$escaped}%")
                            ->orWhere('payload', 'like', "%{$escaped}%");
                    });
                });

            $counts = $query
                ->cloneWithout(['orders', 'limit', 'offset'])
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->map(fn ($count): int => (int) $count);

            return [
                'total' => $counts->sum(),
                'draft' => $counts->get('draft', 0),
                'submitted' => $counts->get('submitted', 0),
                'approved' => $counts->get('approved', 0),
                'rejected' => $counts->get('rejected', 0),
            ];
        });
    }

    public function create(
        TenantModule $assignment,
        TenantUser $tenantUser,
        string $sectionKey,
        string $actionKey,
        array $payload,
    ): array {
        return $this->usingConnection($assignment, function (string $connection) use (
            $tenantUser,
            $sectionKey,
            $actionKey,
            $payload,
            $assignment,
        ): array {
            $id = (string) Str::uuid();
            $reference = $this->reference($assignment->module->key);
            $now = now();

            $this->database->connection($connection)->table('module_transactions')->insert([
                'id' => $id,
                'reference' => $reference,
                'section_key' => $sectionKey,
                'action_key' => $actionKey,
                'status' => 'draft',
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                'created_by' => $tenantUser->getKey(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return [
                'id' => $id,
                'reference' => $reference,
                'status' => 'draft',
            ];
        });
    }

    public function find(TenantModule $assignment, string $sectionKey, string $id): object
    {
        return $this->usingConnection($assignment, function (string $connection) use ($sectionKey, $id): object {
            return $this->findOnConnection($connection, $sectionKey, $id);
        });
    }

    public function updateDraft(
        TenantModule $assignment,
        TenantUser $tenantUser,
        string $sectionKey,
        string $id,
        array $payload,
    ): object {
        return $this->usingConnection($assignment, function (string $connection) use ($tenantUser, $sectionKey, $id, $payload): object {
            $database = $this->database->connection($connection);
            $transaction = $database->table('module_transactions')->where('section_key', $sectionKey)->where('id', $id)->first();
            abort_unless($transaction, 404);
            abort_unless($tenantUser->isTenantAdmin() || $transaction->created_by === $tenantUser->getKey(), 403);

            if ($transaction->status !== 'draft') {
                throw ValidationException::withMessages(['transaction' => 'Hanya transaksi draft yang dapat diubah.']);
            }

            $database->table('module_transactions')->where('id', $id)->where('status', 'draft')->update([
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                'updated_at' => now(),
            ]);

            return $this->findOnConnection($connection, $sectionKey, $id);
        });
    }

    public function transition(
        TenantModule $assignment,
        TenantUser $tenantUser,
        string $sectionKey,
        string $id,
        string $transition,
    ): object {
        return $this->usingConnection($assignment, function (string $connection) use ($tenantUser, $sectionKey, $id, $transition): object {
            $database = $this->database->connection($connection);

            $database->transaction(function () use ($database, $tenantUser, $sectionKey, $id, $transition): void {
                $transaction = $database->table('module_transactions')
                    ->where('section_key', $sectionKey)
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();
                abort_unless($transaction, 404);

                if ($transition === 'submit') {
                    abort_unless($tenantUser->isTenantAdmin() || $transaction->created_by === $tenantUser->getKey(), 403);
                    $from = 'draft';
                    $values = ['status' => 'submitted', 'submitted_by' => $tenantUser->getKey(), 'submitted_at' => now()];
                } else {
                    abort_unless($tenantUser->isTenantAdmin(), 403);
                    abort_unless(in_array($transition, ['approve', 'reject'], true), 404);
                    $from = 'submitted';
                    $values = ['status' => $transition === 'approve' ? 'approved' : 'rejected', 'decided_by' => $tenantUser->getKey(), 'decided_at' => now()];
                }

                if ($transaction->status !== $from) {
                    throw ValidationException::withMessages(['transaction' => "Transaksi berstatus {$transaction->status} tidak dapat menjalankan aksi ini."]);
                }

                $updated = $database->table('module_transactions')
                    ->where('id', $id)
                    ->where('status', $from)
                    ->update([...$values, 'updated_at' => now()]);

                if ($updated !== 1) {
                    throw ValidationException::withMessages(['transaction' => 'Status transaksi berubah. Muat ulang halaman lalu coba lagi.']);
                }
            });

            return $this->findOnConnection($connection, $sectionKey, $id);
        });
    }

    private function usingConnection(TenantModule $assignment, callable $callback): mixed
    {
        $assignment->loadMissing('module');

        if ($assignment->module->isRemote()) {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi remote dikelola oleh service modul.',
            ]);
        }

        $connection = $this->tenantDatabases->connect($assignment->module->key);

        try {
            $this->ensureSchema($connection);

            return $callback($connection);
        } finally {
            $this->tenantDatabases->disconnect();
        }
    }

    private function ensureSchema(string $connection): void
    {
        $schema = $this->database->connection($connection)->getSchemaBuilder();

        if (! $schema->hasTable('module_transactions')) {
            $schema->create('module_transactions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('reference', 80)->unique();
                $table->string('section_key', 80)->index();
                $table->string('action_key', 80);
                $table->string('status', 30)->default('draft')->index();
                $table->json('payload');
                $table->uuid('created_by')->nullable()->index();
                $table->uuid('submitted_by')->nullable()->index();
                $table->timestamp('submitted_at')->nullable();
                $table->uuid('decided_by')->nullable()->index();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
                $table->index(['section_key', 'created_at']);
            });

            return;
        }

        foreach (['submitted_by', 'submitted_at', 'decided_by', 'decided_at'] as $column) {
            if (! $schema->hasColumn('module_transactions', $column)) {
                $schema->table('module_transactions', function (Blueprint $table) use ($column): void {
                    match ($column) {
                        'submitted_by', 'decided_by' => $table->uuid($column)->nullable()->index(),
                        default => $table->timestamp($column)->nullable(),
                    };
                });
            }
        }
    }

    private function findOnConnection(string $connection, string $sectionKey, string $id): object
    {
        $transaction = $this->database->connection($connection)
            ->table('module_transactions')
            ->where('section_key', $sectionKey)
            ->where('id', $id)
            ->first();
        abort_unless($transaction, 404);
        $transaction->payload = json_decode((string) $transaction->payload, true) ?: [];

        return $transaction;
    }

    private function reference(string $moduleKey): string
    {
        return Str::upper($moduleKey).'-'.now()->format('Ymd-His').'-'.Str::upper(Str::random(6));
    }
}
