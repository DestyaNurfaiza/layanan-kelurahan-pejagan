<?php

namespace App\Exports\Sheets;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DataPengajuanSheet
{
    public static function amanFormula(?string $nilai): string
    {
        $teks = (string) ($nilai ?? '');
        if ($teks === '' || $teks === '-') {
            return $teks === '' ? '-' : $teks;
        }
        $trimmed = ltrim($teks);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $teks;
        }
        return $teks;
    }

    public static function samarkanNik(?string $nik, bool $lengkap = false): string
    {
        $n = preg_replace('/\D/', '', (string) $nik);
        if ($n === '') return '-';
        if ($lengkap || strlen($n) < 10) return $n;
        return substr($n, 0, 6) . str_repeat('*', strlen($n) - 10) . substr($n, -4);
    }

    public static function formatDurasi(?string $mulai, ?string $selesai, string $status): string
    {
        if ($status !== 'selesai' || !$mulai || !$selesai) return '-';
        $t1 = strtotime($mulai);
        $t2 = strtotime($selesai);
        if (!$t1 || !$t2 || $t2 < $t1) return '-';
        $menit = (int) floor(($t2 - $t1) / 60);
        if ($menit < 60) return max(1, $menit) . ' menit';
        $jam = (int) floor($menit / 60);
        if ($jam < 24) {
            $sisaMenit = $menit % 60;
            return $jam . ' jam' . ($sisaMenit > 0 ? ' ' . $sisaMenit . ' menit' : '');
        }
        $hari = (int) floor($jam / 24);
        $sisaJam = $jam % 24;
        return $hari . ' hari' . ($sisaJam > 0 ? ' ' . $sisaJam . ' jam' : '');
    }

    private static function setExcelDate(Worksheet $sheet, string $cell, ?string $tgl): void
    {
        if (!$tgl) {
            $sheet->setCellValue($cell, '-');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            return;
        }
        try {
            $dt = Carbon::parse($tgl, 'Asia/Jakarta');
            $sheet->setCellValue($cell, ExcelDate::PHPToExcel($dt));
            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('DD/MM/YYYY');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } catch (\Throwable) {
            $sheet->setCellValue($cell, '-');
        }
    }

    private static function setExcelTime(Worksheet $sheet, string $cell, ?string $tgl): void
    {
        if (!$tgl) {
            $sheet->setCellValue($cell, '-');
            return;
        }
        try {
            $dt = Carbon::parse($tgl, 'Asia/Jakarta');
            $sheet->setCellValue($cell, ExcelDate::PHPToExcel($dt));
            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('HH:MM');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } catch (\Throwable) {
            $sheet->setCellValue($cell, '-');
        }
    }

    public static function build(Worksheet $sheet, array $rows, array $meta, bool $nikLengkap = false): void
    {
        $sheet->setTitle('Data Pengajuan');

        // Logo jika tersedia
        $logoPath = public_path('assets/img/logo-kop.png');
        if (is_file($logoPath)) {
            try {
                $drawing = new Drawing();
                $drawing->setName('Logo Kelurahan');
                $drawing->setPath($logoPath);
                $drawing->setHeight(52);
                $drawing->setCoordinates('A1');
                $drawing->setWorksheet($sheet);
            } catch (\Throwable) {
                // Abaikan jika GD tidak bisa memuat logo
            }
        }

        // Kop laporan (A1:V3)
        $sheet->mergeCells('A1:V1')->setCellValue('A1', mb_strtoupper((string) kel('kop_baris_1', 'PEMERINTAH KABUPATEN BANGKALAN')));
        $sheet->mergeCells('A2:V2')->setCellValue('A2', mb_strtoupper((string) kel('nama', 'KELURAHAN PEJAGAN')));
        $sheet->mergeCells('A3:V3')->setCellValue('A3', 'LAPORAN PENGAJUAN SURAT');

        $sheet->getStyle('A1:V3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1E3A8A');
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);

        // Informasi laporan
        $sheet->mergeCells('A5:K5')->setCellValue('A5', 'Periode Laporan : ' . ($meta['periode_label'] ?? 'Semua tanggal'));
        $sheet->mergeCells('L5:V5')->setCellValue('L5', 'Tanggal Dibuat : ' . ($meta['dibuat_pada'] ?? '-') . ' WIB');
        $sheet->mergeCells('A6:K6')->setCellValue('A6', 'Dasar Tanggal : ' . ($meta['dasar_label'] ?? 'Tanggal pengajuan'));
        $sheet->mergeCells('L6:V6')->setCellValue('L6', 'Petugas Pembuat : ' . ($meta['petugas'] ?? '-'));
        $sheet->mergeCells('A7:K7')->setCellValue('A7', 'Filter Aktif : ' . ($meta['filter_teks'] ?? '-'));
        $sheet->mergeCells('L7:V7')->setCellValue('L7', 'Total Pengajuan : ' . count($rows));
        $sheet->getStyle('A5:V7')->getFont()->setSize(10);

        $headers = [
            'No', 'Kode Pengajuan', 'Nama Pemohon', 'NIK', 'Alamat', 'RT', 'RW',
            'Jenis Surat', 'Keperluan Surat', 'Sumber Pengajuan', 'Pihak Mengajukan',
            'Tanggal Pengajuan', 'Waktu Pengajuan', 'Tanggal Persetujuan', 'Tanggal Surat',
            'Nomor Surat', 'Tanggal Penandatanganan', 'Tanggal Siap Diambil',
            'Tanggal Penyelesaian', 'Status Pengajuan', 'Durasi Pelayanan', 'Keterangan',
        ];

        $headerRow = 9;
        $colIdx = 1;
        foreach ($headers as $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($col . $headerRow, $h);
            $colIdx++;
        }

        $sheet->getStyle("A{$headerRow}:V{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['ARGB' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['ARGB' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        $rowNum = $headerRow + 1;
        foreach ($rows as $i => $r) {
            $pemohon = json_decode((string) ($r['data_pemohon'] ?? ''), true) ?: [];
            $nama = self::amanFormula($pemohon['nama'] ?? ($r['nama_warga'] ?? '-'));
            $nikRaw = $pemohon['nik'] ?? ($r['nik_warga'] ?? '');
            $nik = self::samarkanNik($nikRaw, $nikLengkap);
            $alamat = self::amanFormula($pemohon['alamat'] ?? ($r['alamat_warga'] ?? '-'));
            $rt = normalisasi_rt_rw($r['rt_pengajuan'] ?? ($pemohon['rt'] ?? ($r['rt_warga'] ?? null))) ?? '-';
            $rw = normalisasi_rt_rw($r['rw_pengajuan'] ?? ($pemohon['rw'] ?? ($r['rw_warga'] ?? null))) ?? '-';
            $sumber = label_sumber_pengajuan($r['sumber_pengajuan'] ?? 'mandiri');
            $pengaju = ($r['sumber_pengajuan'] ?? 'mandiri') === 'mandiri'
                ? $nama
                : self::amanFormula($r['nama_penginput'] ?? $sumber);
            $ket = self::amanFormula($r['catatan'] ?? '-');

            $sheet->setCellValue("A{$rowNum}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowNum}", self::amanFormula($r['kode'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $nama, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowNum}", $nik, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", $alamat, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$rowNum}", $rt, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$rowNum}", $rw, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$rowNum}", self::amanFormula($r['nama_layanan'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("I{$rowNum}", self::amanFormula($r['keperluan'] ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("J{$rowNum}", $sumber, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("K{$rowNum}", $pengaju, DataType::TYPE_STRING);

            self::setExcelDate($sheet, "L{$rowNum}", $r['diajukan_at'] ?? null);
            self::setExcelTime($sheet, "M{$rowNum}", $r['diajukan_at'] ?? null);
            self::setExcelDate($sheet, "N{$rowNum}", $r['disetujui_at'] ?? null);
            self::setExcelDate($sheet, "O{$rowNum}", $r['tanggal_surat'] ?? null);
            $sheet->setCellValueExplicit("P{$rowNum}", self::amanFormula($r['nomor_surat'] ?? '-'), DataType::TYPE_STRING);
            self::setExcelDate($sheet, "Q{$rowNum}", $r['ditandatangani_at'] ?? null);
            self::setExcelDate($sheet, "R{$rowNum}", $r['siap_diambil_at'] ?? null);
            self::setExcelDate($sheet, "S{$rowNum}", $r['selesai_at'] ?? null);
            $sheet->setCellValueExplicit("T{$rowNum}", label_status((string) ($r['status'] ?? '')), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("U{$rowNum}", self::formatDurasi($r['diajukan_at'] ?? null, $r['selesai_at'] ?? null, (string) ($r['status'] ?? '')), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("V{$rowNum}", $ket, DataType::TYPE_STRING);

            $rowNum++;
        }

        $lastRow = max($headerRow, $rowNum - 1);
        $sheet->getStyle("A{$headerRow}:V{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['ARGB' => 'FFCBD5E1']],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
        ]);
        $sheet->getStyle("E{$headerRow}:E{$lastRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("H{$headerRow}:I{$lastRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("V{$headerRow}:V{$lastRow}")->getAlignment()->setWrapText(true);

        // Lebar kolom proporsional
        $widths = [
            'A' => 6, 'B' => 16, 'C' => 24, 'D' => 19, 'E' => 28, 'F' => 7, 'G' => 7,
            'H' => 28, 'I' => 28, 'J' => 17, 'K' => 22, 'L' => 16, 'M' => 13,
            'N' => 16, 'O' => 15, 'P' => 24, 'Q' => 18, 'R' => 16, 'S' => 16,
            'T' => 17, 'U' => 18, 'V' => 28,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $sheet->freezePane('A10');
        $sheet->setAutoFilter("A{$headerRow}:V{$lastRow}");

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
        $sheet->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);
    }
}
