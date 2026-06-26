<?php

namespace App\Modules\Definitions;

use App\Modules\BaseModuleDefinition;

class HrisModule extends BaseModuleDefinition
{
    public function key(): string
    {
        return 'hris';
    }

    public function name(): string
    {
        return 'HRIS';
    }

    public function description(): string
    {
        return 'Kelola data karyawan, absensi, payroll, dan administrasi HR tenant.';
    }

    public function navigation(): array
    {
        return [
            ['label' => 'Karyawan', 'icon' => 'bi-people'],
            ['label' => 'Absensi', 'icon' => 'bi-calendar-check'],
            ['label' => 'Payroll', 'icon' => 'bi-cash-stack'],
            ['label' => 'Laporan', 'icon' => 'bi-file-earmark-bar-graph'],
        ];
    }

    public function defaultSettings(): array
    {
        return [
            'source_app' => 'Project HRIS',
            'max_employees' => 50,
            'payroll_enabled' => false,
            'ess_enabled' => true,
            'leave_enabled' => true,
            'documents_enabled' => true,
        ];
    }

    public function transactionSections(): array
    {
        return [
            [
                'key' => 'employees',
                'title' => 'Administrasi karyawan',
                'description' => 'Kelola onboarding, perubahan data, status kerja, dan approval HR.',
                'icon' => 'bi-people',
                'metrics' => [
                    ['label' => 'Karyawan aktif', 'value' => '0'],
                    ['label' => 'Onboarding', 'value' => '0'],
                    ['label' => 'Approval', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'create-employee', 'label' => 'Tambah karyawan', 'icon' => 'bi-person-plus'],
                    ['key' => 'import-employees', 'label' => 'Import karyawan', 'icon' => 'bi-cloud-arrow-up'],
                ],
                'columns' => ['Karyawan', 'Divisi', 'Status', 'Aksi'],
                'empty' => 'Belum ada data karyawan.',
            ],
            [
                'key' => 'attendance-payroll',
                'title' => 'Absensi dan payroll',
                'description' => 'Pantau transaksi absensi, koreksi, dan persiapan payroll periodik.',
                'icon' => 'bi-calendar-check',
                'metrics' => [
                    ['label' => 'Kehadiran hari ini', 'value' => '0'],
                    ['label' => 'Koreksi', 'value' => '0'],
                    ['label' => 'Payroll draft', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'input-attendance', 'label' => 'Input absensi', 'icon' => 'bi-calendar-plus'],
                ],
                'columns' => ['Periode', 'Jenis', 'Status', 'Aksi'],
                'empty' => 'Belum ada transaksi absensi atau payroll.',
            ],
            [
                'key' => 'leave-documents',
                'title' => 'Cuti dan dokumen HR',
                'description' => 'Kelola request cuti, dokumen karyawan, template kontrak, dan arsip HR.',
                'icon' => 'bi-file-earmark-person',
                'metrics' => [
                    ['label' => 'Request cuti', 'value' => '0'],
                    ['label' => 'Dokumen review', 'value' => '0'],
                    ['label' => 'Published', 'value' => '0'],
                ],
                'actions' => [
                    ['key' => 'review-leave', 'label' => 'Review cuti', 'icon' => 'bi-calendar-check'],
                    ['key' => 'upload-document', 'label' => 'Upload dokumen', 'icon' => 'bi-cloud-arrow-up'],
                ],
                'columns' => ['Karyawan', 'Jenis', 'Status', 'Aksi'],
                'empty' => 'Belum ada transaksi cuti atau dokumen HR.',
            ],
        ];
    }
}
