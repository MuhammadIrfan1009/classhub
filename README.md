# CLASSHUB

Platform manajemen kelas berbasis web (Laravel 13, PostgreSQL, Blade, Tailwind CSS, Alpine.js).

## Prasyarat

- PHP 8.5 (dengan ekstensi `pdo_pgsql`, `pgsql`)
- Composer
- Node.js & npm
- PostgreSQL 16+

## Cara Menjalankan dari Clone Baru

1. Clone repository dan masuk ke folder proyek:
   ```bash
   git clone <url-repo>
   cd classhub
   ```

2. Instal dependensi PHP dan JavaScript:
   ```bash
   composer install
   npm install
   ```

3. Buat file `.env` dan `.env.testing`, lalu isi kredensial PostgreSQL masing-masing:
   ```bash
   cp .env.example .env
   cp .env.example .env.testing
   ```
   Pada `.env.testing`, ubah `APP_ENV=testing` dan `DB_DATABASE=classhub_test`.
   Pastikan database `classhub` dan `classhub_test` sudah dibuat di PostgreSQL.

4. Generate application key:
   ```bash
   php artisan key:generate
   php artisan key:generate --env=testing
   ```

5. Jalankan migrasi dan build aset frontend:
   ```bash
   php artisan migrate
   npm run build
   ```

6. Jalankan server pengembangan:
   ```bash
   php artisan serve
   ```

## Pengujian & Kualitas Kode

```bash
vendor/bin/pint --test
php artisan test
npm run build
```

> Catatan: Pengaman test di `tests/TestCase.php` menolak eksekusi apabila koneksi bukan `pgsql` atau nama database tidak berakhiran `_test`.
