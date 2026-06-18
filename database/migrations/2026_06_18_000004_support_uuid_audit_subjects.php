<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropMorphs('auditable');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('auditable_type');
            $table->string('auditable_id', 64);
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['auditable_type', 'auditable_id']);
            $table->dropColumn(['auditable_type', 'auditable_id']);
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->nullableMorphs('auditable');
        });
    }
};
