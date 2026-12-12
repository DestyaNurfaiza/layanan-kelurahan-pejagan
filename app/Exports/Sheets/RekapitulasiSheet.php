<?php

namespace App\Exports\Sheets;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapitulasiSheet
{
    private static function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['ARGB' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['ARGB' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private static function styleTable(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['ARGB' => 'FFCBD5E1']]],
        ]);
    }

    public static function build(Worksheet $sheet, array $rows, array $stats, array $rentang): void
    {
        $sheet->setTitle('Rekapitulasi');

        $sheet->mergeCells('A1:F1')->setCellValue('A1', 'REKAPITULASI LAPORAN PENGAJUAN SURAT - ' . mb_strtoupper((string) kel('nama', 'KELURAHAN PEJAGAN')));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF1E3A8A');
        $sheet->mergeCells('A2:F2')->setCellValue('A2', 'Periode: ' . ($rentang['label'] ?? 'Semua tanggal'));
        $sheet->getStyle('A2')->getFont()->setSize(10);

        $row = 4;

        // A. Ringkasan Umum
        $sheet->setCellValue("A{$row}", 'A. Ringkasan Umum');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;
        $dalamProses = $stats['diajukan'] + $stats['diperiksa'] + $stats['perbaikan'] + $stats['menunggu_ttd'] + $stats['siap_diambil'];

        // Rata-rata durasi pelayanan selesai (dalam menit)
        $durasiMenit = [];
        foreach ($rows as $r) {
            if (($r['status'] ?? '') === 'selesai' && !empty($r['diajukan_at']) && !empty($r['selesai_at'])) {
                $t1 = strtotime($r['diajukan_at']);
                $t2 = strtotime($r['selesai_at']);
                if ($t1 && $t2 && $t2 >= $t1) {
                    $durasiMenit[] = ($t2 - $t1) / 60;
                }
            }
        }
        $rataDurasi = '-';
        if ($durasiMenit !== []) {
            $avg = (int) round(array_sum($durasiMenit) / count($durasiMenit));
            $rataDurasi = $avg < 60
                ? max(1, $avg) . ' menit'
                : ((int) floor($avg / 60) < 24
                    ? (int) floor($avg / 60) . ' jam ' . ($avg % 60) . ' menit'
                    : (int) floor($avg / 1440) . ' hari ' . (int) floor(($avg % 1440) / 60) . ' jam');
        }

        $umumStart = $row;
        $sheet->setCellValue("A{$row}", 'Indikator')->setCellValue("B{$row}", 'Nilai');
        self::styleHeader($sheet, "A{$row}:B{$row}");
        $row++;
        foreach ([
            ['Total pengajuan', $stats['total']],
            ['Total pemohon unik', $stats['pemohon_unik']],
            ['Total pengajuan selesai', $stats['selesai']],
            ['Total pengajuan dalam proses', $dalamProses],
            ['Total pengajuan ditolak', $stats['ditolak']],
            ['Rata-rata durasi pelayanan selesai', $rataDurasi],
        ] as [$lbl, $val]) {
            $sheet->setCellValue("A{$row}", $lbl)->setCellValue("B{$row}", $val);
            $row++;
        }
        self::styleTable($sheet, "A{$umumStart}:B" . ($row - 1));
        $row += 2;

        // B. Rekap Berdasarkan Jenis Surat
        $sheet->setCellValue("A{$row}", 'B. Rekap Berdasarkan Jenis Surat');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;
        $bStart = $row;
        $sheet->fromArray(['No', 'Jenis Surat', 'Total', 'Selesai', 'Dalam Proses', 'Ditolak'], null, "A{$row}");
        self::styleHeader($sheet, "A{$row}:F{$row}");
        $row++;

        $perLayanan = [];
        foreach ($rows as $r) {
            $nm = $r['nama_layanan'] ?? '-';
            if (!isset($perLayanan[$nm])) {
                $perLayanan[$nm] = ['total' => 0, 'selesai' => 0, 'proses' => 0, 'ditolak' => 0];
            }
            $perLayanan[$nm]['total']++;
            if (($r['status'] ?? '') === 'selesai') $perLayanan[$nm]['selesai']++;
            elseif (($r['status'] ?? '') === 'ditolak') $perLayanan[$nm]['ditolak']++;
            else $perLayanan[$nm]['proses']++;
        }
        $no = 1;
        foreach ($perLayanan as $nm => $d) {
            $sheet->fromArray([$no++, $nm, $d['total'], $d['selesai'], $d['proses'], $d['ditolak']], null, "A{$row}");
            $row++;
        }
        $sheet->fromArray(['', 'Total', $stats['total'], $stats['selesai'], $dalamProses, $stats['ditolak']], null, "A{$row}");
        $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
        $row++;
        self::styleTable($sheet, "A{$bStart}:F" . ($row - 1));
        $row += 2;

        // C. Rekap Berdasarkan Status
        $sheet->setCellValue("A{$row}", 'C. Rekap Berdasarkan Status');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;
        $cStart = $row;
        $sheet->fromArray(['Status Pengajuan', 'Jumlah', 'Persentase'], null, "A{$row}");
        self::styleHeader($sheet, "A{$row}:C{$row}");
        $row++;
        $totalAll = max(1, $stats['total']);
        foreach (STATUS_PENGAJUAN as $k => [$lbl, $_]) {
            $jml = (int) ($stats[$k] ?? 0);
            $sheet->setCellValue("A{$row}", $lbl)->setCellValue("B{$row}", $jml)->setCellValue("C{$row}", $stats['total'] > 0 ? $jml / $totalAll : 0);
            $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('0.0%');
            $row++;
        }
        $sheet->setCellValue("A{$row}", 'Total')->setCellValue("B{$row}", $stats['total'])->setCellValue("C{$row}", $stats['total'] > 0 ? 1 : 0);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
        $row++;
        self::styleTable($sheet, "A{$cStart}:C" . ($row - 1));
        $row += 2;

        // D. Rekap Berdasarkan Sumber Pengajuan
        $sheet->setCellValue("A{$row}", 'D. Rekap Berdasarkan Sumber Pengajuan');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;
        $dStart = $row;
        $sheet->fromArray(['Sumber Pengajuan', 'Jumlah', 'Persentase'], null, "A{$row}");
        self::styleHeader($sheet, "A{$row}:C{$row}");
        $row++;
        foreach ([
            ['Mandiri', $stats['sumber_mandiri']],
            ['Melalui Ketua RT', $stats['sumber_rt']],
            ['Melalui Ketua RW', $stats['sumber_rw']],
        ] as [$lbl, $jml]) {
            $sheet->setCellValue("A{$row}", $lbl)->setCellValue("B{$row}", $jml)->setCellValue("C{$row}", $stats['total'] > 0 ? $jml / $totalAll : 0);
            $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('0.0%');
            $row++;
        }
        $sheet->setCellValue("A{$row}", 'Total')->setCellValue("B{$row}", $stats['total'])->setCellValue("C{$row}", $stats['total'] > 0 ? 1 : 0);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
        $row++;
        self::styleTable($sheet, "A{$dStart}:C" . ($row - 1));
        $row += 2;

        // E. Rekap Berdasarkan Waktu (harian untuk periode <= 45 hari, bulanan untuk periode panjang)
        $pakaiBulanan = empty($rentang['aktif']) || (($rentang['days'] ?? 365) > 45);
        $sheet->setCellValue("A{$row}", 'E. Rekap Berdasarkan Waktu (' . ($pakaiBulanan ? 'Bulanan' : 'Harian') . ')');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
        $row++;
        $eStart = $row;
        $sheet->fromArray([$pakaiBulanan ? 'Bulan' : 'Tanggal', 'Jumlah Pengajuan', 'Selesai', 'Ditolak'], null, "A{$row}");
        self::styleHeader($sheet, "A{$row}:D{$row}");
        $row++;

        $perWaktu = [];
        foreach ($rows as $r) {
            $tgl = substr((string) ($r['diajukan_at'] ?? ''), 0, $pakaiBulanan ? 7 : 10);
            if ($tgl === '') continue;
            if (!isset($perWaktu[$tgl])) $perWaktu[$tgl] = ['total' => 0, 'selesai' => 0, 'ditolak' => 0];
            $perWaktu[$tgl]['total']++;
            if (($r['status'] ?? '') === 'selesai') $perWaktu[$tgl]['selesai']++;
            elseif (($r['status'] ?? '') === 'ditolak') $perWaktu[$tgl]['ditolak']++;
        }
        ksort($perWaktu);
        foreach ($perWaktu as $kunci => $v) {
            $sheet->fromArray([$kunci, $v['total'], $v['selesai'], $v['ditolak']], null, "A{$row}");
            $row++;
        }
        $sheet->fromArray(['Total', $stats['total'], $stats['selesai'], $stats['ditolak']], null, "A{$row}");
        $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
        $row++;
        self::styleTable($sheet, "A{$eStart}:D" . ($row - 1));
        $row += 2;

        // Pengesahan Lurah
        $lurah = pejabat_lurah();
        $sheet->setCellValue("D{$row}", kel('kota_surat', 'Bangkalan') . ', ' . tanggal_indo(date('Y-m-d')));
        $row++;
        $sheet->setCellValue("D{$row}", 'Mengetahui,');
        $row++;
        $sheet->setCellValue("D{$row}", $lurah['jabatan'] . ' ' . nama_pendek());
        $row += 4;
        $sheet->setCellValue("D{$row}", $lurah['nama']);
        $sheet->getStyle("D{$row}")->getFont()->setBold(true)->setUnderline(true);
        $row++;
        if (!empty($lurah['nip'])) {
            $sheet->setCellValue("D{$row}", 'NIP. ' . $lurah['nip']);
        }

        foreach (['A' => 36, 'B' => 20, 'C' => 16, 'D' => 16, 'E' => 16, 'F' => 16] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
    }
}
