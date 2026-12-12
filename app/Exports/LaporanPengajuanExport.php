<?php

namespace App\Exports;

use App\Exports\Sheets\DataPengajuanSheet;
use App\Exports\Sheets\RekapitulasiSheet;
use App\Exports\Sheets\RekapWilayahSheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanPengajuanExport
{
    public function __construct(
        protected array $rows,
        protected array $stats,
        protected array $rentang,
        protected array $meta,
        protected bool $nikLengkap = false
    ) {}

    public function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator((string) kel('nama', 'Kelurahan Pejagan'))
            ->setTitle('Laporan Pengajuan Surat');

        // Sheet 1: Data Pengajuan
        DataPengajuanSheet::build($spreadsheet->getActiveSheet(), $this->rows, $this->meta, $this->nikLengkap);

        // Sheet 2: Rekapitulasi
        $sheet2 = $spreadsheet->createSheet();
        RekapitulasiSheet::build($sheet2, $this->rows, $this->stats, $this->rentang);

        // Sheet 3: Rekap Wilayah
        $sheet3 = $spreadsheet->createSheet();
        RekapWilayahSheet::build($sheet3, $this->rows, $this->rentang);

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    public function writeToOutput(): void
    {
        $writer = new Xlsx($this->buildSpreadsheet());
        $writer->save('php://output');
    }
}
