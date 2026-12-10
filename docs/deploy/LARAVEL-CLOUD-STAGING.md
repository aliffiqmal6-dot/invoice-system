# Staging di Laravel Cloud

Panduan ini untuk **staging sahaja**: tempat untuk cuba sistem secara online sebelum guna betul-betul. Jangan hantar dokumen sebenar kepada pelanggan dari staging. Data staging boleh dipadam bila-bila masa.

> Nota: tetapan dan nama menu Laravel Cloud mungkin berubah. Jika ada langkah yang tidak sama dengan skrin, ikut skrin dan beritahu saya.

## 1. Akaun dan aplikasi

1. Daftar di cloud.laravel.com dan sambungkan akaun GitHub.
2. **New application** → pilih repo `aliffiqmal6-dot/invoice-system`.
3. Region: **Asia Pacific (Singapore)**. Ini paling dekat dengan Malaysia.
4. Branch: branch yang sudah digabung (lihat §7). Jangan guna branch lama `main` sebelum digabung, kerana ia masih aplikasi statik lama.

## 2. Pangkalan data

1. Dalam environment → **Add resource → Database → Laravel Postgres**.
2. Pilih saiz paling kecil untuk staging. *Hibernation* boleh dibiarkan aktif untuk staging. Permintaan pertama selepas lama tidak digunakan akan lambat sedikit.
3. Pemboleh ubah `DB_*` diisi secara automatik oleh Cloud.
4. Sistem ini guna trigger PostgreSQL dan `SELECT … FOR UPDATE` untuk nombor dokumen. Jika ada pilihan sambungan **direct** (bukan pooled), pilih direct. Jika log menunjukkan ralat seperti `prepared statement ... does not exist`, tukar ke sambungan direct.

## 3. Storan fail (PDF dan logo)

Cakera server di Cloud **tidak kekal**: fail hilang setiap kali deploy. Jadi PDF dan logo mesti disimpan dalam bucket.

1. **Add resource → Object storage → New bucket**.
2. Visibility: **Private**.
3. Disk name: `documents`.
4. **Jangan** tandakan sebagai default disk.

Cloud akan mengkonfigurasi disk `documents` secara automatik. Pakej `league/flysystem-aws-s3-v3` sudah dipasang.

## 4. Pemboleh ubah environment

Tambah atau semak nilai berikut dalam **Settings → Environment variables**:

| Nama | Nilai | Sebab |
|---|---|---|
| `APP_NAME` | `KOTAKFLASH` | |
| `APP_ENV` | `staging` | |
| `APP_DEBUG` | `false` | Jangan dedahkan ralat kepada pengguna |
| `APP_URL` | `https://<domain staging>` | Pautan pelanggan dan PDF guna alamat ini |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `en` | |
| `APP_TIMEZONE` | biarkan `UTC` | Paparan sudah ditukar ke waktu Malaysia |
| `KOTAKFLASH_FILES_DISK` | `documents` | PDF dan logo masuk ke bucket |
| `TRUSTED_PROXIES` | `*` | Cloud berada di belakang load balancer: perlu untuk HTTPS dan IP sebenar (had cubaan login, audit) |
| `SESSION_DRIVER` | `database` | |
| `SESSION_SECURE_COOKIE` | `true` | Cookie hanya melalui HTTPS |
| `CACHE_STORE` | `database` | |
| `QUEUE_CONNECTION` | `sync` | Belum ada kerja latar |
| `MAIL_MAILER` | `log` | Staging tidak hantar e-mel. Reset kata laluan dibuat oleh Admin |
| `LOG_CHANNEL` | `stderr` | Log keluar di panel Cloud |
| `KOTAKFLASH_REQUIRE_MFA` | `true` | Admin/Accounts wajib 2FA |

`APP_KEY` biasanya dijana oleh Cloud. Jika tiada, jana dengan `php artisan key:generate --show` dan tampal. **Jangan** commit kunci ini ke repo.

## 5. Build dan deploy

- **Build commands**
  ```
  composer install --no-dev --optimize-autoloader
  npm ci
  npm run build
  ```
- **Deploy commands**
  ```
  php artisan migrate --force
  ```

Tiada scheduler atau queue worker diperlukan buat masa ini.

## 6. Kali pertama: cipta syarikat dan Admin

Selepas deploy pertama berjaya, buka **Commands** di panel Cloud dan jalankan:

```
php artisan kotakflash:install --company="Nama Berdaftar Syarikat" --name="Nama Admin" --email="emel@anda" --password="KataLaluanSementara123!"
```

Kemudian:
1. Log masuk. Sistem akan minta anda hidupkan 2FA.
2. Tukar kata laluan di **My account** (kata laluan sementara itu kelihatan dalam sejarah arahan).
3. Lengkapkan **Settings → Company**: SSM, alamat, bank, logo, terma.
4. Tambah produk/pakej dan pengguna Staff.

## 7. Semakan selepas deploy

- [ ] `https://<domain>/up` memaparkan status OK.
- [ ] Log masuk dan 2FA berfungsi.
- [ ] Muat naik logo, kemudian deploy semula: logo masih ada (bucket berfungsi).
- [ ] Keluarkan satu invois ujian, muat turun PDF, buka pautan pelanggan di telefon.
- [ ] Edit invois itu: nombor kekal sama dan PDF versi lama masih boleh dibuka.

## Rollback

- Kod: dalam Cloud, deploy semula deployment sebelumnya.
- Pangkalan data staging: boleh dipadam dan dicipta semula. Tiada data sebenar.
- Sebelum production nanti: sandaran pangkalan data dan bucket, domain sendiri, e-mel sebenar (untuk reset kata laluan), dan hibernation dimatikan.
