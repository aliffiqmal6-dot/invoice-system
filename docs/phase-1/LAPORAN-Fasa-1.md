# KOTAKFLASH: Laporan Fasa 1

Tarikh: 2026-12-10 · Branch: `claude/kotakflash-phase-1` · Status: **menunggu kelulusan pemilik**

## Apa yang dibina

| Bahagian | Butiran |
|---|---|
| Scaffold | Laravel 13.46 (PHP 8.3), Inertia 3, React 19 + TypeScript 5.9, Tailwind 4, Vite 8. App statik lama dipindahkan ke `legacy/` |
| Pangkalan data | PostgreSQL 16. Jadual `companies`, `users` (skop syarikat, bahasa, aktif), `audit_logs`, jadual peranan/kebenaran (spatie/laravel-permission 8.6) |
| Log masuk | Laravel Fortify 1.45: log masuk, lupa/tetap semula kata laluan, sahkan kata laluan. **Pendaftaran awam ditutup**. Had 5 cubaan seminit. Pengguna tidak aktif tidak boleh log masuk, dan sesi mereka yang masih terbuka ditamatkan |
| 2FA (MFA) | TOTP (Google/Microsoft Authenticator) dengan kod pemulihan. **Wajib untuk Admin & Accounts**: mereka dihantar ke skrin Keselamatan sehingga 2FA aktif, dan tidak boleh mematikannya (disekat di server) |
| Peranan | Admin, Accounts, Staff, dengan 26 kebenaran ikut matriks Fasa 0 §7. Seeder idempotent |
| Tetapan syarikat | Nama sah, SSM, TIN, SST (kosong sehingga diisi, tiada nombor rekaan), alamat, hubungan, bank, bahasa dokumen, bulan mula tahun kewangan, tempoh bayaran, terma. Hanya Admin. Baris dikunci (`FOR UPDATE`) semasa simpan |
| Pengguna | Admin tambah pengguna (pautan e-mel untuk set kata laluan), tukar peranan, nyahaktif. Admin tidak boleh menukar peranan sendiri atau menyahaktifkan diri. Pengguna syarikat lain dilaporkan sebagai 404 |
| Audit | Log audit **append-only**: trigger PostgreSQL menolak UPDATE/DELETE/TRUNCATE. Rekod pelaku, tindakan, nilai lama/baru, sebab, request ID, IP. Kata laluan dan rahsia 2FA disembunyikan |
| Keselamatan | Request ID pada setiap respons dan log, header keselamatan (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS bila HTTPS), `Cache-Control: no-store` untuk halaman log masuk, sesi disulitkan, CSRF (Laravel) |
| UI | Token warna KotakFlash. Sidebar desktop (≥1024px), navigasi bawah mobile, sasaran sentuh ≥44px, label BM/EN boleh ditukar per pengguna, penunjuk luar talian. Menu hanya menunjukkan modul yang sudah berfungsi (tiada butang palsu) |
| Utama | Senarai semak butiran syarikat yang belum lengkap (data sebenar). **Tiada angka jualan rekaan** |
| CI | GitHub Actions: Pint, `tsc`, build, `composer audit` + `npm audit`, ujian atas PostgreSQL 16 |

## Arahan yang dijalankan dan keputusan sebenar

| Arahan | Keputusan |
|---|---|
| `php artisan test` (PostgreSQL 16.15) | **48 lulus, 0 gagal** (46 feature + 2 unit) |
| `vendor/bin/pint --test` | Lulus |
| `npx tsc --noEmit` | Lulus, tiada ralat |
| `npm run build` | Berjaya |
| `composer audit` | Tiada advisori keselamatan |
| `npm audit --omit=dev --audit-level=high` | 0 kerentanan |
| Semakan pelayar (Playwright, Chromium) | 30 semakan limpahan mendatar pada 360/390/768/1024/1440px: **0 limpahan**. 0 ralat JavaScript |

Aliran sebenar yang disemak dalam pelayar:
1. Kata laluan salah memaparkan mesej Bahasa Melayu.
2. Staff log masuk, dan Tetapan syarikat memberi 403.
3. Admin tanpa 2FA dihantar ke Keselamatan.
4. Admin aktifkan 2FA: sahkan kata laluan, imbas QR, masukkan kod TOTP sebenar, dan kod pemulihan dipaparkan.
5. Admin simpan syarikat: poskod salah memaparkan ralat BM, dan simpanan berjaya memaparkan toast.
6. Admin log keluar dan masuk semula: cabaran 2FA, kod salah ditolak, kod betul berjaya.

**Ujian yang belum ada (dirancang):** ujian E2E Playwright dalam CI. Semakan pelayar di atas dijalankan secara tempatan, belum dalam CI.

## Keputusan yang dibuat tanpa jawapan pemilik (boleh ditukar)

1. Bina dalam repo ini, dan app lama dipindahkan ke `legacy/` (cadangan Fasa 0 §14 soalan 1).
2. ~~Staff hanya draf invois.~~ **Ditukar atas arahan pemilik (2026-12-10):** Staff boleh mengeluarkan sebut harga dan invois dan berkongsi PDF dengan klien (kebenaran `invoices.issue` dan `documents.send`). Staff masih tidak boleh mengesahkan bayaran, void/reversal, melihat laporan kewangan atau data bank.
3. Warna latar krim dari design system KotakFlash, bukan putih tulen.
4. TypeScript 5.9 dipin. TS 7.0 baru keluar, dan keserasiannya dengan alat lain belum disahkan.
5. Fon Plus Jakarta Sans/Inter **belum dimuat turun**. Buat masa ini UI guna fon sistem (Segoe UI/Arial). Hos sendiri fon dirancang dalam Fasa 5, supaya tiada permintaan ke pelayan fon luar.
6. Satu pengguna = satu syarikat (tiada mod "teams" spatie). Semua query dan polisi menyemak `company_id`.

## Batasan yang diketahui

- E-mel dihantar ke log (`MAIL_MAILER=log`) sehingga penyedia e-mel dipilih (Fasa 5).
- Lupa kata laluan masih memberitahu jika e-mel tiada dalam sistem (tingkah laku asal Fortify). Mesej BM dah dibuat neutral; penyembunyian penuh dirancang dalam pengukuhan Fasa 5.
- Pengesahan format rasmi SSM/TIN/SST belum dibuat (hanya aksara selamat dan panjang). Ia menunggu sumber rasmi.
- Hanya PostgreSQL 16 diuji. Versi untuk production disahkan dengan hos.

## Rollback

Fasa ini hanya ada dalam branch `claude/kotakflash-phase-1`. `main` tidak disentuh.

- **Buang sepenuhnya:** jangan merge branch tersebut, atau `git push origin --delete claude/kotakflash-phase-1`.
- **Pangkalan data tempatan:** `php artisan migrate:rollback` (semua migrasi ada `down()`). Untuk mula semula: `php artisan migrate:fresh --seed`.
- **Kembali ke app lama:** fail asal ada dalam `legacy/` (index.html, css, js). Ia boleh dibuka terus dalam pelayar.
- Tiada data production, tiada deploy, tiada e-mel sebenar dihantar.

## Untuk kelulusan

1. Luluskan Fasa 1 dan teruskan ke **Fasa 2** (pelanggan, produk/pakej, sebut harga, penomboran dokumen, snapshot dan pratonton PDF)?
2. Jawapan untuk soalan terbuka Fasa 0 §14 (hasil/akauntan, julat perolehan dan SST, hos) diperlukan sebelum **Fasa 3**, bukan Fasa 2.
