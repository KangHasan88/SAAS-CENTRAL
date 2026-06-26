<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->string('pricing_model', 30)->default('flat')->after('sort_order')->index();
            $table->unsignedBigInteger('default_price_cents')->default(0)->after('pricing_model');
            $table->char('default_price_currency', 3)->default('IDR')->after('default_price_cents');
            $table->text('pricing_notes')->nullable()->after('default_price_currency');
        });

        Schema::table('tenant_modules', function (Blueprint $table): void {
            $table->string('pricing_mode', 30)->default('inherit')->after('settings')->index();
            $table->unsignedBigInteger('negotiated_price_cents')->nullable()->after('pricing_mode');
            $table->char('price_currency', 3)->default('IDR')->after('negotiated_price_cents');
            $table->text('pricing_notes')->nullable()->after('price_currency');
        });

        Schema::table('central_subscriptions', function (Blueprint $table): void {
            $table->string('pricing_mode', 30)->default('package')->after('status')->index();
            $table->unsignedBigInteger('negotiated_price_cents')->nullable()->after('pricing_mode');
            $table->unsignedBigInteger('flat_price_cents')->nullable()->after('negotiated_price_cents');
            $table->string('contract_number', 100)->nullable()->after('flat_price_cents');
            $table->date('contract_starts_on')->nullable()->after('contract_number');
            $table->date('contract_ends_on')->nullable()->after('contract_starts_on');
        });
    }

    public function down(): void
    {
        Schema::table('central_subscriptions', function (Blueprint $table): void {
            $table->dropColumn([
                'pricing_mode',
                'negotiated_price_cents',
                'flat_price_cents',
                'contract_number',
                'contract_starts_on',
                'contract_ends_on',
            ]);
        });

        Schema::table('tenant_modules', function (Blueprint $table): void {
            $table->dropColumn([
                'pricing_mode',
                'negotiated_price_cents',
                'price_currency',
                'pricing_notes',
            ]);
        });

        Schema::table('modules', function (Blueprint $table): void {
            $table->dropColumn([
                'pricing_model',
                'default_price_cents',
                'default_price_currency',
                'pricing_notes',
            ]);
        });
    }
};
