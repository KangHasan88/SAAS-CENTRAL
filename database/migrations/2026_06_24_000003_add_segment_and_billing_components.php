<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('segment', 30)->default('enterprise')->after('timezone')->index();
            $table->string('billing_profile', 50)->default('enterprise_standard')->after('segment')->index();
        });

        Schema::table('tenant_modules', function (Blueprint $table): void {
            $table->unsignedBigInteger('commissioning_price_cents')->default(0)->after('pricing_notes');
            $table->unsignedBigInteger('monthly_price_cents')->nullable()->after('commissioning_price_cents');
            $table->string('commissioning_billing_status', 30)->default('pending')->after('monthly_price_cents')->index();
            $table->date('monthly_billing_starts_on')->nullable()->after('commissioning_billing_status');
            $table->date('last_monthly_billed_on')->nullable()->after('monthly_billing_starts_on');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_modules', function (Blueprint $table): void {
            $table->dropColumn([
                'commissioning_price_cents',
                'monthly_price_cents',
                'commissioning_billing_status',
                'monthly_billing_starts_on',
                'last_monthly_billed_on',
            ]);
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['segment', 'billing_profile']);
        });
    }
};
