<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->string('deployment_mode', 20)->default('embedded')->after('description')->index();
            $table->string('remote_base_url')->nullable()->after('deployment_mode');
            $table->string('remote_health_path')->default('/health')->after('remote_base_url');
            $table->string('remote_launch_path')->default('/sso/launch')->after('remote_health_path');
            $table->json('manifest')->nullable()->after('remote_launch_path');
        });
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->dropColumn([
                'deployment_mode',
                'remote_base_url',
                'remote_health_path',
                'remote_launch_path',
                'manifest',
            ]);
        });
    }
};
