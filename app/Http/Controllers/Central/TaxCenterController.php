<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaxCenterController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $this->filters($request);
        $data = $this->data($filters);

        return view('central.tax-center.index', $data);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $data = $this->data($filters);
        $filename = 'central-tax-center-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data): void {
            $stream = fopen('php://output', 'wb');

            fputcsv($stream, ['section', 'metric', 'value']);
            foreach ([
                'invoice_count' => $data['invoiceCount'],
                'taxable_base' => $this->rupiahAmount($data['taxableBase']),
                'ppn_amount' => $this->rupiahAmount($data['ppnAmount']),
                'non_taxable_base' => $this->rupiahAmount($data['nonTaxableBase']),
                'pph23_amount' => $this->rupiahAmount($data['pph23Amount']),
            ] as $metric => $value) {
                fputcsv($stream, array_map($this->safeCsv(...), ['summary', $metric, $value]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'perlakuan_pajak', 'label_pajak', 'invoice_count', 'dpp_subtotal', 'ppn', 'total_invoice']);
            foreach ($data['taxTreatmentRows'] as $row) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'ppn_recap',
                    $row['tax_treatment'],
                    $row['tax_label'],
                    $row['invoice_count'],
                    $this->rupiahAmount($row['subtotal_cents']),
                    $this->rupiahAmount($row['tax_cents']),
                    $this->rupiahAmount($row['total_cents']),
                ]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'invoice', 'tenant', 'tenant_slug', 'status', 'issued_on', 'perlakuan_pajak', 'dpp_subtotal', 'ppn', 'total']);
            foreach ($data['invoiceRows'] as $invoice) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'invoice_tax',
                    $invoice->number,
                    $invoice->tenant?->name,
                    $invoice->tenant?->slug,
                    $invoice->status,
                    $invoice->issued_on?->toDateString(),
                    data_get($invoice->metadata, 'customer.tax_treatment', 'standard'),
                    $this->rupiahAmount($invoice->subtotal_cents),
                    $this->rupiahAmount($invoice->tax_cents),
                    $this->rupiahAmount($invoice->total_cents),
                ]));
            }

            fputcsv($stream, []);
            fputcsv($stream, ['section', 'payment', 'invoice', 'tenant', 'tenant_slug', 'received_at', 'cash_amount', 'pph23', 'bukti_potong']);
            foreach ($data['pph23Rows'] as $payment) {
                fputcsv($stream, array_map($this->safeCsv(...), [
                    'pph23_withholding',
                    $payment->reference,
                    $payment->invoice?->number,
                    $payment->tenant?->name,
                    $payment->tenant?->slug,
                    $payment->received_at?->toDateTimeString(),
                    $this->rupiahAmount($payment->amount_cents),
                    $this->rupiahAmount($payment->withholdingTaxCents()),
                    data_get($payment->metadata, 'withholding_tax_slip'),
                ]));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'tenant_id' => ['nullable', 'uuid', 'exists:tenants,id'],
            'invoice_status' => ['nullable', 'in:draft,issued,partial,paid,overdue,void'],
            'tax_treatment' => ['nullable', 'in:standard,non_pkp,non_taxable,exempt'],
        ]);
    }

    private function data(array $filters): array
    {
        $dateFrom = filled($filters['date_from'] ?? null)
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : now()->startOfMonth();
        $dateTo = filled($filters['date_to'] ?? null)
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : now()->endOfMonth();

        $invoiceRows = Invoice::query()
            ->with('tenant')
            ->whereBetween('issued_on', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->when($filters['tenant_id'] ?? null, fn ($query, string $tenantId) => $query->where('tenant_id', $tenantId))
            ->when($filters['invoice_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->whereNotIn('status', ['void'])
            ->latest('issued_on')
            ->latest('id')
            ->get()
            ->filter(fn (Invoice $invoice): bool => ($filters['tax_treatment'] ?? null) === null
                || data_get($invoice->metadata, 'customer.tax_treatment', 'standard') === $filters['tax_treatment'])
            ->values();

        $pph23Rows = Payment::query()
            ->with(['tenant', 'invoice'])
            ->whereBetween('received_at', [$dateFrom, $dateTo])
            ->where('status', 'confirmed')
            ->when($filters['tenant_id'] ?? null, fn ($query, string $tenantId) => $query->where('tenant_id', $tenantId))
            ->latest('received_at')
            ->latest('id')
            ->get()
            ->filter(fn (Payment $payment): bool => $payment->withholdingTaxCents() > 0)
            ->values();

        $taxTreatmentRows = $this->taxTreatmentRows($invoiceRows);

        return [
            'filters' => $filters,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'invoiceRows' => $invoiceRows->take(50),
            'pph23Rows' => $pph23Rows->take(50),
            'taxTreatmentRows' => $taxTreatmentRows,
            'invoiceCount' => $invoiceRows->count(),
            'taxableBase' => $invoiceRows
                ->filter(fn (Invoice $invoice): bool => in_array(data_get($invoice->metadata, 'customer.tax_treatment', 'standard'), ['standard', 'non_pkp'], true))
                ->sum('subtotal_cents'),
            'ppnAmount' => $invoiceRows->sum('tax_cents'),
            'nonTaxableBase' => $invoiceRows
                ->filter(fn (Invoice $invoice): bool => in_array(data_get($invoice->metadata, 'customer.tax_treatment', 'standard'), ['non_taxable', 'exempt'], true))
                ->sum('subtotal_cents'),
            'pph23Amount' => $pph23Rows->sum(fn (Payment $payment): int => $payment->withholdingTaxCents()),
        ];
    }

    private function taxTreatmentRows(Collection $invoices): Collection
    {
        $labels = [
            'standard' => 'Kena pajak standar',
            'non_pkp' => 'Customer non-PKP',
            'non_taxable' => 'Tidak kena pajak',
            'exempt' => 'Dibebaskan pajak',
        ];

        return $invoices
            ->groupBy(fn (Invoice $invoice): string => (string) data_get($invoice->metadata, 'customer.tax_treatment', 'standard'))
            ->map(function (Collection $rows, string $taxTreatment) use ($labels): array {
                $first = $rows->first();

                return [
                    'tax_treatment' => $taxTreatment,
                    'tax_treatment_label' => $labels[$taxTreatment] ?? $taxTreatment,
                    'tax_label' => (string) data_get($first?->metadata, 'tax.label', config('billing.tax.label', 'PPN')),
                    'invoice_count' => $rows->count(),
                    'subtotal_cents' => (int) $rows->sum('subtotal_cents'),
                    'tax_cents' => (int) $rows->sum('tax_cents'),
                    'total_cents' => (int) $rows->sum('total_cents'),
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
