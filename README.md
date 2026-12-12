# Layanan Surat Online Kelurahan Pejagan — versi Laravel

Migrasi dari PHP biasa ke **Laravel 12**. Tampilan, alur surat, dan struktur database **sama persis**
dengan versi lama (sudah dibandingkan piksel demi piksel di 26 halaman), ditambah lapisan keamanan baru.

PHP 8.2+ · Laravel 12 · MySQL/MariaDB (XAMPP) · Tailwind CSS 3.4 · JavaScript biasa · Font Inter

---

## 1. Cara memasang (baru)

Butuh: **XAMPP dengan PHP 8.2 atau lebih baru** dan **[Composer](https://getcomposer.org/download/)**.

1. Salin folder `layanan-kelurahan` ke `C:\xampp\htdocs\`.
2. Buka *Command Prompt* di folder itu, lalu jalankan:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buka file `.env`, sesuaikan `APP_URL`, data kelurahan, dan database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
4. Nyalakan **Apache** & **MySQL** di XAMPP. Buat database `layanan_kelurahan` lewat phpMyAdmin (kalau belum ada).
5. Jalankan:
   ```
   php artisan migrate
   php artisan db:seed
   ```
6. Buka `http://localhost/layanan-kelurahan`.

Akun admin awal: `admin@kelurahan.test` / `Pegawai123!` (segera ganti lewat menu **Kata sandi**).

> Cara lain tanpa Apache: `php artisan serve`, lalu buka `http://127.0.0.1:8000` (isi `APP_URL` dengan alamat itu).

## 2. Pindah dari versi lama (data tetap aman)

Database **tidak perlu diubah**. Nama tabel, kolom, dan isi tetap sama.

| Yang dipindah | Dari (versi lama) | Ke (versi Laravel) |
|---|---|---|
| Database | `layanan_kelurahan` | tetap dipakai — isi `DB_*` di `.env` |
| Berkas persyaratan warga | `storage/berkas/...` | `storage/app/private/berkas/...` (salin isi foldernya apa adanya) |
| Foto berita & pejabat | `assets/img/upload/...` | `public/assets/img/upload/...` |
| Logo kop / foto kantor (kalau ada) | `assets/img/logo-kop.png`, `assets/img/kantor-kelurahan.jpg` | `public/assets/img/` |
| Pengaturan | `config.php` | `.env` (nama kelurahan, alamat, kop surat, Gmail, Google, dll.) |

Lalu jalankan `php artisan migrate` — perintah ini **hanya membuat tabel/kolom yang belum ada**, tidak menghapus apa pun.
`php artisan db:seed` juga aman: akun admin, layanan, struktur, dan berita contoh hanya ditambahkan kalau belum ada.

**Akun lama tetap bisa masuk** (kata sandi bcrypt lama dikenali dan otomatis diperbarui saat login).
**Tautan lama** (`login.php`, `warga/detail.php?id=5`, tautan di email & notifikasi lama) otomatis dialihkan ke alamat baru.

### Login Google
Isi `GOOGLE_CLIENT_ID` & `GOOGLE_CLIENT_SECRET` di `.env`. Alamat callback lama `.../google-callback.php` tetap diterima,
alamat barunya `.../google-callback`.

> ⚠️ **Penting:** di versi lama, Client Secret Google tertulis langsung di `config.php` dan ikut terbagikan bersama file proyek.
> Buat secret baru di Google Cloud Console (*Credentials → OAuth client → Reset secret*), lalu simpan **hanya** di `.env`.

### Email (Gmail)
Isi `MAIL_USERNAME` dan `MAIL_PASSWORD` (App Password Gmail) di `.env`. PHPMailer tidak diperlukan lagi (diganti Mail bawaan Laravel).
Selama email belum diatur dan `APP_ENV=local` + `APP_DEBUG=true`, tautan reset sandi ditampilkan di layar seperti sebelumnya.

## 3. Pelayanan per seksi & daftar surat

Beranda menampilkan pelayanan tiap seksi (Pemerintahan, Pembangunan, Kesmas, Sekretariat), syarat umum
(pengantar RT/RW, KSK dan KTP), dan syarat khusus ahli waris. Isinya diatur di `config/kelurahan.php` (bagian `seksi`).

Ada **26 jenis surat** yang bisa diajukan online (21 surat dari daftar kelurahan + kematian, KTP, akta, mutasi pajak, ijin praktek), dikelompokkan per seksi dan bisa disaring di beranda:

| Seksi | Surat |
|---|---|
| Pemerintahan | Pengantar KTP · Pengantar penerbitan KK · Keterangan kematian · Pernyataan ahli waris · Pengantar akta · Keterangan pindah datang · Pengantar mutasi pajak (PBB) · Keterangan domisili · Pengantar SKCK · Rekomendasi ijin keramaian |
| Pembangunan | Keterangan usaha · Keterangan domisili usaha (Nama PT + jabatan pemohon) · Keterangan ijin praktek · Pengantar taksasi tanah |
| Kesmas | Keterangan tidak mampu · Pernyataan penghasilan · Pernyataan ghaib · Pernyataan belum nikah · Pengantar nikah/cerai · Keterangan wali nikah · Keterangan pindah kawin · Keterangan status perkawinan |
| Sekretariat | Keterangan pensiunan · Pernyataan belum memiliki rumah · Persetujuan orang tua · Legalisir dokumen |

- **Beranda** menampilkan 6 surat pilihan (atur di `config/kelurahan.php` → `layanan_beranda`), tombol **Lihat selengkapnya** membuka halaman `/layanan` berisi semua surat.
- Surat ditambahkan otomatis oleh `php artisan migrate` (yang sudah ada tidak ditimpa). Semuanya tetap bisa diubah lewat menu **Jenis layanan**: seksi, jenis surat, pejabat "Mengetahui", syarat, isian, dan kalimat surat.
- **Jenis surat:** *keterangan/pengantar* ditandatangani Lurah; *pernyataan* ditandatangani pemohon di atas materai dan diketahui Lurah. Isian `saksi_1` dan `saksi_2` dicetak sebagai tanda tangan saksi.
- **Mengetahui Camat / Danramil:** SKCK, taksasi tanah, dan ahli waris dicetak dengan kolom "Mengetahui, CAMAT BANGKALAN". Ijin keramaian ditandatangani Pemohon dan Lurah, lalu "Mengetahui" Komandan Koramil 0829-01/Kota dan Camat. Lebih dari satu pejabat ditulis dengan titik koma di menu Jenis layanan.
- **Syarat yang dibawa** (mis. "Materai Rp 10.000 (dibawa saat pengambilan)") tidak perlu diunggah, cukup dibawa ke kantor.
- **Formulir kosong:** taruh file PDF di `public/assets/formulir/{slug-layanan}.pdf`, maka tombol "Unduh formulir kosong" muncul otomatis. Contoh: formulir Kartu Keluarga di `pengantar-kk.pdf`.
- **Cetak surat** mengikuti format kop Kelurahan Pejagan: logo, alamat, telepon, fax, email, dan nomor seperti `474 / 65 / 433.301.6 / 2026`.

## 4. Peta file lama → baru

| Versi lama | Versi Laravel |
|---|---|
| `config.php` | `.env` + `config/kelurahan.php` |
| `includes/bootstrap.php`, `auth.php`, `fungsi.php`, `mailer.php` | `app/Support/helpers.php` (nama fungsi sama), `app/Support/Unggahan.php` |
| `wajib_login()`, `wajib_admin()`, `khusus_tamu()` | middleware `peran`, `peran:warga`, `peran:pegawai`, `peran:admin`, `tamu` |
| `index.php`, `berita.php` | `PublikController` + `resources/views/publik/` |
| `login.php`, `daftar.php`, `lupa-password.php`, `reset-password.php`, `ubah-password.php`, `logout.php` | `AuthController` + `resources/views/auth/` |
| `google-login.php`, `google-callback.php` | `GoogleController` |
| `warga/*.php` | `app/Http/Controllers/Warga/` + `resources/views/warga/` |
| `pegawai/*.php` | `app/Http/Controllers/Pegawai/` + `resources/views/pegawai/` |
| `berkas.php`, `notifikasi.php` | `BerkasController`, `NotifikasiController` |
| `includes/head.php`, `dash_top.php`/`dash_bottom.php`, `auth_layout_*.php` | `resources/views/partials/head`, `layouts/dash`, `layouts/auth` |
| `database.sql` | `database/migrations/` + `database/seeders/` (file aslinya disimpan di `database/legacy/`) |
| `assets/` | `public/assets/` |
| Alamat halaman | sama, tanpa `.php` — lihat `routes/web.php` |

Alur surat (Diajukan → Diperiksa → Perlu perbaikan/Ditolak → Menunggu TTD → Siap diambil → Selesai), notifikasi lonceng,
nomor surat otomatis, cetak surat A4, pengaturan jenis layanan tanpa mengubah program — semuanya tetap sama.

## 5. Keamanan

Yang sudah ada di versi lama tetap dipertahankan (bcrypt, CSRF, prepared statement, kunci akun 15 menit setelah 5x salah,
berkas warga di luar folder web, cek isi file, nama file acak). Tambahannya:

| Ancaman | Perlindungan |
|---|---|
| **SQL Injection** | Semua query lewat Query Builder Laravel (parameter binding). Kolom urutan & kolom update memakai daftar putih. Wildcard `%`/`_` pada pencarian di-escape. Koneksi MySQL memakai prepared statement asli server dan menolak banyak query sekaligus (*stacked query*). |
| **XSS** | Semua keluaran di-escape Blade. **Content-Security-Policy dengan nonce**: skrip sisipan tidak akan dijalankan browser. Tailwind kini dari file lokal (bukan CDN pihak ketiga). |
| **CSRF** | Token CSRF Laravel di semua formulir & permintaan AJAX. |
| **Brute force / spam** | Kunci akun (tetap) + **rate limiting** per IP & per email untuk login, daftar, lupa sandi, reset sandi, ubah sandi, login Google, formulir, dan lonceng. |
| **Timing attack / tebak email** | Waktu respons login sama walau email tidak terdaftar. Pesan lupa sandi tetap sama untuk semua email. |
| **IDOR (membuka data orang lain)** | Pemeriksaan pemilik di detail, perbaikan, berkas, dan notifikasi; percobaan dicatat. |
| **Mass assignment** | Kolom yang disimpan selalu ditulis eksplisit; `role`/`is_active` tidak bisa diisi dari formulir. |
| **Unggah file berbahaya** | Tolak file *polyglot* (gambar/PDF berisi kode PHP/skrip), PDF wajib bertanda tangan `%PDF-`, gambar publik digambar ulang (payload & metadata EXIF/GPS terbuang), nama asli dibersihkan, folder unggahan tidak bisa menjalankan skrip. |
| **Path traversal** | Berkas hanya dibaca dari dalam folder berkas (`realpath` dicek). |
| **Session hijacking / fixation** | Cookie sesi terenkripsi, HttpOnly, SameSite; ID sesi diganti saat login; sesi habis setelah 120 menit tidak aktif; **ganti kata sandi = sesi di perangkat lain otomatis keluar**; akun yang dinonaktifkan langsung keluar. |
| **Open redirect** | Tujuan setelah login & tautan notifikasi hanya boleh alamat di situs sendiri. |
| **Clickjacking** | `X-Frame-Options: DENY` + `frame-ancestors 'none'`. |
| **Host header injection** | Saat `APP_ENV=production`, hanya host sesuai `APP_URL` yang diterima (tautan reset sandi tidak bisa dipalsukan). |
| **Kebocoran informasi** | `.env`, kode program, log, dan file `.sql` tidak bisa dibuka dari browser; halaman galat tanpa detail teknis; header `X-Powered-By` dihapus; rahasia dipindah ke `.env`. |
| **Race condition nomor surat** | Pembuatan nomor surat dikunci, dua pegawai yang menyetujui bersamaan tidak mendapat nomor yang sama. |
| **Jejak audit** | Kejadian keamanan (login gagal, akun terkunci, akses ditolak, unggahan berbahaya, perubahan akun oleh admin) dicatat di `storage/logs/keamanan-*.log`. |

## 6. Sebelum online

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`.
- Pakai **https://**. Sebaiknya arahkan *DocumentRoot / VirtualHost* ke folder `public/`.
- Ganti kata sandi admin, ganti Google Client Secret (lihat bagian 2).
- Jalankan `php artisan optimize` setelah mengubah `.env`.
- Cadangkan database + folder `storage/app/private/berkas` + `public/assets/img/upload` secara rutin.
- Pastikan folder `storage/` dan `bootstrap/cache/` bisa ditulis oleh server.

## 7. Pengembangan

- **Uji otomatis:** `composer test` (16 skenario: alur surat lengkap, daftar surat per seksi, surat pernyataan ahli waris, uji serangan SQLi, XSS, IDOR, hak akses, mass assignment, brute force, unggahan berbahaya, open redirect).
- **Mengubah tampilan:** kelas Tailwind dibangun ke `public/assets/css/tailwind.css`. Setelah mengubah kelas di `resources/views`, jalankan `npm install` lalu `npm run build`.
  Atau isi `TAILWIND_CDN=true` di `.env` untuk sementara memakai CDN seperti versi lama.
- **Mengatur jenis surat** tetap lewat menu **Jenis layanan** (syarat, isian khusus, kalimat isi surat) — tidak berubah.
