# Portal Aduan Bukit Antarabangsa

Portal Bahasa Melayu untuk aduan kejiranan. Penduduk mengesahkan alamat e-mel sebelum menghantar aduan. Nombor rujukan peribadi membuka paparan semakan yang menunjukkan kategori dan sejarah status. Petugas yang telah log masuk boleh membuka butiran aduan dan mengemas kini status mengikut turutan **Dihantar → Disahkan → Tindakan diambil**.

## Pembangunan setempat

Gunakan PHP 8.5, Composer dan Node.js 22 atau lebih baharu. Sambungan `pdo_sqlite` digunakan secara setempat. Sambungan `pdo_pgsql` diperlukan untuk PostgreSQL.

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
```

Jalankan `php artisan serve` dan `npm run dev` dalam dua terminal. Buka [portal setempat](http://localhost:5173). Kod e-mel ujian boleh dibaca dalam `storage/logs/laravel.log` apabila `MAIL_MAILER=log` dan `MAIL_LOG_CHANNEL=single`.

```sh
php artisan test
npm run build
```

## Supabase dan Vercel

1. Buat projek Supabase khusus di akaun GitHub pemilik projek. Daripada menu **Connect**, salin rentetan PostgreSQL **Transaction pooler** (port 6543). Gantikan ruang letak kata laluan dengan nilai yang dikodkan untuk URL. Untuk kerja pentadbiran daripada komputer, rentetan **Session pooler** pada port 5432 juga boleh digunakan.
2. Pada mesin pentadbiran, tetapkan `DB_CONNECTION=pgsql`, `DB_URL` dan `DB_SSLMODE=require` menggunakan konfigurasi setempat yang diabaikan Git. Jalankan `php artisan migrate --force`. Sumber skema ada di `database/migrations`. Jadual `complaints` dan `complaint_updates` boleh dilihat melalui **Table Editor**. Perubahan status perlu melalui portal petugas supaya sejarah dikemas kini dalam transaksi yang sama.
3. Cipta akaun petugas melalui arahan di bawah semasa mesin pentadbiran disambungkan ke pangkalan data yang berkenaan. Masukkan kata laluan pada prom tersembunyi. Pilihan `--temporary` mewajibkan pertukaran kata laluan sebelum petugas dapat melihat aduan.
4. Import repositori GitHub dalam Vercel dan pilih `main` sebagai cawangan produksi. Konfigurasi binaan React dan fungsi Laravel sudah disediakan dalam `vercel.json`.
5. Dalam tetapan **Environment Variables** produksi Vercel, masukkan nilai di bawah. Jana `APP_KEY` menggunakan `php artisan key:generate --show`. Gunakan pembekal SMTP yang membenarkan penghantaran kepada alamat awam, dengan alamat pengirim yang telah disahkan. Tambah rahsia sebagai **Sensitive** dalam Vercel. Kemudian jalankan semula deployment dan semak portal di domain produksi.

| Pemboleh ubah | Nilai |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Kunci aplikasi yang dijana untuk produksi |
| `APP_URL` | URL HTTPS portal |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | Rentetan sambungan Transaction pooler Supabase |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `LOG_CHANNEL` | `stderr` |
| `MAIL_MAILER` | `smtp` |
| `MAIL_SCHEME` | `smtps` untuk TLS tersirat, atau `smtp` untuk STARTTLS |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Tetapan SMTP daripada pembekal e-mel |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Alamat pengirim yang disahkan dan nama portal |

```sh
php artisan staff:create petugas@contoh.com --temporary
```

Log masuk petugas berada di `/petugas`. Semak penghantaran kod dengan alamat yang anda kawal, hantar aduan ujian dan pastikan status yang dikemas kini oleh petugas muncul dalam semakan penduduk.

### Peranan pangkalan data pelayan

Untuk memberikan akses terhad kepada aplikasi, cipta peranan log masuk PostgreSQL bernama `bukit_portal` dengan kata laluan unik melalui sambungan pemilik projek. Selepas menjalankan migrasi, jalankan SQL dalam `database/supabase/runtime-role.sql` melalui sambungan pemilik. Gunakan `bukit_portal.PROJECT_REF` sebagai nama pengguna Transaction pooler dalam `DB_URL` Vercel. Jalankan migrasi dan cipta akaun petugas menggunakan sambungan pemilik projek.

## Kawalan akses

- Satu kod memberi akses kepada satu aduan. Kod sah selama 10 minit dengan maksimum lima percubaan. Penghantaran kod dihadkan mengikut alamat, IP dan had keseluruhan.
- Semakan nombor rujukan menggunakan kod rawak dan hanya memberikan kategori serta sejarah status. Butiran lokasi dan keterangan memerlukan akses petugas.
- Kata laluan petugas disimpan sebagai hash. Laravel menguatkuasakan CSRF, sesi dan peranan petugas. Migrasi mengaktifkan Row Level Security pada jadual PostgreSQL aplikasi.
- Rahsia berada dalam konfigurasi pelayan. React menggunakan API Laravel di domain yang sama dan tidak memerlukan pemboleh ubah `VITE_*` atau kunci Supabase.
