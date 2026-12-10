# KOTAKFLASH: Invois & Akaun

Sistem invois dan perakaunan asas untuk KOTAKFLASH (photobooth, milikan tunggal).
Laravel 13 + React (TypeScript) + Inertia + Tailwind CSS + PostgreSQL.

Dokumen reka bentuk: [`docs/phase-0/KOTAKFLASH-Fasa-0.md`](docs/phase-0/KOTAKFLASH-Fasa-0.md).
Laporan fasa semasa: [`docs/phase-1/LAPORAN-Fasa-1.md`](docs/phase-1/LAPORAN-Fasa-1.md).
Aplikasi statik lama (localStorage) disimpan dalam [`legacy/`](legacy/) untuk rujukan sahaja.

## Status

| Fasa | Kandungan | Status |
|---|---|---|
| 0 | Audit, reka bentuk, mockup | Selesai |
| 1 | Scaffold, log masuk + 2FA, peranan, tetapan syarikat, sistem reka bentuk, PostgreSQL, CI | **Menunggu kelulusan** |
| 2 | Pelanggan, produk, sebut harga, PDF | Belum |
| 3 | Enjin perakaunan, invois, bayaran, resit, perbelanjaan | Belum |

## Keperluan

- PHP 8.3+ (pdo_pgsql, intl, mbstring)
- Composer 2
- Node 22 + npm
- PostgreSQL 16 atau lebih baharu

## Pasang (pembangunan)

```bash
composer install
npm ci
cp .env.example .env          # tetapkan DB_PASSWORD
php artisan key:generate

createdb kotakflash            # atau melalui psql
php artisan migrate --seed     # jadual + peranan & kebenaran
php artisan kotakflash:install # cipta syarikat dan Admin pertama (sekali sahaja)

npm run build                  # atau `npm run dev` semasa membangun
php artisan serve
```

Admin dan Accounts **wajib** mengaktifkan pengesahan dua faktor (TOTP) semasa log masuk pertama
(`KOTAKFLASH_REQUIRE_MFA=true`). Pendaftaran awam ditutup. Pengguna baharu ditambah oleh Admin
di **Perniagaan > Pengguna**, dan mereka menerima pautan e-mel untuk menetapkan kata laluan.

## Ujian

Ujian berjalan atas **PostgreSQL** (bukan SQLite), kerana kekangan dan trigger pangkalan data turut diuji.

```bash
createdb kotakflash_test
php artisan test
vendor/bin/pint --test
npx tsc --noEmit
```

## Struktur

```
app/Enums/                 Role, Permission (matriks kebenaran)
app/Support/Audit/         AuditLogger (log audit append-only)
app/Http/Middleware/       Request ID, header keselamatan, bahasa, 2FA wajib, pengguna aktif
app/Http/Controllers/      Dashboard, Settings/* (controller nipis)
app/Policies/              Company, User (skop syarikat)
database/migrations/       companies, users, audit_logs (+trigger), permission tables
resources/js/pages/        Skrin Inertia (auth/*, dashboard, settings/*)
resources/js/components/   Komponen UI (token warna KotakFlash)
lang/ms.json, lang/ms/     Terjemahan Bahasa Melayu
legacy/                    Aplikasi statik lama
```
