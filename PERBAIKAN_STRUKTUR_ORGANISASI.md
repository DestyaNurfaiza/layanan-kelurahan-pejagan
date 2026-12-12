# Perbaikan Struktur Organisasi — 9 Desember 2026

## Perubahan
- Pada menu **Struktur organisasi**, klik **Ubah** untuk membuka formulir pegawai di sisi kanan (atau di atas daftar pada layar kecil).
- Edit identitas, NIP, unit, jabatan utama, dan **foto** melalui form yang sama. File JPG/PNG/WebP maksimal 2 MB; foto lama tidak dihapus bila upload gagal.
- Bagian **Jabatan Rangkap / Tambahan** kini menyediakan formulir **Simpan Perubahan Jabatan** untuk setiap jabatan tambahan: nama, unit, tingkat, Plt., dan urutan.
- Tombol **Tambah Jabatan Rangkap**, **Nonaktifkan jabatan**, dan **Aktifkan kembali** tetap tersedia. Penonaktifan jabatan mempertahankan record historis.
- Tindakan menghapus pegawai dari tampilan sekarang menonaktifkan pegawai dan seluruh penugasannya, bukan menghapus permanen data dan foto.
- Validasi sisi server pada form identitas, foto, dan jabatan. Jabatan sama pada unit sama untuk pegawai yang sama ditolak.
- Test StrukturOrganisasiTest diperbarui untuk menguji edit jabatan, nonaktif/aktif ulang, dan kebijakan penghapusan aman.

## Pemasangan ke project lokal
1. **Backup project dan database** sebelum menimpa file.
2. Salin isi folder project dalam ZIP ini ke project Laravel lokal. **Jangan mengganti `.env` lokal**. Tidak perlu menghapus database.
3. Bila ingin menimpa minimal, ambil tiga file yang diubah: `app/Http/Controllers/Pegawai/StrukturController.php`, `resources/views/pegawai/struktur.blade.php`, `tests/Feature/StrukturOrganisasiTest.php`.
4. Jalankan `php artisan optimize:clear`, lalu `php artisan test --filter=StrukturOrganisasiTest` dan `php artisan test`.
5. Login admin, buka `/pegawai/struktur`, klik **Ubah**, ganti foto, dan coba edit jabatan rangkap.

## Status verifikasi
- `php -l` lulus untuk file controller dan test.
- Pasangan directive Blade `@if/@endif` dan `@foreach/@endforeach` seimbang.
- Tidak ada migration baru dan tidak perlu seeding ulang.
- Test integrasi Laravel **belum bisa dieksekusi di lingkungan ini** karena PHP CLI yang tersedia tidak memiliki ekstensi mbstring, PDO_SQLite, dan GD serta dependency `vendor` tidak dipasang. Jalankan test di PC lokal dengan ekstensi yang sesuai.
