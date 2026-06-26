<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->string('remote_health_status', 20)->nullable()->after('manifest')->index();
            $table->timestamp('remote_health_checked_at')->nullable()->after('remote_health_status');
            $table->string('remote_health_message')->nullable()->after('remote_health_checked_at');
        });
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->dropColumn([
                'remote_health_status',
                'remote_health_checked_at',
                'remote_health_message',
            ]);
        });
    }
};
