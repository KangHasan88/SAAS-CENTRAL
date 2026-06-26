# Module Integration Inventory

## Prinsip

- Central tetap menjadi registry, lifecycle, provisioning, billing, audit, dan feature toggle.
- Tenant-module tetap punya database dan storage sendiri.
- Modul existing tidak langsung dicopy mentah ke aplikasi SaaS karena auth, route, permission, dan koneksi database-nya belum tenant-module scoped.
- Integrasi dilakukan bertahap: contract blueprint, schema tenant-module, service transaksi, controller, lalu UI dengan style Central/Tenant sekarang.
- Modul bisa berjalan `embedded` di platform utama atau `remote` di service/VPS sendiri. Central menyimpan endpoint remote, health path, launch path, dan manifest contract.
- Remote module wajib menerima launch dari signed context berdurasi pendek, bukan dari URL bebas. Central tetap menjadi control plane untuk entitlement tenant-module.
- Production remote module wajib memakai dedicated launch/provision secret, bukan fallback application key.
- Signature, secret, credential, DSN lengkap, serta remote DB/storage reference tidak boleh masuk audit log maupun application log.
- Contract detail untuk modul baru tersedia di [module-adapter-contract.md](module-adapter-contract.md).

## Remote Module Contract

Minimal metadata registry:

- `deployment_mode`: `embedded` atau `remote`.
- `remote_base_url`: origin service modul, contoh `https://koperasi-module.example.com`.
- `remote_health_path`: endpoint health check, default `/health`.
- `remote_launch_path`: endpoint SSO/launch, default `/sso/launch`.
- `manifest`: JSON opsional untuk versi, fitur, permission, dan route contract.
  Manifest divalidasi dan dinormalisasi oleh Central sebelum disimpan.

Launch context dari tenant portal berisi:

- `tenant_id`
- `tenant_module_id`
- `module_key`
- `tenant_user_id`
- `tenant_user_role`
- `expires`
- `signature`

Signature memakai HMAC dan expiry pendek. Tahap berikutnya bisa ditingkatkan ke JWT/asymmetric key per module.

Remote service punya dua opsi validasi:

1. Validasi lokal memakai shared `MODULE_REMOTE_LAUNCH_SECRET`.
2. Panggil Central endpoint `POST /module-launch/verify` dengan payload launch untuk introspection awal.

Central verify akan menolak payload jika signature rusak, expired, tenant tidak aktif, module bukan remote, entitlement tidak granted, atau database/storage assignment belum ready.

Remote provisioning contract:

- Central membuat operation `pending_remote`.
- Central menyimpan metadata signed payload pada operation.
- Payload berisi `tenant_id`, `tenant_module_id`, `module_key`, `operation_id`, `expires`, dan `signature`.
- Remote service harus membuat database/storage miliknya sendiri, lalu nanti mengirim callback status provisioning ke Central.
- Central baru mengizinkan enable remote module setelah callback provisioning `succeeded` diterima.

Callback endpoint:

- `POST /module-provisioning/callback`

Callback payload:

- `tenant_id`
- `tenant_module_id`
- `module_key`
- `operation_id`
- `status`: `succeeded` atau `failed`
- `message`
- `remote_database_ref`
- `remote_storage_ref`
- `expires`
- `signature`

Central akan reject callback jika signature rusak, expired, operation tidak cocok dengan tenant-module, atau module bukan remote.
Callback provisioning yang valid dicatat di audit event `central.remote_module.provisioning_callback`.

Health callback endpoint:

- `POST /module-health/callback`

Health payload:

- `module_key`
- `status`: `healthy`, `degraded`, atau `down`
- `message`
- `checked_at`
- `expires`
- `signature`

Central menampilkan status health terakhir di Module Registry. Ini tidak melakukan polling ke VPS existing; remote service mengirim update saat sudah siap.
Health callback yang valid dicatat di audit event `central.remote_module.health_callback`.

Starter kit remote module tersedia di [remote-module-starter-kit](remote-module-starter-kit/README.md).

## Koperasi

- Source: `C:\Users\IT-MGR\Documents\Koperasi\remote_stage`
- Status: paling lengkap, sudah ada tenant route, controller, migration tenant, config feature catalog, role permission, dan UI.
- Mapping awal:
  - `member-savings`: anggota, simpanan, penarikan, approval.
  - `loans`: pinjaman, pencairan, angsuran, approval.
  - `pos-stock`: POS, pembelian, produk, pemasok, stok, hutang supplier.
  - `reports-shu`: laporan, SHU, tutup periode.
- Langkah porting aman:
  1. Pindahkan tenant migrations koperasi ke module installer khusus `koperasi`.
  2. Adaptasi query controller memakai tenant-module connection dari assignment.
  3. Map permission lama ke tenant role/permission SaaS.
  4. Rebuild view mengikuti UI pattern saat ini.

## DMS

- Source: `C:\Users\IT-MGR\Documents\Private - DMS\_remote_patch`
- Interpretasi: Distribution Management System.
- Status: lengkap sebagai aplikasi operasional standalone, banyak controller/model/view/migration dan permission granular.
- Mapping awal:
  - `sales-orders`: customer, order, invoice, picking/packing, delivery order.
  - `procurement-stock`: purchase order, direct purchase, product, supplier, stock movement, stock opname.
  - `deliveries`: delivery, route session, driver, vehicle, coverage, outbound return, outbound FOC.
- Langkah porting aman:
  1. Pisahkan schema distribution ke tenant-module migration.
  2. Hindari reuse auth/session standalone; semua akses harus lewat `tenant.auth` dan `tenant.module`.
  3. Adaptasi model supaya connection-nya tenant-module scoped.
  4. Port workflow transaksi per section, mulai dari sales order.

## HRIS

- Source: `C:\Users\IT-MGR\Documents\Project HRIS\deploy`
- Status: prototype dashboard/controller dengan sample data.
- Mapping awal:
  - `employees`: administrasi karyawan dan onboarding.
  - `attendance-payroll`: absensi, koreksi, payroll batch.
  - `leave-documents`: cuti dan dokumen HR.
- Langkah porting aman:
  1. Definisikan tenant-module schema HRIS.
  2. Pindahkan sample data menjadi seeder demo, bukan hardcoded controller.
  3. Buat transaksi attendance/leave/payroll dengan audit dan permission.
