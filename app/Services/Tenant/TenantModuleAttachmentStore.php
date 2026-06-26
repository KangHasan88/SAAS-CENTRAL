<?php

namespace App\Services\Tenant;

use App\Models\Central\TenantModule;
use App\Models\Central\TenantUser;
use App\Services\Security\FileSecurityScanner;
use App\Tenancy\TenantDatabaseManager;
use App\Tenancy\TenantStorageManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantModuleAttachmentStore
{
    public function __construct(
        private readonly TenantDatabaseManager $tenantDatabases,
        private readonly TenantStorageManager $storage,
        private readonly DatabaseManager $database,
        private readonly FileSecurityScanner $scanner,
    ) {}

    public function list(TenantModule $assignment, string $sectionKey, string $transactionId): array
    {
        return $this->usingConnection($assignment, function (string $connection) use ($sectionKey, $transactionId): array {
            $this->assertTransactionExists($connection, $sectionKey, $transactionId);

            return $this->database->connection($connection)
                ->table('module_transaction_attachments')
                ->where('transaction_id', $transactionId)
                ->orderByDesc('created_at')
                ->get()
                ->all();
        });
    }

    public function upload(
        TenantModule $assignment,
        TenantUser $tenantUser,
        string $sectionKey,
        string $transactionId,
        UploadedFile $file,
    ): object {
        return $this->usingConnection($assignment, function (string $connection) use ($assignment, $tenantUser, $sectionKey, $transactionId, $file): object {
            $transaction = $this->transactionForUpdate($connection, $sectionKey, $transactionId);

            abort_unless($tenantUser->isTenantAdmin() || $transaction->created_by === $tenantUser->getKey(), 403);

            if ($transaction->status !== 'draft') {
                throw ValidationException::withMessages([
                    'attachment' => 'Attachment hanya dapat ditambahkan saat transaksi masih draft.',
                ]);
            }

            $scanStatus = $this->scanner->scan($file);
            $this->assertQuota($assignment, (int) $file->getSize());

            $id = (string) Str::uuid();
            $extension = $file->getClientOriginalExtension();
            $filename = $id.($extension !== '' ? '.'.Str::lower($extension) : '');
            $path = 'transactions/'.$transactionId.'/'.$filename;
            $disk = $this->storage->disk($assignment->module->key);

            $disk->putFileAs('transactions/'.$transactionId, $file, $filename);

            $record = [
                'id' => $id,
                'transaction_id' => $transactionId,
                'path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => (int) $file->getSize(),
                'uploaded_by' => $tenantUser->getKey(),
                'scan_status' => $scanStatus,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $this->database->connection($connection)->table('module_transaction_attachments')->insert($record);
            $assignment->storage?->increment('used_bytes', $record['size_bytes']);

            return (object) $record;
        });
    }

    public function findAuthorized(
        TenantModule $assignment,
        TenantUser $tenantUser,
        string $sectionKey,
        string $transactionId,
        string $attachmentId,
    ): object {
        return $this->usingConnection($assignment, function (string $connection) use ($tenantUser, $sectionKey, $transactionId, $attachmentId): object {
            $transaction = $this->assertTransactionExists($connection, $sectionKey, $transactionId);
            abort_unless($tenantUser->isTenantAdmin() || $transaction->created_by === $tenantUser->getKey(), 403);

            $attachment = $this->database->connection($connection)
                ->table('module_transaction_attachments')
                ->where('transaction_id', $transactionId)
                ->where('id', $attachmentId)
                ->first();

            abort_unless($attachment, 404);

            return $attachment;
        });
    }

    private function usingConnection(TenantModule $assignment, callable $callback): mixed
    {
        $assignment->loadMissing(['module', 'storage']);

        if ($assignment->module->isRemote()) {
            throw ValidationException::withMessages([
                'attachment' => 'Attachment remote dikelola oleh service modul.',
            ]);
        }

        $connection = $this->tenantDatabases->connect($assignment->module->key);

        try {
            $this->ensureSchema($connection);

            return $callback($connection);
        } finally {
            $this->tenantDatabases->disconnect();
            $this->storage->forget();
        }
    }

    private function ensureSchema(string $connection): void
    {
        $schema = $this->database->connection($connection)->getSchemaBuilder();

        if (! $schema->hasTable('module_transaction_attachments')) {
            $schema->create('module_transaction_attachments', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('transaction_id')->index();
                $table->string('path');
                $table->string('original_name', 180);
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes');
                $table->uuid('uploaded_by')->nullable()->index();
                $table->string('scan_status', 30)->default('clean')->index();
                $table->timestamps();
                $table->index(['transaction_id', 'created_at']);
            });
        }
    }

    private function transactionForUpdate(string $connection, string $sectionKey, string $transactionId): object
    {
        $transaction = $this->database->connection($connection)
            ->table('module_transactions')
            ->where('section_key', $sectionKey)
            ->where('id', $transactionId)
            ->lockForUpdate()
            ->first();

        abort_unless($transaction, 404);

        return $transaction;
    }

    private function assertTransactionExists(string $connection, string $sectionKey, string $transactionId): object
    {
        $transaction = $this->database->connection($connection)
            ->table('module_transactions')
            ->where('section_key', $sectionKey)
            ->where('id', $transactionId)
            ->first();

        abort_unless($transaction, 404);

        return $transaction;
    }

    private function assertQuota(TenantModule $assignment, int $bytes): void
    {
        $storage = $assignment->storage;

        if ($storage?->quota_bytes !== null && ($storage->used_bytes + $bytes) > $storage->quota_bytes) {
            throw ValidationException::withMessages([
                'attachment' => 'Quota storage modul tidak mencukupi untuk file ini.',
            ]);
        }
    }
}
