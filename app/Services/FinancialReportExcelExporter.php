<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinancialReportExcelExporter
{
    private const FONT_FAMILY = 'Calibri';

    private const COLOR_NAVY = '0F172A';
    private const COLOR_SLATE_DARK = '1E293B';
    private const COLOR_SLATE_MID = '475569';
    private const COLOR_SLATE_MUTED = '64748B';
    private const COLOR_BORDER = 'CBD5E1';
    private const COLOR_ZEBRA = 'F8FAFC';
    private const COLOR_SUBTOTAL = 'F1F5F9';
    private const COLOR_AMBER = 'FCD34D';
    private const COLOR_AMBER_SOFT = 'FEF3C7';
    private const COLOR_EMERALD_BG = 'DCFCE7';
    private const COLOR_EMERALD_TEXT = '166534';
    private const COLOR_ROSE_BG = 'FFE4E6';
    private const COLOR_ROSE_TEXT = '9F1239';
    private const COLOR_SKY_BG = 'E0F2FE';
    private const COLOR_SKY_TEXT = '075985';
    private const COLOR_WHITE = 'FFFFFF';

    private const FMT_IDR = '"Rp "#,##0;-"Rp "#,##0;"-"';
    private const FMT_PERCENT = '0.0%';
    private const FMT_INT = '#,##0';

    /**
     * Build a complete, print-ready multi-sheet Excel workbook for the Financial Report.
     *
     * @param  array<string, mixed>  $data
     */
    public function build(array $data, User $printedBy): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Gemini Art ERP')
            ->setLastModifiedBy($printedBy->name)
            ->setTitle('Laporan Keuangan & Laba Rugi - Gemini Art')
            ->setSubject($data['periodLabel'])
            ->setDescription('Laporan Keuangan & Laba Rugi resmi Gemini Art Multi-Cabang.');

        $spreadsheet->getDefaultStyle()->getFont()
            ->setName(self::FONT_FAMILY)
            ->setSize(10)
            ->getColor()->setRGB(self::COLOR_NAVY);

        // Sheet 1: Ringkasan Laba Rugi (Executive Summary & P&L)
        $summarySheet = $spreadsheet->getActiveSheet();
        $this->buildSummarySheet($summarySheet, $data, $printedBy);

        // Sheet 2: Perbandingan Cabang (Only when consolidated / all branches)
        if (empty($data['branchId']) && !empty($data['branchComparison'])) {
            $branchSheet = $spreadsheet->createSheet();
            $this->buildBranchComparisonSheet($branchSheet, $data);
        }

        // Sheet 3: Mutasi Kas & Transaksi (Full period log)
        $cashSheet = $spreadsheet->createSheet();
        $this->buildCashMovementsSheet($cashSheet, $data);

        // Sheet 4: Daftar Piutang Pelanggan (Full outstanding receivables)
        $receivablesSheet = $spreadsheet->createSheet();
        $this->buildReceivablesSheet($receivablesSheet, $data);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: Ringkasan Laba Rugi (Executive P&L Statement + Payment Channel Split + Sign-off).
     */
    private function buildSummarySheet(Worksheet $sheet, array $data, User $printedBy): void
    {
        $sheet->setTitle('Ringkasan Laba Rugi');
        $sheet->getTabColor()->setRGB(self::COLOR_NAVY);
        $sheet->setShowGridlines(false);

        $branchName = $data['selectedBranch']
            ? ($data['selectedBranch']->code . ' - ' . $data['selectedBranch']->name)
            : 'Konsolidasi Seluruh Cabang';
        $rangeStr = $data['startDate']->copy()->locale('id')->translatedFormat('d M Y')
            . ' s/d '
            . $data['endDate']->copy()->locale('id')->translatedFormat('d M Y');
        $printedAt = Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') . ' WIB';

        // Column widths (A = left margin gutter, B = Keterangan, C = Nominal, D = Margin / Proporsi, E = Catatan)
        $sheet->getColumnDimension('A')->setWidth(3);
        $sheet->getColumnDimension('B')->setWidth(46);
        $sheet->getColumnDimension('C')->setWidth(22);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(38);

        // Banner Title
        $sheet->mergeCells('B2:E2');
        $this->setText($sheet, 'B2', 'GEMINI ART  •  LAPORAN KEUANGAN & LABA RUGI');
        $sheet->getRowDimension(2)->setRowHeight(32);
        $sheet->getStyle('B2:E2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => self::COLOR_WHITE]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);

        // Brand Amber Accent Strip
        $sheet->mergeCells('B3:E3');
        $this->setText($sheet, 'B3', 'STUDIO DESAIN & PERCETAKAN MULTI-CABANG  |  DOKUMEN LAPORAN RESMI');
        $sheet->getRowDimension(3)->setRowHeight(20);
        $sheet->getStyle('B3:E3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => self::COLOR_NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_AMBER]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);

        // Metadata Block (Rows 5-7)
        $metaRows = [
            5 => ['Periode Laporan', $data['periodLabel'] . ' (' . $rangeStr . ')', 'Dicetak Oleh', $printedBy->name . ' (' . $printedBy->role_label . ')'],
            6 => ['Cakupan Cabang', $branchName, 'Waktu Unduh', $printedAt],
        ];
        foreach ($metaRows as $r => [$l1, $v1, $l2, $v2]) {
            $sheet->getRowDimension($r)->setRowHeight(20);
            $this->setText($sheet, "B{$r}", $l1 . ':  ' . $v1);
            $sheet->mergeCells("B{$r}:C{$r}");
            $this->setText($sheet, "D{$r}", $l2 . ':  ' . $v2);
            $sheet->mergeCells("D{$r}:E{$r}");
            $sheet->getStyle("B{$r}:E{$r}")->applyFromArray([
                'font' => ['size' => 9.5, 'color' => ['rgb' => self::COLOR_SLATE_DARK]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_ZEBRA]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
            ]);
        }

        // Row 8: Spacer
        $sheet->getRowDimension(8)->setRowHeight(10);

        // ============================================================
        // SECTION 1: LAPORAN LABA RUGI (PROFIT & LOSS STATEMENT)
        // ============================================================
        $row = 9;
        $this->styleTableHeader($sheet, $row, ['B' => 'URAIAN LAPORAN LABA RUGI', 'C' => 'NOMINAL (Rp)', 'D' => 'RASIO OMZET', 'E' => 'CATATAN / KETERANGAN']);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // A. PENDAPATAN USAHA
        $row++; // 10
        $this->styleSectionSubheader($sheet, $row, 'B', 'E', 'A. PENDAPATAN USAHA (OMZET PENJUALAN)');

        $row++; // 11
        $rowOrderRev = $row;
        $this->writePnlRow($sheet, $row, 'Pendapatan Order Desain & Cetak (DP + Pelunasan)', (float) $data['orderRevenue'], null, 'Kas masuk dari tiket desain & percetakan');

        $row++; // 12
        $rowPosRev = $row;
        $this->writePnlRow($sheet, $row, 'Pendapatan Kasir Ritel (POS)', (float) $data['retailPosRevenue'], null, 'Penjualan langsung ritel / ATK / cetak cepat', true);

        $row++; // 13
        $rowTotalRev = $row;
        $this->writePnlSubtotalRow(
            $sheet,
            $row,
            'TOTAL OMZET PENJUALAN',
            "=SUM(C{$rowOrderRev}:C{$rowPosRev})",
            "=IF(C{$rowTotalRev}>0,1,0)",
            'Total penerimaan penjualan bersih pada periode ini',
            self::COLOR_SKY_BG,
            self::COLOR_SKY_TEXT
        );

        // Back-fill percentage formulas for revenue breakdown
        $sheet->setCellValue("D{$rowOrderRev}", "=IF(\$C\${$rowTotalRev}>0,C{$rowOrderRev}/\$C\${$rowTotalRev},0)");
        $sheet->setCellValue("D{$rowPosRev}", "=IF(\$C\${$rowTotalRev}>0,C{$rowPosRev}/\$C\${$rowTotalRev},0)");
        $sheet->getStyle("D{$rowOrderRev}:D{$rowPosRev}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);

        // B. HPP / MODAL VENDOR
        $row++; // 14
        $this->styleSectionSubheader($sheet, $row, 'B', 'E', 'B. HARGA POKOK PENJUALAN (HPP / MODAL VENDOR)');

        $row++; // 15
        $rowCogs = $row;
        $cogsNote = $data['incompleteCostOrdersCount'] > 0
            ? "Perhatian: {$data['incompleteCostOrdersCount']} dari {$data['totalOrdersInPeriod']} order belum diisi modal"
            : "Seluruh modal ({$data['totalOrdersInPeriod']} order dibayar) telah lengkap";
        $this->writePnlRow($sheet, $row, 'HPP Proporsional (Biaya Modal Produksi / Vendor)', (float) $data['totalCogs'], "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)", $cogsNote);
        if ($data['incompleteCostOrdersCount'] > 0) {
            $sheet->getStyle("E{$row}")->getFont()->setBold(true)->getColor()->setRGB('B45309');
        }

        $row++; // 16
        $rowGrossProfit = $row;
        $isGrossPositive = $data['grossProfit'] >= 0;
        $this->writePnlSubtotalRow(
            $sheet,
            $row,
            'LABA KOTOR (GROSS PROFIT)',
            "=C{$rowTotalRev}-C{$rowCogs}",
            "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)",
            'Omzet Penjualan dikurangi HPP Modal Vendor',
            $isGrossPositive ? self::COLOR_SUBTOTAL : self::COLOR_ROSE_BG,
            $isGrossPositive ? self::COLOR_NAVY : self::COLOR_ROSE_TEXT
        );

        // C. BIAYA OPERASIONAL
        $row++; // 17
        $this->styleSectionSubheader($sheet, $row, 'B', 'E', 'C. BIAYA OPERASIONAL & PENGELUARAN');

        $row++; // 18
        $rowOpEx = $row;
        $this->writePnlRow($sheet, $row, 'Pengeluaran Operasional / Petty Cash', (float) $data['operationalExpense'], "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)", 'Belanja harian, listrik, ATK, konsumsi, dll.');

        $row++; // 19
        $rowRefundEx = $row;
        $this->writePnlRow($sheet, $row, 'Pengembalian Dana Pelanggan (Refund)', (float) $data['refundExpense'], "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)", 'Refund pembatalan order', true);

        $row++; // 20
        $rowOtherEx = $row;
        $this->writePnlRow($sheet, $row, 'Pengeluaran Lain-Lain', (float) $data['otherExpense'], "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)", 'Kategori pengeluaran non-operasional lainnya');

        $row++; // 21
        $rowTotalOpEx = $row;
        $this->writePnlSubtotalRow(
            $sheet,
            $row,
            'TOTAL BIAYA OPERASIONAL',
            "=SUM(C{$rowOpEx}:C{$rowOtherEx})",
            "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)",
            'Akumulasi seluruh pengeluaran kas pada periode ini',
            self::COLOR_SUBTOTAL,
            self::COLOR_ROSE_TEXT
        );

        // GRAND TOTAL: LABA BERSIH RIIL
        $row++; // 22
        $rowNetProfit = $row;
        $isNetPositive = $data['netRealProfit'] >= 0;
        $sheet->getRowDimension($row)->setRowHeight(28);
        $this->setText($sheet, "B{$row}", 'LABA BERSIH RIIL (NET PROFIT)');
        $sheet->setCellValue("C{$row}", "=C{$rowGrossProfit}-C{$rowTotalOpEx}");
        $sheet->setCellValue("D{$row}", "=IF(\$C\${$rowTotalRev}>0,C{$row}/\$C\${$rowTotalRev},0)");
        $this->setText($sheet, "E{$row}", $isNetPositive ? 'Surplus bersih setelah HPP & biaya operasional' : 'Defisit bersih pada periode terpilih');

        $sheet->getStyle("B{$row}:E{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => $isNetPositive ? self::COLOR_EMERALD_TEXT : self::COLOR_ROSE_TEXT]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $isNetPositive ? self::COLOR_EMERALD_BG : self::COLOR_ROSE_BG]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_NAVY]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_NAVY]],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);
        $sheet->getStyle("B{$row}")->getAlignment()->setIndent(1);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
        $sheet->getStyle("E{$row}")->getFont()->setBold(false)->setSize(9.5);
        $sheet->getStyle("E{$row}")->getAlignment()->setIndent(1);

        // ============================================================
        // SECTION 2: RINGKASAN ARUS KAS & PIUTANG BERJALAN
        // ============================================================
        $row += 2; // 24
        $this->styleTableHeader($sheet, $row, ['B' => 'RINGKASAN ARUS KAS & PIUTANG', 'C' => 'NOMINAL (Rp)', 'D' => 'JUMLAH', 'E' => 'KETERANGAN']);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $row++; // 25
        $rowOtherIn = $row;
        $this->writePnlRow($sheet, $row, 'Pemasukan Non-Penjualan (Modal Awal / Lain-Lain)', (float) $data['otherIncome'], null, 'Tidak dihitung sebagai omzet penjualan');

        $row++; // 26
        $rowTotalCashIn = $row;
        $this->writePnlRow($sheet, $row, 'Total Kas Masuk (Semua Sumber)', "=C{$rowTotalRev}+C{$rowOtherIn}", null, 'Omzet Penjualan + Pemasukan Lain-Lain', true);
        $sheet->getStyle("C{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD_TEXT);

        $row++; // 27
        $rowTotalCashOut = $row;
        $this->writePnlRow($sheet, $row, 'Total Kas Keluar', (float) $data['totalCashOut'], null, 'Seluruh kas keluar tercatat pada periode ini');
        $sheet->getStyle("C{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_ROSE_TEXT);

        $row++; // 28
        $this->writePnlSubtotalRow(
            $sheet,
            $row,
            'ARUS KAS BERSIH (NET CASH FLOW)',
            "=C{$rowTotalCashIn}-C{$rowTotalCashOut}",
            null,
            'Selisih Total Kas Masuk dikurangi Total Kas Keluar',
            self::COLOR_SUBTOTAL,
            self::COLOR_NAVY
        );

        $row++; // 29
        $this->writePnlRow($sheet, $row, 'Total Piutang Pelanggan Berjalan (Belum Lunas)', (float) $data['totalReceivables'], null, 'Lihat tab "Daftar Piutang" untuk rincian per customer');
        $sheet->setCellValue("D{$row}", (int) $data['unpaidOrdersCount']);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0" order"');
        $sheet->getStyle("C{$row}")->getFont()->setBold(true)->getColor()->setRGB($data['totalReceivables'] > 0 ? self::COLOR_ROSE_TEXT : self::COLOR_EMERALD_TEXT);

        // ============================================================
        // SECTION 3: KOMPOSISI METODE PEMBAYARAN OMZET
        // ============================================================
        $row += 2; // 31
        $this->styleTableHeader($sheet, $row, ['B' => 'KOMPOSISI METODE PEMBAYARAN OMZET', 'C' => 'NOMINAL (Rp)', 'D' => 'PROPORSI', 'E' => 'KANAL PEMBAYARAN']);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $payStart = $row + 1;
        $payMeta = [
            'cash' => 'Uang tunai langsung di laci kasir',
            'qris' => 'Pembayaran QRIS masuk rekening',
            'transfer' => 'Transfer rekening bank usaha',
        ];
        $idx = 0;
        foreach ($data['paymentSplit'] as $key => $split) {
            $row++;
            $this->writePnlRow($sheet, $row, $split['label'], (float) $split['amount'], null, $payMeta[$key] ?? '', $idx % 2 === 1);
            $idx++;
        }
        $payEnd = $row;

        $row++;
        $payTotalRow = $row;
        $this->writePnlSubtotalRow(
            $sheet,
            $row,
            'TOTAL PENERIMAAN OMZET',
            "=SUM(C{$payStart}:C{$payEnd})",
            "=IF(C{$payTotalRow}>0,1,0)",
            'Klop 100% dengan Total Omzet Penjualan di atas',
            self::COLOR_AMBER_SOFT,
            self::COLOR_NAVY
        );

        // Fill payment share formulas
        for ($r = $payStart; $r <= $payEnd; $r++) {
            $sheet->setCellValue("D{$r}", "=IF(\$C\${$payTotalRow}>0,C{$r}/\$C\${$payTotalRow},0)");
            $sheet->getStyle("D{$r}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
        }

        // Page Setup: A4 Portrait, Fit to 1 page wide
        $this->configurePageSetup($sheet, PageSetup::ORIENTATION_PORTRAIT);
    }

    /**
     * Sheet 2: Perbandingan Performa Cabang (Consolidation View).
     */
    private function buildBranchComparisonSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Perbandingan Cabang');
        $sheet->getTabColor()->setRGB('D97706');

        $this->writeSheetBanner(
            $sheet,
            'A',
            'J',
            'PERBANDINGAN PERFORMA ANTAR CABANG — GEMINI ART',
            'Periode: ' . $data['periodLabel']
        );

        $headerRow = 4;
        $this->styleTableHeader($sheet, $headerRow, [
            'A' => 'NO',
            'B' => 'KODE',
            'C' => 'NAMA CABANG',
            'D' => 'OMZET PENJUALAN',
            'E' => 'HPP / MODAL',
            'F' => 'BIAYA OPERASIONAL',
            'G' => 'LABA BERSIH RIIL',
            'H' => 'MARGIN',
            'I' => 'SALDO KAS LACI',
            'J' => 'PIUTANG BERJALAN',
        ]);
        $sheet->getStyle("A{$headerRow}:B{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D{$headerRow}:J{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $row = $headerRow;
        $firstDataRow = $headerRow + 1;
        foreach ($data['branchComparison'] as $idx => $item) {
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(22);
            $sheet->setCellValue("A{$row}", $idx + 1);
            $this->setText($sheet, "B{$row}", (string) $item['branch']->code);
            $this->setText($sheet, "C{$row}", (string) $item['branch']->name);
            $sheet->setCellValue("D{$row}", (float) $item['revenue']);
            $sheet->setCellValue("E{$row}", (float) $item['cogs']);
            $sheet->setCellValue("F{$row}", (float) $item['expense']);
            $sheet->setCellValue("G{$row}", "=D{$row}-E{$row}-F{$row}");
            $sheet->setCellValue("H{$row}", "=IF(D{$row}>0,G{$row}/D{$row},0)");
            $sheet->setCellValue("I{$row}", (float) $item['cash_balance']);
            $sheet->setCellValue("J{$row}", (float) $item['receivables']);

            $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : self::COLOR_WHITE;
            $sheet->getStyle("A{$row}:J{$row}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
            ]);
            $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getFont()->setBold(true);
            $sheet->getStyle("D{$row}:G{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
            $sheet->getStyle("I{$row}:J{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
            $sheet->getStyle("D{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$row}")->getFont()->setBold(true)->getColor()->setRGB($item['profit'] >= 0 ? self::COLOR_EMERALD_TEXT : self::COLOR_ROSE_TEXT);
            if ($item['receivables'] > 0) {
                $sheet->getStyle("J{$row}")->getFont()->getColor()->setRGB(self::COLOR_ROSE_TEXT);
            }
        }
        $lastDataRow = $row;

        // Total Row
        $row++;
        $sheet->getRowDimension($row)->setRowHeight(26);
        $sheet->mergeCells("A{$row}:C{$row}");
        $this->setText($sheet, "A{$row}", 'TOTAL KONSOLIDASI SELURUH CABANG');
        foreach (['D', 'E', 'F', 'G', 'I', 'J'] as $col) {
            $sheet->setCellValue("{$col}{$row}", "=SUM({$col}{$firstDataRow}:{$col}{$lastDataRow})");
            $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
        }
        $sheet->setCellValue("H{$row}", "=IF(D{$row}>0,G{$row}/D{$row},0)");
        $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);

        $sheet->getStyle("A{$row}:J{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::COLOR_NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_AMBER_SOFT]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_NAVY]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_NAVY]],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getStyle("D{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Widths & Freeze Pane
        $widths = ['A' => 6, 'B' => 12, 'C' => 28, 'D' => 19, 'E' => 18, 'F' => 19, 'G' => 19, 'H' => 11, 'I' => 19, 'J' => 19];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A5');
        $this->configurePageSetup($sheet, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * Sheet 3: Mutasi Kas & Transaksi (Full Ledger in Selected Period).
     */
    private function buildCashMovementsSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Mutasi Kas');
        $sheet->getTabColor()->setRGB('059669');

        $branchName = $data['selectedBranch'] ? $data['selectedBranch']->name : 'Semua Cabang';
        $this->writeSheetBanner(
            $sheet,
            'A',
            'K',
            'BUKU MUTASI KAS & TRANSAKSI — GEMINI ART',
            'Periode: ' . $data['periodLabel'] . '  |  Cabang: ' . $branchName
        );

        $headerRow = 4;
        $this->styleTableHeader($sheet, $headerRow, [
            'A' => 'NO',
            'B' => 'TANGGAL & WAKTU',
            'C' => 'CABANG',
            'D' => 'NO. ORDER',
            'E' => 'ARAH',
            'F' => 'KATEGORI',
            'G' => 'METODE',
            'H' => 'KETERANGAN / CATATAN',
            'I' => 'DICATAT OLEH',
            'J' => 'KAS MASUK (Rp)',
            'K' => 'KAS KELUAR (Rp)',
        ]);
        $sheet->getStyle("A{$headerRow}:B{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("J{$headerRow}:K{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $transactions = $data['exportTransactions'] ?? $data['recentTransactions'];
        $row = $headerRow;
        $firstDataRow = $headerRow + 1;

        if ($transactions->isEmpty()) {
            $row++;
            $sheet->mergeCells("A{$row}:K{$row}");
            $this->setText($sheet, "A{$row}", 'Tidak ada mutasi kas pada periode dan cabang yang dipilih.');
            $sheet->getRowDimension($row)->setRowHeight(28);
            $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => self::COLOR_SLATE_MUTED]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
            ]);
        } else {
            foreach ($transactions as $idx => $trx) {
                $row++;
                $sheet->getRowDimension($row)->setRowHeight(21);
                $isIn = $trx->type === 'in';
                $methodLabel = match ($trx->payment_method) {
                    'cash' => 'Tunai',
                    'qris' => 'QRIS',
                    'transfer' => 'Transfer',
                    default => strtoupper((string) $trx->payment_method),
                };

                $sheet->setCellValue("A{$row}", $idx + 1);
                $this->setText($sheet, "B{$row}", $trx->created_at ? $trx->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '-');
                $this->setText($sheet, "C{$row}", (string) ($trx->branch?->code ?? '-'));
                $this->setText($sheet, "D{$row}", (string) ($trx->order?->order_number ?? '-'));
                $this->setText($sheet, "E{$row}", $isIn ? 'Masuk' : 'Keluar');
                $this->setText($sheet, "F{$row}", (string) $trx->category_label);
                $this->setText($sheet, "G{$row}", $methodLabel);
                $this->setText($sheet, "H{$row}", (string) ($trx->notes ?: ($trx->order?->customer_name ?? '-')));
                $this->setText($sheet, "I{$row}", (string) ($trx->user?->name ?? 'Sistem'));
                $sheet->setCellValue("J{$row}", $isIn ? (float) $trx->amount : 0);
                $sheet->setCellValue("K{$row}", !$isIn ? (float) $trx->amount : 0);

                $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : self::COLOR_WHITE;
                $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
                ]);
                $sheet->getStyle("A{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getFont()->setBold(true)->getColor()->setRGB($isIn ? self::COLOR_EMERALD_TEXT : self::COLOR_ROSE_TEXT);
                $sheet->getStyle("J{$row}:K{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
                $sheet->getStyle("J{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                if ($isIn) {
                    $sheet->getStyle("J{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_EMERALD_TEXT);
                } else {
                    $sheet->getStyle("K{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_ROSE_TEXT);
                }
            }

            $lastDataRow = $row;
            $sheet->setAutoFilter("A{$headerRow}:K{$lastDataRow}");

            // Total Row
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(25);
            $sheet->mergeCells("A{$row}:I{$row}");
            $this->setText($sheet, "A{$row}", 'TOTAL MUTASI KAS PERIODE INI (' . $transactions->count() . ' transaksi)');
            $sheet->setCellValue("J{$row}", "=SUM(J{$firstDataRow}:J{$lastDataRow})");
            $sheet->setCellValue("K{$row}", "=SUM(K{$firstDataRow}:K{$lastDataRow})");

            $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SUBTOTAL]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_NAVY]],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_NAVY]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                ],
            ]);
            $sheet->getStyle("A{$row}")->getAlignment()->setIndent(1);
            $sheet->getStyle("J{$row}:K{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
            $sheet->getStyle("J{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("J{$row}")->getFont()->getColor()->setRGB(self::COLOR_EMERALD_TEXT);
            $sheet->getStyle("K{$row}")->getFont()->getColor()->setRGB(self::COLOR_ROSE_TEXT);

            // Net Cash Flow Summary Row
            $totalRowRef = $row;
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(25);
            $sheet->mergeCells("A{$row}:I{$row}");
            $this->setText($sheet, "A{$row}", 'SELISIH ARUS KAS BERSIH (KAS MASUK - KAS KELUAR)');
            $sheet->mergeCells("J{$row}:K{$row}");
            $sheet->setCellValue("J{$row}", "=J{$totalRowRef}-K{$totalRowRef}");
            $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::COLOR_NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_AMBER_SOFT]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_NAVY]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                ],
            ]);
            $sheet->getStyle("A{$row}")->getAlignment()->setIndent(1);
            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
            $sheet->getStyle("J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $widths = ['A' => 6, 'B' => 17, 'C' => 11, 'D' => 18, 'E' => 10, 'F' => 24, 'G' => 11, 'H' => 36, 'I' => 16, 'J' => 18, 'K' => 18];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A5');
        $this->configurePageSetup($sheet, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * Sheet 4: Daftar Piutang Pelanggan (Full Outstanding Receivables).
     */
    private function buildReceivablesSheet(Worksheet $sheet, array $data): void
    {
        $sheet->setTitle('Daftar Piutang');
        $sheet->getTabColor()->setRGB('E11D48');

        $branchName = $data['selectedBranch'] ? $data['selectedBranch']->name : 'Semua Cabang';
        $this->writeSheetBanner(
            $sheet,
            'A',
            'K',
            'DAFTAR PIUTANG PELANGGAN BERJALAN — GEMINI ART',
            'Status per: ' . Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') . '  |  Cabang: ' . $branchName
        );

        $headerRow = 4;
        $this->styleTableHeader($sheet, $headerRow, [
            'A' => 'NO',
            'B' => 'TGL ORDER',
            'C' => 'NO. ORDER',
            'D' => 'CABANG',
            'E' => 'NAMA CUSTOMER',
            'F' => 'NO. WHATSAPP',
            'G' => 'PEKERJAAN / DESKRIPSI',
            'H' => 'STATUS KERJA',
            'I' => 'TOTAL TAGIHAN',
            'J' => 'SUDAH BAYAR',
            'K' => 'SISA PIUTANG',
        ]);
        $sheet->getStyle("A{$headerRow}:D{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("H{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("I{$headerRow}:K{$headerRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $unpaidOrders = $data['exportUnpaidOrders'] ?? $data['topUnpaidOrders'];
        $row = $headerRow;
        $firstDataRow = $headerRow + 1;

        if ($unpaidOrders->isEmpty()) {
            $row++;
            $sheet->mergeCells("A{$row}:K{$row}");
            $this->setText($sheet, "A{$row}", 'Luar biasa! Tidak ada piutang pelanggan yang belum lunas.');
            $sheet->getRowDimension($row)->setRowHeight(28);
            $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                'font' => ['italic' => true, 'bold' => true, 'color' => ['rgb' => self::COLOR_EMERALD_TEXT]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_EMERALD_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
            ]);
        } else {
            foreach ($unpaidOrders as $idx => $order) {
                $row++;
                $sheet->getRowDimension($row)->setRowHeight(21);
                $jobTitle = $order->designJob?->title
                    ?: ($order->order_type === 'retail_pos' ? 'Transaksi Kasir POS' : 'Order Desain & Cetak');

                $sheet->setCellValue("A{$row}", $idx + 1);
                $this->setText($sheet, "B{$row}", $order->created_at ? $order->created_at->timezone('Asia/Jakarta')->format('d/m/Y') : '-');
                $this->setText($sheet, "C{$row}", (string) $order->order_number);
                $this->setText($sheet, "D{$row}", (string) ($order->branch?->code ?? '-'));
                $this->setText($sheet, "E{$row}", (string) $order->customer_name);
                $this->setText($sheet, "F{$row}", (string) ($order->customer_phone ?: '-'));
                $this->setText($sheet, "G{$row}", (string) $jobTitle);
                $this->setText($sheet, "H{$row}", (string) $order->status_label);
                $sheet->setCellValue("I{$row}", (float) $order->total_amount);
                $sheet->setCellValue("J{$row}", (float) $order->paid_amount);
                $sheet->setCellValue("K{$row}", "=I{$row}-J{$row}");

                $bg = $idx % 2 === 1 ? self::COLOR_ZEBRA : self::COLOR_WHITE;
                $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
                ]);
                $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}")->getFont()->setBold(true);
                $sheet->getStyle("I{$row}:K{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
                $sheet->getStyle("I{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("K{$row}")->getFont()->setBold(true)->getColor()->setRGB(self::COLOR_ROSE_TEXT);
            }

            $lastDataRow = $row;
            $sheet->setAutoFilter("A{$headerRow}:K{$lastDataRow}");

            // Total Piutang Row
            $row++;
            $sheet->getRowDimension($row)->setRowHeight(26);
            $sheet->mergeCells("A{$row}:H{$row}");
            $this->setText($sheet, "A{$row}", 'TOTAL PIUTANG PELANGGAN (' . $unpaidOrders->count() . ' order belum lunas)');
            foreach (['I', 'J', 'K'] as $col) {
                $sheet->setCellValue("{$col}{$row}", "=SUM({$col}{$firstDataRow}:{$col}{$lastDataRow})");
                $sheet->getStyle("{$col}{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
            }
            $sheet->getStyle("A{$row}:K{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::COLOR_NAVY]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_ROSE_BG]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_NAVY]],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => self::COLOR_NAVY]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                ],
            ]);
            $sheet->getStyle("A{$row}")->getAlignment()->setIndent(1);
            $sheet->getStyle("I{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("K{$row}")->getFont()->getColor()->setRGB(self::COLOR_ROSE_TEXT);
        }

        $widths = ['A' => 6, 'B' => 13, 'C' => 18, 'D' => 11, 'E' => 24, 'F' => 16, 'G' => 30, 'H' => 14, 'I' => 17, 'J' => 17, 'K' => 18];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A5');
        $this->configurePageSetup($sheet, PageSetup::ORIENTATION_LANDSCAPE);
    }

    /**
     * Write a clean navy + amber banner for secondary sheets.
     */
    private function writeSheetBanner(Worksheet $sheet, string $startCol, string $endCol, string $title, string $subtitle): void
    {
        $sheet->mergeCells("{$startCol}1:{$endCol}1");
        $this->setText($sheet, "{$startCol}1", $title);
        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->getStyle("{$startCol}1:{$endCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => self::COLOR_WHITE]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);

        $sheet->mergeCells("{$startCol}2:{$endCol}2");
        $this->setText($sheet, "{$startCol}2", $subtitle);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getStyle("{$startCol}2:{$endCol}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => self::COLOR_NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_AMBER]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);

        $sheet->getRowDimension(3)->setRowHeight(8);
    }

    /**
     * Style a navy table header row.
     *
     * @param  array<string, string>  $headers
     */
    private function styleTableHeader(Worksheet $sheet, int $row, array $headers): void
    {
        $sheet->getRowDimension($row)->setRowHeight(25);
        $cols = array_keys($headers);
        $firstCol = $cols[0];
        $lastCol = $cols[count($cols) - 1];

        foreach ($headers as $col => $label) {
            $this->setText($sheet, "{$col}{$row}", $label);
        }

        $sheet->getStyle("{$firstCol}{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => self::COLOR_WHITE]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SLATE_DARK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_SLATE_DARK]]],
        ]);
    }

    private function styleSectionSubheader(Worksheet $sheet, int $row, string $startCol, string $endCol, string $label): void
    {
        $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
        $this->setText($sheet, "{$startCol}{$row}", $label);
        $sheet->getRowDimension($row)->setRowHeight(22);
        $sheet->getStyle("{$startCol}{$row}:{$endCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => self::COLOR_NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
        ]);
    }

    private function writePnlRow(Worksheet $sheet, int $row, string $label, float|string $amount, ?string $ratioFormula, string $note, bool $zebra = false): void
    {
        $sheet->getRowDimension($row)->setRowHeight(21);
        $this->setText($sheet, "B{$row}", $label);
        $sheet->setCellValue("C{$row}", $amount);
        if ($ratioFormula !== null) {
            $sheet->setCellValue("D{$row}", $ratioFormula);
            $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
        } else {
            $this->setText($sheet, "D{$row}", '-');
        }
        $this->setText($sheet, "E{$row}", $note);

        $bg = $zebra ? self::COLOR_ZEBRA : self::COLOR_WHITE;
        $sheet->getStyle("B{$row}:E{$row}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]]],
        ]);
        $sheet->getStyle("B{$row}")->getAlignment()->setIndent(2);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D{$row}")->getFont()->getColor()->setRGB(self::COLOR_SLATE_MID);
        $sheet->getStyle("E{$row}")->getFont()->setSize(9)->getColor()->setRGB(self::COLOR_SLATE_MUTED);
        $sheet->getStyle("E{$row}")->getAlignment()->setIndent(1);
    }

    private function writePnlSubtotalRow(Worksheet $sheet, int $row, string $label, string $amountFormula, ?string $ratioFormula, string $note, string $bgHex, string $textHex): void
    {
        $sheet->getRowDimension($row)->setRowHeight(24);
        $this->setText($sheet, "B{$row}", $label);
        $sheet->setCellValue("C{$row}", $amountFormula);
        if ($ratioFormula !== null) {
            $sheet->setCellValue("D{$row}", $ratioFormula);
            $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode(self::FMT_PERCENT);
        } else {
            $this->setText($sheet, "D{$row}", '-');
        }
        $this->setText($sheet, "E{$row}", $note);

        $sheet->getStyle("B{$row}:E{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $textHex]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgHex]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_NAVY]],
                'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_NAVY]],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);
        $sheet->getStyle("B{$row}")->getAlignment()->setIndent(1);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode(self::FMT_IDR);
        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getFont()->setBold(false)->setSize(9)->getColor()->setRGB(self::COLOR_SLATE_MID);
        $sheet->getStyle("E{$row}")->getAlignment()->setIndent(1);
    }

    /**
     * Write string explicitly to prevent Excel formula injection and preserve leading zeros (e.g., phone numbers).
     */
    private function setText(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private function configurePageSetup(Worksheet $sheet, string $orientation): void
    {
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setOrientation($orientation);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);

        $margins = $sheet->getPageMargins();
        $margins->setTop(0.5);
        $margins->setBottom(0.5);
        $margins->setLeft(0.4);
        $margins->setRight(0.4);
    }
}
