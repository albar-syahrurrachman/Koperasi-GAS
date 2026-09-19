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

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$types = rekap_tabungan_load_savings_types($con);
$members = rekap_tabungan_load_active_members($con, $search);
$memberIds = array_column($members, 'id');
$balances = rekap_tabungan_load_balances($con, $memberIds, $types);
$report = rekap_tabungan_build_rows($members, $types, $balances);

function format_balance($amount) {
    if (floatval($amount) <= 0) return '—';
    return 'Rp ' . number_format(floatval($amount), 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Tabungan - Cetak/PDF</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 24px 20px;
            color: #1a1f2e;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── Toolbar ── */
        .print-toolbar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            justify-content: center;
        }
        .btn-print {
            padding: 10px 22px;
            background: #FF6B35;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print:hover { background: #e05520; }
        .btn-close {
            padding: 10px 22px;
            background: #ffffff;
            color: #374151;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        .btn-close:hover { background: #f3f4f6; }

        /* ── Paper ── */
        .print-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 28px 32px 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.10);
        }

        /* ── Title ── */
        .report-title {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 0.03em;
            margin-bottom: 3px;
        }
        .report-koperasi {
            text-align: center;
            font-size: 12px;
            color: #444;
            margin-bottom: 16px;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            table-layout: fixed;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Header */
        thead tr th {
            background-color: #E65C00 !important;
            color: #ffffff !important;
            padding: 7px 5px;
            font-size: 9.5px;
            font-weight: bold;
            text-align: center;
            border: 1px solid #ffffff;
            word-wrap: break-word;
            white-space: normal;
            line-height: 1.3;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Body rows */
        tbody tr td {
            padding: 6px 5px;
            border: 1px solid #e8e8e8;
            vertical-align: middle;
            color: #1f2937;
            word-wrap: break-word;
            white-space: normal;
            line-height: 1.3;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Zebra stripe */
        tbody tr:nth-child(odd) td {
            background-color: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        tbody tr:nth-child(even) td {
            background-color: #FFF3E0 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Total row di tfoot */
        tfoot tr td {
            background-color: #E65C00 !important;
            color: #ffffff !important;
            font-weight: bold;
            font-size: 9.5px;
            padding: 7px 5px;
            border: 1px solid #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Alignment */
        .tc { text-align: center; }
        .tr { text-align: right; }
        .tl { text-align: left; }

        /* Dash */
        .dash { color: #bbb; }

        /* Bold */
        .fw-bold { font-weight: bold; }

        /* Print date — hanya di pojok kanan bawah */
        .print-date {
            text-align: right;
            font-size: 10px;
            color: #888;
            margin-top: 12px;
            font-style: italic;
        }

        /* ── Print overrides ── */
        @media print {

            /* ✅ FIX: margin 0 di @page agar header/footer bawaan browser tidak muncul */
            @page {
                margin: 0;
                size: landscape;
            }

            body {
                background: white;
                /* ✅ FIX: padding di body sebagai pengganti margin @page */
                padding: 10mm 8mm;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-toolbar { display: none; }
            .print-container {
                max-width: 100%;
                padding: 0;
                box-shadow: none;
            }
            table { font-size: 8.5px; }
            thead tr th {
                font-size: 8.5px;
                padding: 6px 4px;
                background-color: #E65C00 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tbody tr td {
                padding: 5px 4px;
                font-size: 8.5px;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tbody tr:nth-child(odd) td {
                background-color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tbody tr:nth-child(even) td {
                background-color: #FFF3E0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tfoot tr td {
                font-size: 8.5px;
                padding: 6px 4px;
                background-color: #E65C00 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- Toolbar -->
    <div class="print-toolbar">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan sebagai PDF</button>
        <button class="btn-close" onclick="window.location.href='<?php echo rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/') . '/rekap_tabungan/'; ?>'">✕ Tutup</button>
    </div>

    <!-- Paper -->
    <div class="print-container">

        <div class="report-title">REKAP TABUNGAN ANGGOTA</div>
        <div class="report-koperasi"><?php echo htmlspecialchars($nama_sekolah ?? 'Koperasi', ENT_QUOTES, 'UTF-8'); ?></div>

        <table>
            <colgroup>
                <col style="width: 3%;">
                <col style="width: 13%;">
                <col style="width: 10%;">
                <?php
                $typeCount = count($types);
                $remainingPct = 74;
                $perCol = $typeCount > 0 ? round($remainingPct / ($typeCount + 1), 1) : 10;
                foreach ($types as $t): ?>
                    <col style="width: <?php echo $perCol; ?>%;">
                <?php endforeach; ?>
                <col style="width: <?php echo $perCol; ?>%;">
            </colgroup>

            <thead>
                <tr>
                    <th class="tc">No</th>
                    <th class="tc">Nama Anggota</th>
                    <th class="tc">Nomor HP</th>
                    <?php foreach ($types as $typeName): ?>
                        <th class="tc"><?php echo htmlspecialchars($typeName, ENT_QUOTES, 'UTF-8'); ?></th>
                    <?php endforeach; ?>
                    <th class="tc">Total Saldo</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($report['rows'])): ?>
                    <?php $counter = 1; ?>
                    <?php foreach ($report['rows'] as $dataRow): ?>
                    <tr>
                        <td class="tc"><?php echo $counter++; ?></td>
                        <td class="tl"><?php echo htmlspecialchars($dataRow['member']['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="tc"><?php echo htmlspecialchars($dataRow['member']['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <?php foreach ($types as $typeId => $typeName): ?>
                            <?php $amt = floatval($dataRow['amounts'][$typeId] ?? 0); ?>
                            <td class="tr <?php echo $amt <= 0 ? 'dash' : ''; ?>">
                                <?php echo format_balance($amt); ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="tr fw-bold"><?php echo format_balance($dataRow['total']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo 4 + count($types); ?>" class="tc" style="padding:24px;color:#999;">
                            Tidak ada data untuk ditampilkan
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>

            <?php if (!empty($report['rows'])): ?>
            <tfoot>
                <tr>
                    <td colspan="3" class="tc">TOTAL:</td>
                    <?php foreach ($report['totals'] as $amount): ?>
                        <td class="tr"><?php echo format_balance($amount); ?></td>
                    <?php endforeach; ?>
                    <td class="tr"><?php echo format_balance($report['grand_total']); ?></td>
                </tr>
            </tfoot>
            <?php endif; ?>

        </table>

        <!-- Tanggal hanya di pojok kanan bawah -->
        <div class="print-date">Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?></div>

    </div>

    <script>
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 500);
        });
    </script>
</body>
</html>