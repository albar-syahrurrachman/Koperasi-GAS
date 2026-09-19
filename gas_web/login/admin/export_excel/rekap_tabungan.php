<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
AdminMiddleware::handle();
include __DIR__ . '/../../koneksi/config.php';
include __DIR__ . '/../../koneksi/fungsi_indotgl.php';
include __DIR__ . '/../../koneksi/pengaturan.php';
require_once __DIR__ . '/../rekap_tabungan/helpers.php';
require_once __DIR__ . '/../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$types  = rekap_tabungan_load_savings_types($con);
$members = rekap_tabungan_load_active_members($con, $search);
$memberIds = array_column($members, 'id');
$balances  = rekap_tabungan_load_balances($con, $memberIds, $types);
$report    = rekap_tabungan_build_rows($members, $types, $balances);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Rekap Tabungan');

$koperasi_name = $nama_sekolah ?? 'Koperasi';
$totalCols = 3 + count($types) + 1; // No + Nama + HP + types + Total
$lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

// ── Baris 1: Judul ──────────────────────────────────────────────
$sheet->mergeCells("A1:{$lastCol}1");
$sheet->setCellValue('A1', 'REKAP TABUNGAN ANGGOTA');
$sheet->getStyle('A1')->applyFromArray([
    'font'      => ['bold' => true, 'size' => 14, 'name' => 'Arial'],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

// ── Baris 2: Nama Koperasi ───────────────────────────────────────
$sheet->mergeCells("A2:{$lastCol}2");
$sheet->setCellValue('A2', $koperasi_name);
$sheet->getStyle('A2')->applyFromArray([
    'font'      => ['size' => 11, 'name' => 'Arial'],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

// ── Baris 3: Tanggal cetak ───────────────────────────────────────
$sheet->mergeCells("A3:{$lastCol}3");
$sheet->setCellValue('A3', 'Dicetak pada: ' . date('d/m/Y H:i'));
$sheet->getStyle('A3')->applyFromArray([
    'font'      => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '666666'], 'name' => 'Arial'],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
]);

// ── Baris 4: Kosong ─────────────────────────────────────────────
$sheet->mergeCells("A4:{$lastCol}4");

// ── Baris 5: Header Tabel ────────────────────────────────────────
$headerRow = 5;
$headers = ['No', 'Nama Anggota', 'Nomor HP'];
foreach ($types as $typeName) {
    $headers[] = $typeName;
}
$headers[] = 'Total Saldo';

foreach ($headers as $colIdx => $headerText) {
    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
    $sheet->setCellValue("{$colLetter}{$headerRow}", $headerText);
}

$sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 10],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E65C00']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
]);
$sheet->getRowDimension($headerRow)->setRowHeight(30);

// ── Baris Data ───────────────────────────────────────────────────
$rowNum = $headerRow + 1;
$counter = 1;

if (!empty($report['rows'])) {
    foreach ($report['rows'] as $dataRow) {
        $isEven = ($counter % 2 === 0);
        $bgColor = $isEven ? 'FFF3E0' : 'FFFFFF';

        $sheet->setCellValue("A{$rowNum}", $counter);
        $sheet->setCellValue("B{$rowNum}", $dataRow['member']['nama_lengkap']);

        // Nomor HP sebagai teks supaya angka 0 di depan tidak hilang
        $sheet->setCellValueExplicit(
            "C{$rowNum}",
            $dataRow['member']['no_hp'] ?? '',
            DataType::TYPE_STRING
        );

        $colIdx = 4;
        foreach ($types as $typeId => $typeName) {
            $amount = floatval($dataRow['amounts'][$typeId] ?? 0);
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            if ($amount > 0) {
                $sheet->setCellValue("{$colLetter}{$rowNum}", $amount);
                $sheet->getStyle("{$colLetter}{$rowNum}")->getNumberFormat()
                    ->setFormatCode('"Rp "#,##0');
            } else {
                $sheet->setCellValue("{$colLetter}{$rowNum}", '—');
            }
            $colIdx++;
        }

        // Total Saldo
        $total = floatval($dataRow['total']);
        $totalColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        if ($total > 0) {
            $sheet->setCellValue("{$totalColLetter}{$rowNum}", $total);
            $sheet->getStyle("{$totalColLetter}{$rowNum}")->applyFromArray([
                'font'      => ['bold' => true, 'name' => 'Arial'],
                'numberFormat' => ['formatCode' => '"Rp "#,##0'],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
        } else {
            $sheet->setCellValue("{$totalColLetter}{$rowNum}", '—');
        }

        // Style per baris
        $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
            'font'      => ['name' => 'Arial', 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgColor]],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($rowNum)->setRowHeight(20);

        $counter++;
        $rowNum++;
    }

    // ── Baris Total ──────────────────────────────────────────────
    $sheet->mergeCells("A{$rowNum}:C{$rowNum}");
    $sheet->setCellValue("A{$rowNum}", 'TOTAL');

    $colIdx = 4;
    foreach ($report['totals'] as $amount) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        $amt = floatval($amount);
        if ($amt > 0) {
            $sheet->setCellValue("{$colLetter}{$rowNum}", $amt);
            $sheet->getStyle("{$colLetter}{$rowNum}")->getNumberFormat()
                ->setFormatCode('"Rp "#,##0');
        } else {
            $sheet->setCellValue("{$colLetter}{$rowNum}", '—');
        }
        $colIdx++;
    }

    $grandTotal = floatval($report['grand_total']);
    $totalColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
    $sheet->setCellValue("{$totalColLetter}{$rowNum}", $grandTotal);

    $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
        'font'      => ['bold' => true, 'name' => 'Arial', 'size' => 10],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E65C00']],
        'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial'],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        'numberFormat' => ['formatCode' => '"Rp "#,##0'],
    ]);
    $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getRowDimension($rowNum)->setRowHeight(22);
}

// ── Lebar Kolom ──────────────────────────────────────────────────
$sheet->getColumnDimension('A')->setWidth(6);
$sheet->getColumnDimension('B')->setWidth(25);
$sheet->getColumnDimension('C')->setWidth(18);
$colIdx = 4;
foreach ($types as $typeName) {
    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
    $sheet->getColumnDimension($colLetter)->setWidth(18);
    $colIdx++;
}
$sheet->getColumnDimension($lastCol)->setWidth(18);

// ── Freeze panes di baris header ────────────────────────────────
$sheet->freezePane("A" . ($headerRow + 1));

// ── Output ───────────────────────────────────────────────────────
$filename = 'Rekap_Tabungan_' . date('YmdHis') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();