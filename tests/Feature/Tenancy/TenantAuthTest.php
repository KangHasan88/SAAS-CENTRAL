<?php

namespace Tests\Feature\Tenancy;

use App\Models\Central\Module;
use App\Models\Central\Tenant;
use App\Models\Central\TenantModuleDatabase;
use App\Models\Central\TenantModuleStorage;
use App\Services\Central\TenantModuleProvisioner;
use App\Services\Central\TenantUserManager;
use App\Tenancy\TenantDatabaseConfigurator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TenantAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_tenant_user_can_login_only_on_its_verified_tenant_host(): void
    {
        $alpha = $this->tenant('alpha');
        $alpha->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $beta = $this->tenant('beta');
        $beta->domains()->create(['host' => 'beta.example.test', 'is_primary' => true, 'verified_at' => now()]);

        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($alpha, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));

        $this->fromTenantHost('alpha.example.test')
            ->get('/tenant/login')
            ->assertOk()
            ->assertSee('Portal Tenant')
            ->assertSee('Alpha');

        $this->fromTenantHost('alpha.example.test')
            ->post('/tenant/login', [
                'email' => 'admin@example.test',
                'password' => 'AlphaStrongPass123!',
            ])
            ->assertRedirect(route('tenant.password.edit'))
            ->assertSessionHas('tenant_user_id', $tenantUser->getKey());

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $alpha->getKey(),
            'event' => 'tenant.auth.login',
            'auditable_id' => $tenantUser->getKey(),
        ]);

        $this->fromTenantHost('beta.example.test')
            ->post('/tenant/login', [
                'email' => 'admin@example.test',
                'password' => 'AlphaStrongPass123!',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_tenant_user_must_change_temporary_password_before_dashboard(): void
    {
        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant')
            ->assertRedirect(route('tenant.password.edit'));

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/password')
            ->assertOk()
            ->assertSee('Ganti password');

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->put('/tenant/password', [
                'current_password' => 'AlphaStrongPass123!',
                'password' => 'NewStrongPass123',
                'password_confirmation' => 'NewStrongPass123',
            ])
            ->assertRedirect(route('tenant.dashboard'));

        $tenantUser->refresh();
        $this->assertFalse($tenantUser->password_must_be_changed);
        $this->assertTrue(Hash::check('NewStrongPass123', $tenantUser->password));
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.auth.password_changed',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'new_values' => 'NewStrongPass123',
        ]);

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant')
            ->assertOk()
            ->assertSee('Halo, Alpha Admin');
    }

    public function test_tenant_dashboard_requires_tenant_user_session(): void
    {
        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);

        $this->fromTenantHost('alpha.example.test')
            ->get('/tenant')
            ->assertRedirect(route('tenant.login'));
    }

    public function test_tenant_role_helper_and_middleware_enforce_role(): void
    {
        Route::middleware(['web', 'tenant', 'tenant.auth', 'tenant.role:tenant_admin'])
            ->get('/tenant/admin-only', fn () => response('allowed'))
            ->name('tenant.test.admin-only');

        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $adminUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
            'profile' => ['role' => 'tenant_admin'],
        ]));
        $adminUser->forceFill(['password_must_be_changed' => false])->save();
        $memberUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Member',
            'email' => 'member@example.test',
            'password' => 'AlphaStrongPass123!',
            'profile' => ['role' => 'member'],
        ]));
        $memberUser->forceFill(['password_must_be_changed' => false])->save();

        $this->assertTrue($adminUser->isTenantAdmin());
        $this->assertFalse($memberUser->isTenantAdmin());

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $adminUser->getKey()])
            ->get('/tenant/admin-only')
            ->assertOk()
            ->assertSee('allowed');

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $memberUser->getKey()])
            ->get('/tenant/admin-only')
            ->assertForbidden();
    }

    public function test_tenant_dashboard_only_lists_granted_modules(): void
    {
        $databaseRoot = database_path('testing-tenant-auth-modules');
        $storageRoot = storage_path('framework/testing/tenant-auth-modules');
        config([
            'tenancy.local_database_root' => $databaseRoot,
            'tenancy.local_storage_root' => $storageRoot,
            'tenancy.allow_sqlite_tenant_databases' => true,
        ]);
        File::deleteDirectory($databaseRoot);
        File::deleteDirectory($storageRoot);
        $this->beforeApplicationDestroyed(function () use ($databaseRoot, $storageRoot): void {
            File::deleteDirectory($databaseRoot);
            File::deleteDirectory($storageRoot);
        });

        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));
        $tenantUser->forceFill(['password_must_be_changed' => false])->save();

        $dms = Module::query()->create(['key' => 'dms', 'name' => 'Distribution Management', 'is_available' => true]);
        $expired = Module::query()->create(['key' => 'expired', 'name' => 'Expired Module', 'is_available' => true]);
        $platformOff = Module::query()->create(['key' => 'off', 'name' => 'Platform Off', 'is_available' => false]);

        $dmsAssignment = app(TenantModuleProvisioner::class)->provision($tenant, $dms);
        $dmsAssignment->forceFill([
            'is_enabled' => true,
            'enabled_at' => now(),
            'settings' => ['max_storage_mb' => 2048],
        ])->save();
        $expiredAssignment = app(TenantModuleProvisioner::class)->provision($tenant, $expired);
        $expiredAssignment->forceFill([
            'is_enabled' => true,
            'enabled_at' => now(),
            'expires_at' => now()->subDay(),
        ])->save();
        $tenant->moduleAssignments()->create([
            'module_id' => $platformOff->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant')
            ->assertOk()
            ->assertSee('Modul siap')
            ->assertSee('Embedded')
            ->assertSee('Segera expired')
            ->assertSee('Embedded tetap di portal')
            ->assertSee('Akses dicek otomatis')
            ->assertSee('Distribution Management')
            ->assertSee('Buka modul')
            ->assertSee('Database')
            ->assertSee('Storage')
            ->assertDontSee('Expired Module')
            ->assertDontSee('Platform Off');

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/modules/dms')
            ->assertOk()
            ->assertSee('Kelola produk, pelanggan, order, procurement, stok, delivery, retur, dan laporan distribusi tenant.')
            ->assertSee('Produk')
            ->assertSee('Sales Order')
            ->assertSee('Transaksi modul')
            ->assertSee('Area transaksi')
            ->assertSee('Contract modul')
            ->assertSee('Permission contract')
            ->assertSee('DMS-{AREA}-YYYYMMDD-XXXX')
            ->assertSee('Approve sales order')
            ->assertSee('Embedded')
            ->assertSee('Sales order')
            ->assertSee('Procurement dan stok')
            ->assertSee('Delivery dan retur')
            ->assertSee('Buat order')
            ->assertSee('Lihat daftar')
            ->assertSee(route('tenant.modules.transactions.actions.show', [$dms, 'sales-orders', 'create-order']))
            ->assertSee(route('tenant.modules.transactions.index', [$dms, 'sales-orders']))
            ->assertSee('source_app')
            ->assertSee('Private - DMS')
            ->assertSee('Distribution Management');

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.module.viewed',
            'auditable_id' => $dmsAssignment->getKey(),
        ]);

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/modules/dms/transactions/sales-orders')
            ->assertOk()
            ->assertSee('Sales order')
            ->assertSee('Daftar transaksi')
            ->assertSee('Ringkasan status transaksi')
            ->assertSee('Alur kerja')
            ->assertSee('Pilih aksi')
            ->assertSee('Draft, submit, approve, dan reject sudah aktif.')
            ->assertSee('Semua status')
            ->assertSee('Tenant scoped')
            ->assertSee('Belum ada sales order yang diproses.');

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/modules/dms/transactions/sales-orders/actions/create-order')
            ->assertOk()
            ->assertSee('Buat order')
            ->assertSee('Form transaksi')
            ->assertSee('Simpan draft');

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.module.transaction.viewed',
            'auditable_id' => $dmsAssignment->getKey(),
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.module.transaction.action_opened',
            'auditable_id' => $dmsAssignment->getKey(),
        ]);

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/modules/dms/transactions/not-found')
            ->assertNotFound();

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/modules/expired')
            ->assertForbidden()
            ->assertSee('Akses modul telah berakhir')
            ->assertSee('expired / HTTP 403');

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant/modules/off')
            ->assertForbidden()
            ->assertSee('Modul sedang dinonaktifkan');
    }

    public function test_tenant_can_store_draft_transaction_inside_its_module_database(): void
    {
        $databaseRoot = database_path('testing-tenant-transactions');
        $storageRoot = storage_path('framework/testing/tenant-transactions');
        config([
            'tenancy.local_database_root' => $databaseRoot,
            'tenancy.local_storage_root' => $storageRoot,
            'tenancy.allow_sqlite_tenant_databases' => true,
        ]);
        File::deleteDirectory($databaseRoot);
        File::deleteDirectory($storageRoot);

        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
            'profile' => ['role' => 'tenant_admin'],
        ]));
        $tenantUser->forceFill(['password_must_be_changed' => false])->save();
        $module = Module::query()->create([
            'key' => 'dms',
            'name' => 'Distribution Management',
            'is_available' => true,
        ]);

        try {
            $assignment = app(TenantModuleProvisioner::class)->provision($tenant, $module);
            $assignment->forceFill([
                'is_enabled' => true,
                'enabled_at' => now(),
                'disabled_at' => null,
            ])->save();

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->post('/tenant/modules/dms/transactions/sales-orders/actions/create-order', [
                    'fields' => [
                        'order' => 'SO-ALPHA-001',
                        'pelanggan' => 'Pelanggan Alpha',
                    ],
                ])
                ->assertRedirect(route('tenant.modules.transactions.index', [$module, 'sales-orders']))
                ->assertSessionHas('success');

            $assignment->loadMissing(['module', 'databaseConnection']);
            $connection = app(TenantDatabaseConfigurator::class)
                ->configure($assignment, $assignment->databaseConnection);
            $record = DB::connection($connection)->table('module_transactions')->first();

            $this->assertNotNull($record);
            $this->assertSame('sales-orders', $record->section_key);
            $this->assertSame('create-order', $record->action_key);
            $this->assertSame('draft', $record->status);
            $this->assertSame($tenantUser->getKey(), $record->created_by);
            $this->assertSame([
                'order' => 'SO-ALPHA-001',
                'pelanggan' => 'Pelanggan Alpha',
            ], json_decode($record->payload, true));
            $this->assertFalse(Schema::hasTable('module_transactions'));

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->get('/tenant/modules/dms/transactions/sales-orders')
                ->assertOk()
                ->assertSee('SO-ALPHA-001')
                ->assertSee('Pelanggan Alpha')
                ->assertSee('draft');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->get("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}")
                ->assertOk()
                ->assertSee($record->reference)
                ->assertSee('Attachment')
                ->assertSee('Submit transaksi');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->post("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/attachments", [
                    'attachment' => UploadedFile::fake()->createWithContent('invoice.txt', 'invoice attachment alpha'),
                ])
                ->assertRedirect("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}")
                ->assertSessionHas('success');

            $connection = app(TenantDatabaseConfigurator::class)
                ->configure($assignment, $assignment->databaseConnection);
            $attachment = DB::connection($connection)->table('module_transaction_attachments')->where('transaction_id', $record->id)->first();
            $this->assertNotNull($attachment);
            $this->assertSame('invoice.txt', $attachment->original_name);
            $this->assertSame('clean', $attachment->scan_status);
            $this->assertTrue(File::exists($storageRoot.'/'.$tenant->getKey().'/dms/'.$attachment->path));

            $download = $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->get("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/attachments/{$attachment->id}");
            $download->assertOk();
            $this->assertSame('invoice attachment alpha', $download->streamedContent());

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->post("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/attachments", [
                    'attachment' => UploadedFile::fake()->createWithContent('blocked.txt', 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*'),
                ])
                ->assertSessionHasErrors('attachment');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->put("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}", [
                    'fields' => ['order' => 'SO-ALPHA-002', 'pelanggan' => 'Pelanggan Updated'],
                ])
                ->assertSessionHas('success');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->post("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/submit")
                ->assertSessionHas('success');

            $member = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
                'name' => 'Alpha Member',
                'email' => 'member@example.test',
                'password' => 'MemberStrongPass123!',
                'profile' => ['role' => 'member'],
            ]));
            $member->forceFill(['password_must_be_changed' => false])->save();

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $member->getKey()])
                ->get("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/attachments/{$attachment->id}")
                ->assertForbidden();

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $member->getKey()])
                ->post("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/approve")
                ->assertForbidden();

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->post("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}/approve")
                ->assertSessionHas('success');

            $connection = app(TenantDatabaseConfigurator::class)
                ->configure($assignment, $assignment->databaseConnection);
            $finalRecord = DB::connection($connection)->table('module_transactions')->where('id', $record->id)->first();
            $this->assertSame('approved', $finalRecord->status);
            $this->assertSame($tenantUser->getKey(), $finalRecord->submitted_by);
            $this->assertSame($tenantUser->getKey(), $finalRecord->decided_by);
            $this->assertSame(['order' => 'SO-ALPHA-002', 'pelanggan' => 'Pelanggan Updated'], json_decode($finalRecord->payload, true));

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->get('/tenant/modules/dms/transactions/sales-orders?status=approved&q=Pelanggan%20Updated')
                ->assertOk()
                ->assertSee('SO-ALPHA-002')
                ->assertSee('Pelanggan Updated')
                ->assertSee('1 transaksi');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->get('/tenant/modules/dms/transactions/sales-orders?status=draft')
                ->assertOk()
                ->assertSee('Transaksi tidak ditemukan')
                ->assertDontSee('SO-ALPHA-002');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->get('/tenant/modules/dms/transactions/sales-orders?status=invalid')
                ->assertSessionHasErrors('status');

            $this->fromTenantHost('alpha.example.test')
                ->withSession(['tenant_user_id' => $tenantUser->getKey()])
                ->put("/tenant/modules/dms/transactions/sales-orders/records/{$record->id}", [
                    'fields' => ['order' => 'ILLEGAL', 'pelanggan' => 'Tidak boleh berubah'],
                ])
                ->assertSessionHasErrors('transaction');

            $audit = DB::table('audit_logs')
                ->where('event', 'tenant.module.transaction.created')
                ->first();
            $this->assertNotNull($audit);
            $this->assertStringNotContainsString('Pelanggan Alpha', (string) $audit->new_values);
            $this->assertStringNotContainsString('SO-ALPHA-001', (string) $audit->new_values);
            $this->assertSame(0, DB::table('audit_logs')->where('new_values', 'like', '%Pelanggan Updated%')->count());
        } finally {
            DB::purge(TenantDatabaseConfigurator::connectionName($tenant->getKey(), 'dms'));
            File::deleteDirectory($databaseRoot);
            File::deleteDirectory($storageRoot);
        }
    }

    public function test_tenant_dashboard_launches_remote_module_with_signed_context(): void
    {
        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));
        $tenantUser->forceFill(['password_must_be_changed' => false])->save();

        $remoteModule = Module::query()->create([
            'key' => 'crm',
            'name' => 'CRM',
            'is_available' => true,
            'deployment_mode' => 'remote',
            'remote_base_url' => 'https://crm-module.example.test',
            'remote_launch_path' => '/sso/launch',
        ]);
        $assignment = $tenant->moduleAssignments()->create([
            'module_id' => $remoteModule->getKey(),
            'is_enabled' => true,
            'enabled_at' => now(),
        ]);
        TenantModuleDatabase::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'sqlite',
            'host' => 'local',
            'port' => 0,
            'database' => 'tenant.sqlite',
            'username' => 'local',
            'password' => 'local',
            'provisioned_at' => now(),
        ]);
        TenantModuleStorage::query()->create([
            'tenant_module_id' => $assignment->getKey(),
            'driver' => 'local',
            'status' => 'ready',
            'provisioned_at' => now(),
        ]);

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant')
            ->assertOk()
            ->assertSee('Modul siap')
            ->assertSee('Remote')
            ->assertSee('Remote memakai signed launch')
            ->assertSee('Akses remote memakai signed launch URL dan dicatat di audit log.')
            ->assertSee('Buka remote module')
            ->assertSee(route('tenant.modules.launch', $remoteModule), false)
            ->assertDontSee('https://crm-module.example.test/sso/launch', false)
            ->assertDontSee('tenant_module_id=', false)
            ->assertDontSee('tenant_user_id=', false)
            ->assertDontSee('tenant_user_role=member', false)
            ->assertDontSee('signature=', false);

        $response = $this->fromTenantHost('alpha.example.test')
            ->withHeader('X-Request-Id', 'req-tenant-launch-001')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get(route('tenant.modules.launch', $remoteModule))
            ->assertRedirect();

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://crm-module.example.test/sso/launch?', $location);
        $this->assertStringContainsString('tenant_module_id=', $location);
        $this->assertStringContainsString('tenant_user_id=', $location);
        $this->assertStringContainsString('tenant_user_role=member', $location);
        $this->assertStringContainsString('signature=', $location);

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.remote_module.launched',
            'auditable_id' => $assignment->getKey(),
            'request_id' => 'req-tenant-launch-001',
        ]);
        $launchAudit = DB::table('audit_logs')
            ->where('event', 'tenant.remote_module.launched')
            ->first();
        $this->assertNotNull($launchAudit);
        $launchAuditValues = json_decode($launchAudit->new_values, true);
        $this->assertSame('CRM', $launchAuditValues['module_name']);
        $this->assertSame('crm', $launchAuditValues['module_key']);
        $this->assertSame($tenantUser->getKey(), $launchAuditValues['tenant_user_id']);
        $this->assertSame('member', $launchAuditValues['tenant_user_role']);
        $this->assertSame('req-tenant-launch-001', $launchAuditValues['launch_request_id']);
        $this->assertSame('https://crm-module.example.test', $launchAuditValues['remote_base_url']);
        $this->assertSame('/sso/launch', $launchAuditValues['remote_launch_path']);
        $this->assertNotEmpty($launchAudit->ip_address);

        $remoteModule->update([
            'remote_health_status' => 'down',
            'remote_health_checked_at' => now(),
            'remote_health_message' => 'Service unavailable',
        ]);

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get('/tenant')
            ->assertOk()
            ->assertSee('Gangguan')
            ->assertSee('Lihat status modul')
            ->assertSee('Service modul melaporkan status down');

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->get(route('tenant.modules.launch', $remoteModule))
            ->assertServiceUnavailable()
            ->assertSee('Modul remote sedang tidak tersedia')
            ->assertSee('Dashboard tenant')
            ->assertSee('remote_down / HTTP 503');

        $this->assertSame(1, DB::table('audit_logs')->where('event', 'tenant.remote_module.launched')->count());
    }

    public function test_tenant_logout_is_audited_and_clears_tenant_session(): void
    {
        $tenant = $this->tenant('alpha');
        $tenant->domains()->create(['host' => 'alpha.example.test', 'is_primary' => true, 'verified_at' => now()]);
        $tenantUser = app(TenantUserManager::class)->activate(app(TenantUserManager::class)->invite($tenant, [
            'name' => 'Alpha Admin',
            'email' => 'admin@example.test',
            'password' => 'AlphaStrongPass123!',
        ]));
        $tenantUser->forceFill(['password_must_be_changed' => false])->save();

        $this->fromTenantHost('alpha.example.test')
            ->withSession(['tenant_user_id' => $tenantUser->getKey()])
            ->post('/tenant/logout')
            ->assertRedirect(route('tenant.login'))
            ->assertSessionMissing('tenant_user_id');

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->getKey(),
            'event' => 'tenant.auth.logout',
            'auditable_id' => $tenantUser->getKey(),
        ]);
    }

    public function test_suspended_tenant_host_cannot_open_tenant_login(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Suspended',
            'slug' => 'suspended',
            'status' => 'suspended',
        ]);
        $tenant->domains()->create(['host' => 'suspended.example.test', 'is_primary' => true, 'verified_at' => now()]);

        $this->fromTenantHost('suspended.example.test')
            ->get('/tenant/login')
            ->assertNotFound();
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function fromTenantHost(string $host): static
    {
        config(['app.url' => 'http://'.$host]);
        URL::forceRootUrl('http://'.$host);

        return $this
            ->withHeader('Host', $host)
            ->withServerVariables([
                'HTTP_HOST' => $host,
                'SERVER_NAME' => $host,
                'SERVER_PORT' => 80,
                'REQUEST_SCHEME' => 'http',
                'HTTPS' => 'off',
            ]);
    }
}
