<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_users', function (Blueprint $table): void {
            $table->string('password')->nullable()->after('email');
            $table->timestamp('password_set_at')->nullable()->after('suspended_at');
            $table->boolean('password_must_be_changed')->default(true)->after('password_set_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_users', function (Blueprint $table): void {
            $table->dropColumn(['password', 'password_set_at', 'password_must_be_changed']);
        });
    }
};
