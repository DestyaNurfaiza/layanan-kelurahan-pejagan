<?php

/*
|--------------------------------------------------------------------------
| Pengaturan kelurahan (pengganti konstanta di config.php versi lama)
|--------------------------------------------------------------------------
| Nilai diambil dari file .env. Panggil dengan kel('nama'), kel('wa'), dst.
*/

return [
    'nama'     => env('KELURAHAN_NAMA', 'Kelurahan Pejagan'),
    'slogan'   => env('KELURAHAN_SLOGAN', 'Melayani dengan sepenuh hati'),
    'wilayah'  => env('KELURAHAN_WILAYAH', 'Kecamatan Bangkalan, Kabupaten Bangkalan'),
    'alamat'   => env('KELURAHAN_ALAMAT', 'Jl. K. Lemah Duwur No. 34 A, Bangkalan'),
    'telepon'  => env('KELURAHAN_TELEPON', '(031) 3095565'),
    'fax'      => env('KELURAHAN_FAX', '(031) 3095565'),
    'wa'       => env('KELURAHAN_WA', '6281249986034'),

    // Lokasi kantor di Google Maps (tombol "Buka di Google Maps" + peta tersemat di bagian Kontak)
    'maps_url'   => env('KELURAHAN_MAPS_URL', 'https://maps.app.goo.gl/WttgyB547GiKyf6i6'),
    'maps_embed' => env('KELURAHAN_MAPS_EMBED', 'https://www.google.com/maps?q=Kelurahan+Pejagan,+Jl.+K.+Lemah+Duwur+No.+34+A,+Bangkalan&z=16&output=embed'),
    'email'    => env('KELURAHAN_EMAIL', 'kelurahanpejagan@bangkalankab.go.id'),

    'jam_layanan' => [
        'Senin - Kamis'  => '08.00 - 15.00 WIB',
        'Jumat'          => '08.00 - 11.00 WIB',
        'Sabtu - Minggu' => 'Tutup',
    ],

    // ---------- Surat yang dicetak ----------
    'kop_baris_1'        => env('KOP_BARIS_1', 'PEMERINTAH KABUPATEN BANGKALAN'),
    'kop_baris_2'        => env('KOP_BARIS_2', 'KECAMATAN BANGKALAN'),
    'kop_alamat'         => env('KOP_ALAMAT', 'Jl. K. Lemah Duwur No. 34 A'),
    'kop_kota'           => env('KOP_KOTA', 'BANGKALAN'),
    'kota_surat'         => env('KOTA_SURAT', 'Bangkalan'),
    // {kode} kode klasifikasi layanan, {no} nomor urut per tahun (1, 2, 3 ...),
    // {urut} nomor urut 4 digit (0001), {bulan} bulan romawi, {tahun}
    'format_nomor_surat' => env('FORMAT_NOMOR_SURAT', '{kode} / {no} / 433.301.6 / {tahun}'),

    // ---------- Unggah berkas ----------
    'upload_maks_mb' => (int) env('UPLOAD_MAKS_MB', 2),

    // ---------- Keamanan ----------
    'reset_token_menit' => (int) env('RESET_TOKEN_MENIT', 60),
    'maks_gagal_login'  => (int) env('MAKS_GAGAL_LOGIN', 5),
    'kunci_menit'       => (int) env('KUNCI_MENIT', 15),
    'csp_aktif'         => (bool) env('CSP_AKTIF', true),
    'csp_report_only'   => (bool) env('CSP_REPORT_ONLY', false),
    'tailwind_cdn'      => (bool) env('TAILWIND_CDN', false),

    // ---------- Pelayanan per seksi (tampil di beranda) ----------
    // Kunci seksi dipakai di kolom layanan.seksi. Urutan di sini = urutan tampil.
    // 'pegawai' = jumlah pegawai di seksi itu (tampil di beranda, bagian Layanan & Struktur).
    'seksi' => [
        'pemerintahan' => [
            'nama'      => 'Seksi Pemerintahan',
            'pegawai'   => 5,
            'pelayanan' => ['KTP', 'KSK (Kartu Keluarga)', 'Kematian', 'Ahli waris tanah', 'Akte', 'Pindah dan datang', 'Mutasi pajak'],
        ],
        'pembangunan' => [
            'nama'      => 'Seksi Pembangunan',
            'pegawai'   => 5,
            'pelayanan' => ['Keterangan usaha', 'Keterangan domisili perusahaan', 'Ijin praktek', 'Taksasi tanah'],
        ],
        'kesmas' => [
            'nama'      => 'Seksi Kesmas',
            'pegawai'   => 5, // 4 staf + 1 kasi
            'pelayanan' => ['Pindah kawin', 'Kawin dan cerai', 'Keterangan tidak mampu', 'Ghaib'],
        ],
        'sekretariat' => [
            'nama'      => 'Sekretariat',
            'pegawai'   => 6, // 5 staf + 1 kasi
            'pelayanan' => ['Legalisir', 'Keterangan', 'Pensiunan', 'Taspen'],
        ],
    ],

    // Jumlah pegawai di luar seksi (Lurah). Total = ini + jumlah 'pegawai' tiap seksi (22 orang).
    'pegawai_pimpinan' => 1,

    // Surat yang ditampilkan di beranda (selengkapnya di halaman /layanan). Isi dengan slug layanan.
    'jumlah_layanan_beranda' => 6,
    'layanan_beranda' => ['domisili', 'usaha', 'tidak-mampu', 'pengantar-skck', 'ahli-waris', 'pengantar-kk'],

    // Syarat yang berlaku untuk semua pelayanan
    'syarat_umum' => ['Pengantar RT/RW', 'Dokumen KSK dan KTP'],

    // Syarat khusus ahli waris
    'syarat_ahli_waris' => ['Pengantar RT/RW', 'KTP dan KK para ahli waris (fc)', 'Sertifikat (fc)', 'Materai', 'KTP dan KK saksi'],
];
