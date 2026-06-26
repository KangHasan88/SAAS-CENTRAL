<?php

namespace App\Modules\Definitions;

use App\Modules\BaseModuleDefinition;

class DmsModule extends BaseModuleDefinition
{
    public function key(): string
    {
        return 'dms';
    }

    public function name(): string
    {
        return 'Distribution Management';
    }

    public function description(): string
    {
        return 'Kelola produk, pelanggan, order, procurement, stok, delivery, retur, dan laporan distribusi tenant.';
    }

    public function navigation(): array
    {
        return [
            ['label' => 'Produk', 'icon' => 'bi-box'],
            ['label' => 'Pelanggan', 'icon' => 'bi-people'],
            ['label' => 'Sales Order', 'icon' => 'bi-cart-check'],
            ['label' => 'Delivery', 'icon' => 'bi-truck'],
            ['label' => 'Stok', 'icon' => 'bi-boxes'],
            ['label' => 'Laporan', 'icon' => 'bi-file-earmark-bar-graph'],
        ];
    }

    public function defaultSettings(): array
    {
        return [
            'source_app' => 'Private - DMS',
            'product_catalog_enabled' => true,
            'sales_order_enabled' => true,
            'purchase_order_enabled' => true,
            'delivery_enabled' => true,
            'stock_opname_enabled' => true,
            'returns_enabled' => true,
            'reports_enabled' => true,
        ];
    }

    public function transactionSections(): array
    {
        return [
            [
                'key' => 'sales-orders',
                'title' => 'Sales order',
                'description' => 'Alur order pelanggan, approval, picking, packing, invoice, dan delivery order.',
                'icon' => 'bi-cart-check',
                'metrics' => [
                    ['label' => 'Draft', 'value' => '0'],
                    ['label' => 'Picking', 'value' => '0'],
                    ['label' => 'Siap kirim', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'create-order', 'label' => 'Buat order', 'icon' => 'bi-plus-circle'],
                    ['key' => 'proforma-invoice', 'label' => 'Proforma invoice', 'icon' => 'bi-receipt'],
                ],
                'columns' => ['Order', 'Pelanggan', 'Status', 'Aksi'],
                'empty' => 'Belum ada sales order yang diproses.',
            ],
            [
                'key' => 'procurement-stock',
                'title' => 'Procurement dan stok',
                'description' => 'Kelola purchase order, pembelian langsung, consignment, stok masuk/keluar, dan stock opname.',
                'icon' => 'bi-boxes',
                'metrics' => [
                    ['label' => 'PO draft', 'value' => '0'],
                    ['label' => 'Low stock', 'value' => '0'],
                    ['label' => 'Stock opname', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'create-purchase-order', 'label' => 'Buat PO', 'icon' => 'bi-bag-plus'],
                    ['key' => 'stock-opname', 'label' => 'Stock opname', 'icon' => 'bi-clipboard-check'],
                ],
                'columns' => ['Referensi', 'Tipe', 'Status', 'Aksi'],
                'empty' => 'Belum ada transaksi procurement atau stok.',
            ],
            [
                'key' => 'deliveries',
                'title' => 'Delivery dan retur',
                'description' => 'Pantau pengiriman, kurir, route session, retur outbound, dan hadiah/FOC.',
                'icon' => 'bi-truck',
                'metrics' => [
                    ['label' => 'Dijadwalkan', 'value' => '0'],
                    ['label' => 'Dalam perjalanan', 'value' => '0'],
                    ['label' => 'Retur', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'create-delivery', 'label' => 'Buat delivery', 'icon' => 'bi-truck'],
                    ['key' => 'today-couriers', 'label' => 'Lihat kurir hari ini', 'icon' => 'bi-geo-alt'],
                ],
                'columns' => ['Delivery', 'Kurir', 'Status', 'Aksi'],
                'empty' => 'Belum ada transaksi delivery.',
            ],
        ];
    }

    public function permissions(): array
    {
        return [
            ['key' => 'catalog.view', 'label' => 'Lihat katalog produk', 'roles' => ['tenant_admin', 'member']],
            ['key' => 'sales.create', 'label' => 'Buat sales order', 'roles' => ['tenant_admin', 'member']],
            ['key' => 'sales.approve', 'label' => 'Approve sales order', 'roles' => ['tenant_admin']],
            ['key' => 'stock.adjust', 'label' => 'Stock opname dan adjustment', 'roles' => ['tenant_admin']],
            ['key' => 'delivery.manage', 'label' => 'Kelola delivery dan retur', 'roles' => ['tenant_admin', 'member']],
            ['key' => 'reports.view', 'label' => 'Lihat laporan distribusi', 'roles' => ['tenant_admin']],
        ];
    }

    public function numbering(): array
    {
        return [
            'pattern' => 'DMS-{AREA}-YYYYMMDD-XXXX',
            'owner' => 'system',
            'description' => 'Nomor dokumen DMS disiapkan per area seperti sales order, procurement, delivery, dan retur.',
        ];
    }

    public function reports(): array
    {
        return [
            ['key' => 'sales-summary', 'label' => 'Ringkasan sales order', 'description' => 'Total order, status picking, delivery, dan invoice.'],
            ['key' => 'stock-movement', 'label' => 'Mutasi stok', 'description' => 'Pergerakan stok masuk, keluar, opname, dan adjustment.'],
            ['key' => 'delivery-performance', 'label' => 'Performa delivery', 'description' => 'Status pengiriman, retur, dan SLA kurir.'],
        ];
    }
}
