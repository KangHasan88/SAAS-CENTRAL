<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_module_storages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_module_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('driver', 20)->default('local');
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedBigInteger('quota_bytes')->nullable();
            $table->unsignedBigInteger('used_bytes')->default(0);
            $table->text('configuration')->nullable();
            $table->timestamp('provisioned_at')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_module_storages');
    }
};
