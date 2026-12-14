# Kemajuan projek KOTAKFLASH

Dikemas kini: 14 Dis 2026. Baca fail ini dahulu bila sambung kerja.

## Status semasa

- `main` mengandungi aplikasi Laravel KOTAKFLASH (PR #1 sudah di-merge, CI lulus).
- Aplikasi statik lama ada dalam `legacy/` (rujukan sahaja).
- **Belum di-deploy ke mana-mana.** Staging akan guna **Laravel Cloud**.

### Sudah siap

| Bahagian | Isi |
|---|---|
| Fasa 0 | Audit, reka bentuk, mockup (`docs/phase-0/`) |
| Fasa 1 | Laravel 13 + React/Inertia + PostgreSQL, log masuk + 2FA, peranan Admin/Accounts/Staff, tetapan syarikat, log audit append-only, CI (`docs/phase-1/`) |
| Fasa 2 | Pelanggan, produk/pakej, sebut harga dan invois, penomboran selamat, snapshot, PDF, pautan pelanggan, log penghantaran (`docs/phase-2/`) |
| Tambahan | Pilih produk, terma dan logo syarikat, PDF putih formal, bahasa Inggeris (Melayu boleh dipilih), tampal borang tempahan untuk auto-isi draf |
| Tambahan | **Butang Edit** untuk dokumen yang sudah dikeluarkan: nombor sama, Revision 2/3/…, semua versi dan PDF lama disimpan, tiada sebab perlu diisi |
| Tambahan | Alamat pelanggan pilihan (syarikat/kerajaan). Dokumen tetap boleh dikeluarkan tanpa alamat. Tempat event (Venue) kekal dalam medannya sendiri |
| Deploy | Fail PDF/logo boleh disimpan dalam bucket (`KOTAKFLASH_FILES_DISK`), `TRUSTED_PROXIES`, panduan staging |

Ujian: 128 lulus (PostgreSQL 16). Pint, TypeScript, build dan `composer audit` lulus.

## Perlu dibuat oleh pemilik

1. **Matikan GitHub Pages**: Settings → Pages → Source: **None**. Demo lama tidak lagi berfungsi selepas merge.
2. **Laravel Cloud**: daftar di cloud.laravel.com, sambungkan GitHub, kemudian ikut [`docs/deploy/LARAVEL-CLOUD-STAGING.md`](deploy/LARAVEL-CLOUD-STAGING.md):
   - application dari repo ini, branch `main`, region Singapore;
   - database Laravel Postgres (pilih sambungan *direct* jika ada);
   - bucket private, disk name `documents`, bukan default;
   - pemboleh ubah environment (senarai dalam panduan);
   - selepas deploy pertama: `php artisan kotakflash:install …`.
3. **Domain**: domain ada di Cloudflare. Cadangan: subdomain seperti `staging.<domain>` untuk staging. Tambah custom domain dalam Laravel Cloud, kemudian masukkan rekod DNS (biasanya CNAME) di Cloudflare sebagai **DNS only** (awan kelabu) supaya SSL dapat dikeluarkan. Cloudflare Pages tidak boleh menjalankan aplikasi ini (perlu PHP + PostgreSQL).

## Langkah seterusnya (pembangunan)

1. Bantu deploy staging dan semak senarai §7 dalam panduan staging.
2. **Fasa 3**: enjin perakaunan (double-entry), bayaran dan deposit, resit, perbelanjaan. Jawapan diperlukan dahulu:
   - peraturan pengiktirafan hasil, dan sama ada ada akauntan untuk mengesahkan;
   - julat perolehan tahunan (status SST: **tidak berdaftar**, dijawab 14 Dis 2026, jadi cukai kekal 0);
   - baki pembukaan akaun bank dan tarikh mula buku.
3. Selepas bayaran wujud: peraturan Edit invois yang sudah ada bayaran. Jumlah baharu tidak boleh kurang daripada bayaran yang diterima, atau perlu nota kredit.
4. Nota kredit/debit (perlu sebelum MyInvois jika wajib).
5. Production: sandaran DB dan bucket, domain sendiri, e-mel sebenar (reset kata laluan), hibernation dimatikan.
6. **Masa depan: chatbot dalam sistem.** Boleh baca data dan sediakan draf. Semua tindakan kewangan mesti disahkan manusia dan diaudit.

## Peraturan kerja (dari master prompt)

- Jangan deploy, push, migrate production atau hantar dokumen sebenar tanpa kelulusan pemilik.
- Jangan guna data pelanggan sebenar dalam ujian atau repo.
- Jangan reka nombor pengenalan (SSM, cukai, dan lain-lain).
- Tiada butang palsu atau jumlah kewangan olok-olok dalam production.
- Penjelasan dalam Bahasa Melayu; nama dalam kod dalam bahasa Inggeris.

## Nota pembangunan

- Mula PostgreSQL tempatan: `pg_ctlcluster 16 main start` (DB `kotakflash` dan `kotakflash_test`).
- Ujian: `php artisan test`; gaya: `vendor/bin/pint`; frontend: `npx tsc --noEmit`, `npm run build`.
- Jika ujian pelayar gagal kerana had kadar, jalankan `php artisan cache:clear`.
