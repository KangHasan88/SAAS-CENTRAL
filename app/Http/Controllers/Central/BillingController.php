<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\BillingPlan;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Subscription;
use App\Services\Central\AuditLogger;
use App\Services\Central\CentralNotifier;
use App\Services\Central\InvoicePdfRenderer;
use App\Services\Central\ManualInvoiceIssuer;
use App\Services\Central\PaymentJournalPoster;
use App\Services\Central\TenantSubscriptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'subscription_q' => ['nullable', 'string', 'max:100'],
            'subscription_status' => ['nullable', 'in:active,trialing,past_due,canceled'],
            'plan_id' => ['nullable', 'integer', 'exists:central_billing_plans,id'],
            'subscriptions_per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'invoice_q' => ['nullable', 'string', 'max:100'],
            'invoice_status' => ['nullable', 'in:draft,issued,partial,paid,overdue,void'],
            'invoices_per_page' => ['nullable', 'integer', 'in:10,25,50'],
        ]);
        $subscriptionPerPage = (int) ($filters['subscriptions_per_page'] ?? 10);
        $invoicePerPage = (int) ($filters['invoices_per_page'] ?? 10);

        $subscriptionQuery = Subscription::query()
            ->with(['tenant', 'plan'])
            ->when($filters['subscription_q'] ?? null, function ($query, string $search): void {
                $query->whereHas('tenant', function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when($filters['subscription_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['plan_id'] ?? null, fn ($query, string|int $planId) => $query->where('billing_plan_id', $planId));

        $invoiceQuery = $this->invoiceQuery($filters)->with('tenant');

        return view('central.billing.index', [
            'activePlanCount' => BillingPlan::query()->where('is_active', true)->count(),
            'activeSubscriptionCount' => Subscription::query()->whereIn('status', ['active', 'trialing'])->count(),
            'openInvoiceCount' => Invoice::query()->whereIn('status', ['draft', 'issued', 'partial', 'overdue'])->count(),
            'openInvoiceAmount' => Invoice::query()
                ->whereIn('status', ['issued', 'partial', 'overdue'])
                ->whereColumn('paid_cents', '<', 'total_cents')
                ->selectRaw('coalesce(sum(total_cents - paid_cents), 0) as balance')
                ->value('balance'),
            'missingSubscriptionCount' => \App\Models\Central\Tenant::query()
                ->where('status', 'active')
                ->whereDoesntHave('subscription')
                ->count(),
            'filters' => $filters,
            'subscriptionTotal' => (clone $subscriptionQuery)->count(),
            'invoiceTotal' => (clone $invoiceQuery)->count(),
            'plans' => BillingPlan::query()
                ->where('is_active', true)
                ->withCount('subscriptions')
                ->orderBy('price_cents')
                ->orderBy('code')
                ->get(),
            'subscriptions' => $subscriptionQuery
                ->latest()
                ->paginate($subscriptionPerPage, ['*'], 'subscriptions_page')
                ->withQueryString(),
            'invoices' => $invoiceQuery
                ->latest()
                ->paginate($invoicePerPage, ['*'], 'invoices_page')
                ->withQueryString(),
        ]);
    }

    public function storeInvoice(
        Subscription $subscription,
        ManualInvoiceIssuer $issuer,
        AuditLogger $audit,
    ): RedirectResponse {
        $invoice = $issuer->issueDraft($subscription);

        $audit->record(
            'central.billing.invoice_drafted',
            $invoice,
            newValues: [
                'tenant_id' => $invoice->tenant_id,
                'subscription_id' => $invoice->subscription_id,
                'number' => $invoice->number,
                'status' => $invoice->status,
                'total_cents' => $invoice->total_cents,
            ],
            tenant: $invoice->tenant,
        );

        return redirect()->route('central.billing.index')
            ->with('status', "Draft invoice {$invoice->number} berhasil dibuat.");
    }

    public function exportInvoices(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'invoice_q' => ['nullable', 'string', 'max:100'],
            'invoice_status' => ['nullable', 'in:draft,issued,partial,paid,overdue,void'],
        ]);
        $filename = 'central-invoices-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['number', 'tenant', 'tenant_slug', 'status', 'issued_on', 'due_on', 'subtotal', 'discount', 'tax', 'total', 'paid', 'outstanding', 'currency']);

            $this->invoiceQuery($filters)
                ->with('tenant')
                ->chunkById(500, function ($invoices) use ($stream): void {
                    foreach ($invoices as $invoice) {
                        fputcsv($stream, array_map($this->safeCsv(...), [
                            $invoice->number,
                            $invoice->tenant?->name,
                            $invoice->tenant?->slug,
                            $invoice->status,
                            $invoice->issued_on?->toDateString(),
                            $invoice->due_on?->toDateString(),
                            $this->rupiahAmount($invoice->subtotal_cents),
                            $this->rupiahAmount($invoice->discount_cents),
                            $this->rupiahAmount($invoice->tax_cents),
                            $this->rupiahAmount($invoice->total_cents),
                            $this->rupiahAmount($invoice->paid_cents),
                            $this->rupiahAmount($invoice->balanceCents()),
                            $invoice->currency,
                        ]));
                    }
                });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }


    public function showInvoice(Invoice $invoice): View
    {
        return view('central.billing.invoices.show', [
            'invoice' => $invoice->load([
                'tenant',
                'subscription.plan',
                'items.module',
                'payments' => fn ($query) => $query->latest('received_at'),
            ]),
        ]);
    }

    public function issueInvoice(Invoice $invoice, AuditLogger $audit, CentralNotifier $notifier): RedirectResponse
    {
        if ($invoice->status !== 'draft') {
            throw ValidationException::withMessages(['invoice' => 'Hanya invoice draft yang dapat diterbitkan.']);
        }

        $oldValues = $invoice->only(['status', 'issued_on', 'due_on']);

        $invoice->forceFill([
            'status' => 'issued',
            'issued_on' => $invoice->issued_on ?? now()->toDateString(),
            'due_on' => $invoice->due_on ?? now()->addDays(14)->toDateString(),
        ])->save();

        $audit->record(
            'central.billing.invoice_issued',
            $invoice,
            oldValues: $oldValues,
            newValues: $invoice->only(['status', 'issued_on', 'due_on']),
            tenant: $invoice->tenant,
        );
        $notifier->notify(
            'billing',
            'info',
            "Invoice {$invoice->number} diterbitkan",
            "Invoice {$invoice->number} untuk {$invoice->tenant->name} sudah diterbitkan dengan total {$invoice->formattedTotal()}.",
            tenant: $invoice->tenant,
            notifiable: $invoice,
            actionLabel: 'Buka invoice',
            actionUrl: route('central.billing.invoices.show', $invoice),
            payload: ['invoice_number' => $invoice->number, 'status' => $invoice->status, 'total_cents' => $invoice->total_cents],
        );

        return redirect()->route('central.billing.invoices.show', $invoice)
            ->with('status', "Invoice {$invoice->number} berhasil diterbitkan.");
    }

    public function voidInvoice(Invoice $invoice, AuditLogger $audit): RedirectResponse
    {
        if (! in_array($invoice->status, ['draft', 'issued', 'overdue'], true)) {
            throw ValidationException::withMessages(['invoice' => 'Invoice ini tidak dapat dibatalkan dari status saat ini.']);
        }

        if ($invoice->paid_cents > 0 || $invoice->payments()->exists()) {
            throw ValidationException::withMessages(['invoice' => 'Invoice yang sudah memiliki pembayaran tidak dapat dibatalkan.']);
        }

        $oldValues = $invoice->only(['status']);

        $invoice->forceFill(['status' => 'void'])->save();

        $audit->record(
            'central.billing.invoice_voided',
            $invoice,
            oldValues: $oldValues,
            newValues: $invoice->only(['status']),
            tenant: $invoice->tenant,
        );

        return redirect()->route('central.billing.invoices.show', $invoice)
            ->with('status', "Invoice {$invoice->number} berhasil dibatalkan.");
    }

    public function downloadInvoicePdf(Invoice $invoice, InvoicePdfRenderer $renderer): Response
    {
        $filename = $invoice->number.'.pdf';

        return response($renderer->render($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    public function storeInvoicePayment(
        Request $request,
        Invoice $invoice,
        AuditLogger $audit,
        PaymentJournalPoster $journalPoster,
        CentralNotifier $notifier,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['nullable', 'string', 'max:100', 'unique:central_payments,reference'],
            'method' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'string', 'max:30'],
            'withholding_tax' => ['nullable', 'string', 'max:30'],
            'withholding_tax_slip' => ['nullable', 'string', 'max:100'],
            'received_at' => ['nullable', 'date'],
        ]);

        $amountCents = $this->rupiahToCents($validated['amount']);
        $withholdingTaxCents = $this->rupiahToCents($validated['withholding_tax'] ?? '');
        $settlementCents = $amountCents + $withholdingTaxCents;

        if ($settlementCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal pembayaran atau potongan PPh 23 wajib lebih dari Rp 0.']);
        }

        if (! in_array($invoice->status, ['issued', 'partial', 'overdue'], true)) {
            throw ValidationException::withMessages(['amount' => 'Pembayaran hanya dapat dicatat untuk invoice yang sudah diterbitkan.']);
        }

        $payment = DB::transaction(function () use ($invoice, $validated, $amountCents, $withholdingTaxCents, $settlementCents): Payment {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());
            $balance = $lockedInvoice->balanceCents();

            if ($balance <= 0) {
                throw ValidationException::withMessages(['amount' => 'Invoice ini sudah lunas.']);
            }

            if ($settlementCents > $balance) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran + potongan PPh 23 tidak boleh melebihi outstanding invoice.']);
            }

            $newPaid = $lockedInvoice->paid_cents + $settlementCents;

            $payment = Payment::query()->create([
                'tenant_id' => $lockedInvoice->tenant_id,
                'invoice_id' => $lockedInvoice->getKey(),
                'reference' => $validated['reference'] ?: $this->nextPaymentReference($lockedInvoice),
                'status' => 'confirmed',
                'method' => $validated['method'],
                'amount_cents' => $amountCents,
                'currency' => $lockedInvoice->currency,
                'received_at' => $validated['received_at'] ?? now(),
                'metadata' => [
                    'source' => 'central_invoice_detail',
                    'withholding_tax_type' => $withholdingTaxCents > 0 ? 'pph23' : null,
                    'withholding_tax_cents' => $withholdingTaxCents,
                    'withholding_tax_slip' => $validated['withholding_tax_slip'] ?? null,
                    'settlement_cents' => $settlementCents,
                ],
            ]);

            $lockedInvoice->forceFill([
                'paid_cents' => $newPaid,
                'status' => $newPaid >= $lockedInvoice->total_cents ? 'paid' : 'partial',
            ])->save();

            return $payment->load('invoice.tenant');
        });

        $journal = $journalPoster->post($payment);

        $audit->record(
            'central.billing.payment_recorded',
            $payment,
            newValues: [
                'invoice_id' => $payment->invoice_id,
                'reference' => $payment->reference,
                'amount_cents' => $payment->amount_cents,
                'withholding_tax_cents' => $payment->withholdingTaxCents(),
                'settlement_cents' => $payment->settlementCents(),
                'status' => $payment->status,
            ],
            tenant: $payment->invoice?->tenant,
        );

        $audit->record(
            'central.accounting.payment_journal_posted',
            $journal,
            newValues: [
                'payment_id' => $payment->getKey(),
                'journal_number' => $journal->number,
                'amount_cents' => $payment->amount_cents,
                'withholding_tax_cents' => $payment->withholdingTaxCents(),
            ],
            tenant: $payment->invoice?->tenant,
        );
        $notifier->notify(
            'billing',
            $payment->invoice?->status === 'paid' ? 'success' : 'info',
            "Pembayaran {$payment->reference} dicatat",
            "Pembayaran ".money_idr($payment->amount_cents)." untuk invoice {$payment->invoice?->number} berhasil dicatat.",
            tenant: $payment->invoice?->tenant,
            notifiable: $payment,
            actionLabel: 'Buka invoice',
            actionUrl: route('central.billing.invoices.show', $payment->invoice),
            payload: [
                'payment_reference' => $payment->reference,
                'invoice_number' => $payment->invoice?->number,
                'invoice_status' => $payment->invoice?->status,
                'amount_cents' => $payment->amount_cents,
                'withholding_tax_cents' => $payment->withholdingTaxCents(),
                'settlement_cents' => $payment->settlementCents(),
            ],
        );

        return redirect()->route('central.billing.invoices.show', $invoice)
            ->with('status', "Pembayaran {$payment->reference} berhasil dicatat.");
    }

    public function syncSubscriptions(TenantSubscriptionManager $subscriptions): RedirectResponse
    {
        $tenants = \App\Models\Central\Tenant::query()
            ->where('status', 'active')
            ->whereDoesntHave('subscription')
            ->orderBy('name')
            ->get();

        $tenants->each(fn ($tenant) => $subscriptions->ensureForTenant($tenant));

        return redirect()->route('central.billing.index')
            ->with('status', "{$tenants->count()} subscription tenant berhasil disinkronkan.");
    }

    private function rupiahToCents(string $amount): int
    {
        return ((int) preg_replace('/\D+/', '', $amount)) * 100;
    }

    private function invoiceQuery(array $filters)
    {
        return Invoice::query()
            ->when($filters['invoice_q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhereHas('tenant', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('slug', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['invoice_status'] ?? null, fn ($query, string $status) => $query->where('status', $status));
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

    private function nextPaymentReference(Invoice $invoice): string
    {
        return 'PAY-'.now()->format('YmdHis').'-'.$invoice->getKey().'-'.Str::upper(Str::random(4));
    }
}
