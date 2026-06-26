<?php

namespace App\Services\Central;

use App\Models\Central\ChartAccount;
use App\Models\Central\JournalEntry;
use App\Models\Central\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentJournalPoster
{
    public function post(Payment $payment): JournalEntry
    {
        $payment->loadMissing(['tenant', 'invoice']);

        return DB::transaction(function () use ($payment): JournalEntry {
            $existing = JournalEntry::query()
                ->where('source', 'payment')
                ->where('sourceable_type', $payment->getMorphClass())
                ->where('sourceable_id', $payment->getKey())
                ->first();

            if ($existing !== null) {
                return $existing->load('lines.account');
            }

            $cash = $this->account('1100');
            $receivable = $this->account('1200');
            $withholdingTax = $payment->withholdingTaxCents() > 0 ? $this->account('1210') : null;
            $settlementCents = $payment->settlementCents();

            $journal = JournalEntry::query()->create([
                'number' => $this->nextJournalNumber(),
                'posted_on' => ($payment->received_at ?? now())->toDateString(),
                'source' => 'payment',
                'sourceable_type' => $payment->getMorphClass(),
                'sourceable_id' => $payment->getKey(),
                'memo' => 'Payment '.$payment->reference.' for invoice '.($payment->invoice?->number ?? '-'),
                'status' => 'posted',
            ]);

            $journal->lines()->create([
                'chart_account_id' => $cash->getKey(),
                'tenant_id' => $payment->tenant_id,
                'debit_cents' => $payment->amount_cents,
                'credit_cents' => 0,
                'memo' => 'Cash received '.$payment->reference,
            ]);

            if ($withholdingTax !== null) {
                $journal->lines()->create([
                    'chart_account_id' => $withholdingTax->getKey(),
                    'tenant_id' => $payment->tenant_id,
                    'debit_cents' => $payment->withholdingTaxCents(),
                    'credit_cents' => 0,
                    'memo' => 'PPh 23 withholding credit '.$payment->reference,
                ]);
            }

            $journal->lines()->create([
                'chart_account_id' => $receivable->getKey(),
                'tenant_id' => $payment->tenant_id,
                'debit_cents' => 0,
                'credit_cents' => $settlementCents,
                'memo' => 'Settle receivable '.$payment->reference,
            ]);

            return $journal->load('lines.account');
        });
    }

    private function account(string $code): ChartAccount
    {
        $account = ChartAccount::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if ($account === null) {
            throw ValidationException::withMessages(['accounting' => "COA {$code} belum tersedia atau nonaktif."]);
        }

        return $account;
    }

    private function nextJournalNumber(): string
    {
        $prefix = 'JE-'.now()->format('Ym').'-';
        $latest = JournalEntry::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $sequence = $latest ? ((int) substr((string) $latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
