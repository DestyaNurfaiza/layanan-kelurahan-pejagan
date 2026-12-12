# Deployment Vercel dan Supabase

Proyek memakai preset **Container** Vercel dengan `Dockerfile.vercel`, PHP 8.4, dan FrankenPHP. Web root selalu `public/`. Database PostgreSQL serta dua bucket Supabase menyimpan data permanen; direktori sementara Vercel hanya dipakai untuk kompilasi tampilan dan pemrosesan unggahan.

## Konfigurasi produksi

Simpan nilai rahasia di Environment Variables Vercel, bukan di Git. Integrasi Supabase menyediakan `POSTGRES_URL`, `SUPABASE_URL`, serta `SUPABASE_SECRET_KEY` atau `SUPABASE_SERVICE_ROLE_KEY`.

| Variabel | Nilai |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Kunci acak khusus produksi |
| `APP_URL` | URL HTTPS produksi |
| `APP_TRUSTED_HOSTS` | Alias resmi proyek Vercel, dipisahkan dengan koma |
| `DB_CONNECTION` | `pgsql` |
| `DB_SCHEMA` | `kelurahan` |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `CACHE_STORE` | `database` |
| `LOG_CHANNEL` dan `LOG_SECURITY_CHANNEL` | `stderr` |
| `SUPABASE_STORAGE_ENABLED` | `true` |
| `GOOGLE_REDIRECT_URI` | `${APP_URL}/google-callback` (isi URL lengkap di Vercel) |

PDO PostgreSQL memakai parameter tanpa prepared statement bernama agar sesuai dengan transaction pooler Supabase. Schema `kelurahan` dipisahkan dari schema Data API; RLS diaktifkan dan akses role `anon` serta `authenticated` ke schema aplikasi dicabut. Otorisasi tetap dijalankan Laravel.

Host dari `VERCEL_URL`, `VERCEL_BRANCH_URL`, dan `VERCEL_PROJECT_PRODUCTION_URL` otomatis masuk daftar host yang diterima. Pada deployment produksi, kunjungan GET/HEAD melalui alias dialihkan ke `APP_URL` sebelum sesi dimulai. Dengan demikian URL **Visit** pada dashboard Vercel tetap berfungsi dan login Google memakai callback serta cookie pada domain utama. Host lain tetap ditolak.

## Menyiapkan database baru

Gunakan file `.env.production` lokal yang dikecualikan Git dan berisi konfigurasi produksi lengkap, termasuk URL database dan kunci penyimpanan Supabase. Jangan menyalin database warga ke repository.

```powershell
php artisan supabase:prepare --env=production
```

Perintah ini membuat schema, menjalankan migrasi, mengisi layanan dan struktur awal, serta membuat bucket `kelurahan-private` dan `kelurahan-public`. Jalankan sebelum menerbitkan kode yang membutuhkan migrasi baru. Migrasi tidak dijalankan saat setiap instance Vercel menyala.

Admin contoh `admin@kelurahan.test` tidak dibuat di produksi. Untuk membuat admin awal, isi `SEED_ADMIN_EMAIL` dan kata sandi kuat unik pada `SEED_ADMIN_PASSWORD` sebelum menyiapkan database. Setelah berhasil, hapus kata sandi awal dari konfigurasi; hash-nya sudah tersimpan di database.

## Login Google dan email

Tambahkan URL callback produksi yang persis sama ke **Authorized redirect URIs** pada OAuth client Google Cloud. URL localhost tetap dapat dipertahankan untuk pengembangan. Preview Vercel memakai domain berbeda, sehingga pengujian login Google dilakukan pada URL produksi yang terdaftar.

Pengiriman email membutuhkan konfigurasi SMTP tersendiri. `MAIL_USERNAME` dan `MAIL_PASSWORD` kosong berarti email belum aktif; login Google dan login dengan kata sandi tidak memerlukan SMTP.

## Merilis perubahan

Repository GitHub terhubung ke proyek Vercel. Push ke `main` memicu build produksi. Untuk merilis secara manual:

```powershell
vercel project inspect --scope destya-nurfaiza --non-interactive
vercel deploy --prod --skip-domain --scope destya-nurfaiza
vercel promote <deployment-url> --scope destya-nurfaiza
```

Periksa `/up`, beranda, login, serta akses berkas sebelum promosi. Seluruh nilai `.env`, database lokal, sesi, cache, dan berkas warga dikecualikan dari Git dan konteks build.
