<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Models\Central\JournalEntry;
use App\Models\Central\Module;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportingController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $this->filters($request);

        $data = $this->reportData($filters);

        return view('central.reporting.index', $data);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $data = $this->reportData($filters);
        $filename = 'central-reporting-summary-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $stream = fopen('php://output', 'wb');

            fputcsv($stream, ['section', 'metric', 'value']);
            foreach ([
                'tenant_count' => $data['tenantCount'],
                'active_tenant_count' => $data['activeTenantCount'],
                'module_count' => $data['moduleCount'],
                'enabled_module_count' => $data['enabledModuleCount'],
                'monthly_revenue' => $this->rupiahAmount($data['monthlyRevenue']),
                'open_receivable' => $this->rupiahAmount($data['openReceivable']),
                'tax_invoice_count' => $data['taxInvoiceCount'],
                'taxable_base' => $this->rupiahAmount($data['taxableBase']),
                'tax_amount' => $this->rupiahAmount($data['taxAmount']),
                'withholding_tax_amount' => $this->rupiahAmount($data['withholdingTaxAmount']),
                'non_taxable_base' => $this->rupiahAmount($data['nonTaxableBase']),
                'posted_journal_count' => $data['postedJournalCount'],
                'unbalanced_journal_count' => $data['unbalancedJournalCount'],
                'paid_invoice_count' => $data['paidInvoiceCount'],
                'partial_invoice_count' => $data['partialInvoiceCount'],
            ] as $metric => $value) {
                fputcsv($stream, array_map($this->safeCsv(...), ['kpi', $metric, $value]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'status', 'total']);
            foreach ($data['tenantStatusRows'] as $row) {
                fputcsv($stream, array_map($this->safeCsv(...), ['tenant_status', $row->status, $row->total]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'module', 'key', 'deployment', 'available', 'enabled_tenant_count']);
            foreach ($data['moduleRows'] as $module) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'module_adoption',
                    $module->name,
                    $module->key,
                    $module->isRemote() ? 'remote' : 'embedded',
                    $module->is_available ? 'yes' : 'no',
                    $module->enabled_tenant_count,
                ]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'method', 'status', 'total', 'cash_amount', 'pph23_withholding']);
            foreach ($data['paymentRows'] as $row) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'collection',
                    $row->method,
                    $row->status,
                    $row->total,
                    $this->rupiahAmount((int) $row->amount_cents),
                    $this->rupiahAmount((int) $row->withholding_tax_cents),
                ]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'perlakuan_pajak', 'label_pajak', 'invoice_count', 'dpp_subtotal', 'pajak', 'total_invoice']);
            foreach ($data['taxRows'] as $row) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'tax_recap',
                    $row['tax_treatment'],
                    $row['tax_label'],
                    $row['invoice_count'],
                    $this->rupiahAmount($row['subtotal_cents']),
                    $this->rupiahAmount($row['tax_cents']),
                    $this->rupiahAmount($row['total_cents']),
                ]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'bucket', 'open_invoice_count', 'outstanding']);
            foreach ($data['invoiceAgingRows'] as $bucket => $row) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'invoice_aging',
                    $bucket,
                    $row['count'],
                    $this->rupiahAmount($row['amount_cents']),
                ]));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $request->merge(collect($request->only(['payment_status', 'payment_method']))
            ->map(fn ($value) => is_string($value) ? trim($value) : $value)
            ->all());

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'payment_status' => ['nullable', 'in:pending,confirmed,failed'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);

        foreach (['payment_status', 'payment_method'] as $field) {
            if (($validated[$field] ?? '') === '') {
                unset($validated[$field]);
            }
        }

        return $validated;
    }

    private function reportData(array $filters): array
    {
        $dateFrom = filled($filters['date_from'] ?? null)
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : now()->startOfMonth();
        $dateTo = filled($filters['date_to'] ?? null)
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : now()->endOfMonth();

        $paymentScope = Payment::query()
            ->whereBetween('received_at', [$dateFrom, $dateTo])
            ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_method'] ?? null, fn ($query, $method) => $query->where('method', $method));
        $taxRows = $this->taxRows($dateFrom, $dateTo);
        $withholdingTaxAmount = (clone $paymentScope)
            ->where('status', 'confirmed')
            ->get(['metadata'])
            ->sum(fn (Payment $payment): int => $payment->withholdingTaxCents());

        return [
            'filters' => $filters,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'tenantCount' => Tenant::query()->count(),
            'activeTenantCount' => Tenant::query()->where('status', 'active')->count(),
            'moduleCount' => Module::query()->where('is_available', true)->count(),
            'enabledModuleCount' => TenantModule::query()->where('is_enabled', true)->count(),
            'monthlyRevenue' => (clone $paymentScope)
                ->where('status', 'confirmed')
                ->sum('amount_cents'),
            'openReceivable' => Invoice::query()
                ->whereIn('status', ['issued', 'partial', 'overdue'])
                ->whereColumn('paid_cents', '<', 'total_cents')
                ->selectRaw('coalesce(sum(total_cents - paid_cents), 0) as balance')
                ->value('balance'),
            'postedJournalCount' => JournalEntry::query()->where('status', 'posted')->count(),
            'unbalancedJournalCount' => $this->unbalancedJournalCount(),
            'paidInvoiceCount' => Invoice::query()->where('status', 'paid')->count(),
            'partialInvoiceCount' => Invoice::query()->where('status', 'partial')->count(),
            'taxInvoiceCount' => $taxRows->sum('invoice_count'),
            'taxableBase' => $taxRows->whereIn('tax_treatment', ['standard', 'non_pkp'])->sum('subtotal_cents'),
            'taxAmount' => $taxRows->sum('tax_cents'),
            'withholdingTaxAmount' => $withholdingTaxAmount,
            'nonTaxableBase' => $taxRows->whereIn('tax_treatment', ['non_taxable', 'exempt'])->sum('subtotal_cents'),
            'tenantStatusRows' => Tenant::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->orderBy('status')
                ->get(),
            'moduleRows' => Module::query()
                ->withCount(['tenantAssignments as enabled_tenant_count' => fn ($query) => $query->where('is_enabled', true)])
                ->orderByDesc('enabled_tenant_count')
                ->orderBy('name')
                ->limit(15)
                ->get(),
            'paymentMethods' => Payment::query()->select('method')->distinct()->whereNotNull('method')->orderBy('method')->pluck('method'),
            'paymentRows' => (clone $paymentScope)
                ->selectRaw('coalesce(method, ?) as method, status, count(*) as total, coalesce(sum(amount_cents), 0) as amount_cents', ['unknown'])
                ->groupBy('method', 'status')
                ->orderByDesc('amount_cents')
                ->get()
                ->map(function ($row) use ($dateFrom, $dateTo, $filters) {
                    $row->withholding_tax_cents = Payment::query()
                        ->whereBetween('received_at', [$dateFrom, $dateTo])
                        ->where('status', $row->status)
                        ->when($row->method === 'unknown', fn ($query) => $query->whereNull('method'), fn ($query) => $query->where('method', $row->method))
                        ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                        ->when($filters['payment_method'] ?? null, fn ($query, $method) => $query->where('method', $method))
                        ->get(['metadata'])
                        ->sum(fn (Payment $payment): int => $payment->withholdingTaxCents());

                    return $row;
                }),
            'invoiceAgingRows' => $this->invoiceAgingRows(),
            'taxRows' => $taxRows,
        ];
    }

    private function taxRows(Carbon $dateFrom, Carbon $dateTo): \Illuminate\Support\Collection
    {
        $labels = [
            'standard' => 'Kena pajak standar',
            'non_pkp' => 'Customer non-PKP',
            'non_taxable' => 'Tidak kena pajak',
            'exempt' => 'Dibebaskan pajak',
        ];

        $rows = Invoice::query()
            ->whereNotIn('status', ['void'])
            ->whereBetween('issued_on', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->get(['subtotal_cents', 'tax_cents', 'total_cents', 'metadata'])
            ->groupBy(fn (Invoice $invoice): string => (string) data_get($invoice->metadata, 'customer.tax_treatment', 'standard'))
            ->map(function ($invoices, string $taxTreatment) use ($labels): array {
                $first = $invoices->first();

                return [
                    'tax_treatment' => $taxTreatment,
                    'tax_treatment_label' => $labels[$taxTreatment] ?? $taxTreatment,
                    'tax_label' => (string) data_get($first?->metadata, 'tax.label', config('billing.tax.label', 'PPN')),
                    'invoice_count' => $invoices->count(),
                    'subtotal_cents' => (int) $invoices->sum('subtotal_cents'),
                    'tax_cents' => (int) $invoices->sum('tax_cents'),
                    'total_cents' => (int) $invoices->sum('total_cents'),
                ];
            })
            ->sortBy(fn (array $row): int => match ($row['tax_treatment']) {
                'standard' => 0,
                'non_pkp' => 1,
                'non_taxable' => 2,
                'exempt' => 3,
                default => 9,
            })
            ->values();

        return $rows;
    }

    private function invoiceAgingRows(): array
    {
        $openInvoices = Invoice::query()
            ->whereIn('status', ['issued', 'partial', 'overdue'])
            ->whereColumn('paid_cents', '<', 'total_cents')
            ->get(['due_on', 'total_cents', 'paid_cents']);

        $buckets = [
            'Belum jatuh tempo' => ['count' => 0, 'amount_cents' => 0],
            '1-30 hari' => ['count' => 0, 'amount_cents' => 0],
            '31-60 hari' => ['count' => 0, 'amount_cents' => 0],
            '> 60 hari' => ['count' => 0, 'amount_cents' => 0],
        ];

        foreach ($openInvoices as $invoice) {
            $balance = max(0, $invoice->total_cents - $invoice->paid_cents);
            $bucket = 'Belum jatuh tempo';

            if ($invoice->due_on !== null && $invoice->due_on->isPast()) {
                $days = $invoice->due_on->diffInDays(now());
                $bucket = match (true) {
                    $days <= 30 => '1-30 hari',
                    $days <= 60 => '31-60 hari',
                    default => '> 60 hari',
                };
            }

            $buckets[$bucket]['count']++;
            $buckets[$bucket]['amount_cents'] += $balance;
        }

        return $buckets;
    }

    private function unbalancedJournalCount(): int
    {
        return (int) DB::table('central_journal_entries')
            ->leftJoin('central_journal_lines', 'central_journal_entries.id', '=', 'central_journal_lines.journal_entry_id')
            ->select('central_journal_entries.id')
            ->groupBy('central_journal_entries.id')
            ->havingRaw('coalesce(sum(central_journal_lines.debit_cents), 0) <> coalesce(sum(central_journal_lines.credit_cents), 0)')
            ->get()
            ->count();
    }

    private function rupiahAmount(int $cents): string
    {
        return (string) ((int) round($cents / 100));
    }

    private function safeCsv(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[=+\-@]/', $value) ? "'{$value}" : $value;
    }
}
