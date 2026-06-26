<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('central_notifications')) {
            return;
        }

        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE central_notifications DROP INDEX central_notifications_notifiable_type_notifiable_id_index');
            DB::statement('ALTER TABLE central_notifications MODIFY notifiable_id CHAR(36) NULL');
            DB::statement('CREATE INDEX central_notifications_notifiable_type_notifiable_id_index ON central_notifications (notifiable_type, notifiable_id)');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('central_notifications')) {
            return;
        }

        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE central_notifications DROP INDEX central_notifications_notifiable_type_notifiable_id_index');
            DB::statement('ALTER TABLE central_notifications MODIFY notifiable_id BIGINT UNSIGNED NULL');
            DB::statement('CREATE INDEX central_notifications_notifiable_type_notifiable_id_index ON central_notifications (notifiable_type, notifiable_id)');
        }
    }
};
