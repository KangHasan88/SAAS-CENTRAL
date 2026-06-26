<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_billing_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name');
            $table->string('billing_cycle', 20)->default('monthly')->index();
            $table->unsignedBigInteger('price_cents')->default(0);
            $table->char('currency', 3)->default('IDR');
            $table->boolean('is_active')->default(true)->index();
            $table->json('features')->nullable();
            $table->timestamps();
        });

        Schema::create('central_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_plan_id')->nullable()->constrained('central_billing_plans')->nullOnDelete();
            $table->string('status', 30)->default('trialing')->index();
            $table->date('started_on')->nullable();
            $table->date('trial_ends_on')->nullable();
            $table->date('current_period_starts_on')->nullable();
            $table->date('current_period_ends_on')->nullable();
            $table->date('cancelled_on')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique('tenant_id');
            $table->index(['status', 'current_period_ends_on']);
        });

        Schema::create('central_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('central_subscriptions')->nullOnDelete();
            $table->string('number', 80)->unique();
            $table->string('status', 30)->default('draft')->index();
            $table->date('issued_on')->nullable();
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('subtotal_cents')->default(0);
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->unsignedBigInteger('tax_cents')->default(0);
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->char('currency', 3)->default('IDR');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'due_on']);
        });

        Schema::create('central_invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('central_invoices')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount_cents')->default(0);
            $table->unsignedBigInteger('amount_cents')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('central_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('central_invoices')->nullOnDelete();
            $table->string('reference', 100)->unique();
            $table->string('status', 30)->default('pending')->index();
            $table->string('method', 50)->nullable();
            $table->unsignedBigInteger('amount_cents')->default(0);
            $table->char('currency', 3)->default('IDR');
            $table->timestamp('received_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'received_at']);
        });

        Schema::create('central_chart_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('type', 30)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('central_journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('number', 80)->unique();
            $table->date('posted_on')->nullable()->index();
            $table->string('source', 50)->default('manual')->index();
            $table->nullableMorphs('sourceable');
            $table->text('memo')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('central_journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('central_journal_entries')->cascadeOnDelete();
            $table->foreignId('chart_account_id')->constrained('central_chart_accounts')->restrictOnDelete();
            $table->foreignUuid('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('debit_cents')->default(0);
            $table->bigInteger('credit_cents')->default(0);
            $table->text('memo')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'chart_account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_journal_lines');
        Schema::dropIfExists('central_journal_entries');
        Schema::dropIfExists('central_chart_accounts');
        Schema::dropIfExists('central_payments');
        Schema::dropIfExists('central_invoice_items');
        Schema::dropIfExists('central_invoices');
        Schema::dropIfExists('central_subscriptions');
        Schema::dropIfExists('central_billing_plans');
    }
};
