# KOTAKFLASH: Fasa 0 (Audit, Keperluan & Reka Bentuk)

Tarikh: 2026-12-10 · Status: **DRAF, menunggu kelulusan pemilik** · Tiada kod aplikasi ditulis.

Dokumen ini ialah hasil Fasa 0 daripada *KOTAKFLASH Master Development Prompt*. Kandungan: bukti repositori, keperluan, seni bina, peta skrin, ERD, mesin keadaan, matriks kebenaran, matriks posting perakaunan, risiko, anggaran fasa, kos, penghalang, ujian penerimaan, dan soalan yang perlu dijawab.

Petunjuk: **[SAHKAN]** = perlu disahkan oleh pemilik, akauntan, atau sumber rasmi sebelum dilaksanakan.

---

## 1. Bukti repositori dan persekitaran (diperiksa 2026-12-10)

### 1.1 Repositori `aliffiqmal6-dot/invoice-system`
| Perkara | Dapatan |
|---|---|
| Commit | 1 commit sahaja: `43cf036 Sistem invois: dashboard, invois, pelanggan, tetapan, cetak/PDF` |
| Branch | `main` (dan `origin/main`) |
| Fail | `README.md`, `index.html` (26 baris), `css/style.css` (186), `js/app.js` (755) |
| Jenis | SPA statik tanpa server. Data dalam `localStorage` (kunci `invoice-system-v1`) |
| Kebergantungan | Tiada `composer.json`, `package.json` atau lockfile |
| Ujian / CI | Tiada |
| Dokumen penyelidikan | Tiada dalam repo. Hanya master prompt yang dimuat naik |

**Kesimpulan:** Aplikasi sedia ada ialah prototaip. Model datanya (`invoices[]`, `clients[]`, `counter`) dan pengiraannya (float JS, `Math.round`) tidak memenuhi syarat master prompt: tiada wang integer, tiada double-entry, tiada pengguna/kebenaran, dan tiada imuniti nombor serentak. Tiada jadual atau kod yang boleh digunakan semula secara langsung. Yang boleh dibawa ialah **istilah UI Bahasa Melayu**, susun atur invois sebagai rujukan visual, dan **data eksport JSON** (sebagai import pelanggan sekali sahaja, jika ada data sebenar).

➡ Cadangan: **greenfield** Laravel dalam repo yang sama. Aplikasi lama dipindahkan ke `legacy/` atau branch `legacy-static` **[SAHKAN]**.

### 1.2 Persekitaran (container sesi ini)
| Alat | Versi dijumpai | Catatan |
|---|---|---|
| PHP | 8.3.6 | Memenuhi `laravel/framework` v13 (`php ^8.3`) |
| Composer | 2.8.12 | OK |
| Node / npm | 22.23.5 / 10.9.9 | OK |
| psql (klien) | 16.15 | **Pelayan PostgreSQL tiada.** Gunakan Docker (29.9.3 tersedia) untuk dev/CI |
| Docker | 29.9.3 | Untuk PostgreSQL, Chromium/Gotenberg, Mailpit |

### 1.3 Versi pakej (disemak dari Packagist/npm, 2026-12-10)
| Pakej | Versi terkini | Keserasian |
|---|---|---|
| laravel/framework | v13.46.0 (2026-12-08) | PHP ^8.3 ✔ |
| inertiajs/inertia-laravel | v3.8.0 | Laravel ^11.35, ^12, ^13 ✔ |
| @inertiajs/react | 3.11.0 | |
| react | 19.3.1 | |
| typescript | 7.0.2 | **[SAHKAN]** Keserasian toolchain (Vite/ESLint) dengan TS 7. Jika ada masalah, pin TS 5.x |
| tailwindcss | 4.3.5 | |
| vite | 8.4.2 | |
| @playwright/test | 1.65.2 | |
| brick/money | 0.15.2 | Calon untuk aritmetik wang |
| spatie/laravel-pdf | 2.14.0 | Laravel ^11, ^12, ^13 ✔. Calon penjana PDF |
| PostgreSQL | — | `postgresql.org` disekat oleh rangkaian sesi ini. Versi stabil yang disokong **[SAHKAN]** semasa Fasa 1 (cadangan: major terkini yang disokong penuh oleh hos) |

### 1.4 Rujukan
Rujukan dalam master prompt dicatat seperti yang diberi. Dokumen LHDN (am v4.8 2026-08-30, khusus v4.9 2026-09-07) **belum dibaca dalam sesi ini**. Ia akan dibaca dan direkodkan (versi dan tarikh) sebelum sebarang keputusan MyInvois/SST. Tiada buku teks diakses.

---

## 2. Ringkasan keperluan (V1)

**Dalam skop V1:** syarikat dan tetapan, pengguna dan peranan, pelanggan, produk/pakej, sebut harga, invois, bayaran dan peruntukan, resit, perbelanjaan (termasuk upah/komisen krew dan drawings pemilik), akaun bank/tunai, import CSV HLB dan penyesuaian, enjin perakaunan double-entry, laporan, PDF dan penghantaran (muat turun, cetak, e-mel, kongsi, pautan WhatsApp), PWA, audit log, sandaran.

**Luar skop V1:** aplikasi mudah alih asli, ciri kamera/cetak/galeri photobooth, AP/pembekal, payment gateway, WhatsApp automatik, bot Telegram/AI, nota kredit/debit (fasa kemudian kecuali diluluskan). MyInvois dalam Fasa 6, tetapi **dipindah lebih awal jika diwajibkan** untuk KOTAKFLASH (lihat §10).

**Prinsip yang tidak boleh dilanggar:**
1. Wang disimpan sebagai integer sen (`bigint`). Tiada float.
2. Dokumen yang telah dikeluarkan tidak boleh diubah. Pembetulan dibuat melalui reversal.
3. Lejar ialah sumber baki. Setiap jurnal seimbang.
4. Nombor dokumen unik dan selamat serentak. Tiada `MAX()+1`.
5. Tiada rekod kewangan dipadam secara senyap.

---

## 3. Seni bina dicadangkan

```
Pelayar/PWA (React + TS + Inertia + Tailwind)
        │  HTTPS, sesi + CSRF
Laravel 13 (monolit modular)
  ├─ Http (controller nipis, FormRequest, Policy, Inertia pages, /api/v1)
  ├─ Modules/
  │   ├─ Identity      (users, roles, MFA, company scope)
  │   ├─ Company       (settings, sequences, fiscal periods)
  │   ├─ Sales         (customers, products, quotations, invoices)
  │   ├─ Payments      (payments, allocations, receipts)
  │   ├─ Expenses      (expenses, crew payouts, drawings)
  │   ├─ Banking       (accounts, transfers, HLB import, reconciliation)
  │   ├─ Accounting    (CoA, PostingService, journals, periods)  ← satu-satunya penulis jurnal
  │   ├─ Documents     (snapshots, PDF render, storage, delivery, signed links)
  │   ├─ Reporting     (read models, CSV/PDF export)
  │   └─ EInvoice      (adapter MyInvois — Fasa 6 / lebih awal)
  ├─ Shared/Money (Money value object atas brick/money, polisi pembundaran)
  └─ Infrastructure (Outbox, Queue jobs, Storage S3-compatible peribadi, Mail)
PostgreSQL ── Redis (queue/cache) ── Storan objek peribadi ── Renderer PDF (Chromium terasing)
```

**Keputusan utama:**
- **Use case** (contoh `IssueInvoice`, `RecordPayment`, `VerifyPayment`, `CompleteService`) dijalankan dalam satu transaksi DB. Kesan sampingan (PDF, e-mel) ditulis ke `outbox_events` dalam transaksi yang sama, kemudian diproses oleh worker dengan retry dan backoff.
- **Idempotency:** setiap tulisan kewangan menerima `Idempotency-Key`. Ia disimpan dengan kekangan unik `(company_id, scope, key)`.
- **Nombor dokumen:** jadual `document_sequences` dengan `SELECT … FOR UPDATE` per `(company_id, doc_type, year)`. Nombor diberi hanya semasa *issue* (draf tidak bernombor).
- **Jurnal seimbang:** disemak dalam `PostingService`. Ditambah *constraint trigger* PostgreSQL `DEFERRABLE INITIALLY DEFERRED` yang menolak commit jika `SUM(debit) ≠ SUM(credit)` per jurnal, serta trigger yang menghalang UPDATE/DELETE pada jurnal yang telah diposting.
- **Masa:** `timestamptz` UTC. Tarikh perniagaan (`issue_date`, `payment_date`, `service_date`, `posting_date`) jenis `date`, ditafsir dalam Asia/Kuala_Lumpur.
- **Pembundaran:** HALF_UP ke sen pada setiap baris (diskaun → cukai), kemudian jumlah dokumen = jumlah baris **[SAHKAN]** (bergantung pada keperluan MyInvois/SST).
- **PDF:** dirender di server daripada snapshot (bukan data hidup). Renderer dipilih dalam Fasa 2 selepas ujian susun atur, dengan calon spatie/laravel-pdf (Chromium) atau Gotenberg. Pengambilan URL jauh disekat.
- **Persekitaran:** local (Docker), CI, staging, production. Tiada data pelanggan sebenar dalam ujian.

---

## 4. Peta skrin (UI)

Jenama putih/maroon. Desktop: sidebar kiri. Mudah alih: navigasi bawah (Utama, Jualan, + Baru, Bayaran, Lagi). Label BM/EN boleh ditukar. Ujian lebar 360/390/768/1024/1440 px.

```
/login, /mfa
/ (Dashboard)            ringkasan: jualan diinvois, kutipan, tertunggak, aging, acara akan datang
/customers               senarai · /customers/new · /customers/{id} (profil, sejarah, penyata)
/products                pakej & add-on (Photobooth, 360 Booth, AI Booth) · harga & tetapan cukai berkuat kuasa
/quotations              senarai/tapis · /new · /{id} (pratonton PDF, hantar, terima/tolak, tukar → invois)
/invoices                senarai/tapis (status dokumen, status bayaran, tertunggak) · /new · /{id}
                         └─ tab: Butiran · Jadual deposit · Bayaran · Resit · Jurnal · Penghantaran · Audit
/payments                rekod bayaran (menunggu pengesahan / disahkan) · /new · /{id} (peruntukan, bukti)
/receipts                senarai · /{id}
/expenses                senarai · /new · /{id} (lampiran, kelulusan) · /crew (upah/komisen ikut orang & bulan)
/banking                 akaun · /transfers · /imports (muat naik HLB → pratonton → padan) · /reconciliations
/accounting              carta akaun · jurnal (manual + reversal) · tempoh (tutup/buka semula)
/reports                 jualan, kutipan, tertunggak, aging, perbelanjaan, krew, penyata pelanggan,
                         lejar am, imbangan duga, untung-rugi, kunci kira-kira, aliran tunai, perbandingan
/settings                syarikat, logo, bank, penomboran, terma, cukai, pengguna & peranan, keselamatan
/d/{signed-token}        paparan dokumen untuk pelanggan (pautan bertandatangan, luput, boleh dibatalkan)
                         + terima sebut harga dengan bukti (masa, IP, nama)
```

Mockup visual (HTML boleh klik) akan disediakan untuk kelulusan **sebelum** Fasa 1 dimulakan.

---

## 5. ERD

### 5.1 Teras (Mermaid)
```mermaid
erDiagram
  companies ||--o{ users : has
  companies ||--o{ customers : has
  companies ||--o{ products : has
  customers ||--o{ quotations : receives
  quotations ||--|{ quotation_items : contains
  quotations |o--o| invoices : "converted_to (once)"
  customers ||--o{ invoices : billed
  invoices ||--|{ invoice_items : contains
  invoices ||--o{ invoice_installments : "deposit schedule"
  customers ||--o{ payments : pays
  payments ||--|{ payment_allocations : allocates
  invoices ||--o{ payment_allocations : receives
  payments ||--o| receipts : "issued after verified"
  receipts ||--o| receipts : "reversal_of"
  bank_accounts ||--o{ payments : "deposited to"
  bank_accounts ||--o{ bank_transactions : has
  bank_statement_imports ||--|{ bank_statement_lines : contains
  bank_reconciliations ||--o{ bank_reconciliation_matches : has
  bank_statement_lines ||--o{ bank_reconciliation_matches : matched
  journal_entries ||--|{ journal_lines : has
  chart_of_accounts ||--o{ journal_lines : posted_to
  accounting_periods ||--o{ journal_entries : within
  journal_entries |o--o| journal_entries : "reversal_of"
  expenses }o--|| expense_categories : in
  expenses ||--o| journal_entries : posts
```

Setiap dokumen kewangan (invoice, payment, receipt, expense, transfer) dihubungkan ke `journal_entries` melalui `source_type` + `source_id` + `posting_event` (unik → posting sekali sahaja).

### 5.2 Jadual dan medan utama
| Jadual | Medan penting / kekangan |
|---|---|
| companies | legal_name, ssm_no, tin, sst_no (nullable, **tidak direka**), address, timezone, base_currency='MYR' |
| users, roles, permissions | spatie/laravel-permission atau jadual sendiri; `company_id` pada pivot; mfa_secret (disulitkan) |
| customers | type(company/person), name, reg_no, tin, sst_no, emel, telefon, alamat bil |
| products | sku UNIQUE(company), name, unit, unit_price_sen, kind(package/addon), active |
| tax_rule_versions | code, rate_bp (basis point), effective_from/to, source_url, approved_by, status(draft/approved) |
| quotations / quotation_items | status, number (null semasa draf), valid_until, event_date, venue, duration, booking_ref; item snapshot |
| invoices / invoice_items | doc_status, number UNIQUE(company,number), quotation_id UNIQUE (tukar sekali), issue_date, due_date, service_status, service_completed_at, subtotal/discount/tax/total_sen, paid_sen (cache, disemak semula dari peruntukan) |
| invoice_installments | sequence, due_date, amount_sen (jadual deposit; bukan posting) |
| payments | method, amount_sen CHECK>0, payment_date, bank_account_id, reference, status(recorded/verified/reversed), verified_by/at, idempotency_key |
| payment_allocations | payment_id, invoice_id, amount_sen CHECK>0; SUM ≤ payment.amount dan ≤ baki invois (kunci baris `FOR UPDATE`) |
| receipts | number unik, payment_id UNIQUE, balance_after_sen (dibekukan), reversal_of_id |
| expenses / expense_categories | payee, amount_sen, expense_date, bank_account_id, crew_member, period_month, kind(expense/crew/drawing), status |
| bank_accounts | type(bank/cash), coa_account_id, bank_name, masked_no |
| bank_transactions | pergerakan yang diposting (dari payment/expense/transfer) |
| bank_statement_imports / lines | file_hash UNIQUE(account,hash), raw_line (asal disimpan), line_hash, row_no, txn_date, amount_sen, description, match_status |
| bank_reconciliations / matches | statement_from/to, opening/closing_sen, status; match ke bank_transactions (tiada jurnal baru) |
| chart_of_accounts | code UNIQUE(company), name, type(asset/liability/equity/income/expense), normal_side, system_key |
| journal_entries | number, posting_date, period_id, source_type/id, posting_event, UNIQUE(source_type,source_id,posting_event), status(posted/reversed), reversal_of_id |
| journal_lines | account_id, debit_sen, credit_sen, CHECK satu sahaja >0 |
| accounting_periods | start/end, status(open/closed), closed_by/at, reopen log |
| document_sequences | company_id, doc_type, year, next_value (kunci baris) |
| document_snapshots | doc_type/id, version, payload jsonb, template_version, pdf_path, sha256, render_status |
| attachments | owner morph, path peribadi, mime, size, sha256 |
| delivery_logs | channel(email/whatsapp_link/download/share), status(queued/sent/failed/delivered), provider_ref |
| audit_logs | actor, action, subject, old/new jsonb, reason, request_id, ip (append-only: tiada UPDATE/DELETE melalui trigger/peranan DB) |
| outbox_events | event_type, payload, status, attempts, available_at, idempotency |
| idempotency_keys | company_id, scope, key, request_hash, response_ref |
| einvoice_submissions | document, environment(sandbox/prod), submission_uid, uuid, long_id, status, validation_url |

Semua jadual perniagaan mempunyai `company_id` (FK, berindeks) dan global scope + Policy.

---

## 6. Mesin keadaan

**Sebut harga:** `draft → issued → sent → accepted | rejected | expired`; `accepted → converted` (sekali, pautan ke invois). Tiada posting pada mana-mana peringkat.

**Invois (tiga dimensi berasingan):**
- Dokumen: `draft → issued → voided` (void = reversal semua jurnal berkaitan, dengan sebab). Draf boleh diedit. Selepas issued, kandungan dibekukan dalam snapshot.
- Bayaran (diterbitkan): `unpaid → partially_paid → paid` (dikira daripada peruntukan yang disahkan).
- Perkhidmatan: `scheduled → completed | cancelled`.
- Tertunggak = bendera terbitan (`due_date < hari ini` dan baki > 0), tidak disimpan.

**Bayaran:** `recorded (menunggu pengesahan) → verified → reversed`. Resit dan jurnal hanya dicipta semasa `verified`. Tangkapan skrin hanya bukti, bukan pengesahan.

**Resit:** `issued → reversed` (resit reversal baharu dipautkan; resit asal tidak dijana semula).

**Perbelanjaan:** `draft → submitted → approved → posted → reversed`.

**Jurnal:** `posted → reversed` (tiada draf untuk jurnal sistem; jurnal manual: `draft → posted`).

**Tempoh:** `open → closed → (reopened dengan kelulusan + audit) → closed`.

**Import bank:** `uploaded → previewed → committed`. Baris: `unmatched → matched | created | ignored | needs_review`.

**Penghantaran:** `queued → sent → delivered` (hanya jika disahkan pembekal) `| failed`.

**MyInvois:** `not_required | pending → submitted → valid | invalid → cancelled`.

---

## 7. Matriks kebenaran (server-side)

| Tindakan | Admin | Accounts | Staff |
|---|:-:|:-:|:-:|
| Lihat pelanggan/produk | ✔ | ✔ | ✔ |
| Cipta/edit pelanggan, produk | ✔ | ✔ | ✔ (produk: lihat sahaja) |
| Draf sebut harga/invois | ✔ | ✔ | ✔ |
| Keluarkan (issue) sebut harga | ✔ | ✔ | ✔ |
| Keluarkan invois | ✔ | ✔ | ✔ (diputuskan pemilik 2026-12-10) |
| Muat turun / kongsi PDF sebut harga & invois kepada klien | ✔ | ✔ | ✔ |
| Tandakan perkhidmatan selesai | ✔ | ✔ | ✔ |
| Rekod bayaran (belum sah) | ✔ | ✔ | ✔ |
| Sahkan bayaran / keluarkan resit | ✔ | ✔ | ✖ |
| Void / reversal | ✔ | ✔ (dengan sebab) | ✖ |
| Perbelanjaan: hantar | ✔ | ✔ | ✔ |
| Perbelanjaan: lulus/posting | ✔ | ✔ | ✖ |
| Drawings pemilik | ✔ | ✔ | ✖ |
| Perbankan, import, penyesuaian | ✔ | ✔ | ✖ |
| Laporan untung/rugi, kunci kira-kira, baki bank | ✔ | ✔ | ✖ |
| Laporan jualan/tertunggak (tanpa untung) | ✔ | ✔ | ✔ (terhad) |
| Eksport data | ✔ | ✔ | ✖ |
| Jurnal manual, tutup/buka tempoh | ✔ | ✔ (tutup), ✖ (buka semula) | ✖ |
| Tetapan syarikat, pengguna, cukai | ✔ | ✖ | ✖ |

---

## 8. Carta akaun dan matriks posting

### 8.1 Carta akaun awal (cadangan, **[SAHKAN] dengan akauntan**)
| Kod | Akaun | Jenis |
|---|---|---|
| 1000 | Tunai di tangan | Aset |
| 1010 | Bank HLB (satu akaun CoA per akaun bank) | Aset |
| 1100 | Akaun belum terima (AR) | Aset |
| 2100 | Pendahuluan pelanggan (Customer Advances) | Liabiliti |
| 2200 | Cukai perkhidmatan (SST) belum bayar (aktif hanya jika berdaftar) | Liabiliti |
| 2300 | Penerimaan belum dikenal pasti (suspens) | Liabiliti |
| 2400 | Upah krew belum bayar (jika akruan diguna) | Liabiliti |
| 3000 | Modal pemilik | Ekuiti |
| 3100 | Drawings pemilik | Ekuiti (kontra) |
| 3900 | Baki pembukaan (sementara, dikosongkan ke modal) | Ekuiti |
| 4000 | Hasil perkhidmatan photobooth (sub-akaun: 4010 360 Booth, 4020 AI Booth, 4090 Add-on) | Hasil |
| 4900 | Diskaun diberi (atau hasil bersih, **[SAHKAN]**) | Kontra hasil |
| 5000 | Upah/komisen krew | Belanja |
| 5100 | Pengangkutan & logistik acara | Belanja |
| 5200 | Bahan habis guna (kertas, props) | Belanja |
| 5300 | Caj bank | Belanja |
| 5900 | Perbelanjaan am lain | Belanja |

### 8.2 Peraturan pengiktirafan hasil (dicadangkan, **[SAHKAN]**)
Hasil diiktiraf **sekali**, pada peristiwa `RecognizeRevenue` untuk setiap invois, iaitu pada tarikh **yang lebih lewat** antara (a) perkhidmatan ditandakan selesai dan (b) invois dikeluarkan. Ini tidak dikodkan keras pada issue atau bayaran. Peristiwa ini mempunyai kunci unik `(invoice, 'recognize')`.

Invois yang dikeluarkan **sebelum** perkhidmatan tidak dianggap belum terima tanpa syarat, jadi tiada jurnal semasa issue. Alternatif (AR semasa issue, dengan hasil tertunda) boleh dihidupkan per syarikat jika akauntan meluluskannya, tanpa hasil berganda.

### 8.3 Matriks posting
| # | Peristiwa | Debit | Kredit |
|---|---|---|---|
| P0 | Sebut harga (apa-apa status) | — | — (tiada posting) |
| P1 | Invois dikeluarkan sebelum perkhidmatan | — | — (memo sahaja) |
| P2 | Bayaran disahkan, sebelum hasil diiktiraf | Bank | Pendahuluan pelanggan |
| P3 | `RecognizeRevenue` (selesai perkhidmatan atau issue selepas selesai) | Pendahuluan pelanggan (= jumlah dibayar setakat ini) + AR (= baki) | Hasil (bersih diskaun) + SST belum bayar (hanya jika peraturan cukai diluluskan) |
| P4 | Bayaran disahkan, selepas hasil diiktiraf | Bank | AR |
| P5 | Bayaran direversal | (terbalikkan P2/P4 asal) | |
| P6 | Invois di-void sebelum P3 dengan pendahuluan | — (pendahuluan kekal liabiliti sehingga refund/credit; aliran refund **[SAHKAN]** Fasa kemudian) | |
| P7 | Invois di-void selepas P3 | Reversal P3 (nota kredit dalam fasa kemudian) | |
| P8 | Perbelanjaan tunai/bank | Belanja (kategori) | Bank/Tunai |
| P9 | Upah/komisen krew dibayar | Upah krew | Bank |
| P10 | Drawings pemilik | Drawings | Bank |
| P11 | Suntikan modal | Bank | Modal |
| P12 | Pindahan antara akaun | Bank destinasi | Bank sumber |
| P13 | Caj bank (dari penyata) | Caj bank | Bank |
| P14 | Penerimaan tidak dikenal pasti | Bank | Suspens |
| P15 | Suspens dikenal pasti | Suspens | Pendahuluan pelanggan / AR |
| P16 | Baki pembukaan | Aset/Liabiliti berkaitan | Baki pembukaan → Modal |
| P17 | Penyesuaian bank yang memadankan transaksi sedia ada | — (tiada jurnal baru) | |
| P18 | Tutup tahun | Hasil/Belanja ditutup ke Modal; Drawings ditutup ke Modal **[SAHKAN]** | |

**Contoh wajib (RM2,500, deposit RM1,250, tiada cukai):**
1. Deposit disahkan: Dr Bank 1,250 / Cr Pendahuluan 1,250
2. Perkhidmatan selesai: Dr Pendahuluan 1,250 + Dr AR 1,250 / Cr Hasil 2,500
3. Bayaran akhir: Dr Bank 1,250 / Cr AR 1,250 → baki AR 0, semua jurnal seimbang.

---

## 9. Daftar risiko

| Risiko | Kesan | Mitigasi |
|---|---|---|
| Kewajipan MyInvois/SST tidak jelas | Tidak boleh lancar secara sah | Sahkan perolehan tahunan dan status SST dengan sumber LHDN/JKDM rasmi dalam Fasa 0b. Jika wajib, MyInvois menjadi prasyarat lancar |
| Polisi hasil belum diluluskan akauntan | Laporan salah | Peraturan boleh dikonfigurasi. Ujian posting sebelum tulisan sebenar |
| Format CSV HLB tidak diketahui | Import gagal | Minta sampel ber-redaksi. Pemeta boleh dikonfigurasi. Semakan manual |
| Serentak (dua bayaran serentak) | Lebihan peruntukan | Kunci baris + kekangan + ujian serentak sebenar PostgreSQL |
| PDF berbilang halaman / nama panjang | Dokumen rosak | Ujian visual Playwright dalam Fasa 2 |
| Kehilangan data | Kritikal | Sandaran disulitkan, latihan restore, RPO/RTO dipersetujui |
| Skop besar untuk seorang pemilik | Kelewatan | Fasa demi fasa dengan get kelulusan |
| Kebocoran data kewangan melalui PWA cache | Privasi | Service worker tidak cache halaman/PDF kewangan |

---

## 10. Anggaran fasa (anggaran kasar, bukan janji)

Andaian: satu pembangun (dibantu AI) dan pemilik tersedia untuk semakan setiap fasa.

| Fasa | Kandungan | Anggaran |
|---|---|---|
| 0 | Dokumen ini + mockup HTML + pengesahan sumber LHDN/SST | 3–5 hari (termasuk menunggu jawapan) |
| 1 | Scaffold, auth + MFA, peranan, tetapan syarikat, sistem reka bentuk, PostgreSQL, CI | 1.5–2 minggu |
| 2 | Pelanggan, produk, sebut harga, snapshot, penomboran, PDF pratonton/kongsi **+ invois (draf/keluarkan/PDF), dipindah dari Fasa 3 atas arahan pemilik 2026-12-10** | 2–3 minggu |
| 3 | CoA, enjin posting, invois, bayaran, resit, perbelanjaan | 3–4 minggu |
| 4 | Perbankan, import HLB, penyesuaian, penyata, laporan, tutup tempoh | 3–4 minggu |
| 5 | PWA, e-mel, pengukuhan keselamatan, sandaran/restore, UAT staging | 2–3 minggu |
| 6 | MyInvois sandbox + pelarasan (lebih awal jika wajib), kemudian AP/gateway/AI | 2–4 minggu (MyInvois sahaja) |
| | **Jumlah V1 (0–5)** | **~12–17 minggu** |

---

## 11. Kos dan kebergantungan (anggaran, **[SAHKAN]** harga semasa)

| Perkara | Pilihan | Catatan |
|---|---|---|
| Hos aplikasi | VPS (2 vCPU / 4 GB) atau PaaS Laravel | Cukup untuk PHP-FPM, worker, Redis, Chromium |
| PostgreSQL | Pada VPS, atau terurus | Terurus lebih mahal tetapi sandaran automatik |
| Storan dokumen | S3-compatible peribadi | Bucket peribadi, URL bertandatangan |
| E-mel transaksi | Penyedia SMTP/API transaksi | Perlu domain + SPF/DKIM/DMARC |
| Domain + TLS | Domain sendiri; TLS percuma | HTTPS wajib untuk PWA |
| Sandaran luar tapak | Storan berasingan, disulitkan | Ujian restore berkala |
| Pemantauan | Uptime + log ralat | Pelan percuma boleh digunakan pada permulaan |
| MyInvois | Akaun pembayar cukai + sandbox LHDN | Kredential klien API diperlukan |
| WhatsApp automatik | Platform Business rasmi (luar V1) | V1 menggunakan pautan wa.me + pautan dokumen selamat sahaja |

---

## 12. Penghalang semasa

1. Butiran sah syarikat (nama berdaftar, no. SSM, TIN, status SST, alamat, logo) belum diberi. Tidak akan direka.
2. Sampel CSV HLB ber-redaksi tiada (diperlukan sebelum Fasa 4).
3. Rangka kerja perakaunan, polisi hasil dan baki pembukaan belum disahkan oleh akauntan.
4. Kewajipan MyInvois dan SST untuk KOTAKFLASH belum disahkan (bergantung pada perolehan tahunan dan pendaftaran).
5. Pilihan hos/domain/e-mel belum dibuat.
6. Sesi ini: pelayan PostgreSQL tiada (gunakan Docker); `postgresql.org` disekat oleh rangkaian sesi. Tidak menghalang Fasa 0.

---

## 13. Ujian penerimaan (get pelepasan)

| ID | Ujian | Jenis |
|---|---|---|
| AT-01 | Sebut harga RM2,500 ditukar sekali. Permintaan berganda mengembalikan invois yang sama atau konflik selamat | Feature + serentak |
| AT-02 | Bayaran disahkan RM1,250 + RM1,250 → 2 resit, baki 0 | Feature |
| AT-03 | Retry dengan kunci idempotency yang sama tidak menduplikasi resit/jurnal | Feature |
| AT-04 | Dua bayaran serentak tidak boleh melebihi baki invois | Integrasi PostgreSQL |
| AT-05 | Deposit sebelum perkhidmatan → Pendahuluan, bukan hasil. Selesai perkhidmatan posting sekali sahaja | Unit + feature |
| AT-06 | Setiap jurnal seimbang. Commit tidak seimbang ditolak oleh DB | Integrasi |
| AT-07 | Import semula penyata HLB yang sama tiada kesan. Amaun+tarikh sama sahaja tidak dianggap pendua | Feature |
| AT-08 | Padanan dengan bayaran sedia ada tidak posting semula | Feature |
| AT-09 | Drawings dan pindahan tidak mengembungkan belanja/hasil | Unit laporan |
| AT-10 | Subledger AR dan bank = GL. Imbangan duga seimbang. P&L ↔ kunci kira-kira selaras | Integrasi |
| AT-11 | PDF yang dikeluarkan mengekalkan snapshot asal walaupun data pelanggan berubah | Feature |
| AT-12 | Jadual item panjang merentas halaman dengan header berulang dan nombor halaman | Playwright visual |
| AT-13 | Muat turun, cetak, e-mel sandbox, fallback kongsi mudah alih berfungsi | E2E |
| AT-14 | Staff tidak boleh akses laporan terhad atau rekod syarikat lain | Feature (policy) |
| AT-15 | Pautan pelanggan yang luput/dibatalkan ditolak | Feature |
| AT-16 | Muat naik berniat jahat (MIME palsu, saiz besar) ditolak | Feature |
| AT-17 | Tempoh tertutup menolak posting baru | Feature |
| AT-18 | Worker retry dan pemulihan outbox tiada kesan berganda | Integrasi |
| AT-19 | Restore sandaran dalam persekitaran terasing berjaya | Operasi |
| AT-20 | UI lulus pada 360/390/768/1024/1440 px | Playwright |

Semua keputusan ujian akan dilaporkan dengan arahan sebenar, termasuk ujian yang dilangkau dan batasannya.

---

## 14. Soalan penting (perlu jawapan sebelum Fasa 1)

1. **Repo:** Bina sistem baharu dalam repo `invoice-system` ini dan pindahkan aplikasi lama ke `legacy/`? Atau repo baharu?
2. **Hasil:** Setuju dengan peraturan §8.2 (hasil diiktiraf apabila perkhidmatan selesai dan invois wujud; deposit = pendahuluan)? Adakah akauntan yang boleh mengesahkannya?
3. **Cukai/MyInvois:** Anggaran perolehan tahunan KOTAKFLASH (julat sahaja) dan adakah berdaftar SST? Ini menentukan sama ada MyInvois menjadi prasyarat lancar.
4. **Hos:** Ada pilihan hos/domain/bajet bulanan? Atau mahu saya cadangkan satu pilihan konkrit?
5. ~~**Kebenaran:** Bolehkah Staff mengeluarkan invois?~~ **Dijawab 2026-12-10:** Ya. Staff boleh mengeluarkan sebut harga dan invois dan berkongsi PDF dengan klien.
