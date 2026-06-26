# Remote Module Starter Kit

Panduan ini dipakai saat modul berjalan di VPS/service sendiri, sementara Central tetap menjadi control plane.

## Environment

Remote module minimal punya env berikut:

```env
CENTRAL_BASE_URL=https://central.example.com
MODULE_KEY=koperasi
MODULE_REMOTE_LAUNCH_SECRET=change-me
MODULE_REMOTE_PROVISION_SECRET=change-me
```

Gunakan secret berbeda antara production, staging, dan development. Jangan pakai fallback `APP_KEY` untuk production remote module.

Salin `.env.example`, isi secret acak minimal 32 karakter, dan pastikan launch/provision
secret berbeda. `handlers.php` menyediakan flow launch session, provisioning callback,
dan health callback. `RemoteModuleClient.php` mengirim callback HTTPS dengan timeout,
retry untuk gangguan server/network, dan berhenti retry pada error 4xx.

## Endpoints yang Disediakan Remote Module

### Launch

Default path:

```text
GET /sso/launch
```

Central akan redirect tenant user ke URL ini dengan query:

```text
tenant_id
tenant_module_id
module_key
tenant_user_id
tenant_user_role
expires
signature
```

Remote module wajib:

- validasi signature dan expiry
- pastikan `module_key` sama dengan `MODULE_KEY`
- panggil `POST {CENTRAL_BASE_URL}/module-launch/verify` dengan payload launch yang sama
- buat session remote module dengan scope tenant-module
- jangan menerima tenant id dari input lain setelah session terbentuk

Verify ke Central penting karena Central akan mengecek ulang entitlement tenant, user tenant,
status modul, DB/storage readiness, dan mencatat audit `tenant.remote_module.verified`.
Dengan begitu audit SaaS punya dua titik: tenant user klik launch dan remote VPS benar-benar
memverifikasi akses.

Minimal response verify:

```json
{
  "valid": true,
  "tenant_id": "uuid",
  "tenant_module_id": 123,
  "module_key": "koperasi",
  "tenant_user_id": "uuid",
  "tenant_user_role": "member",
  "expires": 1790000000
}
```

### Health

Default path:

```text
GET /health
```

Response minimal:

```json
{"status":"healthy"}
```

Remote module juga bisa push health ke Central:

```text
POST {CENTRAL_BASE_URL}/module-health/callback
```

### Provisioning Callback

Setelah remote module selesai membuat DB/storage sendiri, kirim:

```text
POST {CENTRAL_BASE_URL}/module-provisioning/callback
```

Payload:

```json
{
  "tenant_id": "uuid",
  "tenant_module_id": "123",
  "module_key": "koperasi",
  "operation_id": "uuid",
  "status": "succeeded",
  "message": "Remote DB and storage ready.",
  "remote_database_ref": "db-name-or-dsn-ref",
  "remote_storage_ref": "bucket-or-prefix-ref",
  "expires": 1790000000,
  "signature": "hmac"
}
```

## Security Rules

- Semua payload signed wajib memakai canonical key order yang sama dengan contoh helper.
- TTL harus pendek.
- Remote module harus menyimpan mapping tenant-module ke DB/storage miliknya sendiri.
- Remote module tidak boleh memakai `tenant_id` dari request transaksi biasa; gunakan session hasil launch.
- Callback ke Central harus signed, bukan hanya IP allowlist.
- Jangan log signature, password, token, DSN lengkap, atau credential storage.

## Helper

Lihat [RemoteModuleSignature.php](RemoteModuleSignature.php) untuk helper PHP framework-agnostic.
Lihat [handlers.php](handlers.php) dan [RemoteModuleClient.php](RemoteModuleClient.php)
untuk contoh minimal yang dapat diadaptasi ke route/controller modul VPS.
