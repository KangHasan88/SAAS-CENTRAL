<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('central_mfa_secret')->nullable()->after('central_permissions');
            $table->text('central_mfa_recovery_codes')->nullable()->after('central_mfa_secret');
            $table->timestamp('central_mfa_confirmed_at')->nullable()->after('central_mfa_recovery_codes');
            $table->unsignedBigInteger('central_mfa_last_counter')->nullable()->after('central_mfa_confirmed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'central_mfa_secret',
                'central_mfa_recovery_codes',
                'central_mfa_confirmed_at',
                'central_mfa_last_counter',
            ]);
        });
    }
};
