<?php
include "../dashboard/head.php";
include "../dashboard/icon.php";
include "../dashboard/header.php";
include "../../koneksi/config.php";
include "../../koneksi/fungsi_indotgl.php";
include "../../koneksi/pengaturan.php";
require_once __DIR__ . '/helpers.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$types = rekap_tabungan_load_savings_types($con);
$members = rekap_tabungan_load_active_members($con, $search);
$memberIds = array_column($members, 'id');
$balances = rekap_tabungan_load_balances($con, $memberIds, $types);
$report = rekap_tabungan_build_rows($members, $types, $balances);

$totalMembers = count($members);
$totalSaldo = $report['grand_total'];
$topTypeName = '-';
$topTypeAmount = 0.0;
foreach ($report['totals'] as $typeId => $amount) {
    if ($amount > $topTypeAmount) {
        $topTypeAmount = $amount;
        $topTypeName = $types[$typeId] ?? '-';
    }
}
$summaryDate = date('d/m/Y H:i:s') . ' WIB';

function rekap_tabungan_format_balance_cell($amount)
{
    if (floatval($amount) <= 0) {
        return '<span class="dash-cell">—</span>';
    }
    return 'Rp ' . number_format(floatval($amount), 0, ',', '.');
}
?>
<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center pt-3 pb-2 mb-3 border-bottom">
        <div>
          <h4 class="fw-semibold">Rekap Tabungan</h4>
          <p class="text-muted mb-1">Ringkasan saldo tabungan anggota aktif menurut jenis tabungan.</p>
          <small class="text-muted">Data per: <?php echo htmlspecialchars($summaryDate, ENT_QUOTES, 'UTF-8'); ?></small>
        </div>
        <div class="btn-toolbar mb-3 mb-md-0">
          <a href="../export_excel/rekap_tabungan.php?search=<?php echo urlencode($search); ?>" class="btn btn-sm rekap-export-btn rekap-export-excel me-2">
            <span class="export-icon">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M6 2h8l6 6v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM14 3.5V9h5.5L14 3.5z"/><path d="M9.75 17.5l1.25-3.75 1.25 3.75h1.5L12 12.5l1.5-4h-1.5l-.75 2.5L10.5 8.5H9l1.5 4-1.5 5h1.25z"/></svg>
            </span>
            Ekspor Excel
          </a>
          <a href="../export_pdf/rekap_tabungan.php?search=<?php echo urlencode($search); ?>" class="btn btn-sm rekap-export-btn rekap-export-pdf">
            <span class="export-icon">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M6 2h8l6 6v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM14 3.5V9h5.5L14 3.5z"/><path d="M8.5 17.5h1.5v-3h1.5V17.5h1.5v-7H8.5v7zm5-3h1.5v1.75c0 .41.34.75.75.75h.5c.41 0 .75-.34.75-.75V14.5c0-.41-.34-.75-.75-.75h-1.25V12.5H16.5v1.25h.75c.69 0 1.25.56 1.25 1.25v2c0 .69-.56 1.25-1.25 1.25h-1.25v1.25h-1.5v-5z"/></svg>
            </span>
            Ekspor PDF
          </a>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card rekap-summary-card h-100">
            <div class="summary-card-row">
              <div style="width:44px;height:44px;border-radius:10px;background:#fff3ee;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-users" style="color:#FF6B35;font-size:1.1rem;"></i>
              </div>
              <div>
                <div class="summary-card-label">Total Anggota Aktif</div>
                <div class="summary-card-value"><?php echo number_format($totalMembers); ?></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card rekap-summary-card h-100">
            <div class="summary-card-row">
              <div style="width:44px;height:44px;border-radius:10px;background:#fff3ee;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-wallet" style="color:#FF6B35;font-size:1.1rem;"></i>
              </div>
              <div>
                <div class="summary-card-label">Total Saldo Seluruh Tabungan</div>
                <div class="summary-card-value">Rp <?php echo number_format($totalSaldo, 0, ',', '.'); ?></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card rekap-summary-card h-100">
            <div class="summary-card-row">
              <div style="width:44px;height:44px;border-radius:10px;background:#fff3ee;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-chart-pie" style="color:#FF6B35;font-size:1.1rem;"></i>
              </div>
              <div>
                <div class="summary-card-label">Jenis Tabungan Terbanyak</div>
                <div class="summary-card-value"><?php echo htmlspecialchars($topTypeName, ENT_QUOTES, 'UTF-8'); ?></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
          <div class="card rekap-summary-card h-100">
            <div class="summary-card-row">
              <div style="width:44px;height:44px;border-radius:10px;background:#fff3ee;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-calendar-check" style="color:#FF6B35;font-size:1.1rem;"></i>
              </div>
              <div>
                <div class="summary-card-label">Tanggal Data</div>
                <div class="summary-card-value"><?php echo htmlspecialchars(date('d/m/Y'), ENT_QUOTES, 'UTF-8'); ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header text-center">
          <h5 class="mb-0">Daftar Anggota dan Saldo per Jenis Tabungan</h5>
        </div>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
            <div class="position-relative w-100" style="max-width: 100%;">
              <i class="fas fa-magnifying-glass" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #9ca3af; pointer-events: none; z-index: 10;"></i>
              <input type="text" id="rekap_search_input" class="form-control" placeholder="Cari nama anggota koperasi..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" style="border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 10px 16px 10px 40px; width: 100%; transition: all 0.3s ease;" />
            </div>
          </div>

          <style>
            #rekap_search_input:focus {
              outline: none;
              border-color: #FF6B35;
              box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.15);
            }
            .rekap-export-btn {
              display: inline-flex;
              align-items: center;
              justify-content: center;
              padding: 0.55rem 1rem;
              border-radius: 0.85rem;
              font-weight: 600;
              color: #fff;
              min-width: 145px;
              gap: 0.4rem;
            }
            .rekap-export-excel { background: #1D6F42; border: 1px solid #1D6F42; }
            .rekap-export-pdf { background: #dc2626; border: 1px solid #dc2626; }
            .rekap-export-btn .export-icon { display: inline-flex; align-items: center; justify-content: center; }
            .bg-orange { background: #ff6b00; }
            .rekap-summary-card {
              background: #ffffff;
              border-left: 4px solid #FF6B35;
              border-radius: 12px !important;
              box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
              padding: 20px;
            }
            .summary-card-row {
              display: flex;
              align-items: center;
              gap: 16px;
            }
            .summary-card-icon {
              width: 44px;
              height: 44px;
              border-radius: 10px;
              background: #fff3ee;
              display: flex;
              align-items: center;
              justify-content: center;
              color: #FF6B35;
              font-size: 1.1rem;
            }
            .summary-card-label {
              font-size: 11px;
              font-weight: 600;
              letter-spacing: 0.08em;
              text-transform: uppercase;
              color: #718096;
            }
            .summary-card-value {
              font-size: 1.1rem;
              font-weight: 700;
              color: #1a1f2e;
            }
            #rekap_table { font-size: 13px; table-layout: auto; width: max-content; border-collapse: collapse; margin-bottom: 0; border-radius: 12px; overflow: hidden; }
            #rekap_table thead th {
              padding: 16px;
              white-space: nowrap;
              font-size: 11px;
              font-weight: 600;
              background-color: #1a1f2e;
              border: 1px solid #e8e9ed;
              color: #ffffff;
              text-transform: uppercase;
              letter-spacing: 0.05em;
              vertical-align: middle;
              min-width: 120px;
            }
            #rekap_table tbody td {
              padding: 12px 10px;
              vertical-align: middle;
              border: 1px solid #eef0f4;
              color: #1f2937;
              background: #ffffff;
              white-space: nowrap;
            }
            #rekap_table tbody tr:nth-child(even) td { background: #f8f9fa; }
            #rekap_table tbody tr:hover { background: #f8fafc; transform: scale(1.01); }
            #rekap_table tbody tr:hover td { background: #f8fafc; }
            .rekap-table-wrap { overflow-x: auto; max-width: 100%; }
            .text-center { text-align: center !important; }
            .text-left { text-align: left !important; }
            .text-right { text-align: right !important; }
            .total-saldo-cell { color: #FF6B35; font-weight: 700; }
            .dash-cell { color: #cbd5e0; }
          </style>

          <div class="rekap-table-wrap">
            <table class="table table-bordered table-hover mb-0 border-bottom" id="rekap_table">
              <thead>
                <tr>
                  <th class="text-center" style="min-width:40px;background-color:#f6f7fb;color:#344054;font-size:0.9rem;font-weight:500;padding:10px 8px;border:1px solid #e8e9ed;white-space:nowrap;text-align:center !important;">No</th>
                  <th class="text-center" style="min-width:180px;background-color:#f6f7fb;color:#344054;font-size:0.9rem;font-weight:500;padding:10px 8px;border:1px solid #e8e9ed;white-space:nowrap;text-align:center !important;">Nama Anggota</th>
                  <th class="text-center" style="min-width:140px;background-color:#f6f7fb;color:#344054;font-size:0.9rem;font-weight:500;padding:10px 8px;border:1px solid #e8e9ed;white-space:nowrap;text-align:center !important;">Nomor HP</th>
                  <?php foreach ($types as $typeName): ?>
                    <th class="text-center" style="min-width:120px;background-color:#f6f7fb;color:#344054;font-size:0.9rem;font-weight:500;padding:10px 8px;border:1px solid #e8e9ed;white-space:nowrap;text-align:center !important;"><?php echo htmlspecialchars($typeName, ENT_QUOTES, 'UTF-8'); ?></th>
                  <?php endforeach; ?>
                  <th class="text-center" style="min-width:130px;background-color:#f6f7fb;color:#344054;font-size:0.9rem;font-weight:500;padding:10px 8px;border:1px solid #e8e9ed;white-space:nowrap;text-align:center !important;">Total Saldo</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($members)): ?>
                  <tr>
                    <td colspan="<?php echo 4 + count($types); ?>" class="text-center text-muted py-4">
                      <?php if ($search !== ''): ?>
                        Tidak ada anggota aktif yang cocok dengan "<strong><?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?></strong>".
                      <?php else: ?>
                        Tidak ada anggota aktif yang dapat ditampilkan.
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $rowNo = 1; ?>
                  <?php foreach ($report['rows'] as $row): ?>
                    <tr>
                      <td class="text-center"><?php echo $rowNo++; ?></td>
                      <td class="text-left"><?php echo htmlspecialchars($row['member']['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></td>
                      <td class="text-center"><?php echo htmlspecialchars($row['member']['no_hp'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                      <?php foreach ($types as $typeId => $typeName): ?>
                        <td class="text-right"><?php echo rekap_tabungan_format_balance_cell($row['amounts'][$typeId] ?? 0); ?></td>
                      <?php endforeach; ?>
                      <td class="text-right total-saldo-cell"><?php echo rekap_tabungan_format_balance_cell($row['total']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
              <?php if (!empty($members)): ?>
              <tfoot>
                <tr>
                  <th colspan="3" class="text-end">Total Semua:</th>
                  <?php foreach ($report['totals'] as $amount): ?>
                    <th class="text-right"><?php echo rekap_tabungan_format_balance_cell($amount); ?></th>
                  <?php endforeach; ?>
                  <th class="text-right total-saldo-cell"><?php echo rekap_tabungan_format_balance_cell($report['grand_total']); ?></th>
                </tr>
              </tfoot>
              <?php endif; ?>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const searchInput = document.getElementById('rekap_search_input');
  const table = document.getElementById('rekap_table');
  const tbody = table.querySelector('tbody');
  
  if (searchInput && tbody) {
    searchInput.addEventListener('oninput' in searchInput ? 'input' : 'keyup', function() {
      const searchTerm = this.value.toLowerCase().trim();
      const rows = tbody.querySelectorAll('tr');
      
      rows.forEach(row => {
        // Skip the "no results" message row
        if (row.querySelector('td[colspan]')) {
          row.style.display = searchTerm === '' ? 'table-row' : 'none';
          return;
        }
        
        // Get text content from name column (2nd td) and filter by name starting with search term
        const cells = row.querySelectorAll('td');
        if (cells.length < 2) {
          row.style.display = 'table-row';
          return;
        }
        
        const nameCell = cells[1].textContent.toLowerCase();
        const match = nameCell.startsWith(searchTerm);
        row.style.display = match ? 'table-row' : 'none';
      });
    });
  }
});
</script>

<?php include "../dashboard/js.php"; ?>