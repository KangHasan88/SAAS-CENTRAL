# Struktur Database Central SaaS

Dokumen ini menjadi ringkasan struktur database yang dijaga lewat migration Laravel.
Struktur final tetap mengikuti file migration di `database/migrations`.

Last verified: 2026-06-26 dari koneksi `central_mysql` database
`kurmigo_usahaup_central`.

## Platform Central

- `users`: akun administrator Central, MFA, permission, recovery code, dan status akses.
- `tenants`: `id`, `name`, `slug`, `status`, `timezone`, `segment`,
  `billing_profile`, `customer_type`, `tax_treatment`, `tax_identifier`,
  `billing_address`, `metadata`, `activated_at`, `suspended_at`, timestamps,
  `deleted_at`.
- `tenant_domains`: domain/subdomain tenant, primary flag, verification status,
  verification timestamps, dan metadata DNS.
- `modules`: `key`, `name`, `description`, `deployment_mode`, remote base URL,
  health path, launch path, `manifest`, remote health status/message, availability,
  sort order, default pricing model, default price/currency, pricing notes,
  timestamps.
- `tenant_modules`: `tenant_id`, `module_id`, enable/disable status, expiry,
  `settings` JSON object, pricing mode, negotiated price, commissioning price,
  monthly override, billing start/last bill date, timestamps.
- `tenant_module_databases`: metadata koneksi DB per tenant-module, encrypted
  credential/config, provisioning timestamp, dan status.
- `tenant_module_storages`: metadata storage per tenant-module, encrypted config,
  root/prefix, quota/status, dan provisioning timestamp.
- `tenant_module_provisioning_operations`: audit proses provisioning embedded/remote,
  payload/callback metadata, status, retry/dead-letter evidence, dan timestamps.
- `tenant_users`: akun portal tenant, credential hash, forced password change,
  profile/role, status, activation/suspension timestamp, last login, timestamps.
- `audit_logs`: event audit Central/tenant/module, actor, tenant, auditable subject,
  old/new values teredaksi, IP, request ID, user agent, dan timestamp.
- `central_notifications`: notifikasi operasional Central dengan severity,
  category, notifiable reference, payload, read timestamp, dan timestamps.
- `central_settings`: key/value konfigurasi legal, invoice, bank, pajak, platform,
  notifikasi, security checklist, dan timestamps.

## Billing, Finance, Accounting

- `central_billing_plans`: base plan komersial Central, saat ini UMKM dan
  Enterprise, cycle, base fee, pricing model, status, dan metadata.
- `central_subscriptions`: kontrak tenant terhadap base plan, pricing snapshot,
  status, periode aktif, trial end, timestamps.
- `central_invoices`: `tenant_id`, `subscription_id`, `number`, `status`,
  `issued_on`, `due_on`, subtotal/discount/tax/total/paid cents, `currency`,
  `metadata`, timestamps.
- `central_invoice_items`: invoice line untuk base plan, commissioning module,
  monthly module, discount, pajak, quantity, unit price, amount, tax metadata,
  dan timestamps.
- `central_payments`: pencatatan pembayaran invoice, amount, payment date,
  method/reference, PPh 23/withholding amount bila dipotong customer, metadata,
  dan timestamps.
- `central_chart_accounts`: COA Central untuk AR, cash, revenue, tax, discount,
  prepaid tax, status, dan timestamps.
- `central_journal_entries`: header jurnal akuntansi, source type/id, date,
  description, status, metadata, timestamps.
- `central_journal_lines`: debit/kredit per COA, tenant/invoice/payment reference,
  amount, description, timestamps.

## Runtime Laravel Tables

- `migrations`: migration execution history.
- `cache` dan `cache_locks`: Laravel cache store.
- `sessions`: session store.
- `jobs`, `job_batches`, `failed_jobs`: queue runtime.
- `password_reset_tokens`: reset token bawaan Laravel.

## Isolasi Tenant dan Modul

- Setiap tenant-module disiapkan dengan database dan storage terpisah.
- Metadata koneksi dan storage dicatat di Central, sedangkan data transaksi modul berada pada database modul tenant.
- Modul dapat berjalan sebagai `embedded` di aplikasi SaaS utama atau `remote` pada VPS/service sendiri.
- Akses tenant ke modul wajib melewati guard entitlement: tenant aktif, modul enabled, DB ready, storage ready, belum expired, dan deployment sehat.

## Struktur DB Tenant-Module Embedded

Struktur berikut dibuat di database milik masing-masing tenant-module, bukan di DB
Central:

- `module_installations`: tenant/module key, schema version, dan timestamps.
- `module_transactions`: `id` UUID, `reference`, `section_key`, `action_key`,
  `status`, `payload` JSON, `created_by`, submitted/decided metadata, timestamps.
- `module_transaction_attachments`: attachment transaksi, original/stored name,
  mime, size, checksum, scan status, storage path, uploader, timestamps.

Modul embedded boleh menambah tabel domain sendiri. Contoh awal Koperasi sudah
menyiapkan tabel seperti `branches`, `members`, `products`, purchase/sales,
loans/installments, dan SHU pada DB tenant-module Koperasi.

## Catatan Keamanan

- File `.env`, backup `.env`, storage runtime, vendor, node_modules, dan database tenant lokal tidak ikut repository.
- Secret remote module disimpan sebagai hash/encrypted secret sesuai service yang memakai.
- Callback remote module memakai signature dan TTL.
