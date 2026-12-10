# Sistem Invois

**Demo langsung:** https://aliffiqmal6-dot.github.io/invoice-system/

Aplikasi web ringkas untuk urus invois, terus dari pelayar. Tiada server, tiada database: semua data disimpan dalam `localStorage` pelayar.

## Ciri-ciri

- **Dashboard**: jumlah dibilkan, sudah dibayar, belum dibayar dan tertunggak, serta invois terkini
- **Invois**: cipta, edit, salin, padam; cari dan tapis ikut status
  - No. invois automatik (`INV-2026-0001`)
  - Item berbilang baris, diskaun (%), cukai / SST (%)
  - Status: Draf → Dihantar → Dibayar (Tertunggak dikira automatik selepas tarikh akhir)
- **Cetak / PDF**: susun atur invois sedia cetak (guna "Save as PDF" dalam dialog cetak)
- **Pelanggan**: tambah, edit, padam; baki belum dibayar setiap pelanggan
- **Tetapan**: maklumat syarikat, maklumat bank, mata wang, prefiks invois, cukai lalai, tempoh bayaran
- **Sandaran**: eksport / import data dalam fail JSON

## Cara guna

Buka `index.html` terus dalam pelayar, atau jalankan server tempatan:

```bash
python3 -m http.server 8000
```

Kemudian buka http://localhost:8000.

Boleh juga dihoskan percuma dengan GitHub Pages (Settings → Pages → Deploy from branch `main`).

## Struktur

```
index.html      # Halaman utama
css/style.css   # Gaya + susun atur cetak
js/app.js       # Logik aplikasi (router, invois, pelanggan, tetapan)
```

> Nota: data hanya wujud dalam pelayar yang digunakan. Eksport JSON secara berkala sebagai sandaran.
