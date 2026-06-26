<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\CentralNotification;
use App\Services\Central\AuditLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['unread', 'read'])],
            'severity' => ['nullable', Rule::in(['info', 'success', 'warning', 'critical'])],
            'category' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'in:20,50,100'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $perPage = (int) ($filters['per_page'] ?? 20);

        $notificationQuery = $this->filteredQuery($filters, $escapedSearch)
            ->with(['tenant', 'recipient']);
        $oldestUnreadAt = CentralNotification::query()
            ->where('status', 'unread')
            ->oldest()
            ->value('created_at');

        return view('central.notifications.index', [
            'filters' => [
                'q' => $search,
                'status' => $filters['status'] ?? '',
                'severity' => $filters['severity'] ?? '',
                'category' => $filters['category'] ?? '',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
                'per_page' => $filters['per_page'] ?? '',
            ],
            'unreadCount' => CentralNotification::query()->where('status', 'unread')->count(),
            'readCount' => CentralNotification::query()->where('status', 'read')->count(),
            'criticalCount' => CentralNotification::query()->where('status', 'unread')->where('severity', 'critical')->count(),
            'warningCount' => CentralNotification::query()->where('status', 'unread')->where('severity', 'warning')->count(),
            'oldestUnreadAt' => $oldestUnreadAt,
            'filteredTotal' => (clone $notificationQuery)->count(),
            'categories' => CentralNotification::query()->select('category')->distinct()->orderBy('category')->pluck('category'),
            'notifications' => $notificationQuery
                ->latest()
                ->paginate($perPage)
                ->withQueryString(),
        ]);
    }

    public function markAsRead(
        CentralNotification $notification,
        AuditLogger $audit,
    ): RedirectResponse {
        $notification->markAsRead();

        $audit->record(
            'central.notification.read',
            $notification,
            newValues: [
                'category' => $notification->category,
                'severity' => $notification->severity,
                'status' => $notification->status,
            ],
            tenant: $notification->tenant,
        );

        return back()->with('status', 'Notification ditandai sudah dibaca.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['unread', 'read'])],
            'severity' => ['nullable', Rule::in(['info', 'success', 'warning', 'critical'])],
            'category' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');
        $filename = 'central-notifications-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters, $escapedSearch): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['time', 'severity', 'status', 'category', 'tenant', 'tenant_slug', 'title', 'message', 'action_label', 'action_url']);

            $this->filteredQuery($filters, $escapedSearch)
                ->with('tenant')
                ->oldest('created_at')
                ->chunk(500, function ($notifications) use ($stream): void {
                    foreach ($notifications as $notification) {
                        fputcsv($stream, array_map($this->safeCsv(...), [
                            $notification->created_at?->toISOString(),
                            $notification->severity,
                            $notification->status,
                            $notification->category,
                            $notification->tenant?->name,
                            $notification->tenant?->slug,
                            $notification->title,
                            $notification->message,
                            $notification->action_label,
                            $notification->action_url,
                        ]));
                    }
                });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }


    public function backfill(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['preview', 'apply'])],
        ]);
        $isPreview = $data['mode'] === 'preview';

        Artisan::call('central:notifications-backfill', [
            '--dry-run' => $isPreview,
        ]);

        $output = trim(Artisan::output());

        $audit->record(
            $isPreview ? 'central.notification.backfill.preview' : 'central.notification.backfill.apply',
            $request->user(),
            newValues: [
                'mode' => $data['mode'],
                'output' => $output,
            ],
        );

        return back()->with(
            'status',
            ($isPreview ? 'Preview backfill selesai. ' : 'Backfill notification selesai. ').$output,
        );
    }

    public function markFilteredAsRead(Request $request, AuditLogger $audit): RedirectResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'severity' => ['nullable', Rule::in(['info', 'success', 'warning', 'critical'])],
            'category' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');

        $query = $this->filteredQuery($filters, $escapedSearch)
            ->where('status', 'unread');
        $count = (clone $query)->count();

        $query->update([
            'status' => 'read',
            'read_at' => now(),
            'updated_at' => now(),
        ]);

        $audit->record(
            'central.notification.bulk_read',
            $request->user(),
            newValues: [
                'count' => $count,
                'filters' => array_filter($filters),
            ],
        );

        return back()->with('status', "{$count} notification ditandai sudah dibaca.");
    }

    private function filteredQuery(array $filters, string $escapedSearch)
    {
        return CentralNotification::query()
            ->when($escapedSearch !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($query) use ($escapedSearch): void {
                    $query->where('title', 'like', "%{$escapedSearch}%")
                        ->orWhere('message', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('tenant', function ($tenantQuery) use ($escapedSearch): void {
                            $tenantQuery->where('name', 'like', "%{$escapedSearch}%")
                                ->orWhere('slug', 'like', "%{$escapedSearch}%");
                        });
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['severity'] ?? null, fn ($query, string $severity) => $query->where('severity', $severity))
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date));
    }

    private function safeCsv(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[=+\-@]/', $value) ? "'{$value}" : $value;
    }
}
