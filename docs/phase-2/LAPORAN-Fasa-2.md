# KOTAKFLASH: Laporan Fasa 2

Tarikh: 2026-12-10 · Branch: `claude/kotakflash-phase-2` (dari `claude/kotakflash-phase-1`) · Status: **menunggu kelulusan pemilik**

Skop dipersetujui: Fasa 2 asal (pelanggan, produk, sebut harga, PDF) **ditambah invois** (draf, keluarkan, PDF, kongsi), supaya Staff boleh menghantar sebut harga dan invois kepada klien. Bayaran, resit dan perakaunan kekal dalam Fasa 3.

## Apa yang dibina

| Bahagian | Butiran |
|---|---|
| Pelanggan | Individu atau syarikat, hubungan, alamat bil, SSM/KP, TIN, SST (kosong sehingga diisi), catatan dalaman, aktif/tidak aktif. Carian, halaman, sejarah sebut harga dan invois per pelanggan |
| Produk & pakej | SKU unik per syarikat, kategori (Photobooth, 360 Booth, AI Booth, Add-on, Lain-lain), unit, harga. Admin/Accounts urus; Staff lihat sahaja. Tukar harga tidak mengubah dokumen yang telah dikeluarkan |
| Sebut harga | Draf → Dikeluarkan → Diterima/Ditolak. Luput dikira automatik (tidak disimpan). Edit/padam draf, salin, terima/tolak manual (dengan nota/sebab), **terima oleh klien melalui pautan** (nama, masa, IP, pelayar dan hash snapshot direkod) |
| Tukar ke invois | Sekali sahaja. Permintaan kedua memulangkan invois yang sama, dan kunci unik `invoices.quotation_id` dalam pangkalan data menjadi benteng kedua |
| Invois | Draf → Dikeluarkan → Void (dengan sebab, nombor kekal digunakan, pautan klien dibatalkan). Jadual deposit (contoh 50/50) mesti sama dengan jumlah. Tarikh akhir lalai ikut tempoh bayaran syarikat. **Staff boleh mengeluarkan**; hanya Admin/Accounts boleh void |
| Wang | Integer sen (`bigint`). Pengiraan di satu tempat (`DocumentCalculator`, brick/math): setiap baris dibundar half-up ke sen, dan diskaun peratus juga half-up. Pelayar mengira pratonton dengan BigInt (tiada float), tetapi server sentiasa mengira semula dan mengabaikan jumlah dari pelayar |
| Cukai | **Tidak dikenakan** (0) dan dinyatakan pada skrin dan PDF, sehingga tetapan cukai disahkan dari sumber rasmi (Fasa 0 §9) |
| Penomboran | `QUO-2026-0001`, `INV-2026-0001` per syarikat/jenis/tahun. Baris jujukan dikunci `SELECT … FOR UPDATE`. Nombor hanya diberi semasa keluarkan, jadi draf tidak menghabiskan nombor. Prefiks boleh diubah (lajur syarikat) |
| Ketakbolehubahan | Selepas dikeluarkan, **trigger PostgreSQL** menolak sebarang perubahan pada nombor, pelanggan, tarikh, tempat, jumlah, terma, catatan, item dan jadual deposit |
| Snapshot | Semasa keluarkan, kandungan penuh (syarikat, pelanggan, item, jumlah, terma, bank untuk invois) dibekukan dalam `document_snapshots` dengan versi templat dan SHA-256 kanonik. Jadual ini append-only (trigger) |
| PDF | A4 dijana di server dengan dompdf 3.1 (PHP tulen, **tiada akses rangkaian**, tiada JS/PHP dalam templat). Header jadual berulang setiap halaman, nombor halaman, logo teks maroon, BM/EN ikut bahasa dokumen syarikat. Draf: pratonton dengan tera air "DRAF", tidak disimpan. Dikeluarkan: dijana sekali daripada snapshot, disimpan di cakera peribadi dengan hash |
| Kongsi | Muat turun, cetak, **kongsi fail PDF melalui share sheet telefon** (bila disokong), **pautan WhatsApp** (mesej + pautan selamat; dinyatakan jelas bahawa PDF tidak dilampirkan automatik), salin pautan |
| Pautan klien | Token rawak 48 aksara, hanya hash SHA-256 disimpan, luput 7 hari, boleh dibatalkan, had 30 permintaan seminit (terima: 5 seminit). Pautan luput/dibatal/tidak wujud memberi 410. Klien hanya melihat snapshot, bukan data hidup |
| Log penghantaran | Append-only. Muat turun/cetak/kongsi fail = "diberikan"; pautan WhatsApp/salin = "dibuat, belum disahkan dihantar"; klien buka = "dibuka". Status "delivered" tidak digunakan sehingga ada pengesahan pembekal |
| Utama | Data sebenar: jumlah diinvois bulan ini (invois dikeluarkan, bukan void), sebut harga menunggu jawapan, draf, lepas tarikh akhir, acara akan datang. Kutipan dan hasil diiktiraf menunggu Fasa 3 |
| UI | Menu baharu (Sebut harga, Invois, Pelanggan, Produk), navigasi bawah mobile dengan "Lagi", dialog pengesahan (`<dialog>` asli), borang item dengan pilih produk dan "Bahagi 50/50" |

## Arahan yang dijalankan dan keputusan sebenar

| Arahan | Keputusan |
|---|---|
| `php artisan test` (PostgreSQL 16.15), dijalankan 2 kali | **101 lulus, 0 gagal, 530 assertion** setiap kali |
| Ujian serentak sebenar (`NumberingConcurrencyTest`) | 8 proses OS × 5 nombor serentak, setiap proses dengan sambungan PostgreSQL sendiri: 40 nombor, **tiada pendua, tiada lompang** (lulus 3/3 kali berasingan) |
| `vendor/bin/pint --test` | Lulus |
| `npx tsc --noEmit` | Lulus |
| `npm run build` | Berjaya |
| Semakan pelayar Playwright (Chromium) | Aliran penuh sebagai Staff: cipta pelanggan → draf sebut harga (pratonton jumlah RM 2,500.00) → keluarkan → pautan WhatsApp (`wa.me/60123456789?...`) → klien buka pautan tanpa log masuk → PDF 200 → klien terima → Staff nampak "diterima melalui pautan klien" → tukar ke invois → keluarkan → muat turun PDF. Butang void tiada untuk Staff. **10 skrin × 5 saiz: 0 limpahan mendatar, 0 ralat JavaScript** |
| PDF 45 item | 4 halaman, header jadual berulang, jumlah dan diskaun betul (semakan visual) |

Ujian yang ditambah meliputi:
- pembundaran;
- jumlah yang diubah oleh pelayar diabaikan;
- trigger ketakbolehubahan;
- tukar sekali (aplikasi dan DB);
- pautan luput/dibatal/tidak wujud;
- token hanya hash;
- bukti penerimaan;
- tolak membatalkan pautan;
- Staff keluarkan tetapi tidak void;
- jadual deposit;
- PDF disimpan sekali dan log muat turun;
- draf tidak disimpan;
- snapshot kekal selepas nama pelanggan/syarikat berubah;
- PDF berbilang halaman;
- pengasingan syarikat (404) termasuk pelanggan/produk syarikat lain;
- carian dan penapis;
- terjemahan BM lengkap.

**Belum dalam CI:** semakan pelayar Playwright masih dijalankan secara tempatan, belum dalam GitHub Actions.

## Keputusan yang dibuat (boleh ditukar)

1. **Renderer PDF: dompdf**, bukan Chromium. Sebab: PHP tulen (mudah dihos, tiada pelayar di server), tiada pengambilan URL jauh, dan lulus ujian berbilang halaman. Had: CSS terhad (tiada flex/grid), jadi templat menggunakan jadual.
2. Fon PDF: DejaVu Sans (terbina dalam dompdf, menyokong semua aksara BM). Logo imej belum, kerana muat naik logo dirancang bersama pengendalian fail selamat.
3. Pautan klien luput selepas 7 hari (boleh 1–30 hari melalui API, UI guna 7).
4. Sebut harga boleh ditukar ke invois daripada status Dikeluarkan atau Diterima.
5. E-mel kepada klien **belum** dibina. Ia dirancang dalam Fasa 5 (penyedia e-mel belum dipilih). Buat masa ini: muat turun, kongsi, WhatsApp dan pautan.

## Tambahan: semakan dokumen (revision) dan alamat pilihan

- **Butang Edit**: invois yang sudah dikeluarkan (status Issued) dan sebut harga (Issued/Accepted, belum ditukar ke invois) boleh diedit macam biasa tanpa buat dokumen baharu. Nombor kekal sama dan nombor semakan naik (Revision 2, 3, ...). Sebab perubahan tidak diminta. Rekod audit tetap mencatat siapa yang ubah, bila, dan jumlah sebelum/selepas. Tempat event (Venue) kekal dalam medannya sendiri.
- Setiap versi disimpan sebagai snapshot baharu. PDF versi lama masih boleh dibuka (`/pdf?version=N`). Pautan pelanggan sentiasa menunjukkan versi terkini.
- Sebut harga yang sudah Accepted akan kembali ke Issued selepas disemak, supaya pelanggan setuju semula.
- Jadual deposit mesti sama dengan jumlah baharu. Jika tidak, semakan ditolak dan tiada apa yang berubah.
- Trigger pangkalan data hanya membenarkan perubahan melalui protokol semakan. Nombor dokumen tidak boleh berubah langsung.
- Sekatan: invois Void dan sebut harga yang sudah ditukar ke invois tidak boleh disemak. Selepas Fasa 3 (bayaran), semakan invois yang sudah ada bayaran perlu peraturan tambahan: jumlah baharu tidak boleh kurang daripada bayaran yang telah diterima, atau nota kredit diperlukan.
- **Alamat pelanggan pilihan**: pelanggan baharu boleh didaftarkan terus dalam borang (individu atau syarikat/agensi, orang untuk dihubungi, alamat). Alamat tidak wajib, dan dokumen tetap boleh dikeluarkan tanpa alamat.
- Rollback: `php artisan migrate:rollback --step=1` membuang lajur semakan dan memulihkan trigger asal.

## Masa depan: chatbot

- Dicatat sebagai fasa "AI" kemudian. Prinsip: chatbot boleh membaca data dan menyediakan draf. Sebarang tindakan kewangan (keluar dokumen, semakan, bayaran) mesti disahkan oleh manusia, dan semuanya diaudit.

## Batasan yang diketahui

- Bayaran belum ada, jadi baki invois = jumlah, dan tiada resit (Fasa 3).
- Void invois belum membuat jurnal reversal kerana tiada jurnal lagi. Dari Fasa 3, void akan disekat jika ada bayaran dan akan reverse jurnal.
- Tiada nota kredit/debit. Ini perlu sebelum MyInvois jika ia wajib (Fasa 0 §10, pengajaran kajian Niagawan).
- Fail PDF: jika fail di cakera hilang, ia dijana semula dari snapshot ke laluan yang sama (rekod fail append-only). Hash fail baharu mungkin berbeza kerana tarikh penciptaan PDF, dan ini dicatat dalam log.

## Rollback

- Fasa 2 hanya dalam branch `claude/kotakflash-phase-2`. Fasa 1 dan `main` tidak berubah.
- Pangkalan data: `php artisan migrate:rollback --step=3` membuang semua jadual dan trigger Fasa 2 (diuji: rollback dan migrate semula berjaya).
- Fail PDF tersimpan di `storage/app/private/documents/` boleh dipadam selepas rollback.

## Untuk kelulusan

1. Luluskan Fasa 2?
2. **Sebelum Fasa 3** (enjin perakaunan, bayaran, resit, perbelanjaan) saya perlukan jawapan Fasa 0 §14:
   - peraturan pengiktirafan hasil dan sama ada ada akauntan untuk mengesahkannya;
   - julat perolehan tahunan dan status SST;
   - baki pembukaan akaun bank dan tarikh mula buku.
