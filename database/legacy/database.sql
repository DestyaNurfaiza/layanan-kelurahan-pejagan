-- =====================================================================
--  DATABASE LAYANAN SURAT ONLINE KELURAHAN
--  Jalankan lewat phpMyAdmin (tab Import).
--  File ini AMAN diimpor ulang di atas database lama: tabel yang sudah ada
--  tidak dihapus, akun yang sudah terdaftar tetap ada.
--  Butuh MariaDB (bawaan XAMPP) karena memakai "ADD COLUMN IF NOT EXISTS".
-- =====================================================================
CREATE DATABASE IF NOT EXISTS layanan_kelurahan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE layanan_kelurahan;

-- ---------------------------------------------------------------------
-- 1. Akun (warga, pegawai, admin) + data profil warga
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NULL,
  google_id       VARCHAR(64)  NULL UNIQUE,
  role            ENUM('warga','pegawai','admin') NOT NULL DEFAULT 'warga',
  nik             CHAR(16)     NULL UNIQUE,
  foto            VARCHAR(255) NULL,
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  failed_attempts INT          NOT NULL DEFAULT 0,
  locked_until    DATETIME     NULL,
  last_login_at   DATETIME     NULL,
  created_at      DATETIME     NOT NULL,
  updated_at      DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kolom profil (ditambahkan kalau belum ada, untuk database dari tahap 1)
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS no_hp           VARCHAR(20)  NULL AFTER nik,
  ADD COLUMN IF NOT EXISTS tempat_lahir    VARCHAR(60)  NULL AFTER no_hp,
  ADD COLUMN IF NOT EXISTS tanggal_lahir   DATE         NULL AFTER tempat_lahir,
  ADD COLUMN IF NOT EXISTS jenis_kelamin   VARCHAR(12)  NULL AFTER tanggal_lahir,
  ADD COLUMN IF NOT EXISTS agama           VARCHAR(20)  NULL AFTER jenis_kelamin,
  ADD COLUMN IF NOT EXISTS status_kawin    VARCHAR(20)  NULL AFTER agama,
  ADD COLUMN IF NOT EXISTS pekerjaan       VARCHAR(60)  NULL AFTER status_kawin,
  ADD COLUMN IF NOT EXISTS kewarganegaraan VARCHAR(10)  NULL DEFAULT 'WNI' AFTER pekerjaan,
  ADD COLUMN IF NOT EXISTS alamat          VARCHAR(255) NULL AFTER kewarganegaraan,
  ADD COLUMN IF NOT EXISTS rt              VARCHAR(3)   NULL AFTER alamat,
  ADD COLUMN IF NOT EXISTS rw              VARCHAR(3)   NULL AFTER rt;

CREATE TABLE IF NOT EXISTS password_resets (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  expires_at  DATETIME     NOT NULL,
  used_at     DATETIME     NULL,
  created_at  DATETIME     NOT NULL,
  INDEX (token_hash),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. Jenis layanan surat (dikelola admin)
--    syarat : satu syarat per baris. Tambahkan "(opsional)" kalau tidak wajib.
--    isian  : satu isian khusus per baris -> kode | Label | tipe | wajib/opsional
--             tipe: text, textarea, date, number, select:Pilihan A,Pilihan B, ahli_waris
--    template: kalimat isi surat. Pakai {kode_isian}, {nama}, {keperluan}, {tabel_ahli_waris}, dll.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS layanan (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60)  NOT NULL UNIQUE,
  nama        VARCHAR(120) NOT NULL,
  ringkas     VARCHAR(255) NOT NULL DEFAULT '',
  ikon        VARCHAR(400) NOT NULL DEFAULT '',
  kode_surat  VARCHAR(20)  NOT NULL DEFAULT '470',
  syarat      TEXT         NOT NULL,
  isian       TEXT         NOT NULL,
  template    TEXT         NOT NULL,
  aktif       TINYINT(1)   NOT NULL DEFAULT 1,
  urutan      INT          NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL,
  updated_at  DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. Pengajuan surat + berkas + riwayat status
--    status: diajukan, diperiksa, perbaikan, ditolak, menunggu_ttd, siap_diambil, selesai
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengajuan (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(20)  NOT NULL UNIQUE,
  user_id       INT UNSIGNED NOT NULL,
  layanan_id    INT UNSIGNED NOT NULL,
  status        VARCHAR(20)  NOT NULL DEFAULT 'diajukan',
  keperluan     VARCHAR(255) NOT NULL,
  data_pemohon  TEXT         NOT NULL,
  data_isian    TEXT         NOT NULL,
  catatan       TEXT         NULL,
  nomor_surat   VARCHAR(60)  NULL,
  tanggal_surat DATE         NULL,
  petugas_id    INT UNSIGNED NULL,
  diajukan_at   DATETIME     NOT NULL,
  updated_at    DATETIME     NOT NULL,
  selesai_at    DATETIME     NULL,
  INDEX (status),
  INDEX (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (layanan_id) REFERENCES layanan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pengajuan_berkas (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id  INT UNSIGNED NOT NULL,
  syarat        VARCHAR(255) NOT NULL,
  file_path     VARCHAR(255) NOT NULL,
  nama_asli     VARCHAR(255) NOT NULL,
  mime          VARCHAR(60)  NOT NULL,
  ukuran        INT UNSIGNED NOT NULL,
  created_at    DATETIME     NOT NULL,
  INDEX (pengajuan_id),
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pengajuan_log (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengajuan_id  INT UNSIGNED NOT NULL,
  status        VARCHAR(20)  NOT NULL,
  catatan       TEXT         NULL,
  oleh_id       INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL,
  INDEX (pengajuan_id),
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. Berita & kegiatan, struktur organisasi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS berita (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul       VARCHAR(200) NOT NULL,
  kategori    VARCHAR(20)  NOT NULL DEFAULT 'Berita',
  tanggal     DATE         NOT NULL,
  gambar      VARCHAR(255) NULL,
  ringkas     VARCHAR(300) NOT NULL,
  isi         TEXT         NOT NULL,
  terbit      TINYINT(1)   NOT NULL DEFAULT 1,
  penulis_id  INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL,
  updated_at  DATETIME     NOT NULL,
  INDEX (terbit, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pejabat (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tingkat     TINYINT      NOT NULL DEFAULT 3,   -- 1 = Lurah, 2 = Sekretaris, 3 = Kepala Seksi / staf
  jabatan     VARCHAR(100) NOT NULL,
  nama        VARCHAR(100) NOT NULL,
  nip         VARCHAR(40)  NOT NULL DEFAULT '',
  foto        VARCHAR(255) NULL,
  urutan      INT          NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL,
  updated_at  DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. Notifikasi di web (lonceng) untuk warga dan pegawai
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifikasi (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  judul       VARCHAR(120) NOT NULL,
  pesan       VARCHAR(300) NOT NULL,
  tautan      VARCHAR(255) NULL,
  jenis       VARCHAR(20)  NOT NULL DEFAULT 'info',   -- info, sukses, peringatan, bahaya
  dibaca_at   DATETIME     NULL,
  created_at  DATETIME     NOT NULL,
  INDEX (user_id, dibaca_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  DATA AWAL
-- =====================================================================

-- Akun admin awal. Email: admin@kelurahan.test  Kata sandi: Pegawai123!  (GANTI setelah login)
INSERT IGNORE INTO users (nama, email, password_hash, role, created_at, updated_at)
VALUES ('Admin Kelurahan', 'admin@kelurahan.test',
        '$2y$10$Ep1yIJP3bRRlIshvgc9Yq.iKcL52tv4EBTPFgUIq2h8hfVeR4WbHe', 'admin', NOW(), NOW());

-- Lima layanan awal
INSERT IGNORE INTO layanan (slug, nama, ringkas, ikon, kode_surat, syarat, isian, template, aktif, urutan, created_at, updated_at) VALUES
('ahli-waris', 'Surat Keterangan Ahli Waris', 'Untuk pengurusan tanah atau harta warisan.',
 'M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6', '593',
'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon
KTP dan KK pewaris
Surat kematian pewaris
Surat pernyataan ahli waris bermaterai
Surat nikah pewaris (opsional)',
'nama_pewaris | Nama pewaris (almarhum/almarhumah) | text | wajib
nik_pewaris | NIK pewaris | text | opsional
tanggal_meninggal | Tanggal meninggal pewaris | date | wajib
nama_ayah_pewaris | Nama ayah pewaris | text | opsional
nama_ibu_pewaris | Nama ibu pewaris | text | opsional
letak_tanah | Letak tanah / harta warisan | textarea | opsional
ahli_waris | Daftar ahli waris | ahli_waris | wajib',
'Berdasarkan surat pernyataan ahli waris dan keterangan yang bersangkutan, benar bahwa almarhum/almarhumah {nama_pewaris} telah meninggal dunia pada tanggal {tanggal_meninggal} dan meninggalkan ahli waris sebagai berikut:
{tabel_ahli_waris}
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
 1, 1, NOW(), NOW()),

('usaha', 'Surat Keterangan Usaha', 'Untuk pinjaman bank, KUR, atau izin usaha.',
 'M4 7h16l-1 4H5L4 7zm1 4v8h14v-8M9 19v-4h6v4M8 7l1-3h6l1 3', '503',
'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon
Foto tempat usaha (opsional)',
'nama_usaha | Nama usaha | text | wajib
jenis_usaha | Jenis usaha | text | wajib
alamat_usaha | Alamat usaha | textarea | wajib
lama_usaha | Lama usaha berjalan (contoh: 3 tahun) | text | wajib',
'Berdasarkan keterangan yang bersangkutan dan pengamatan kami, benar bahwa nama tersebut di atas mempunyai usaha {jenis_usaha} dengan nama "{nama_usaha}" yang berlokasi di {alamat_usaha} dan telah berjalan selama {lama_usaha}.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
 1, 2, NOW(), NOW()),

('domisili-usaha', 'Surat Keterangan Domisili Usaha', 'Bukti lokasi tempat usaha di wilayah kelurahan.',
 'M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11zm0-8a3 3 0 100-6 3 3 0 000 6z', '503',
'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon
Bukti kepemilikan atau sewa tempat usaha (opsional)
Foto tempat usaha (opsional)',
'nama_usaha | Nama usaha | text | wajib
jenis_usaha | Jenis usaha | text | wajib
alamat_usaha | Alamat tempat usaha | textarea | wajib
status_tempat | Status tempat usaha | select:Milik sendiri,Sewa,Lainnya | wajib',
'Berdasarkan keterangan yang bersangkutan, benar bahwa nama tersebut di atas memiliki tempat usaha {jenis_usaha} dengan nama "{nama_usaha}" yang berdomisili di {alamat_usaha}, wilayah {nama_kelurahan}, dengan status tempat {status_tempat}.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
 1, 3, NOW(), NOW()),

('tidak-mampu', 'Surat Keterangan Tidak Mampu', 'Untuk keringanan biaya sekolah atau berobat.',
 'M12 21C7 17 3 13.5 3 9a4.5 4.5 0 019-1 4.5 4.5 0 019 1c0 4.5-4 8-9 12z', '400',
'Surat pengantar RT/RW
KTP pemohon
KSK (Kartu Keluarga) pemohon',
'jumlah_tanggungan | Jumlah tanggungan keluarga (orang) | number | wajib
penghasilan | Penghasilan rata-rata per bulan (contoh: Rp 1.500.000) | text | wajib',
'Berdasarkan keterangan Ketua RT/RW setempat, benar bahwa nama tersebut di atas adalah warga kami yang termasuk keluarga kurang mampu, dengan jumlah tanggungan {jumlah_tanggungan} orang dan penghasilan rata-rata {penghasilan} per bulan.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
 1, 4, NOW(), NOW()),

('kematian', 'Surat Keterangan Kematian', 'Untuk pengurusan akta kematian dan administrasi.',
 'M7 3h10v18H7zM10 8h4M12 6v6', '474.3',
'Surat pengantar RT/RW
KTP pelapor
KSK (Kartu Keluarga)
Surat kematian dari RS/puskesmas/dokter (opsional)
KTP almarhum/almarhumah (opsional)',
'nama_almarhum | Nama almarhum/almarhumah | text | wajib
nik_almarhum | NIK almarhum/almarhumah | text | opsional
jenis_kelamin_almarhum | Jenis kelamin almarhum/almarhumah | select:Laki-laki,Perempuan | wajib
tanggal_meninggal | Tanggal meninggal | date | wajib
tempat_meninggal | Tempat meninggal | text | wajib
sebab_meninggal | Sebab meninggal | text | opsional
hubungan_pelapor | Hubungan pelapor dengan almarhum | text | wajib',
'Menerangkan bahwa {nama_almarhum} ({jenis_kelamin_almarhum}) telah meninggal dunia pada tanggal {tanggal_meninggal} di {tempat_meninggal}. Kematian tersebut dilaporkan oleh nama tersebut di atas selaku {hubungan_pelapor} almarhum/almarhumah.
Surat keterangan ini dibuat untuk keperluan {keperluan}.',
 1, 5, NOW(), NOW());

-- Struktur organisasi awal (CONTOH, ganti lewat menu Struktur di dasbor admin)
INSERT INTO pejabat (tingkat, jabatan, nama, nip, urutan, created_at, updated_at)
SELECT * FROM (
  SELECT 1 AS tingkat, 'Lurah' AS jabatan, 'Nama Lurah' AS nama, 'NIP. 19xxxxxxxxxxxxxx' AS nip, 1 AS urutan, NOW() AS c, NOW() AS u
  UNION ALL SELECT 2, 'Sekretaris Kelurahan', 'Nama Sekretaris', 'NIP. 19xxxxxxxxxxxxxx', 1, NOW(), NOW()
  UNION ALL SELECT 3, 'Kasi Pemerintahan', 'Nama Kasi', 'NIP. 19xxxxxxxxxxxxxx', 1, NOW(), NOW()
  UNION ALL SELECT 3, 'Kasi Ketenteraman & Ketertiban Umum', 'Nama Kasi', 'NIP. 19xxxxxxxxxxxxxx', 2, NOW(), NOW()
  UNION ALL SELECT 3, 'Kasi Pemberdayaan Masyarakat', 'Nama Kasi', 'NIP. 19xxxxxxxxxxxxxx', 3, NOW(), NOW()
  UNION ALL SELECT 3, 'Kasi Kesejahteraan Sosial', 'Nama Kasi', 'NIP. 19xxxxxxxxxxxxxx', 4, NOW(), NOW()
) AS awal
WHERE NOT EXISTS (SELECT 1 FROM pejabat);

-- Berita awal (CONTOH, ganti lewat menu Berita di dasbor pegawai)
INSERT INTO berita (judul, kategori, tanggal, ringkas, isi, terbit, created_at, updated_at)
SELECT * FROM (
  SELECT 'Layanan surat keterangan kini bisa diajukan online' AS judul, 'Pengumuman' AS kategori, '2026-10-20' AS tanggal,
         'Warga dapat mengajukan surat keterangan dari rumah dan cukup datang ke kantor untuk mengambil surat yang sudah jadi.' AS ringkas,
         'Mulai bulan ini, warga dapat mengajukan surat keterangan secara online melalui website kelurahan. Cukup daftar akun, pilih jenis surat, isi data, dan unggah berkas persyaratan.

Pegawai kelurahan akan memeriksa berkas. Jika lengkap, surat dicetak dan ditandatangani Lurah. Warga cukup datang membawa KTP asli saat status pengajuan berubah menjadi "Siap diambil".' AS isi,
         1 AS terbit, NOW() AS c, NOW() AS u
  UNION ALL SELECT 'Kerja bakti bersih lingkungan bersama warga', 'Kegiatan', '2026-10-12',
         'Perangkat kelurahan bersama warga, RT, dan RW membersihkan saluran air dan fasilitas umum menjelang musim hujan.',
         'Perangkat kelurahan bersama warga, ketua RT, dan ketua RW melaksanakan kerja bakti membersihkan saluran air, jalan lingkungan, dan fasilitas umum.

Kegiatan ini dilakukan untuk mencegah genangan dan banjir menjelang musim hujan. Terima kasih kepada seluruh warga yang telah berpartisipasi.',
         1, NOW(), NOW()
  UNION ALL SELECT 'Jadwal Posyandu balita dan lansia bulan November', 'Berita', '2026-10-05',
         'Pemeriksaan kesehatan balita dan lansia dilaksanakan di setiap pos sesuai jadwal masing-masing RW.',
         'Posyandu balita dan lansia bulan November dilaksanakan di setiap pos sesuai jadwal masing-masing RW. Layanan meliputi penimbangan, imunisasi, pemeriksaan tekanan darah, dan konsultasi gizi.

Warga diharapkan membawa buku KIA atau kartu kesehatan. Informasi jadwal lengkap dapat ditanyakan kepada kader Posyandu atau kantor kelurahan.',
         1, NOW(), NOW()
) AS awal
WHERE NOT EXISTS (SELECT 1 FROM berita);
