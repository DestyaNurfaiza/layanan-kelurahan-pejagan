<?php

namespace App\Exports;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;

class LaporanPengajuanWordExport
{
    public function __construct(
        protected array $rows,
        protected array $stats,
        protected array $rekap,
        protected array $rentang,
        protected array $meta
    ) {}

    public function buildDocument(): PhpWord
    {
        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);
        $phpWord->setDefaultParagraphStyle([
            'spaceAfter' => 100,
            'lineHeight' => 1.15,
        ]);

        $fontBody   = ['name' => 'Times New Roman', 'size' => 12];
        $fontBold   = ['name' => 'Times New Roman', 'size' => 12, 'bold' => true];
        $fontJudul  = ['name' => 'Times New Roman', 'size' => 14, 'bold' => true];
        $fontSub    = ['name' => 'Times New Roman', 'size' => 12, 'bold' => true];
        $fontTbl    = ['name' => 'Times New Roman', 'size' => 10];
        $fontTblB   = ['name' => 'Times New Roman', 'size' => 10, 'bold' => true];
        $fontTblHdr = ['name' => 'Times New Roman', 'size' => 10, 'bold' => true, 'color' => 'FFFFFF'];
        $fontLamp   = ['name' => 'Times New Roman', 'size' => 9];
        $fontLampH  = ['name' => 'Times New Roman', 'size' => 9, 'bold' => true, 'color' => 'FFFFFF'];

        $cellHdrStyle = ['bgColor' => '1E3A8A', 'valign' => 'center'];
        $cellTotStyle = ['bgColor' => 'F1F5F9', 'valign' => 'center'];
        $cellStyle    = ['valign' => 'center'];

        $tblBorderStyle = [
            'borderSize'  => 6,
            'borderColor' => 'CBD5E1',
            'cellMargin'  => 70,
            'alignment'   => JcTable::CENTER,
            'unit'        => TblWidth::TWIP,
        ];

        // =================================================================
        // SECTION 1: PORTRAIT (A4, kiri 3 cm, kanan/atas/bawah 2.5 cm)
        // =================================================================
        $section = $phpWord->addSection([
            'paperSize'    => 'A4',
            'orientation'  => 'portrait',
            'marginLeft'   => 1701, // 3.0 cm
            'marginRight'  => 1417, // 2.5 cm
            'marginTop'    => 1417, // 2.5 cm
            'marginBottom' => 1417, // 2.5 cm
        ]);

        $footer = $section->addFooter();
        $footer->addPreserveText('Halaman {PAGE} dari {NUMPAGES}', ['name' => 'Times New Roman', 'size' => 9, 'color' => '64748B'], ['alignment' => Jc::RIGHT]);

        // A. Kop Laporan
        $kopTable = $section->addTable([
            'borderSize'  => 0,
            'borderColor' => 'FFFFFF',
            'cellMargin'  => 40,
            'unit'        => TblWidth::TWIP,
        ]);
        $kopRow = $kopTable->addRow();
        $logoPath = public_path('assets/img/logo-kop.png');
        $cLogo = $kopRow->addCell(1400, ['valign' => 'center', 'borderBottomSize' => 18, 'borderBottomColor' => '000000']);
        if (is_file($logoPath)) {
            $cLogo->addImage($logoPath, ['width' => 54, 'alignment' => Jc::CENTER]);
        }
        $cTeks = $kopRow->addCell(7400, ['valign' => 'center', 'borderBottomSize' => 18, 'borderBottomColor' => '000000']);
        $cTeks->addText(mb_strtoupper((string) kel('kop_baris_1', 'PEMERINTAH KABUPATEN BANGKALAN')), ['name' => 'Times New Roman', 'size' => 12, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $cTeks->addText(mb_strtoupper((string) kel('kop_baris_2', 'KECAMATAN BANGKALAN')), ['name' => 'Times New Roman', 'size' => 12, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $cTeks->addText(mb_strtoupper((string) kel('nama', 'KELURAHAN PEJAGAN')), ['name' => 'Times New Roman', 'size' => 14, 'bold' => true], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $alamatKop = trim((string) kel('kop_alamat', (string) kel('alamat', '')));
        $telpKop = kel('telepon') ? ' Telp. ' . kel('telepon') : '';
        $cTeks->addText($alamatKop . $telpKop . ' ' . kel('kop_kota', ''), ['name' => 'Times New Roman', 'size' => 9.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 40]);

        $section->addTextBreak(1);

        // B. Judul Laporan
        $section->addText('LAPORAN PELAYANAN ADMINISTRASI DAN PENGAJUAN SURAT', $fontJudul, ['alignment' => Jc::CENTER, 'spaceAfter' => 40]);
        $section->addText('Periode: ' . ($this->rentang['label'] ?? 'Semua tanggal'), $fontSub, ['alignment' => Jc::CENTER, 'spaceAfter' => 180]);

        // C. Informasi Laporan
        $infoTable = $section->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'cellMargin' => 35, 'unit' => TblWidth::TWIP]);
        foreach ([
            ['Periode Laporan', $this->meta['periode_label'] ?? 'Semua tanggal'],
            ['Dasar Filter Tanggal', $this->meta['dasar_label'] ?? 'Tanggal pengajuan'],
            ['Jenis Layanan', $this->meta['layanan_label'] ?? 'Semua layanan'],
            ['Status Pengajuan', $this->meta['status_label'] ?? 'Semua status'],
            ['Sumber Pengajuan', $this->meta['sumber_label'] ?? 'Semua sumber'],
            ['Wilayah RT/RW', $this->meta['wilayah_label'] ?? 'Semua wilayah'],
            ['Tanggal Pembuatan Laporan', ($this->meta['dibuat_pada'] ?? '-') . ' WIB'],
            ['Petugas Pembuat Laporan', $this->meta['petugas'] ?? '-'],
        ] as [$k, $v]) {
            $r = $infoTable->addRow(null, ['cantSplit' => true]);
            $r->addCell(2800)->addText($k, $fontTblB, ['spaceAfter' => 20]);
            $r->addCell(300)->addText(':', $fontTbl, ['spaceAfter' => 20]);
            $r->addCell(5700)->addText((string) $v, $fontTbl, ['spaceAfter' => 20]);
        }

        $section->addTextBreak(1);

        // D. Pendahuluan
        $section->addText('1. Pendahuluan', $fontSub, ['keepNext' => true]);
        $wilayahNarasi = ($this->meta['wilayah_label'] ?? 'Semua wilayah') === 'Semua wilayah'
            ? 'seluruh wilayah ' . kel('nama', 'Kelurahan Pejagan')
            : 'wilayah ' . $this->meta['wilayah_label'] . ' ' . kel('nama', 'Kelurahan Pejagan');
        $section->addText(
            'Laporan ini disusun sebagai bentuk dokumentasi dan rekapitulasi pelayanan administrasi masyarakat di '
            . $wilayahNarasi . ' selama periode ' . ($this->rentang['label'] ?? 'Semua tanggal')
            . '. Laporan ini memuat informasi pengajuan surat, status penyelesaian, jenis pelayanan, sumber pengajuan, serta distribusi pelayanan berdasarkan wilayah RT dan RW.',
            $fontBody,
            ['alignment' => Jc::BOTH]
        );

        // E. Ringkasan Pelayanan
        $section->addText('2. Ringkasan Pelayanan', $fontSub, ['keepNext' => true, 'spaceBefore' => 140]);
        $tRingkas = $section->addTable($tblBorderStyle);
        $hr = $tRingkas->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $hr->addCell(900, $cellHdrStyle)->addText('No', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(6100, $cellHdrStyle)->addText('Keterangan', $fontTblHdr, ['spaceAfter' => 20]);
        $hr->addCell(1800, $cellHdrStyle)->addText('Jumlah', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        foreach ([
            ['1', 'Total pengajuan', (string) $this->stats['total']],
            ['2', 'Jumlah pemohon unik', (string) $this->stats['pemohon_unik']],
            ['3', 'Menunggu pemeriksaan', (string) $this->stats['diajukan']],
            ['4', 'Dalam pemeriksaan', (string) $this->stats['diperiksa']],
            ['5', 'Memerlukan perbaikan', (string) $this->stats['perbaikan']],
            ['6', 'Menunggu tanda tangan', (string) $this->stats['menunggu_ttd']],
            ['7', 'Siap diambil', (string) $this->stats['siap_diambil']],
            ['8', 'Selesai', (string) $this->stats['selesai']],
            ['9', 'Ditolak', (string) $this->stats['ditolak']],
            ['10', 'Rata-rata durasi penyelesaian pelayanan', $this->rekap['rata_durasi'] ?? '-'],
        ] as [$no, $ket, $jml]) {
            $rw = $tRingkas->addRow(null, ['cantSplit' => true]);
            $rw->addCell(900, $cellStyle)->addText($no, $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(6100, $cellStyle)->addText($ket, $fontTbl, ['spaceAfter' => 20]);
            $rw->addCell(1800, $cellStyle)->addText($jml, $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }

        // F. Rekapitulasi Berdasarkan Jenis Surat
        $section->addText('3. Rekapitulasi Berdasarkan Jenis Surat', $fontSub, ['keepNext' => true, 'spaceBefore' => 160]);
        $tLayanan = $section->addTable($tblBorderStyle);
        $hr = $tLayanan->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $hr->addCell(700, $cellHdrStyle)->addText('No', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(3900, $cellHdrStyle)->addText('Jenis Surat', $fontTblHdr, ['spaceAfter' => 20]);
        $hr->addCell(1100, $cellHdrStyle)->addText('Jumlah', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1000, $cellHdrStyle)->addText('Selesai', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1100, $cellHdrStyle)->addText('Proses', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1000, $cellHdrStyle)->addText('Ditolak', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        $no = 1;
        $dalamProses = $this->stats['diajukan'] + $this->stats['diperiksa'] + $this->stats['perbaikan'] + $this->stats['menunggu_ttd'] + $this->stats['siap_diambil'];
        foreach ($this->rekap['per_layanan'] as $nm => $d) {
            $rw = $tLayanan->addRow(null, ['cantSplit' => true]);
            $rw->addCell(700, $cellStyle)->addText((string) $no++, $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(3900, $cellStyle)->addText($nm, $fontTbl, ['spaceAfter' => 20]);
            $rw->addCell(1100, $cellStyle)->addText((string) $d['total'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1000, $cellStyle)->addText((string) $d['selesai'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1100, $cellStyle)->addText((string) $d['proses'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1000, $cellStyle)->addText((string) $d['ditolak'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }
        $tr = $tLayanan->addRow(null, ['cantSplit' => true]);
        $tr->addCell(700, $cellTotStyle)->addText('', $fontTblB, ['spaceAfter' => 20]);
        $tr->addCell(3900, $cellTotStyle)->addText('Total', $fontTblB, ['spaceAfter' => 20]);
        $tr->addCell(1100, $cellTotStyle)->addText((string) $this->stats['total'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1000, $cellTotStyle)->addText((string) $this->stats['selesai'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1100, $cellTotStyle)->addText((string) $dalamProses, $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1000, $cellTotStyle)->addText((string) $this->stats['ditolak'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        // G. Rekapitulasi Berdasarkan Sumber Pengajuan
        $section->addText('4. Rekapitulasi Berdasarkan Sumber Pengajuan', $fontSub, ['keepNext' => true, 'spaceBefore' => 160]);
        $tSumber = $section->addTable($tblBorderStyle);
        $hr = $tSumber->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $hr->addCell(900, $cellHdrStyle)->addText('No', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(4500, $cellHdrStyle)->addText('Sumber Pengajuan', $fontTblHdr, ['spaceAfter' => 20]);
        $hr->addCell(1700, $cellHdrStyle)->addText('Jumlah', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1700, $cellHdrStyle)->addText('Persentase', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        $totAll = max(1, $this->stats['total']);
        foreach ([
            ['1', 'Mandiri', $this->stats['sumber_mandiri']],
            ['2', 'Melalui Ketua RT', $this->stats['sumber_rt']],
            ['3', 'Melalui Ketua RW', $this->stats['sumber_rw']],
        ] as [$n, $lbl, $jml]) {
            $pct = $this->stats['total'] > 0 ? number_format(($jml / $totAll) * 100, 1, ',', '.') . '%' : '0,0%';
            $rw = $tSumber->addRow(null, ['cantSplit' => true]);
            $rw->addCell(900, $cellStyle)->addText($n, $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(4500, $cellStyle)->addText($lbl, $fontTbl, ['spaceAfter' => 20]);
            $rw->addCell(1700, $cellStyle)->addText((string) $jml, $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1700, $cellStyle)->addText($pct, $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }
        $tr = $tSumber->addRow(null, ['cantSplit' => true]);
        $tr->addCell(900, $cellTotStyle)->addText('', $fontTblB, ['spaceAfter' => 20]);
        $tr->addCell(4500, $cellTotStyle)->addText('Total', $fontTblB, ['spaceAfter' => 20]);
        $tr->addCell(1700, $cellTotStyle)->addText((string) $this->stats['total'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1700, $cellTotStyle)->addText($this->stats['total'] > 0 ? '100,0%' : '0,0%', $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        // H. Rekapitulasi Berdasarkan Wilayah
        $section->addText('5. Rekapitulasi Berdasarkan Wilayah RT/RW', $fontSub, ['keepNext' => true, 'spaceBefore' => 160]);
        $tWil = $section->addTable($tblBorderStyle);
        $hr = $tWil->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $hr->addCell(700, $cellHdrStyle)->addText('No', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1000, $cellHdrStyle)->addText('RW', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1000, $cellHdrStyle)->addText('RT', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1300, $cellHdrStyle)->addText('Pemohon Unik', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1200, $cellHdrStyle)->addText('Total', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1200, $cellHdrStyle)->addText('Selesai', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1200, $cellHdrStyle)->addText('Proses', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1200, $cellHdrStyle)->addText('Ditolak', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        $no = 1;
        foreach ($this->rekap['per_wilayah'] as $w) {
            $rw = $tWil->addRow(null, ['cantSplit' => true]);
            $rw->addCell(700, $cellStyle)->addText((string) $no++, $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1000, $cellStyle)->addText($w['rw'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1000, $cellStyle)->addText($w['rt'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1300, $cellStyle)->addText((string) count($w['users']), $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1200, $cellStyle)->addText((string) $w['total'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1200, $cellStyle)->addText((string) $w['selesai'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1200, $cellStyle)->addText((string) $w['proses'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1200, $cellStyle)->addText((string) $w['ditolak'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }
        $tr = $tWil->addRow(null, ['cantSplit' => true]);
        $tr->addCell(700, $cellTotStyle)->addText('', $fontTblB, ['spaceAfter' => 20]);
        $tr->addCell(1000, $cellTotStyle)->addText('TOTAL', $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1000, $cellTotStyle)->addText('-', $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1300, $cellTotStyle)->addText((string) $this->stats['pemohon_unik'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1200, $cellTotStyle)->addText((string) $this->stats['total'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1200, $cellTotStyle)->addText((string) $this->stats['selesai'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1200, $cellTotStyle)->addText((string) $dalamProses, $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1200, $cellTotStyle)->addText((string) $this->stats['ditolak'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        // I. Rekapitulasi Berdasarkan Waktu
        $labelWaktu = !empty($this->rekap['pakai_bulanan']) ? 'Bulan' : 'Tanggal';
        $section->addText('6. Rekapitulasi Berdasarkan Waktu (' . ($labelWaktu === 'Bulan' ? 'Bulanan' : 'Harian') . ')', $fontSub, ['keepNext' => true, 'spaceBefore' => 160]);
        $tWkt = $section->addTable($tblBorderStyle);
        $hr = $tWkt->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $hr->addCell(3400, $cellHdrStyle)->addText($labelWaktu, $fontTblHdr, ['spaceAfter' => 20]);
        $hr->addCell(1800, $cellHdrStyle)->addText('Jumlah Pengajuan', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1800, $cellHdrStyle)->addText('Selesai', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $hr->addCell(1800, $cellHdrStyle)->addText('Ditolak', $fontTblHdr, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        foreach ($this->rekap['per_waktu'] as $k => $v) {
            $rw = $tWkt->addRow(null, ['cantSplit' => true]);
            $rw->addCell(3400, $cellStyle)->addText($k, $fontTbl, ['spaceAfter' => 20]);
            $rw->addCell(1800, $cellStyle)->addText((string) $v['total'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1800, $cellStyle)->addText((string) $v['selesai'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
            $rw->addCell(1800, $cellStyle)->addText((string) $v['ditolak'], $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }
        $tr = $tWkt->addRow(null, ['cantSplit' => true]);
        $tr->addCell(3400, $cellTotStyle)->addText('Total', $fontTblB, ['spaceAfter' => 20]);
        $tr->addCell(1800, $cellTotStyle)->addText((string) $this->stats['total'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1800, $cellTotStyle)->addText((string) $this->stats['selesai'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $tr->addCell(1800, $cellTotStyle)->addText((string) $this->stats['ditolak'], $fontTblB, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);

        // J. Kesimpulan Laporan
        $section->addText('7. Kesimpulan Laporan', $fontSub, ['keepNext' => true, 'spaceBefore' => 160]);
        $persenSelesai = $this->stats['total'] > 0
            ? number_format(($this->stats['selesai'] / $totAll) * 100, 1, ',', '.')
            : '0,0';
        $section->addText(
            'Berdasarkan hasil rekapitulasi pelayanan administrasi selama periode ' . ($this->rentang['label'] ?? 'Semua tanggal')
            . ', terdapat ' . $this->stats['total'] . ' pengajuan surat dari ' . $this->stats['pemohon_unik']
            . ' pemohon. Sebanyak ' . $this->stats['selesai'] . ' pengajuan telah selesai, ' . $dalamProses
            . ' masih dalam proses, dan ' . $this->stats['ditolak'] . ' pengajuan ditolak. Persentase penyelesaian pengajuan pada kumpulan data laporan tersebut adalah '
            . $persenSelesai . '%.',
            $fontBody,
            ['alignment' => Jc::BOTH]
        );

        // K. Pengesahan Laporan (sisi kanan, tidak terpotong halaman)
        $section->addTextBreak(1);
        $lurah = pejabat_lurah();
        $tTtd = $section->addTable(['borderSize' => 0, 'borderColor' => 'FFFFFF', 'unit' => TblWidth::TWIP]);
        $rTtd = $tTtd->addRow(null, ['cantSplit' => true]);
        $rTtd->addCell(4600)->addText('', $fontBody);
        $cTtd = $rTtd->addCell(4200);
        $cTtd->addText(kel('kota_surat', 'Bangkalan') . ', ' . tanggal_indo(date('Y-m-d')), $fontBody, ['spaceAfter' => 20]);
        $cTtd->addText('Mengetahui,', $fontBody, ['spaceAfter' => 20]);
        $cTtd->addText($lurah['jabatan'] . ' ' . nama_pendek(), $fontBody, ['spaceAfter' => 600]);
        $cTtd->addText($lurah['nama'], ['name' => 'Times New Roman', 'size' => 12, 'bold' => true, 'underline' => 'single'], ['spaceAfter' => 20]);
        if (!empty($lurah['nip'])) {
            $cTtd->addText('NIP. ' . $lurah['nip'], $fontBody, ['spaceAfter' => 20]);
        }

        // =================================================================
        // SECTION 2: LANDSCAPE (Lampiran Daftar Pengajuan Surat)
        // =================================================================
        $secLamp = $phpWord->addSection([
            'paperSize'    => 'A4',
            'orientation'  => 'landscape',
            'marginLeft'   => 1134, // 2.0 cm
            'marginRight'  => 1134,
            'marginTop'    => 1134,
            'marginBottom' => 1134,
        ]);

        $footerLamp = $secLamp->addFooter();
        $footerLamp->addPreserveText('Halaman {PAGE} dari {NUMPAGES}', ['name' => 'Times New Roman', 'size' => 9, 'color' => '64748B'], ['alignment' => Jc::RIGHT]);

        $secLamp->addText('LAMPIRAN DAFTAR PENGAJUAN SURAT', $fontJudul, ['alignment' => Jc::CENTER, 'spaceAfter' => 40]);
        $secLamp->addText('Periode: ' . ($this->rentang['label'] ?? 'Semua tanggal'), $fontTbl, ['alignment' => Jc::CENTER, 'spaceAfter' => 140]);

        $tLamp = $secLamp->addTable($tblBorderStyle);
        $cols = [
            ['No', 500],
            ['Kode', 1200],
            ['Nama Pemohon', 1650],
            ['RT/RW', 850],
            ['Jenis Surat', 1950],
            ['Sumber', 1050],
            ['Tgl Ajuan', 1100],
            ['Tgl Setuju', 1100],
            ['Tgl Surat', 1100],
            ['Nomor Surat', 1700],
            ['Tgl Selesai', 1100],
            ['Status', 1250],
        ];
        $hrLamp = $tLamp->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($cols as [$judulCol, $w]) {
            $hrLamp->addCell($w, $cellHdrStyle)->addText($judulCol, $fontLampH, ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        }

        foreach ($this->rows as $i => $r) {
            $pemohon = json_decode((string) ($r['data_pemohon'] ?? ''), true) ?: [];
            $nama = $pemohon['nama'] ?? ($r['nama_warga'] ?? '-');
            $rt = normalisasi_rt_rw($r['rt_pengajuan'] ?? ($pemohon['rt'] ?? ($r['rt_warga'] ?? null))) ?? '-';
            $rw = normalisasi_rt_rw($r['rw_pengajuan'] ?? ($pemohon['rw'] ?? ($r['rw_warga'] ?? null))) ?? '-';
            $tglAjuan   = !empty($r['diajukan_at']) ? tanggal_indo($r['diajukan_at']) : '-';
            $tglSetuju  = !empty($r['disetujui_at']) ? tanggal_indo($r['disetujui_at']) : '-';
            $tglSurat   = !empty($r['tanggal_surat']) ? tanggal_indo($r['tanggal_surat']) : '-';
            $tglSelesai = !empty($r['selesai_at']) ? tanggal_indo($r['selesai_at']) : '-';

            $rowCells = [
                [(string) ($i + 1), Jc::CENTER],
                [$r['kode'] ?? '-', Jc::LEFT],
                [$nama, Jc::LEFT],
                [$rt . '/' . $rw, Jc::CENTER],
                [$r['nama_layanan'] ?? '-', Jc::LEFT],
                [label_sumber_pengajuan($r['sumber_pengajuan'] ?? 'mandiri'), Jc::CENTER],
                [$tglAjuan, Jc::CENTER],
                [$tglSetuju, Jc::CENTER],
                [$tglSurat, Jc::CENTER],
                [$r['nomor_surat'] ?: '-', Jc::LEFT],
                [$tglSelesai, Jc::CENTER],
                [label_status((string) ($r['status'] ?? '')), Jc::CENTER],
            ];

            $rowDoc = $tLamp->addRow(null, ['cantSplit' => true]);
            foreach ($rowCells as $idx => [$val, $align]) {
                $rowDoc->addCell($cols[$idx][1], $cellStyle)->addText((string) $val, $fontLamp, ['alignment' => $align, 'spaceAfter' => 20]);
            }
        }

        return $phpWord;
    }

    public function saveToTempFile(): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx_') . '.docx';
        $writer = IOFactory::createWriter($this->buildDocument(), 'Word2007');
        $writer->save($tmp);
        return $tmp;
    }
}
