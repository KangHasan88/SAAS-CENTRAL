<?php

namespace App\Modules;

use App\Models\Central\TenantModule;
use App\Modules\Contracts\ModuleDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

abstract class BaseModuleDefinition implements ModuleDefinition
{
    public function schemaVersion(): string
    {
        return 'v3';
    }

    public function description(): string
    {
        return 'Modul tenant siap dikembangkan dengan database dan storage terisolasi.';
    }

    public function defaultSettings(): array
    {
        return [];
    }

    public function navigation(): array
    {
        return [
            ['label' => 'Ringkasan', 'icon' => 'bi-speedometer2'],
            ['label' => 'Data', 'icon' => 'bi-table'],
            ['label' => 'Laporan', 'icon' => 'bi-file-earmark-bar-graph'],
            ['label' => 'Pengaturan', 'icon' => 'bi-sliders'],
        ];
    }

    public function transactionSections(): array
    {
        return [
            [
                'key' => 'main',
                'title' => 'Transaksi utama',
                'description' => 'Area kerja awal untuk input, validasi, dan monitoring transaksi modul.',
                'icon' => 'bi-table',
                'metrics' => [
                    ['label' => 'Draft', 'value' => '0'],
                    ['label' => 'Menunggu approval', 'value' => '0'],
                    ['label' => 'Selesai', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'create-transaction', 'label' => 'Buat transaksi', 'icon' => 'bi-plus-circle'],
                    ['key' => 'import-data', 'label' => 'Import data', 'icon' => 'bi-cloud-arrow-up'],
                ],
                'columns' => ['Nomor', 'Tanggal', 'Status', 'Aksi'],
                'empty' => 'Belum ada transaksi pada modul ini.',
            ],
        ];
    }

    public function install(TenantModule $assignment, string $connection): void
    {
        if (! Schema::connection($connection)->hasTable('module_installations')) {
            Schema::connection($connection)->create('module_installations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('tenant_id');
                $table->string('module_key', 50);
                $table->string('schema_version', 20)->default('v3');
                $table->timestamps();
                $table->unique(['tenant_id', 'module_key']);
            });
        }

        if (! Schema::connection($connection)->hasTable('module_transactions')) {
            Schema::connection($connection)->create('module_transactions', function (Blueprint $table): void {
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
        }
    }
}
