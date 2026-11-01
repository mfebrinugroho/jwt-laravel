# Laravel 12 JWT Auth Boilerplate

Boilerplate REST API autentikasi JWT menggunakan Laravel 12 dan `firebase/php-jwt`. Panduan ini menjelaskan cara menyiapkan proyek, memahami alur token, dan mencoba endpoint yang tersedia.

## Fitur

- Registrasi dan login dengan email/password.
- Access token JWT bertipe `access` dengan masa berlaku singkat.
- Refresh token JWT bertipe `refresh` yang disimpan di cookie `HttpOnly` dan dicatat sebagai hash pada tabel `sessions`.
- Refresh access token melalui cookie.
- Logout mencabut sesi refresh dan memasukkan access token ke cache blacklist sampai token tersebut kedaluwarsa.
- Middleware `jwt.auth` untuk endpoint yang memerlukan autentikasi.
- Contoh resource `posts` yang hanya bisa diakses dengan access token.

## Persyaratan

- PHP 8.2 atau lebih baru
- Composer
- Database yang didukung Laravel; konfigurasi contoh menggunakan PostgreSQL
- Ekstensi PHP PDO untuk database pilihan

## 1. Instalasi

Clone repository, lalu masuk ke direktori aplikasi (`laravel-jwt` bila mengikuti struktur repository ini):

```bash
git clone <URL-REPOSITORY>
cd laravel-jwt
composer install
```

Siapkan file environment dan application key:

```bash
cp .env.example .env
php artisan key:generate
```

Di Windows PowerShell, gunakan `Copy-Item .env.example .env` sebagai pengganti `cp` bila diperlukan.

## 2. Konfigurasi database dan JWT

Buat database kosong, kemudian sesuaikan nilai koneksi database dalam `.env`. Contoh PostgreSQL:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=laravel_jwt
DB_USERNAME=postgres
DB_PASSWORD=password-database-anda
```

Buat dua secret yang berbeda untuk signing access dan refresh token. Gunakan secret acak yang kuat dan jangan commit nilainya:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Tambahkan hasil generator sebagai berikut di `.env` (jalankan generator dua kali untuk mendapat secret berbeda):

```dotenv
JWT_ACCESS_SECRET=secret-acak-access
JWT_REFRESH_SECRET=secret-acak-refresh
JWT_ACCESS_TTL=900
JWT_REFRESH_TTL=604800
```

TTL diukur dalam detik: nilai di atas berarti access token 15 menit dan refresh token 7 hari. Algoritma saat ini ditetapkan sebagai `HS256` di `config/jwt.php`. Pastikan cache store yang dipilih dapat menyimpan blacklist token secara persisten (contoh bawaan memakai `CACHE_STORE=database`).

Jalankan migrasi:

```bash
php artisan migrate
```

Migrasi menyiapkan tabel `users`, `sessions` (sesi refresh JWT), dan `posts`. Tabel cache Laravel juga perlu tersedia jika memakai cache database; pastikan migrasi cache bawaan proyek sudah ada dan sudah dijalankan, atau pilih cache store seperti Redis/file yang telah dikonfigurasi.

Jalankan server lokal:

```bash
php artisan serve
```

API akan tersedia di `http://127.0.0.1:8000`. Cek `GET /api/health` untuk memastikan server merespons.

## 3. Alur autentikasi

1. Klien mengirim data registrasi ke `POST /api/auth/register`.
2. Klien login melalui `POST /api/auth/login`. Respons berisi `accessToken`; refresh token diterima sebagai cookie `refresh_token` dengan flag `HttpOnly`.
3. Kirim access token pada header `Authorization: Bearer <accessToken>` ketika mengakses endpoint terlindungi.
4. Sebelum access token habis masa berlaku, panggil `POST /api/auth/refresh`. Browser mengirim cookie refresh secara otomatis. Respons mengembalikan access token yang baru.
5. Panggil `POST /api/auth/logout` dengan access token dan cookie refresh untuk mencabut sesi dan access token aktif.

Simpan access token sesuai kebutuhan keamanan klien. JavaScript browser tidak dapat membaca cookie refresh yang `HttpOnly`; browser tetap mengirimkannya pada request yang sesuai. Pada klien browser lintas origin, konfigurasi CORS dan kredensial harus diselaraskan, dan cookie lintas situs mungkin memerlukan pengaturan `SameSite`/`Secure` tambahan di aplikasi.

## 4. Endpoint API

| Method | Endpoint | Auth | Keterangan |
|---|---|---|---|
| GET | `/api/health` | Tidak | Pemeriksaan kesehatan API |
| POST | `/api/auth/register` | Tidak | Membuat akun |
| POST | `/api/auth/login` | Tidak | Login, menerima access token dan cookie refresh |
| POST | `/api/auth/refresh` | Cookie refresh | Meminta access token baru |
| POST | `/api/auth/logout` | Bearer access token | Logout dan mencabut token/sesi |
| GET | `/api/auth/me` | Bearer access token | Profil pengguna aktif |
| GET/POST | `/api/posts` | Bearer access token | Daftar/buat post |
| GET/PUT/PATCH/DELETE | `/api/posts/{post}` | Bearer access token | Lihat/perbarui/hapus post |

## 5. Mencoba API

### Registrasi

`password_confirmation` wajib sama dengan `password`:

```bash
curl -X POST http://127.0.0.1:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Ayu","email":"ayu@example.com","password":"rahasia123","password_confirmation":"rahasia123"}'
```

### Login

Login mengembalikan access token di JSON dan menetapkan cookie refresh. Gunakan cookie jar agar `curl` menyimpan cookie tersebut:

```bash
curl -i -c cookies.txt -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"ayu@example.com","password":"rahasia123"}'
```

Salin nilai `data.accessToken` dari respons untuk request terproteksi.

### Profil pengguna

Ganti `<ACCESS_TOKEN>` dengan token dari respons login:

```bash
curl http://127.0.0.1:8000/api/auth/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
```

### Refresh access token

Cookie `refresh_token` harus ikut dikirim. Dengan cookie jar dari langkah login:

```bash
curl -i -b cookies.txt -c cookies.txt -X POST http://127.0.0.1:8000/api/auth/refresh \
  -H "Accept: application/json"
```

Respons memuat `data.accessToken` yang baru. Implementasi saat ini tidak merotasi refresh token pada setiap refresh; sesi refresh yang sama tetap digunakan hingga kedaluwarsa atau dicabut.

### Membuat post

```bash
curl -X POST http://127.0.0.1:8000/api/posts \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>" \
  -d '{"title":"Post pertama","content":"Konten post."}'
```

Pemilik post ditentukan oleh pengguna yang terautentikasi, bukan dari nilai `author_id` yang dikirim klien.

### Logout

Kirim bearer access token yang aktif beserta cookie refresh:

```bash
curl -i -b cookies.txt -X POST http://127.0.0.1:8000/api/auth/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
```

Server menghapus cookie refresh dari respons. Setelah logout, access token yang dicabut dan sesi refresh terkait tidak dapat digunakan lagi.

## 6. Struktur implementasi

- `routes/api.php` mendaftarkan endpoint API dan memasang middleware pada endpoint terproteksi.
- `app/Http/Controllers/AuthController.php` menangani request/response registrasi, login, refresh, logout, dan profil.
- `app/Http/Requests/` memvalidasi payload registrasi, login, dan post.
- `app/Services/AuthService.php` mengatur autentikasi dan alur token.
- `app/Services/JwtAccessTokenService.php` dan `JwtRefreshTokenService.php` membuat serta memverifikasi JWT.
- `app/Services/SessionService.php` menyimpan, mencari, dan mencabut sesi refresh.
- `app/Services/TokenBlacklistService.php` menyimpan status pencabutan access token di cache.
- `app/Http/Middleware/JwtMiddleware.php` memvalidasi access token, tipe token, blacklist, dan pengguna sebelum meneruskan request.
- `bootstrap/app.php` mendaftarkan alias `jwt.auth` dan format JSON untuk exception autentikasi API.
- `config/jwt.php` membaca secret, algoritma, serta TTL dari environment.
- `database/migrations/` mendefinisikan tabel pengguna, sesi, dan post.

JWT ditandatangani, bukan dienkripsi. Hindari memasukkan password atau data rahasia ke payload token. Gunakan HTTPS dan jaga secret tetap privat, terutama di produksi.

## Troubleshooting

- **Database connection refused**: pastikan server database aktif dan nilai `DB_*` di `.env` benar.
- **Secret JWT belum diatur**: isi `JWT_ACCESS_SECRET` dan `JWT_REFRESH_SECRET`, lalu bersihkan config cache dengan `php artisan config:clear` jika konfigurasi pernah di-cache.
- **Refresh selalu 401**: pastikan klien mengirim cookie `refresh_token`, belum kedaluwarsa, dan baris sesi terkait belum dicabut.
- **Blacklist/session tidak bekerja setelah restart**: pastikan cache memakai backend persisten yang dikonfigurasi dengan benar; jangan gunakan array cache untuk kebutuhan lintas request produksi.
- **Cookie tidak terkirim dari browser**: periksa domain, HTTPS, konfigurasi CORS credentials, dan kebijakan SameSite browser.

## Lisensi

Proyek ini menggunakan lisensi MIT sesuai lisensi Laravel skeleton, kecuali dinyatakan berbeda oleh pemilik repository.
