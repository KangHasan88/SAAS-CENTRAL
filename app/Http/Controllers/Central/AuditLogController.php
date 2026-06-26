<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
use App\Services\Central\AuditLogQuery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request, AuditLogQuery $auditQuery): View
    {
        $validated = $this->filters($request);
        $search = trim((string) ($validated['q'] ?? ''));
        $validated['q'] = $search;
        $perPage = (int) ($validated['per_page'] ?? 30);

        $logs = $auditQuery->build($validated)
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('central.audit-logs.index', [
            'logs' => $logs,
            'summary' => [
                'total' => AuditLog::query()->count(),
                'tenant' => AuditLog::query()->where('event', 'like', 'tenant.%')->count(),
                'central' => AuditLog::query()->where('event', 'not like', 'tenant.%')->count(),
                'today' => AuditLog::query()->whereDate('created_at', now()->toDateString())->count(),
            ],
            'events' => AuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event'),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => [
                ...$validated,
                'scope' => $validated['scope'] ?? '',
            ],
        ]);
    }

    public function export(Request $request, AuditLogQuery $auditQuery): StreamedResponse
    {
        $filters = $this->filters($request);
        $filename = 'audit-log-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($auditQuery, $filters): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['time', 'scope', 'event', 'tenant', 'actor', 'subject_type', 'subject_id', 'ip', 'request_id']);

            $auditQuery->build($filters)->oldest('created_at')->chunkById(500, function ($logs) use ($stream): void {
                foreach ($logs as $log) {
                    fputcsv($stream, array_map($this->safeCsv(...), [
                        $log->created_at?->toISOString(),
                        $log->scopeLabel(),
                        $log->event,
                        $log->tenant?->name,
                        $log->actorLabel(),
                        class_basename($log->auditable_type),
                        $log->auditable_id,
                        $log->ip_address,
                        $log->request_id,
                    ]));
                }
            });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'scope' => ['nullable', 'in:central,tenant'],
            'event' => ['nullable', 'string', 'max:100'],
            'tenant_id' => ['nullable', 'uuid', 'exists:tenants,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'in:30,50,100'],
        ]);
    }

    private function safeCsv(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[=+\-@]/', $value) ? "'{$value}" : $value;
    }
}
