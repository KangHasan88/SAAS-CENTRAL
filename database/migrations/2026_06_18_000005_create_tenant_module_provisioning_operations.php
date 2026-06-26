<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_module_provisioning_operations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_module_id');
            $table->foreignId('initiated_by_user_id')->nullable();
            $table->string('status', 20)->index();
            $table->string('message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->foreign('tenant_module_id', 'tmpo_tenant_module_fk')
                ->references('id')
                ->on('tenant_modules')
                ->cascadeOnDelete();
            $table->foreign('initiated_by_user_id', 'tmpo_initiated_by_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_module_provisioning_operations');
    }
};
