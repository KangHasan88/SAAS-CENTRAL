<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('customer_type', 30)->default('company')->after('billing_profile')->index();
            $table->string('tax_treatment', 30)->default('standard')->after('customer_type')->index();
            $table->string('tax_identifier', 80)->nullable()->after('tax_treatment');
            $table->text('billing_address')->nullable()->after('tax_identifier');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn([
                'customer_type',
                'tax_treatment',
                'tax_identifier',
                'billing_address',
            ]);
        });
    }
};
