<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * DAFTAR SURAT KELURAHAN PEJAGAN (21 surat, dikelompokkan per seksi).
 *
 * Dipakai oleh migrasi 2026_11_08_000001 (menambahkan ke database yang sudah ada)
 * dan oleh DatabaseSeeder (instalasi baru). Setelah masuk database, semua isi
 * bisa diubah admin lewat menu "Jenis layanan" tanpa mengubah program.
 *
 * Format baris:
 *  - syarat : satu berkas per baris. "(opsional)" = tidak wajib.
 *             "(dibawa ...)" = tidak diunggah, cukup dibawa ke kantor.
 *  - isian  : kode | Label | tipe | wajib/opsional
 *  - jenis  : keterangan (dibuat & ditandatangani Lurah) atau pernyataan
 *             (ditandatangani pemohon di atas materai, diketahui Lurah)
 *  - mengetahui : pejabat yang ikut menandatangani "Mengetahui", mis. CAMAT BANGKALAN
 */
class DataLayanan
{
    public const SYARAT_UMUM = "Surat pengantar RT/RW\nKTP pemohon\nKSK (Kartu Keluarga) pemohon";

    public const SYARAT_AHLI_WARIS = "Surat pengantar RT/RW\nKTP para ahli waris (fc, gabung jadi satu file)\nKK para ahli waris (fc, gabung jadi satu file)\nSertifikat tanah (fc)\nKTP dan KK saksi pertama (fc)\nKTP dan KK saksi kedua (fc)\nSurat kematian pewaris (opsional)\nMaterai Rp 10.000 (dibawa saat pengambilan)";

    private const IKON = [
        'gedung'   => 'M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6',
        'toko'     => 'M4 7h16l-1 4H5L4 7zm1 4v8h14v-8M9 19v-4h6v4M8 7l1-3h6l1 3',
        'lokasi'   => 'M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11zm0-8a3 3 0 100-6 3 3 0 000 6z',
        'hati'     => 'M12 21C7 17 3 13.5 3 9a4.5 4.5 0 019-1 4.5 4.5 0 019 1c0 4.5-4 8-9 12z',
        'dokumen'  => 'M9 12h6m-6 4h6M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z',
        'keluarga' => 'M17 20h5v-2a3 3 0 00-5.4-1.8M9 20H2v-2a4 4 0 017-2.6M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'rumah'    => 'M3 12l9-8 9 8M5 10v10h14V10',
        'kartu'    => 'M3 7h18v10H3zM7 11h4M7 14h6M15 11h2',
        'cincin'   => 'M12 21a7 7 0 100-14 7 7 0 000 14zM9 3h6l-3 4z',
    ];

    /** Seksi untuk 5 layanan bawaan versi lama (berdasarkan slug). */
    public const SEKSI_LAYANAN_LAMA = [
        'ahli-waris'     => 'pemerintahan',
        'kematian'       => 'pemerintahan',
        'usaha'          => 'pembangunan',
        'domisili-usaha' => 'pembangunan',
        'tidak-mampu'    => 'kesmas',
    ];

    /** Pejabat "Mengetahui" untuk surat ijin keramaian (dipisah titik koma). */
    public const MENGETAHUI_KERAMAIAN = 'KOMANDAN KORAMIL 0829-01/KOTA; CAMAT BANGKALAN';

    /** Isian lama layanan "domisili-usaha" (dari database.sql). */
    public const ISIAN_DOMISILI_USAHA_LAMA = "nama_usaha | Nama usaha | text | wajib\njenis_usaha | Jenis usaha | text | wajib\nalamat_usaha | Alamat tempat usaha | textarea | wajib\nstatus_tempat | Status tempat usaha | select:Milik sendiri,Sewa,Lainnya | wajib";

    /** Domisili usaha mengikuti contoh surat kelurahan (Nama PT + Kepala Cabang). Kode isian lama tetap dipakai. */
    public static function domisiliUsaha(): array
    {
        return [
            'nama'     => 'Surat Keterangan Domisili Usaha',
            'ringkas'  => 'Bukti lokasi kantor/tempat usaha (PT, CV, toko, dll.) di wilayah kelurahan.',
            'syarat'   => self::SYARAT_UMUM . "\nAkta pendirian / NIB perusahaan (fc) (opsional)\nBukti kepemilikan atau sewa tempat usaha (opsional)\nFoto tempat usaha (opsional)",
            'isian'    => "nama_usaha | Nama perusahaan / usaha (contoh: PT. Global Logistik Agensi) | text | wajib\njabatan_pemohon | Jabatan pemohon (contoh: Kepala Cabang, Direktur, Pemilik) | text | wajib\njenis_usaha | Bidang usaha | text | wajib\nalamat_usaha | Alamat tempat usaha (jalan, RT/RW) | textarea | wajib\nstatus_tempat | Status tempat usaha | select:Milik sendiri,Sewa,Lainnya | wajib",
            'template' => "Menerangkan bahwa {nama_usaha} yang bergerak di bidang {jenis_usaha}, dengan nama tersebut di atas selaku {jabatan_pemohon}, benar – benar berdomisili di {alamat_usaha} {wilayah}, dengan status tempat usaha {status_tempat}.\nSurat keterangan ini dipergunakan untuk {keperluan}.",
        ];
    }

    /** Isi lama layanan "ahli-waris" (dari database.sql). Hanya diganti kalau belum pernah diubah admin. */
    public const SYARAT_AHLI_WARIS_LAMA = "Surat pengantar RT/RW\nKTP pemohon\nKSK (Kartu Keluarga) pemohon\nKTP dan KK pewaris\nSurat kematian pewaris\nSurat pernyataan ahli waris bermaterai\nSurat nikah pewaris (opsional)";

    /** Pembaruan untuk layanan ahli waris lama menjadi Surat Pernyataan Ahli Waris. */
    public static function ahliWaris(): array
    {
        return [
            'nama'       => 'Surat Pernyataan Ahli Waris',
            'ringkas'    => 'Untuk pengurusan tanah atau harta warisan. Ditandatangani para ahli waris dan 2 saksi.',
            'seksi'      => 'pemerintahan',
            'jenis'      => 'pernyataan',
            'mengetahui' => 'CAMAT BANGKALAN',
            'kode_surat' => '593',
            'syarat'     => self::SYARAT_AHLI_WARIS,
            'isian'      => "nama_pewaris | Nama pewaris (almarhum/almarhumah) | text | wajib\nnik_pewaris | NIK pewaris | text | opsional\ntanggal_meninggal | Tanggal meninggal pewaris | date | wajib\nnama_ayah_pewaris | Nama ayah pewaris | text | opsional\nnama_ibu_pewaris | Nama ibu pewaris | text | opsional\nletak_tanah | Letak tanah / harta warisan (sesuai sertifikat) | textarea | wajib\nahli_waris | Daftar ahli waris | ahli_waris | wajib\nsaksi_1 | Nama saksi pertama | text | wajib\nsaksi_2 | Nama saksi kedua | text | wajib",
            'template'   => "Kami yang bertanda tangan di bawah ini adalah para ahli waris dari almarhum/almarhumah {nama_pewaris} yang telah meninggal dunia pada tanggal {tanggal_meninggal}, dengan ini menyatakan dengan sebenarnya bahwa ahli waris yang sah dari almarhum/almarhumah adalah sebagai berikut:\n{tabel_ahli_waris}\nAdapun harta peninggalan almarhum/almarhumah berupa {letak_tanah}.\nSurat pernyataan ini kami buat untuk keperluan {keperluan}.",
        ];
    }

    /**
     * 17 surat dari daftar 21 (4 lainnya sudah ada sejak versi lama: ahli waris, usaha, domisili usaha, tidak mampu)
     * + 4 pelayanan yang dibuatkan formulir online: KTP, akta, mutasi pajak, ijin praktek.
     */
    public static function semua(): array
    {
        $u = self::SYARAT_UMUM;
        $i = self::IKON;

        return [
            // =================== SEKSI PEMERINTAHAN ===================
            ['slug' => 'pengantar-kk', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['keluarga'],
             'nama' => 'Surat Pengantar Penerbitan KK',
             'ringkas' => 'Pengantar untuk membuat KK baru, menambah/mengurangi anggota, atau mengganti KK hilang/rusak.',
             'syarat' => "$u\nKK lama (opsional)\nAkta nikah / akta cerai (opsional)\nFormulir isian KK yang sudah diisi (opsional)",
             'isian' => "alasan | Alasan penerbitan KK | select:KK baru (pisah KK),Penambahan anggota keluarga,Pengurangan anggota keluarga,Perubahan data,KK hilang/rusak | wajib\njumlah_anggota | Jumlah anggota keluarga dalam KK (orang) | number | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan bermaksud mengajukan penerbitan Kartu Keluarga dengan alasan {alasan}, dengan jumlah anggota keluarga {jumlah_anggota} orang.\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            ['slug' => 'pindah-datang', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '475', 'mengetahui' => null, 'ikon' => $i['rumah'],
             'nama' => 'Surat Keterangan Pindah Datang',
             'ringkas' => 'Untuk penduduk yang pindah keluar dari, atau datang ke, Kelurahan Pejagan.',
             'syarat' => "$u\nSurat pindah dari daerah asal (khusus pindah datang) (opsional)\nPas foto 4x6 (opsional)",
             'isian' => "jenis_pindah | Jenis | select:Pindah keluar,Datang (pindah masuk) | wajib\nno_kk | Nomor Kartu Keluarga | text | wajib\nnama_kepala_keluarga | Nama kepala keluarga | text | wajib\nalamat_pindah | Alamat tujuan pindah (pindah keluar) / alamat asal (datang) | textarea | wajib\njumlah_pindah | Jumlah keluarga yang pindah (orang) | number | wajib\nalasan_pindah | Alasan pindah | select:Pekerjaan,Pendidikan,Keamanan,Kesehatan,Perumahan,Keluarga,Lainnya | wajib",
             'template' => "Menerangkan permohonan {jenis_pindah} penduduk WNI atas nama tersebut di atas dengan Nomor Kartu Keluarga {no_kk}, nama kepala keluarga {nama_kepala_keluarga}, alamat tujuan/asal {alamat_pindah}, jumlah keluarga yang pindah {jumlah_pindah} orang, dengan alasan {alasan_pindah}.\nAdapun permohonan pindah penduduk WNI yang bersangkutan sebagaimana terlampir."],

            ['slug' => 'domisili', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['lokasi'],
             'nama' => 'Surat Keterangan Domisili',
             'ringkas' => 'Bukti tempat tinggal untuk keperluan sekolah, bank, pekerjaan, dan lainnya.',
             'syarat' => $u,
             'isian' => "lama_tinggal | Tinggal di alamat ini sejak (contoh: tahun 2015) | text | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan berdomisili di {alamat_lengkap} sejak {lama_tinggal} sampai dengan sekarang.\nSurat keterangan ini dipergunakan untuk {keperluan}."],

            ['slug' => 'pengantar-skck', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => 'CAMAT BANGKALAN', 'ikon' => $i['kartu'],
             'nama' => 'Surat Pengantar SKCK',
             'ringkas' => 'Keterangan berkelakuan baik sebagai pengantar pembuatan SKCK di kepolisian.',
             'syarat' => "$u\nPas foto 4x6 latar merah (opsional)",
             'isian' => '',
             'template' => "Orang tersebut benar – benar penduduk {wilayah}. Yang bersangkutan setelah diadakan penelitian hingga saat dikeluarkannya surat pengantar ini, ternyata tidak terdapat bukti – bukti maupun petunjuk – petunjuk bahwa yang bersangkutan pernah tersangkut urusan tindak pidana (kriminal).\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            ['slug' => 'ijin-keramaian', 'seksi' => 'pemerintahan', 'jenis' => 'rekomendasi', 'kode_surat' => '475', 'mengetahui' => self::MENGETAHUI_KERAMAIAN, 'ikon' => $i['keluarga'],
             'nama' => 'Surat Rekomendasi Ijin Keramaian',
             'ringkas' => 'Rekomendasi untuk mengurus ijin keramaian (hajatan, pengajian, pertunjukan) ke Polres.',
             'syarat' => "$u\nSurat persetujuan tetangga sekitar (opsional)",
             'isian' => "jenis_keramaian | Jenis keramaian (contoh: Pengajian umum, Orkes dangdut) | text | wajib\ntanggal_acara | Tanggal acara | date | wajib\nwaktu_acara | Waktu (contoh: 19.00 WIB - selesai) | text | wajib\ntempat_acara | Tempat acara | text | wajib\njumlah_tamu | Perkiraan jumlah tamu (orang) | number | opsional",
             'template' => "Menerangkan bahwa nama tersebut di atas bermaksud mengajukan permohonan ijin keramaian berupa {jenis_keramaian} yang akan dilaksanakan pada tanggal {tanggal_acara}, pukul {waktu_acara}, bertempat di {tempat_acara}, dengan perkiraan jumlah tamu {jumlah_tamu} orang.\nPada prinsipnya kami tidak berkeberatan atas pelaksanaan kegiatan tersebut, dengan ketentuan tetap menjaga keamanan dan ketertiban lingkungan. Surat rekomendasi ini dipergunakan untuk {keperluan}."],

            ['slug' => 'pengantar-ktp', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['kartu'],
             'nama' => 'Surat Pengantar KTP',
             'ringkas' => 'Pengantar untuk membuat KTP-el baru, mengubah data, atau mengganti KTP hilang/rusak.',
             'syarat' => "$u\nSurat kehilangan dari kepolisian (khusus KTP hilang) (opsional)\nKTP lama yang rusak (khusus KTP rusak) (opsional)",
             'isian' => "jenis_permohonan | Jenis permohonan | select:KTP baru (pemula),Perubahan data,Penggantian KTP hilang,Penggantian KTP rusak | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan bermaksud mengajukan permohonan {jenis_permohonan} Kartu Tanda Penduduk Elektronik (KTP-el) ke Dinas Kependudukan dan Pencatatan Sipil Kabupaten Bangkalan.\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            ['slug' => 'pengantar-akta', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['dokumen'],
             'nama' => 'Surat Pengantar Akta',
             'ringkas' => 'Pengantar pengurusan akta kelahiran, kematian, perkawinan, atau perceraian di Dispendukcapil.',
             'syarat' => "$u\nSurat keterangan lahir dari bidan/RS (khusus akta kelahiran) (opsional)\nBuku nikah / akta perkawinan orang tua (fc) (opsional)",
             'isian' => "jenis_akta | Jenis akta | select:Akta kelahiran,Akta kematian,Akta perkawinan,Akta perceraian | wajib\nnama_dalam_akta | Nama yang tercantum dalam akta | text | wajib\nhubungan_akta | Hubungan dengan pemohon (contoh: Anak kandung, Diri sendiri) | text | wajib\ntanggal_peristiwa | Tanggal peristiwa (lahir/meninggal/nikah/cerai) | date | wajib\ntempat_peristiwa | Tempat peristiwa | text | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan bermaksud mengurus {jenis_akta} atas nama {nama_dalam_akta} ({hubungan_akta}) dengan tanggal peristiwa {tanggal_peristiwa} di {tempat_peristiwa}.\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            ['slug' => 'mutasi-pajak', 'seksi' => 'pemerintahan', 'jenis' => 'keterangan', 'kode_surat' => '973', 'mengetahui' => null, 'ikon' => $i['gedung'],
             'nama' => 'Surat Pengantar Mutasi Pajak (PBB)',
             'ringkas' => 'Pengantar balik nama, pemecahan, atau penggabungan objek Pajak Bumi dan Bangunan.',
             'syarat' => "$u\nSPPT PBB tahun terakhir (fc)\nBukti peralihan hak: akta jual beli / hibah / waris (fc)\nSertifikat tanah (fc) (opsional)",
             'isian' => "nop | Nomor Objek Pajak (NOP) di SPPT | text | wajib\nnama_wp_lama | Nama wajib pajak lama (di SPPT) | text | wajib\nletak_objek | Letak objek pajak (jalan, RT/RW) | text | wajib\nluas_tanah | Luas tanah (M2) | number | wajib\nluas_bangunan | Luas bangunan (M2, isi 0 kalau tidak ada) | number | wajib\nsebab_mutasi | Sebab mutasi | select:Jual beli,Waris,Hibah,Pemecahan,Penggabungan,Lainnya | wajib",
             'template' => "Menerangkan bahwa nama tersebut di atas mengajukan permohonan mutasi Pajak Bumi dan Bangunan atas objek pajak dengan NOP {nop} yang terletak di {letak_objek}, {wilayah}, dengan luas tanah {luas_tanah} M2 dan luas bangunan {luas_bangunan} M2, dari wajib pajak semula atas nama {nama_wp_lama}, karena {sebab_mutasi}.\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            // =================== SEKSI PEMBANGUNAN ===================
            ['slug' => 'ijin-praktek', 'seksi' => 'pembangunan', 'jenis' => 'keterangan', 'kode_surat' => '503', 'mengetahui' => null, 'ikon' => $i['hati'],
             'nama' => 'Surat Keterangan Ijin Praktek',
             'ringkas' => 'Keterangan tempat praktek (bidan, dokter, perawat, dll.) untuk pengurusan izin praktek.',
             'syarat' => "$u\nIjazah / STR profesi (fc)\nBukti kepemilikan atau sewa tempat praktek (opsional)",
             'isian' => "profesi | Profesi (contoh: Bidan, Dokter umum, Perawat) | text | wajib\nnama_tempat | Nama tempat praktek | text | wajib\nalamat_praktek | Alamat tempat praktek | textarea | wajib\njam_praktek | Jam praktek (contoh: Senin - Sabtu, 16.00 - 21.00 WIB) | text | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan benar membuka praktek {profesi} dengan nama {nama_tempat} yang berlokasi di {alamat_praktek}, dengan jam praktek {jam_praktek}.\nPada prinsipnya kami tidak berkeberatan atas kegiatan praktek tersebut. Surat keterangan ini dipergunakan untuk {keperluan}."],


            ['slug' => 'taksasi-tanah', 'seksi' => 'pembangunan', 'jenis' => 'keterangan', 'kode_surat' => '181.1', 'mengetahui' => 'CAMAT BANGKALAN', 'ikon' => $i['gedung'],
             'nama' => 'Surat Pengantar Taksasi Tanah',
             'ringkas' => 'Pengantar penaksiran harga tanah untuk jual beli, agunan bank, atau pengurusan hak tanah.',
             'syarat' => "$u\nSertifikat / bukti kepemilikan tanah (fc)\nSPPT PBB tahun terakhir (opsional)",
             'isian' => "letak_tanah | Letak tanah (jalan, RT/RW) | text | wajib\nluas_tanah | Luas tanah (M2) | number | wajib\nbukti_tanah | Bukti kepemilikan (contoh: SHM No. 123) | text | wajib\npenggunaan_tanah | Penggunaan tanah | select:Pekarangan,Bangunan/rumah,Sawah,Tegalan,Lainnya | wajib\nbatas_utara | Batas utara | text | wajib\nbatas_timur | Batas timur | text | wajib\nbatas_selatan | Batas selatan | text | wajib\nbatas_barat | Batas barat | text | wajib",
             'template' => "Menerangkan bahwa nama tersebut di atas mengajukan permohonan taksasi (penaksiran harga) atas sebidang tanah yang terletak di {letak_tanah}, {wilayah}, seluas {luas_tanah} M2 dengan bukti kepemilikan {bukti_tanah} dan penggunaan tanah berupa {penggunaan_tanah}.\nAdapun batas-batas tanah tersebut: sebelah utara {batas_utara}, sebelah timur {batas_timur}, sebelah selatan {batas_selatan}, dan sebelah barat {batas_barat}.\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            // =================== SEKSI KESMAS ===================
            ['slug' => 'pernyataan-penghasilan', 'seksi' => 'kesmas', 'jenis' => 'pernyataan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['dokumen'],
             'nama' => 'Surat Pernyataan Penghasilan',
             'ringkas' => 'Pernyataan penghasilan untuk beasiswa, keringanan biaya, atau bantuan sosial.',
             'syarat' => "$u\nSlip gaji / bukti penghasilan (opsional)\nMaterai Rp 10.000 (dibawa saat pengambilan)",
             'isian' => "penghasilan | Penghasilan rata-rata per bulan (contoh: Rp 1.500.000) | text | wajib\nsumber_penghasilan | Sumber penghasilan (contoh: berdagang sayur) | text | wajib\njumlah_tanggungan | Jumlah tanggungan keluarga (orang) | number | wajib",
             'template' => "Dengan ini menyatakan dengan sebenarnya bahwa saya memiliki penghasilan rata-rata sebesar {penghasilan} per bulan yang berasal dari {sumber_penghasilan}, dengan jumlah tanggungan keluarga sebanyak {jumlah_tanggungan} orang.\nSurat pernyataan ini saya buat untuk {keperluan}."],

            ['slug' => 'pernyataan-ghaib', 'seksi' => 'kesmas', 'jenis' => 'pernyataan', 'kode_surat' => '474.2', 'mengetahui' => null, 'ikon' => $i['keluarga'],
             'nama' => 'Surat Pernyataan Ghaib',
             'ringkas' => 'Pernyataan anggota keluarga (suami/istri) yang pergi dan tidak diketahui keberadaannya.',
             'syarat' => "$u\nKTP saksi pertama (fc)\nKTP saksi kedua (fc)\nMaterai Rp 10.000 (dibawa saat pengambilan)",
             'isian' => "nama_ghaib | Nama orang yang ghaib (tidak diketahui keberadaannya) | text | wajib\nhubungan_ghaib | Hubungan dengan pemohon | select:Suami,Istri,Anak,Orang tua,Saudara,Lainnya | wajib\npergi_sejak | Pergi sejak (contoh: Maret 2020) | text | wajib\nalamat_terakhir | Alamat terakhir yang diketahui | textarea | wajib\nsaksi_1 | Nama saksi pertama | text | wajib\nsaksi_2 | Nama saksi kedua | text | wajib",
             'template' => "Dengan ini menyatakan dengan sebenarnya bahwa {hubungan_ghaib} saya yang bernama {nama_ghaib} telah pergi meninggalkan rumah sejak {pergi_sejak} dan sampai saat ini tidak diketahui keberadaannya (ghaib), dengan alamat terakhir yang diketahui di {alamat_terakhir}.\nSurat pernyataan ini saya buat untuk {keperluan}."],

            ['slug' => 'pernyataan-belum-nikah', 'seksi' => 'kesmas', 'jenis' => 'pernyataan', 'kode_surat' => '474.2', 'mengetahui' => null, 'ikon' => $i['cincin'],
             'nama' => 'Surat Pernyataan Belum Nikah',
             'ringkas' => 'Pernyataan belum pernah menikah, atau belum menikah lagi.',
             'syarat' => "$u\nMaterai Rp 10.000 (dibawa saat pengambilan)",
             'isian' => "status_nikah | Yang dinyatakan | select:belum pernah menikah,belum menikah lagi | wajib",
             'template' => "Dengan ini menyatakan dengan sebenarnya bahwa sampai saat surat pernyataan ini dibuat, saya {status_nikah}.\nSurat pernyataan ini saya buat untuk {keperluan}."],

            ['slug' => 'pengantar-nikah-cerai', 'seksi' => 'kesmas', 'jenis' => 'keterangan', 'kode_surat' => '474.2', 'mengetahui' => null, 'ikon' => $i['cincin'],
             'nama' => 'Surat Pengantar Nikah / Cerai',
             'ringkas' => 'Pengantar ke KUA untuk menikah, atau ke Pengadilan Agama untuk perceraian.',
             'syarat' => "$u\nKTP calon pasangan / pasangan (opsional)\nAkta nikah (khusus cerai) (opsional)\nPas foto 2x3 dan 3x4 (dibawa saat pengambilan)",
             'isian' => "jenis_pengantar | Pengantar untuk | select:Nikah,Cerai | wajib\nnama_pasangan | Nama calon pasangan / pasangan | text | wajib\nalamat_pasangan | Alamat calon pasangan / pasangan | textarea | wajib\nditujukan | Ditujukan ke (contoh: KUA Kecamatan Bangkalan) | text | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan bermaksud mengurus {jenis_pengantar} dengan {nama_pasangan} yang beralamat di {alamat_pasangan}. Surat pengantar ini ditujukan kepada {ditujukan}.\nSurat pengantar ini dipergunakan untuk {keperluan}."],

            ['slug' => 'wali-nikah', 'seksi' => 'kesmas', 'jenis' => 'keterangan', 'kode_surat' => '474.2', 'mengetahui' => null, 'ikon' => $i['cincin'],
             'nama' => 'Surat Keterangan Wali Nikah',
             'ringkas' => 'Keterangan wali bagi calon mempelai perempuan untuk pernikahan di KUA.',
             'syarat' => "$u\nKTP wali (fc)",
             'isian' => "nama_wali | Nama wali | text | wajib\nhubungan_wali | Hubungan wali dengan calon mempelai | select:Ayah kandung,Kakek,Saudara laki-laki kandung,Paman,Wali hakim,Lainnya | wajib\nnama_mempelai | Nama calon mempelai perempuan | text | wajib\nnama_calon_suami | Nama calon suami | text | wajib",
             'template' => "Menerangkan bahwa {nama_wali} adalah {hubungan_wali} dan benar merupakan wali nikah dari {nama_mempelai} yang akan melangsungkan pernikahan dengan {nama_calon_suami}.\nSurat keterangan ini dipergunakan untuk {keperluan}."],

            ['slug' => 'pindah-kawin', 'seksi' => 'kesmas', 'jenis' => 'keterangan', 'kode_surat' => '474.2', 'mengetahui' => null, 'ikon' => $i['rumah'],
             'nama' => 'Surat Keterangan Pindah Kawin',
             'ringkas' => 'Untuk menikah di luar wilayah kelurahan (numpang nikah).',
             'syarat' => "$u\nKTP calon pasangan (fc)",
             'isian' => "nama_pasangan | Nama calon pasangan | text | wajib\nalamat_pasangan | Alamat calon pasangan | textarea | wajib\ntanggal_nikah | Rencana tanggal pernikahan | date | opsional\ntempat_nikah | Tempat pernikahan (contoh: KUA Kecamatan Kamal) | text | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} yang akan melangsungkan pernikahan dengan {nama_pasangan} yang beralamat di {alamat_pasangan}, rencananya pada tanggal {tanggal_nikah} di {tempat_nikah}. Sehubungan dengan hal tersebut, yang bersangkutan mengajukan permohonan pindah nikah.\nSurat keterangan ini dipergunakan untuk {keperluan}."],

            ['slug' => 'status-perkawinan', 'seksi' => 'kesmas', 'jenis' => 'keterangan', 'kode_surat' => '474.2', 'mengetahui' => null, 'ikon' => $i['cincin'],
             'nama' => 'Surat Keterangan Status Perkawinan',
             'ringkas' => 'Keterangan status belum kawin, kawin, cerai, atau belum menikah lagi.',
             'syarat' => $u,
             'isian' => "status_diterangkan | Status yang diterangkan | select:belum kawin,kawin,cerai hidup,cerai mati,belum pernah menikah lagi | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah}. Setelah diadakan penelitian sampai dikeluarkannya surat ini, yang bersangkutan benar – benar berstatus {status_diterangkan}.\nSurat keterangan ini dipergunakan untuk {keperluan}."],

            // =================== SEKRETARIAT ===================
            ['slug' => 'pensiunan', 'seksi' => 'sekretariat', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['kartu'],
             'nama' => 'Surat Keterangan Pensiunan',
             'ringkas' => 'Untuk pengurusan Taspen, gaji pensiun, dan keperluan pensiunan lainnya.',
             'syarat' => "$u\nSK pensiun / Kartu Pensiun (fc)\nKartu Taspen (opsional)",
             'isian' => "instansi | Instansi terakhir | text | wajib\nnomor_pensiun | NIP / NRP / nomor pensiun | text | wajib",
             'template' => "Orang tersebut benar – benar penduduk {wilayah} dan benar adalah pensiunan dari {instansi} dengan NIP/NRP/nomor pensiun {nomor_pensiun}.\nSurat keterangan ini dipergunakan untuk {keperluan}."],

            ['slug' => 'pernyataan-belum-punya-rumah', 'seksi' => 'sekretariat', 'jenis' => 'pernyataan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['rumah'],
             'nama' => 'Surat Pernyataan Belum Memiliki Rumah',
             'ringkas' => 'Untuk persyaratan KPR atau program perumahan.',
             'syarat' => "$u\nMaterai Rp 10.000 (dibawa saat pengambilan)",
             'isian' => '',
             'template' => "Dengan ini menyatakan dengan sebenarnya bahwa sampai saat surat pernyataan ini dibuat, saya belum memiliki rumah.\nSurat pernyataan ini saya buat untuk {keperluan}."],

            ['slug' => 'persetujuan-orang-tua', 'seksi' => 'sekretariat', 'jenis' => 'pernyataan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['keluarga'],
             'nama' => 'Surat Persetujuan Orang Tua',
             'ringkas' => 'Izin orang tua untuk anak yang akan bekerja, sekolah, atau bepergian (diajukan oleh orang tua).',
             'syarat' => "$u\nKTP anak (fc)\nMaterai Rp 10.000 (dibawa saat pengambilan)",
             'isian' => "nama_anak | Nama anak | text | wajib\nttl_anak | Tempat, tanggal lahir anak (contoh: Bangkalan, 6 Juli 2001) | text | wajib\npekerjaan_anak | Pekerjaan anak | text | wajib\nbentuk_izin | Izin untuk (contoh: bekerja ke luar negeri (Saudi Arabia)) | text | wajib",
             'template' => "Adalah orang tua dari {nama_anak}, lahir di {ttl_anak}, pekerjaan {pekerjaan_anak}, yang beralamat sama dengan alamat tersebut di atas.\nDengan ini saya tidak berkeberatan dan sekaligus memberikan izin kepada anak saya untuk {bentuk_izin}."],

            ['slug' => 'legalisir', 'seksi' => 'sekretariat', 'jenis' => 'keterangan', 'kode_surat' => '474', 'mengetahui' => null, 'ikon' => $i['dokumen'],
             'nama' => 'Legalisir Dokumen',
             'ringkas' => 'Pengesahan fotokopi dokumen kependudukan sesuai aslinya.',
             'syarat' => "$u\nDokumen yang akan dilegalisir (scan/fc)\nDokumen asli (dibawa saat pengambilan)",
             'isian' => "nama_dokumen | Nama dokumen (contoh: Kartu Keluarga, Akta kelahiran) | text | wajib\njumlah_lembar | Jumlah lembar fotokopi yang dilegalisir | number | wajib",
             'template' => "Menerangkan bahwa fotokopi {nama_dokumen} sebanyak {jumlah_lembar} lembar atas nama tersebut di atas telah dicocokkan dan sesuai dengan aslinya.\nSurat keterangan ini dipergunakan untuk {keperluan}."],
        ];
    }

    /** Urutan tampil per seksi. */
    public static function urutanSeksi(string $seksi): int
    {
        return ['pemerintahan' => 100, 'pembangunan' => 200, 'kesmas' => 300, 'sekretariat' => 400][$seksi] ?? 900;
    }

    /**
     * Masukkan daftar surat ke database tanpa menimpa data yang sudah ada.
     * Dipanggil oleh migrasi dan DatabaseSeeder; aman dijalankan berkali-kali.
     */
    public static function terapkan(): void
    {
        $kini = date('Y-m-d H:i:s');

        // Layanan lama -> seksi
        foreach (self::SEKSI_LAYANAN_LAMA as $slug => $seksi) {
            DB::table('layanan')->where('slug', $slug)->where(fn ($q) => $q->whereNull('seksi')->orWhere('seksi', ''))
                ->update(['seksi' => $seksi, 'urutan' => self::urutanSeksi($seksi), 'updated_at' => $kini]);
        }

        // Ahli waris -> Surat Pernyataan Ahli Waris dengan syarat khusus (hanya kalau belum diubah admin)
        $ahliWaris = DB::table('layanan')->where('slug', 'ahli-waris')->first();
        if ($ahliWaris && str_replace("\r\n", "\n", trim($ahliWaris->syarat)) === self::SYARAT_AHLI_WARIS_LAMA) {
            DB::table('layanan')->where('id', $ahliWaris->id)->update(self::ahliWaris() + ['updated_at' => $kini]);
        }

        // Domisili usaha -> format surat kelurahan (hanya kalau isian belum diubah admin)
        $du = DB::table('layanan')->where('slug', 'domisili-usaha')->first();
        if ($du && str_replace("\r\n", "\n", trim($du->isian)) === self::ISIAN_DOMISILI_USAHA_LAMA) {
            DB::table('layanan')->where('id', $du->id)->update(self::domisiliUsaha() + ['updated_at' => $kini]);
        }

        // Ijin keramaian -> ikut ditandatangani Danramil & Camat + tanda tangan pemohon (kalau belum diubah admin)
        DB::table('layanan')->where('slug', 'ijin-keramaian')->where('jenis', 'keterangan')->where('mengetahui', 'CAMAT BANGKALAN')
            ->update(['jenis' => 'rekomendasi', 'mengetahui' => self::MENGETAHUI_KERAMAIAN, 'updated_at' => $kini]);

        // Surat baru (dilewati kalau slug sudah ada)
        foreach (self::semua() as $n => $l) {
            DB::table('layanan')->insertOrIgnore($l + [
                'aktif' => 1, 'urutan' => self::urutanSeksi($l['seksi']) + $n + 1, 'created_at' => $kini, 'updated_at' => $kini,
            ]);
        }

        // Layanan buatan admin yang belum punya seksi -> Sekretariat (bisa diubah di menu Jenis layanan)
        DB::table('layanan')->where(fn ($q) => $q->whereNull('seksi')->orWhere('seksi', ''))->update(['seksi' => 'sekretariat']);
    }
}
