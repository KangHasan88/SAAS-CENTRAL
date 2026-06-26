<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\ChartAccount;
use App\Models\Central\JournalEntry;
use App\Models\Central\JournalLine;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'account_q' => ['nullable', 'string', 'max:100'],
            'account_type' => ['nullable', 'string', 'max:30'],
            'accounts_per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'journal_q' => ['nullable', 'string', 'max:100'],
            'journal_status' => ['nullable', 'in:draft,posted,void'],
            'journal_source' => ['nullable', 'string', 'max:50'],
            'journals_per_page' => ['nullable', 'integer', 'in:10,25,50'],
        ]);
        $accountPerPage = (int) ($filters['accounts_per_page'] ?? 10);
        $journalPerPage = (int) ($filters['journals_per_page'] ?? 10);

        $accountQuery = $this->accountQuery($filters);

        $journalQuery = $this->journalQuery($filters)->with('lines.account');

        return view('central.accounting.index', [
            'filters' => $filters,
            'accountTotal' => (clone $accountQuery)->count(),
            'journalTotal' => (clone $journalQuery)->count(),
            'accountCount' => ChartAccount::query()->count(),
            'journalCount' => JournalEntry::query()->count(),
            'postedJournalCount' => JournalEntry::query()->where('status', 'posted')->count(),
            'debitTotal' => JournalLine::query()->sum('debit_cents'),
            'creditTotal' => JournalLine::query()->sum('credit_cents'),
            'accountTypes' => ChartAccount::query()
                ->select('type')
                ->distinct()
                ->orderBy('type')
                ->pluck('type'),
            'journalSources' => JournalEntry::query()
                ->select('source')
                ->distinct()
                ->orderBy('source')
                ->pluck('source'),
            'accounts' => $accountQuery
                ->orderBy('code')
                ->paginate($accountPerPage, ['*'], 'accounts_page')
                ->withQueryString(),
            'journals' => $journalQuery
                ->latest()
                ->paginate($journalPerPage, ['*'], 'journals_page')
                ->withQueryString(),
        ]);
    }

    public function exportAccounts(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'account_q' => ['nullable', 'string', 'max:100'],
            'account_type' => ['nullable', 'string', 'max:30'],
        ]);
        $filename = 'central-chart-accounts-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['code', 'name', 'type', 'is_active']);

            $this->accountQuery($filters)
                ->orderBy('code')
                ->chunkById(500, function ($accounts) use ($stream): void {
                    foreach ($accounts as $account) {
                        fputcsv($stream, array_map($this->safeCsv(...), [
                            $account->code,
                            $account->name,
                            $account->type,
                            $account->is_active ? 'yes' : 'no',
                        ]));
                    }
                });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportJournals(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'journal_q' => ['nullable', 'string', 'max:100'],
            'journal_status' => ['nullable', 'in:draft,posted,void'],
            'journal_source' => ['nullable', 'string', 'max:50'],
        ]);
        $filename = 'central-journals-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['number', 'posted_on', 'source', 'status', 'memo', 'debit', 'credit', 'balanced']);

            $this->journalQuery($filters)
                ->with('lines')
                ->chunkById(500, function ($journals) use ($stream): void {
                    foreach ($journals as $journal) {
                        fputcsv($stream, array_map($this->safeCsv(...), [
                            $journal->number,
                            $journal->posted_on?->toDateString(),
                            $journal->source,
                            $journal->status,
                            $journal->memo,
                            $this->rupiahAmount($journal->debitCents()),
                            $this->rupiahAmount($journal->creditCents()),
                            $journal->isBalanced() ? 'yes' : 'no',
                        ]));
                    }
                });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function accountQuery(array $filters)
    {
        return ChartAccount::query()
            ->when($filters['account_q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($filters['account_type'] ?? null, fn ($query, string $type) => $query->where('type', $type));
    }

    private function journalQuery(array $filters)
    {
        return JournalEntry::query()
            ->when($filters['journal_q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('memo', 'like', "%{$search}%");
                });
            })
            ->when($filters['journal_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['journal_source'] ?? null, fn ($query, string $source) => $query->where('source', $source));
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
