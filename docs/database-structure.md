# Struktur Database Central SaaS

Dokumen ini menjadi ringkasan struktur database yang dijaga lewat migration Laravel. Struktur final tetap mengikuti file migration di `database/migrations`.

## Platform Central

- `users`: akun administrator Central, termasuk MFA.
- `tenants`: registry tenant, status lifecycle, segment, billing profile, domain utama, dan tax profile.
- `tenant_domains`: domain/subdomain tenant beserta status verifikasi.
- `modules`: registry modul SaaS, deployment embedded/remote, pricing default, health, dan manifest.
- `tenant_modules`: entitlement modul per tenant, status enable/disable, expiry, pricing override, dan settings JSON object.
- `tenant_module_provisioning_operations`: audit proses provisioning DB/storage/remote module.
- `tenant_users`: akun pengguna portal tenant.
- `audit_logs`: audit aktivitas administrator, tenant, request, dan subject.
- `central_notifications`: notifikasi operasional Central.
- `central_settings`: konfigurasi legal, invoice, bank, pajak, platform, dan notifikasi.

## Billing, Finance, Accounting

- `billing_plans`: base plan komersial Central, saat ini UMKM dan Enterprise.
- `subscriptions`: kontrak tenant terhadap base plan.
- `invoices`: invoice consolidated per tenant.
- `invoice_items`: detail tagihan base plan, commissioning modul, monthly modul, discount, dan pajak.
- `payments`: pencatatan pembayaran, termasuk PPh 23/withholding tax bila dipotong customer.
- `chart_accounts`: COA Central untuk AR, cash, revenue, tax, discount, dan prepaid tax.
- `journal_entries`: header jurnal akuntansi.
- `journal_lines`: debit/kredit per COA.

## Isolasi Tenant dan Modul

- Setiap tenant-module disiapkan dengan database dan storage terpisah.
- Metadata koneksi dan storage dicatat di Central, sedangkan data transaksi modul berada pada database modul tenant.
- Modul dapat berjalan sebagai `embedded` di aplikasi SaaS utama atau `remote` pada VPS/service sendiri.
- Akses tenant ke modul wajib melewati guard entitlement: tenant aktif, modul enabled, DB ready, storage ready, belum expired, dan deployment sehat.

## Catatan Keamanan

- File `.env`, backup `.env`, storage runtime, vendor, node_modules, dan database tenant lokal tidak ikut repository.
- Secret remote module disimpan sebagai hash/encrypted secret sesuai service yang memakai.
- Callback remote module memakai signature dan TTL.
