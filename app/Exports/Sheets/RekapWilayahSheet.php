<?php

namespace App\Exports\Sheets;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapWilayahSheet
{
    public static function build(Worksheet $sheet, array $rows, array $rentang): void
    {
        $sheet->setTitle('Rekap Wilayah');

        $sheet->mergeCells('A1:K1')->setCellValue('A1', 'REKAPITULASI PENGAJUAN PER WILAYAH RT / RW - ' . mb_strtoupper((string) kel('nama', 'KELURAHAN PEJAGAN')));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF1E3A8A');
        $sheet->mergeCells('A2:K2')->setCellValue('A2', 'Periode: ' . ($rentang['label'] ?? 'Semua tanggal'));
        $sheet->getStyle('A2')->getFont()->setSize(10);

        $headerRow = 4;
        $headers = [
            'No', 'RW', 'RT', 'Pemohon Unik', 'Total Pengajuan',
            'Mandiri', 'Melalui RT', 'Melalui RW', 'Selesai', 'Dalam Proses', 'Ditolak',
        ];
        $sheet->fromArray($headers, null, "A{$headerRow}");
        $sheet->getStyle("A{$headerRow}:K{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['ARGB' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['ARGB' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        $wilayah = [];
        foreach ($rows as $r) {
            $pemohon = json_decode((string) ($r['data_pemohon'] ?? ''), true) ?: [];
            $rw = normalisasi_rt_rw($r['rw_pengajuan'] ?? ($pemohon['rw'] ?? ($r['rw_warga'] ?? null))) ?? '-';
            $rt = normalisasi_rt_rw($r['rt_pengajuan'] ?? ($pemohon['rt'] ?? ($r['rt_warga'] ?? null))) ?? '-';
            $key = $rw . '|' . $rt;

            if (!isset($wilayah[$key])) {
                $wilayah[$key] = [
                    'rw' => $rw, 'rt' => $rt, 'users' => [], 'total' => 0,
                    'mandiri' => 0, 'rt_src' => 0, 'rw_src' => 0,
                    'selesai' => 0, 'proses' => 0, 'ditolak' => 0,
                ];
            }
            $wilayah[$key]['users'][(int) $r['user_id']] = true;
            $wilayah[$key]['total']++;
            $src = $r['sumber_pengajuan'] ?? 'mandiri';
            if ($src === 'rt') $wilayah[$key]['rt_src']++;
            elseif ($src === 'rw') $wilayah[$key]['rw_src']++;
            else $wilayah[$key]['mandiri']++;

            if (($r['status'] ?? '') === 'selesai') $wilayah[$key]['selesai']++;
            elseif (($r['status'] ?? '') === 'ditolak') $wilayah[$key]['ditolak']++;
            else $wilayah[$key]['proses']++;
        }

        ksort($wilayah);

        $rowNum = $headerRow + 1;
        $no = 1;
        $totUnik = [];
        $tot = ['total' => 0, 'mandiri' => 0, 'rt_src' => 0, 'rw_src' => 0, 'selesai' => 0, 'proses' => 0, 'ditolak' => 0];

        foreach ($wilayah as $w) {
            $unik = count($w['users']);
            foreach ($w['users'] as $uid => $_) $totUnik[$uid] = true;
            $tot['total'] += $w['total'];
            $tot['mandiri'] += $w['mandiri'];
            $tot['rt_src'] += $w['rt_src'];
            $tot['rw_src'] += $w['rw_src'];
            $tot['selesai'] += $w['selesai'];
            $tot['proses'] += $w['proses'];
            $tot['ditolak'] += $w['ditolak'];

            $sheet->setCellValue("A{$rowNum}", $no++);
            $sheet->setCellValueExplicit("B{$rowNum}", $w['rw'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $w['rt'], DataType::TYPE_STRING);
            $sheet->setCellValue("D{$rowNum}", $unik);
            $sheet->setCellValue("E{$rowNum}", $w['total']);
            $sheet->setCellValue("F{$rowNum}", $w['mandiri']);
            $sheet->setCellValue("G{$rowNum}", $w['rt_src']);
            $sheet->setCellValue("H{$rowNum}", $w['rw_src']);
            $sheet->setCellValue("I{$rowNum}", $w['selesai']);
            $sheet->setCellValue("J{$rowNum}", $w['proses']);
            $sheet->setCellValue("K{$rowNum}", $w['ditolak']);
            $rowNum++;
        }

        // Baris Total
        $sheet->setCellValue("A{$rowNum}", '')->setCellValue("B{$rowNum}", 'TOTAL')->setCellValue("C{$rowNum}", '');
        $sheet->setCellValue("D{$rowNum}", count($totUnik));
        $sheet->setCellValue("E{$rowNum}", $tot['total']);
        $sheet->setCellValue("F{$rowNum}", $tot['mandiri']);
        $sheet->setCellValue("G{$rowNum}", $tot['rt_src']);
        $sheet->setCellValue("H{$rowNum}", $tot['rw_src']);
        $sheet->setCellValue("I{$rowNum}", $tot['selesai']);
        $sheet->setCellValue("J{$rowNum}", $tot['proses']);
        $sheet->setCellValue("K{$rowNum}", $tot['ditolak']);
        $sheet->getStyle("A{$rowNum}:K{$rowNum}")->getFont()->setBold(true);

        $sheet->getStyle("A{$headerRow}:K{$rowNum}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['ARGB' => 'FFCBD5E1']]],
        ]);
        $sheet->freezePane('A5');

        foreach (['A' => 6, 'B' => 10, 'C' => 10, 'D' => 15, 'E' => 16, 'F' => 12, 'G' => 12, 'H' => 12, 'I' => 12, 'J' => 14, 'K' => 12] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
    }
}
