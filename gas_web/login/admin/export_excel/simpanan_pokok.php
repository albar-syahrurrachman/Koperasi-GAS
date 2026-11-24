<?php
ini_set('display_errors', 0);
error_reporting(0);
session_start();

require_once __DIR__ . '/../../middleware/AdminMiddleware.php';
AdminMiddleware::handle();

require_once __DIR__ . '/../../koneksi/config.php';
require_once __DIR__ . '/../../koneksi/pengaturan.php';
require_once __DIR__ . '/../../../flutter_api/simpanan_pokok_helper.php';
require_once __DIR__ . '/../../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$db = (isset($con) && $con instanceof mysqli) ? $con : ((isset($koneksi) && $koneksi instanceof mysqli) ? $koneksi : null);
if (!($db instanceof mysqli)) {
    die("Database tidak tersedia");
}

sp_ensure_tables($db);
$requestTable = sp_request_table_name($db);

$keyword = trim((string)($_GET['q'] ?? ''));

// Khusus mengekspor transaksi yang BERHASIL (approved/berhasil) saja
$where = ["(r.status = 'approved' OR r.status = 'berhasil')"];
$params = [];
$types = '';

if ($keyword !== '') {
    $where[] = "(p.nama_lengkap LIKE ? OR p.no_hp LIKE ? OR r.id = ?)";
    $kwLike = '%' . $keyword . '%';
    $kwId = ctype_digit($keyword) ? intval($keyword) : -1;
    $types .= 'ssi';
    $params[] = $kwLike;
    $params[] = $kwLike;
    $params[] = $kwId;
}

$sql = "SELECT r.id, r.id_pengguna, r.jumlah, r.bank_tujuan, r.no_rekening_tujuan, r.atas_nama_tujuan, r.status,
               r.submitted_at, r.decided_at, r.decided_by,
               p.nama_lengkap, p.no_hp
        FROM {$requestTable} r
        LEFT JOIN pengguna p ON p.id = r.id_pengguna
        WHERE " . implode(' AND ', $where) . "
        ORDER BY r.submitted_at DESC, r.id DESC";

$rows = [];
if (!empty($params)) {
    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $stmt->close();
    }
} else {
    $res = $db->query($sql);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Simpanan Pokok Berhasil');

// Title block
$sheet->setCellValue('A1', 'LAPORAN SETORAN SIMPANAN POKOK (BERHASIL)');
$sheet->mergeCells('A1:J1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('101828');
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$schoolName = isset($nama_sekolah) ? $nama_sekolah : 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA';
$sheet->setCellValue('A2', $schoolName);
$sheet->mergeCells('A2:J2');
$sheet->getStyle('A2')->getFont()->setSize(11)->getColor()->setRGB('475467');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

date_default_timezone_set('Asia/Jakarta');
$sheet->setCellValue('A3', 'Data Transaksi Lunas / Berhasil | Diunduh pada: ' . date('d/m/Y H:i') . ' WIB');
$sheet->mergeCells('A3:J3');
$sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('667085');
$sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Table Header
$headers = [
    'A5' => 'No',
    'B5' => 'Waktu Pengajuan',
    'C5' => 'ID Anggota',
    'D5' => 'Nama Anggota',
    'E5' => 'No HP / WhatsApp',
    'F5' => 'Nominal (Rp)',
    'G5' => 'Bank Tujuan',
    'H5' => 'No Rekening Tujuan',
    'I5' => 'Status',
    'J5' => 'Waktu Selesai'
];

foreach ($headers as $cell => $val) {
    $sheet->setCellValue($cell, $val);
}

$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF5F0A']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'EAECF0']]]
];
$sheet->getStyle('A5:J5')->applyFromArray($headerStyle);
$sheet->getRowDimension(5)->setRowHeight(26);

// Populate rows
$rowIdx = 6;
$totalNominal = 0;

foreach ($rows as $i => $item) {
    $num = $i + 1;
    $amt = (float)$item['jumlah'];
    $totalNominal += $amt;

    $sheet->setCellValue('A' . $rowIdx, $num);
    $sheet->setCellValue('B' . $rowIdx, $item['submitted_at'] ? date('d/m/Y H:i:s', strtotime($item['submitted_at'])) : '-');
    $sheet->setCellValue('C' . $rowIdx, (int)$item['id_pengguna']);
    $sheet->setCellValue('D' . $rowIdx, $item['nama_lengkap'] ?? '-');
    $sheet->setCellValueExplicit('E' . $rowIdx, (string)($item['no_hp'] ?? '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('F' . $rowIdx, $amt);
    $sheet->setCellValue('G' . $rowIdx, $item['bank_tujuan'] ?? '-');
    $sheet->setCellValueExplicit('H' . $rowIdx, (string)($item['no_rekening_tujuan'] ?? '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('I' . $rowIdx, 'Berhasil');
    $sheet->setCellValue('J' . $rowIdx, $item['decided_at'] ? date('d/m/Y H:i:s', strtotime($item['decided_at'])) : '-');

    $sheet->getStyle('F' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
    $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('B' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('C' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('E' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('F' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sheet->getStyle('G' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('H' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('I' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('J' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Row borders
    $sheet->getStyle('A' . $rowIdx . ':J' . $rowIdx)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('EAECF0');

    // Zebra fill
    if ($num % 2 === 0) {
        $sheet->getStyle('A' . $rowIdx . ':J' . $rowIdx)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
    }

    $rowIdx++;
}

// Summary Row
$sheet->setCellValue('A' . $rowIdx, 'TOTAL SIMPANAN POKOK BERHASIL');
$sheet->mergeCells('A' . $rowIdx . ':E' . $rowIdx);
$sheet->setCellValue('F' . $rowIdx, $totalNominal);
$sheet->getStyle('F' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0');
$sheet->getStyle('A' . $rowIdx . ':J' . $rowIdx)->getFont()->setBold(true);
$sheet->getStyle('A' . $rowIdx . ':J' . $rowIdx)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF4ED');
$sheet->getStyle('A' . $rowIdx . ':E' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->getStyle('F' . $rowIdx)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->getStyle('A' . $rowIdx . ':J' . $rowIdx)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('FED7AA');

// Auto fit columns
foreach (range('A', 'J') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$filename = 'Simpanan_Pokok_Berhasil_' . date('Ymd_His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
