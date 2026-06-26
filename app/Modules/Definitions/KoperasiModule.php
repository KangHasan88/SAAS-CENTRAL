<?php

namespace App\Modules\Definitions;

use App\Models\Central\TenantModule;
use App\Modules\BaseModuleDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class KoperasiModule extends BaseModuleDefinition
{
    public function key(): string
    {
        return 'koperasi';
    }

    public function name(): string
    {
        return 'Koperasi';
    }

    public function description(): string
    {
        return 'Kelola anggota, simpanan, pinjaman, transaksi, dan laporan koperasi tenant.';
    }

    public function navigation(): array
    {
        return [
            ['label' => 'Anggota', 'icon' => 'bi-people'],
            ['label' => 'Simpanan', 'icon' => 'bi-wallet2'],
            ['label' => 'Pinjaman', 'icon' => 'bi-cash-coin'],
            ['label' => 'SHU', 'icon' => 'bi-pie-chart'],
        ];
    }

    public function defaultSettings(): array
    {
        return [
            'source_app' => 'Koperasi remote_stage',
            'savings_enabled' => true,
            'loan_enabled' => true,
            'pos_enabled' => true,
            'stock_enabled' => true,
            'shu_enabled' => true,
        ];
    }

    public function transactionSections(): array
    {
        return [
            [
                'key' => 'member-savings',
                'title' => 'Simpanan anggota',
                'description' => 'Catat setoran, penarikan, koreksi saldo, dan approval simpanan.',
                'icon' => 'bi-wallet2',
                'metrics' => [
                    ['label' => 'Setoran draft', 'value' => '0'],
                    ['label' => 'Menunggu approval', 'value' => '0'],
                    ['label' => 'Posting hari ini', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'input-deposit', 'label' => 'Input setoran', 'icon' => 'bi-plus-circle'],
                    ['key' => 'input-withdrawal', 'label' => 'Input penarikan', 'icon' => 'bi-dash-circle'],
                ],
                'columns' => ['Anggota', 'Jenis', 'Nominal', 'Status'],
                'empty' => 'Belum ada transaksi simpanan.',
            ],
            [
                'key' => 'loans',
                'title' => 'Pinjaman dan angsuran',
                'description' => 'Kelola pengajuan pinjaman, pencairan, jadwal angsuran, dan pembayaran.',
                'icon' => 'bi-cash-coin',
                'metrics' => [
                    ['label' => 'Pengajuan', 'value' => '0'],
                    ['label' => 'Aktif', 'value' => '0'],
                    ['label' => 'Jatuh tempo', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'create-loan', 'label' => 'Ajukan pinjaman', 'icon' => 'bi-file-earmark-plus'],
                    ['key' => 'input-installment', 'label' => 'Input angsuran', 'icon' => 'bi-receipt'],
                ],
                'columns' => ['Anggota', 'Produk', 'Outstanding', 'Status'],
                'empty' => 'Belum ada transaksi pinjaman.',
            ],
            [
                'key' => 'pos-stock',
                'title' => 'POS, pembelian, dan stok',
                'description' => 'Kelola POS, pembelian, pemasok, kartu stok, stok opname, dan hutang supplier.',
                'icon' => 'bi-cart-check',
                'metrics' => [
                    ['label' => 'Penjualan draft', 'value' => '0'],
                    ['label' => 'Pembelian', 'value' => '0'],
                    ['label' => 'Low stock', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'open-pos', 'label' => 'Buka POS', 'icon' => 'bi-cart-plus'],
                    ['key' => 'input-purchase', 'label' => 'Input pembelian', 'icon' => 'bi-bag-plus'],
                ],
                'columns' => ['Referensi', 'Jenis', 'Nominal', 'Status'],
                'empty' => 'Belum ada transaksi POS, pembelian, atau stok.',
            ],
            [
                'key' => 'reports-shu',
                'title' => 'Laporan dan SHU',
                'description' => 'Pantau laporan koperasi, tutup periode, perhitungan, dan pembagian SHU.',
                'icon' => 'bi-pie-chart',
                'metrics' => [
                    ['label' => 'Laporan', 'value' => '0'],
                    ['label' => 'Periode SHU', 'value' => '0'],
                    ['label' => 'Approval', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'view-report', 'label' => 'Lihat laporan', 'icon' => 'bi-graph-up'],
                    ['key' => 'process-shu', 'label' => 'Proses SHU', 'icon' => 'bi-pie-chart'],
                ],
                'columns' => ['Periode', 'Jenis', 'Status', 'Aksi'],
                'empty' => 'Belum ada laporan atau periode SHU.',
            ],
        ];
    }

    public function install(TenantModule $assignment, string $connection): void
    {
        parent::install($assignment, $connection);

        $schema = Schema::connection($connection);

        if (! $schema->hasTable('cooperative_profiles')) {
            $schema->create('cooperative_profiles', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('legal_number')->nullable();
                $table->text('address')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('invoice_prefix')->default('INV');
                $table->string('timezone')->default('Asia/Jakarta');
                $table->string('currency', 3)->default('IDR');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('branches')) {
            $schema->create('branches', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->text('address')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('warehouses')) {
            $schema->create('warehouses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('name');
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('members')) {
            $schema->create('members', function (Blueprint $table): void {
                $table->id();
                $table->string('member_number')->unique();
                $table->string('name');
                $table->string('identity_number')->nullable()->index();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->string('member_type')->default('regular');
                $table->string('status')->default('active');
                $table->date('join_date')->nullable();
                $table->date('exit_date')->nullable();
                $table->decimal('credit_limit', 18, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('suppliers')) {
            $schema->create('suppliers', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->unsignedInteger('payment_term_days')->default(0);
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('categories')) {
            $schema->create('categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('type')->default('goods');
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('units')) {
            $schema->create('units', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('symbol');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('products')) {
            $schema->create('products', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('sku')->unique();
                $table->string('barcode')->nullable()->index();
                $table->string('name');
                $table->string('type')->default('physical_good');
                $table->decimal('cost_price', 18, 2)->default(0);
                $table->decimal('member_price', 18, 2)->default(0);
                $table->decimal('public_price', 18, 2)->default(0);
                $table->decimal('min_stock', 18, 3)->default(0);
                $table->boolean('track_stock')->default(true);
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        $this->installTransactions($connection);
        $this->installSavingsLoansAndShu($connection);
    }

    private function installTransactions(string $connection): void
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('purchases')) {
            $schema->create('purchases', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                $table->string('purchase_number')->unique();
                $table->date('purchase_date');
                $table->date('due_date')->nullable();
                $table->decimal('grand_total', 18, 2)->default(0);
                $table->decimal('paid_total', 18, 2)->default(0);
                $table->string('payment_status')->default('unpaid');
                $table->string('receive_status')->default('draft');
                $table->string('status')->default('draft');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('sales')) {
            $schema->create('sales', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('sale_number')->unique();
                $table->dateTime('sale_date');
                $table->string('buyer_type')->default('member');
                $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
                $table->string('public_customer_name')->nullable();
                $table->decimal('grand_total', 18, 2)->default(0);
                $table->decimal('paid_total', 18, 2)->default(0);
                $table->string('payment_status')->default('unpaid');
                $table->string('status')->default('draft');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('stock_balances')) {
            $schema->create('stock_balances', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('quantity', 18, 3)->default(0);
                $table->timestamps();
                $table->unique(['warehouse_id', 'product_id']);
            });
        }

        if (! $schema->hasTable('stock_movements')) {
            $schema->create('stock_movements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->dateTime('movement_date');
                $table->string('movement_type');
                $table->string('reference_type');
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->decimal('quantity_in', 18, 3)->default(0);
                $table->decimal('quantity_out', 18, 3)->default(0);
                $table->decimal('balance_after', 18, 3)->default(0);
                $table->timestamps();
            });
        }
    }

    private function installSavingsLoansAndShu(string $connection): void
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('savings_accounts')) {
            $schema->create('savings_accounts', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('saving_type');
                $table->decimal('balance', 18, 2)->default(0);
                $table->string('status')->default('active');
                $table->timestamps();
                $table->unique(['member_id', 'saving_type']);
            });
        }

        if (! $schema->hasTable('savings_transactions')) {
            $schema->create('savings_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->foreignId('savings_account_id')->constrained('savings_accounts')->cascadeOnDelete();
                $table->dateTime('transaction_date');
                $table->string('transaction_type');
                $table->decimal('amount', 18, 2);
                $table->string('reference')->nullable();
                $table->string('status')->default('posted');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('loans')) {
            $schema->create('loans', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('loan_number')->unique();
                $table->date('application_date');
                $table->date('disbursement_date')->nullable();
                $table->decimal('principal_amount', 18, 2);
                $table->decimal('interest_rate', 8, 4)->default(0);
                $table->unsignedInteger('term_months')->default(1);
                $table->decimal('installment_amount', 18, 2)->default(0);
                $table->decimal('remaining_amount', 18, 2)->default(0);
                $table->string('approval_status')->default('approved');
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('loan_installments')) {
            $schema->create('loan_installments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
                $table->unsignedInteger('installment_number');
                $table->date('due_date');
                $table->decimal('total_amount', 18, 2)->default(0);
                $table->decimal('paid_amount', 18, 2)->default(0);
                $table->decimal('remaining_amount', 18, 2)->default(0);
                $table->string('status')->default('open');
                $table->timestamps();
                $table->unique(['loan_id', 'installment_number']);
            });
        }

        if (! $schema->hasTable('shu_periods')) {
            $schema->create('shu_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('net_profit', 18, 2)->default(0);
                $table->string('status')->default('draft');
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('settings')) {
            $schema->create('settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }
    }
}
