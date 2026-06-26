<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Central\Module;
use App\Models\Central\TenantModule;
use App\Models\Central\TenantUser;
use App\Modules\ModuleDefinitionRegistry;
use App\Services\Central\AuditLogger;
use App\Services\Tenant\TenantModuleAttachmentStore;
use App\Services\Tenant\TenantModuleTransactionStore;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(
        Request $request,
        TenantContext $context,
        Module $module,
        string $section,
        ModuleDefinitionRegistry $definitions,
        TenantModuleTransactionStore $transactions,
        AuditLogger $audit,
    ): View {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'submitted', 'approved', 'rejected'])],
        ]);
        $filters = ['q' => trim((string) ($filters['q'] ?? '')), 'status' => $filters['status'] ?? ''];
        $tenant = $context->tenant();
        $assignment = $request->attributes->get('tenant_module_assignment');
        abort_unless($assignment instanceof TenantModule, 404);
        $assignment->loadMissing(['databaseConnection', 'storage']);
        abort_if($module->isRemote(), 404);

        $definition = $definitions->forModule($module);
        $transactionSection = collect($definition->transactionSections())
            ->firstWhere('key', $section);

        abort_unless(is_array($transactionSection), 404);

        $tenantUser = $request->attributes->get('tenant_user');
        $formFields = $this->formFields($transactionSection);
        $records = $transactions->list($assignment, $section, $filters);
        $statusSummary = $transactions->statusSummary($assignment, $section, ['q' => $filters['q']]);

        $audit->record(
            'tenant.module.transaction.viewed',
            $assignment,
            newValues: [
                'module_key' => $module->key,
                'section_key' => $section,
                'tenant_user_id' => $tenantUser?->getKey(),
                'tenant_user_email' => $tenantUser?->email,
            ],
            tenant: $tenant,
        );

        return view('tenant.modules.transactions.index', [
            'tenant' => $tenant,
            'tenantUser' => $tenantUser,
            'module' => $module,
            'assignment' => $assignment,
            'section' => $transactionSection,
            'formFields' => $formFields,
            'records' => $records,
            'filters' => $filters,
            'statusSummary' => $statusSummary,
        ]);
    }

    public function action(
        Request $request,
        TenantContext $context,
        Module $module,
        string $section,
        string $action,
        ModuleDefinitionRegistry $definitions,
        AuditLogger $audit,
    ): View {
        $tenant = $context->tenant();
        $assignment = $request->attributes->get('tenant_module_assignment');
        abort_unless($assignment instanceof TenantModule, 404);
        $assignment->loadMissing(['databaseConnection', 'storage']);
        abort_if($module->isRemote(), 404);

        $definition = $definitions->forModule($module);
        $transactionSection = collect($definition->transactionSections())
            ->firstWhere('key', $section);

        abort_unless(is_array($transactionSection), 404);

        $transactionAction = collect($transactionSection['actions'] ?? [])
            ->first(fn (array $candidate): bool => ($candidate['key'] ?? Str::slug($candidate['label'] ?? '')) === $action);

        abort_unless(is_array($transactionAction), 404);

        $tenantUser = $request->attributes->get('tenant_user');

        $audit->record(
            'tenant.module.transaction.action_opened',
            $assignment,
            newValues: [
                'module_key' => $module->key,
                'section_key' => $section,
                'action_key' => $action,
                'tenant_user_id' => $tenantUser?->getKey(),
                'tenant_user_email' => $tenantUser?->email,
            ],
            tenant: $tenant,
        );

        return view('tenant.modules.transactions.action', [
            'tenant' => $tenant,
            'tenantUser' => $tenantUser,
            'module' => $module,
            'assignment' => $assignment,
            'section' => $transactionSection,
            'action' => $transactionAction,
            'formFields' => $this->formFields($transactionSection),
        ]);
    }

    public function store(
        Request $request,
        TenantContext $context,
        Module $module,
        string $section,
        string $action,
        ModuleDefinitionRegistry $definitions,
        TenantModuleTransactionStore $transactions,
        AuditLogger $audit,
    ): RedirectResponse {
        $tenant = $context->tenant();
        $assignment = $request->attributes->get('tenant_module_assignment');
        abort_unless($assignment instanceof TenantModule, 404);
        $assignment->loadMissing(['databaseConnection', 'storage', 'module']);
        abort_if($module->isRemote(), 404);

        $definition = $definitions->forModule($module);
        $transactionSection = collect($definition->transactionSections())
            ->firstWhere('key', $section);
        abort_unless(is_array($transactionSection), 404);

        $transactionAction = collect($transactionSection['actions'] ?? [])
            ->first(fn (array $candidate): bool => ($candidate['key'] ?? Str::slug($candidate['label'] ?? '')) === $action);
        abort_unless(is_array($transactionAction), 404);

        $formFields = $this->formFields($transactionSection);
        abort_if($formFields === [], 422, 'Transaction contract has no input fields.');

        $rules = ['fields' => ['required', 'array']];

        foreach ($formFields as $field) {
            $rules['fields.'.$field['key']] = ['required', 'string', 'max:500'];
        }

        $validated = $request->validate($rules);
        $payload = collect($formFields)
            ->mapWithKeys(fn (array $field): array => [
                $field['key'] => trim((string) data_get($validated, 'fields.'.$field['key'])),
            ])
            ->all();

        $tenantUser = $request->attributes->get('tenant_user');
        $transaction = $transactions->create(
            $assignment,
            $tenantUser,
            $section,
            $action,
            $payload,
        );

        $audit->record(
            'tenant.module.transaction.created',
            $assignment,
            newValues: [
                'transaction_id' => $transaction['id'],
                'reference' => $transaction['reference'],
                'status' => $transaction['status'],
                'module_key' => $module->key,
                'section_key' => $section,
                'action_key' => $action,
                'tenant_user_id' => $tenantUser->getKey(),
            ],
            tenant: $tenant,
        );

        return redirect()
            ->route('tenant.modules.transactions.index', [$module, $section])
            ->with('success', "Draft transaksi {$transaction['reference']} berhasil disimpan.");
    }

    public function show(
        Request $request,
        Module $module,
        string $section,
        string $transaction,
        ModuleDefinitionRegistry $definitions,
        TenantModuleTransactionStore $transactions,
        TenantModuleAttachmentStore $attachments,
    ): View {
        [$assignment, $transactionSection] = $this->resolveSection($request, $module, $section, $definitions);
        $tenantUser = $request->attributes->get('tenant_user');
        abort_unless($tenantUser instanceof TenantUser, 403);
        $record = $transactions->find($assignment, $section, $transaction);
        $canEdit = $record->status === 'draft' && ($tenantUser->isTenantAdmin() || $record->created_by === $tenantUser->getKey());

        return view('tenant.modules.transactions.show', [
            'tenant' => $assignment->tenant,
            'tenantUser' => $tenantUser,
            'module' => $module,
            'assignment' => $assignment,
            'section' => $transactionSection,
            'formFields' => $this->formFields($transactionSection),
            'record' => $record,
            'attachments' => $attachments->list($assignment, $section, $transaction),
            'canEdit' => $canEdit,
        ]);
    }

    public function uploadAttachment(
        Request $request,
        TenantContext $context,
        Module $module,
        string $section,
        string $transaction,
        ModuleDefinitionRegistry $definitions,
        TenantModuleAttachmentStore $attachments,
        AuditLogger $audit,
    ): RedirectResponse {
        [$assignment] = $this->resolveSection($request, $module, $section, $definitions);
        $tenantUser = $request->attributes->get('tenant_user');
        abort_unless($tenantUser instanceof TenantUser, 403);

        $validated = $request->validate([
            'attachment' => [
                'required',
                'file',
                'max:'.(int) config('tenancy.attachments.max_kb', 5120),
                'mimetypes:'.implode(',', config('tenancy.attachments.allowed_mime_types', [])),
            ],
        ]);

        $attachment = $attachments->upload($assignment, $tenantUser, $section, $transaction, $validated['attachment']);

        $audit->record('tenant.module.transaction.attachment_uploaded', $assignment, newValues: [
            'transaction_id' => $transaction,
            'attachment_id' => $attachment->id,
            'module_key' => $module->key,
            'section_key' => $section,
            'tenant_user_id' => $tenantUser->getKey(),
            'mime_type' => $attachment->mime_type,
            'size_bytes' => $attachment->size_bytes,
            'scan_status' => $attachment->scan_status,
        ], tenant: $context->tenant());

        return redirect()->route('tenant.modules.transactions.show', [$module, $section, $transaction])
            ->with('success', 'Attachment berhasil diupload dan lulus security scan.');
    }

    public function downloadAttachment(
        Request $request,
        Module $module,
        string $section,
        string $transaction,
        string $attachment,
        ModuleDefinitionRegistry $definitions,
        TenantModuleAttachmentStore $attachments,
    ) {
        [$assignment] = $this->resolveSection($request, $module, $section, $definitions);
        $tenantUser = $request->attributes->get('tenant_user');
        abort_unless($tenantUser instanceof TenantUser, 403);

        $record = $attachments->findAuthorized($assignment, $tenantUser, $section, $transaction, $attachment);
        $disk = app(\App\Tenancy\TenantStorageManager::class)->disk($module->key);
        abort_unless($disk->exists($record->path), 404);

        return response()->streamDownload(function () use ($disk, $record): void {
            $stream = $disk->readStream($record->path);
            abort_unless(is_resource($stream), 404);
            fpassthru($stream);
            fclose($stream);
        }, $record->original_name, [
            'Content-Type' => $record->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(
        Request $request,
        TenantContext $context,
        Module $module,
        string $section,
        string $transaction,
        ModuleDefinitionRegistry $definitions,
        TenantModuleTransactionStore $transactions,
        AuditLogger $audit,
    ): RedirectResponse {
        [$assignment, $transactionSection] = $this->resolveSection($request, $module, $section, $definitions);
        $tenantUser = $request->attributes->get('tenant_user');
        abort_unless($tenantUser instanceof TenantUser, 403);
        $payload = $this->validatedPayload($request, $transactionSection);
        $record = $transactions->updateDraft($assignment, $tenantUser, $section, $transaction, $payload);

        $audit->record('tenant.module.transaction.updated', $assignment, newValues: [
            'transaction_id' => $record->id,
            'reference' => $record->reference,
            'status' => $record->status,
            'module_key' => $module->key,
            'section_key' => $section,
            'tenant_user_id' => $tenantUser->getKey(),
        ], tenant: $context->tenant());

        return redirect()->route('tenant.modules.transactions.show', [$module, $section, $transaction])
            ->with('success', "Draft {$record->reference} berhasil diperbarui.");
    }

    public function transition(
        Request $request,
        TenantContext $context,
        Module $module,
        string $section,
        string $transaction,
        string $transition,
        ModuleDefinitionRegistry $definitions,
        TenantModuleTransactionStore $transactions,
        AuditLogger $audit,
    ): RedirectResponse {
        [$assignment] = $this->resolveSection($request, $module, $section, $definitions);
        $tenantUser = $request->attributes->get('tenant_user');
        abort_unless($tenantUser instanceof TenantUser, 403);
        $record = $transactions->transition($assignment, $tenantUser, $section, $transaction, $transition);

        $audit->record('tenant.module.transaction.status_changed', $assignment, newValues: [
            'transaction_id' => $record->id,
            'reference' => $record->reference,
            'status' => $record->status,
            'transition' => $transition,
            'module_key' => $module->key,
            'section_key' => $section,
            'tenant_user_id' => $tenantUser->getKey(),
        ], tenant: $context->tenant());

        return redirect()->route('tenant.modules.transactions.show', [$module, $section, $transaction])
            ->with('success', "Status {$record->reference} berubah menjadi {$record->status}.");
    }

    private function resolveSection(
        Request $request,
        Module $module,
        string $section,
        ModuleDefinitionRegistry $definitions,
    ): array {
        $assignment = $request->attributes->get('tenant_module_assignment');
        abort_unless($assignment instanceof TenantModule, 404);
        $assignment->loadMissing(['tenant', 'databaseConnection', 'storage', 'module']);
        abort_if($module->isRemote(), 404);
        $transactionSection = collect($definitions->forModule($module)->transactionSections())->firstWhere('key', $section);
        abort_unless(is_array($transactionSection), 404);

        return [$assignment, $transactionSection];
    }

    private function validatedPayload(Request $request, array $section): array
    {
        $formFields = $this->formFields($section);
        abort_if($formFields === [], 422, 'Transaction contract has no input fields.');
        $rules = ['fields' => ['required', 'array']];
        foreach ($formFields as $field) {
            $rules['fields.'.$field['key']] = ['required', 'string', 'max:500'];
        }
        $validated = $request->validate($rules);

        return collect($formFields)->mapWithKeys(fn (array $field): array => [
            $field['key'] => trim((string) data_get($validated, 'fields.'.$field['key'])),
        ])->all();
    }

    private function formFields(array $section): array
    {
        return collect($section['columns'] ?? [])
            ->filter(fn (mixed $column): bool => is_string($column) && trim($column) !== '')
            ->reject(fn (string $column): bool => in_array(Str::lower(trim($column)), ['status', 'aksi'], true))
            ->map(fn (string $column): array => [
                'key' => Str::snake(Str::ascii($column)),
                'label' => $column,
            ])
            ->unique('key')
            ->values()
            ->all();
    }
}
