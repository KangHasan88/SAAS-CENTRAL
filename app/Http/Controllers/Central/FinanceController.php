<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'payment_q' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'in:pending,confirmed,failed,void'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payments_per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'receivable_q' => ['nullable', 'string', 'max:100'],
            'receivable_status' => ['nullable', 'in:issued,partial,overdue'],
            'receivables_per_page' => ['nullable', 'integer', 'in:10,25,50'],
        ]);
        $paymentPerPage = (int) ($filters['payments_per_page'] ?? 10);
        $receivablePerPage = (int) ($filters['receivables_per_page'] ?? 10);

        $paymentQuery = $this->paymentQuery($filters)->with(['tenant', 'invoice']);

        $receivableQuery = $this->receivableQuery($filters)->with('tenant');

        return view('central.finance.index', [
            'filters' => $filters,
            'paymentTotal' => (clone $paymentQuery)->count(),
            'receivableTotal' => (clone $receivableQuery)->count(),
            'paidAmount' => Payment::query()->where('status', 'confirmed')->sum('amount_cents'),
            'withholdingTaxAmount' => Payment::query()
                ->where('status', 'confirmed')
                ->get(['metadata'])
                ->sum(fn (Payment $payment): int => $payment->withholdingTaxCents()),
            'pendingAmount' => Payment::query()->where('status', 'pending')->sum('amount_cents'),
            'receivableAmount' => Invoice::query()
                ->whereIn('status', ['issued', 'overdue', 'partial'])
                ->selectRaw('coalesce(sum(total_cents - paid_cents), 0) as balance')
                ->value('balance'),
            'overdueInvoiceCount' => Invoice::query()->where('status', 'overdue')->count(),
            'paymentMethods' => Payment::query()
                ->whereNotNull('method')
                ->select('method')
                ->distinct()
                ->orderBy('method')
                ->pluck('method'),
            'payments' => $paymentQuery
                ->latest()
                ->paginate($paymentPerPage, ['*'], 'payments_page')
                ->withQueryString(),
            'receivables' => $receivableQuery
                ->orderBy('due_on')
                ->paginate($receivablePerPage, ['*'], 'receivables_page')
                ->withQueryString(),
        ]);
    }

    public function exportPayments(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'payment_q' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'in:pending,confirmed,failed,void'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);
        $filename = 'central-payments-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['reference', 'tenant', 'tenant_slug', 'invoice', 'status', 'method', 'received_at', 'cash_amount', 'pph23_withholding', 'settlement', 'currency']);

            $this->paymentQuery($filters)
                ->with(['tenant', 'invoice'])
                ->chunkById(500, function ($payments) use ($stream): void {
                    foreach ($payments as $payment) {
                        fputcsv($stream, array_map($this->safeCsv(...), [
                            $payment->reference,
                            $payment->tenant?->name,
                            $payment->tenant?->slug,
                            $payment->invoice?->number,
                            $payment->status,
                            $payment->method,
                            $payment->received_at?->toDateTimeString(),
                            $this->rupiahAmount($payment->amount_cents),
                            $this->rupiahAmount($payment->withholdingTaxCents()),
                            $this->rupiahAmount($payment->settlementCents()),
                            $payment->currency,
                        ]));
                    }
                });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportReceivables(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'receivable_q' => ['nullable', 'string', 'max:100'],
            'receivable_status' => ['nullable', 'in:issued,partial,overdue'],
        ]);
        $filename = 'central-receivables-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['invoice', 'tenant', 'tenant_slug', 'status', 'due_on', 'total', 'paid', 'outstanding', 'paid_percent', 'currency']);

            $this->receivableQuery($filters)
                ->with('tenant')
                ->chunkById(500, function ($invoices) use ($stream): void {
                    foreach ($invoices as $invoice) {
                        $paidPercent = $invoice->total_cents > 0 ? min(100, round(($invoice->paid_cents / $invoice->total_cents) * 100)) : 0;
                        fputcsv($stream, array_map($this->safeCsv(...), [
                            $invoice->number,
                            $invoice->tenant?->name,
                            $invoice->tenant?->slug,
                            $invoice->status,
                            $invoice->due_on?->toDateString(),
                            $this->rupiahAmount($invoice->total_cents),
                            $this->rupiahAmount($invoice->paid_cents),
                            $this->rupiahAmount($invoice->balanceCents()),
                            (string) $paidPercent,
                            $invoice->currency,
                        ]));
                    }
                });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function paymentQuery(array $filters)
    {
        return Payment::query()
            ->when($filters['payment_q'] ?? null, function ($query, string $search): void {
                $escapedSearch = $this->escapeLike($search);

                $query->where(function ($query) use ($escapedSearch): void {
                    $query->where('reference', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('tenant', function ($query) use ($escapedSearch): void {
                            $query->where('name', 'like', "%{$escapedSearch}%")
                                ->orWhere('slug', 'like', "%{$escapedSearch}%");
                        })
                        ->orWhereHas('invoice', fn ($query) => $query->where('number', 'like', "%{$escapedSearch}%"));
                });
            })
            ->when($filters['payment_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['payment_method'] ?? null, fn ($query, string $method) => $query->where('method', $method));
    }

    private function receivableQuery(array $filters)
    {
        return Invoice::query()
            ->whereIn('status', ['issued', 'overdue', 'partial'])
            ->whereColumn('paid_cents', '<', 'total_cents')
            ->when($filters['receivable_q'] ?? null, function ($query, string $search): void {
                $escapedSearch = $this->escapeLike($search);

                $query->where(function ($query) use ($escapedSearch): void {
                    $query->where('number', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('tenant', function ($query) use ($escapedSearch): void {
                            $query->where('name', 'like', "%{$escapedSearch}%")
                                ->orWhere('slug', 'like', "%{$escapedSearch}%");
                        });
                });
            })
            ->when($filters['receivable_status'] ?? null, fn ($query, string $status) => $query->where('status', $status));
    }

    private function escapeLike(string $value): string
    {
        return addcslashes(trim($value), '%_\\');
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
