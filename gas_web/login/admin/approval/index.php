<?php
// ============================================================
// REDIRECT HARUS PALING ATAS — sebelum output apapun
// ============================================================
if (!isset($_GET['mode'])) {
    $q = 'mode=approval';
    if (isset($_GET['type'])) {
        $q .= '&type=' . urlencode($_GET['type']);
    }
    header('Location: ?' . $q);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

  <?php include "../dashboard/head.php"; ?>

  <body>
    
    <?php include "../dashboard/icon.php"; ?>
    
    <?php include "../dashboard/header.php"; ?>

    <?php       
    // Koneksi sudah ada dari head.php
    include "../../koneksi/fungsi_indotgl.php";
    include "../../koneksi/fungsi_waktu.php";

    // Simple mode: fixed two tabs (Pinjaman Biasa / Pinjaman Kredit)
    // Use ?type=kredit to open the kredit tab; default is 'biasa'.
    $current_type = (isset($_GET['type']) && strtolower($_GET['type']) === 'kredit') ? 'kredit' : 'biasa';

    // detect mode: approval or pembayaran
    // $_GET['mode'] sudah pasti ada karena redirect di atas sudah handle
    $mode = strtolower(trim($_GET['mode']));
    $isPayment = ($mode === 'pembayaran');
    $filter = isset($_GET['filter']) ? strtolower(trim($_GET['filter'])) : 'tunai';
    $heading = $isPayment ? 'Pembayaran Pinjaman' : 'Persetujuan Pinjaman';
    $approvalError = null; // kept for compatibility with existing markup
    ?>

    <div class="container-fluid">
      <div class="row">

      <?php include "../dashboard/menu.php"; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
          <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div class="btn-toolbar mb-2 mb-md-0"></div>
          </div>

          <style>
          /* Page-specific styles for approval UI */
          .filter-pills { display:inline-flex; padding:6px; background:#f6f7f9; border-radius:8px; }
          .filter-pill { border:0; padding:6px 12px; border-radius:6px; background:transparent; color:#333; cursor:pointer; font-weight:600; display:inline-flex; align-items:center; gap:8px; }
          .filter-pill.active { background:#fff; box-shadow:0 1px 2px rgba(0,0,0,0.06); }

          /* Allow dropdowns to escape the scroll container and sit above pagination */
          .table-responsive { overflow: visible; }

          /* Table cosmetics: tighter spacing, vertical centering, hover and numeric alignment */
          .card .card-header { background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; }
          #approval_table th, #approval_table td { vertical-align: middle; padding: .65rem .75rem; }
          #approval_table thead th { font-weight:600; }
          #approval_table tbody tr:hover { background: #fafafa; }
          #approval_table td:last-child { text-align: center; }

          .action-wrapper { position:relative; display:inline-block; }
          .action-toggle { 
            border:0; 
            background:transparent; 
            font-size:20px; 
            cursor:pointer; 
            color:#666; 
            padding:4px 8px; 
            border-radius:4px;
            transition: all 0.2s ease;
          }
          .action-toggle:hover { 
            background:#f0f0f0; 
            color:#333;
          }
          
          .action-dropdown { 
            position:fixed;
            background:#fff; 
            border:1px solid #ddd; 
            border-radius:8px; 
            box-shadow:0 10px 40px rgba(0,0,0,0.12); 
            z-index:9999; 
            padding:8px;
            min-width:140px;
            display:none;
          }
          .action-dropdown.visible { 
            display:block !important; 
          }
          .action-dropdown .dropdown-item { 
            display:block; 
            width:100%; 
            padding:10px 12px; 
            border:0; 
            text-align:left; 
            background:transparent; 
            cursor:pointer; 
            border-radius:6px; 
            font-weight:500;
            font-size:14px;
            transition: background 0.15s ease;
          }
          .action-dropdown .dropdown-item:hover { 
            background:#f5f5f5; 
          }
          .action-dropdown .btn-approve { 
            color:#fff; 
            background:#28a745;
            margin-bottom:4px;
          }
          .action-dropdown .btn-approve:hover { 
            background:#218838; 
          }
          .action-dropdown .btn-reject { 
            color:#fff; 
            background:#dc3545;
          }
          .action-dropdown .btn-reject:hover { 
            background:#c82333; 
          }

          #approval_table {
            font-size: 0.88rem;
            table-layout: fixed;
            width: 100%;
          }
          #approval_table th {
            padding: 10px 8px;
            white-space: nowrap;
            font-weight: 700;
            background-color: #f6f7fb;
            border: 1px solid #e8e9ed;
            color: #344054;
            font-size: 0.9rem;
            text-align: center !important;
          }
          #approval_table thead th.sorting:after,
          #approval_table thead th.sorting_asc:after,
          #approval_table thead th.sorting_desc:after,
          #approval_table thead th.sorting:before,
          #approval_table thead th.sorting_asc:before,
          #approval_table thead th.sorting_desc:before,
          #approval_table thead th:after,
          #approval_table thead th:before {
            display: none !important;
            content: none !important;
            background-image: none !important;
          }

          #approval_table td {
            padding: 10px 8px;
            vertical-align: middle;
            overflow: hidden;
            border: 1px solid #eef0f4;
            color: #222;
            text-overflow: ellipsis;
          }

          #approval_table th:nth-child(1),
          #approval_table td:nth-child(1) { width: 4%; min-width: 35px; white-space: nowrap; }
          #approval_table th:nth-child(2),
          #approval_table td:nth-child(2) { width: 12%; min-width: 95px; white-space: nowrap; }
          #approval_table th:nth-child(3),
          #approval_table td:nth-child(3) { width: 18%; min-width: 130px; }
          #approval_table th:nth-child(4),
          #approval_table td:nth-child(4) { width: 15%; min-width: 110px; white-space: nowrap; }
          #approval_table th:nth-child(5),
          #approval_table td:nth-child(5) { width: 12%; min-width: 95px; white-space: nowrap; }
          #approval_table th:nth-child(6),
          #approval_table td:nth-child(6) { width: 12%; min-width: 90px; white-space: nowrap; }
          #approval_table th:nth-child(7),
          #approval_table td:nth-child(7) { width: 10%; min-width: 85px; }
          #approval_table th:nth-child(8),
          #approval_table td:nth-child(8) { width: 8%; min-width: 65px; white-space: nowrap; }

          .table-responsive { overflow-x: auto; max-width: 100%; }

          #approval_table tbody tr:hover { background: #fbfcff; }

          .status-pill { padding: .35rem .5rem; font-size: .78rem; border-radius: 6px; margin: 2px; }

          .btn-setor-manual {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            background: linear-gradient(180deg, #ff7a1a 0%, #ff6b00 100%);
            color: #fff;
            text-decoration: none;
            border: 0;
            border-radius: 10px;
            font-weight: 600;
            box-shadow: 0 6px 18px rgba(255,107,0,0.12);
            transition: transform 0.08s ease, box-shadow 0.12s ease;
          }
          .btn-setor-manual,
          .btn-setor-manual:link,
          .btn-setor-manual:visited,
          .btn-setor-manual:hover,
          .btn-setor-manual:focus,
          .btn-setor-manual:active {
            color: #fff !important;
            text-decoration: none !important;
          }
          .btn-setor-manual:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(255,107,0,0.14); }
          .btn-setor-manual:active { transform: translateY(0); }
          .btn-setor-icon { display:inline-block; width:20px; height:20px; text-align:center; line-height:18px; background:rgba(255,255,255,0.12); border-radius:6px; font-weight:700; color:#fff; }
          .btn-setor-label { font-size:0.95rem; color:#fff; }
          </style>

          <!-- ISI HALAMAN -->
          <div class="row row-sm">
              <div class="col-lg-12">
                  <div class="card">
                      <div class="card-header" align="center">
                          <h5 class="mb-0"><?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?></h5>
                      </div>
                      <div class="card-body">
                            <?php if ($isPayment): ?>
                            <div class="mb-3 d-flex align-items-center">
                              <div>
                                <a id="btn_setor_manual" class="btn btn-setor-manual" href="/gas/gas_web/login/admin/cash_payments.php" role="button">
                                  <span class="btn-setor-icon">+</span>
                                  <span class="btn-setor-label">Pembayaran Pinjaman Manual</span>
                                </a>
                              </div>
                            </div>
                            <?php endif; ?>
                          <?php if ($approvalError): ?>
                            <div class="alert alert-warning mb-0">
                              <?php echo htmlspecialchars($approvalError, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                          <?php else: ?>
                            <!-- Filters -->
                            <div class="mb-3">
                              <div class="d-flex align-items-center gap-3">
                                <div class="row g-2 align-items-center">
                                  <div class="col-auto">
                                    <?php if (!$isPayment): ?>
                                      <select id="filter_status" class="form-select form-select-sm" style="min-width: 160px;">
                                        <option value="all">Semua</option>
                                        <option value="pending">Menunggu</option>
                                        <option value="approved">Disetujui</option>
                                        <option value="rejected">Ditolak</option>
                                      </select>
                                    </div>
                                    <div class="col-auto">
                                      <select id="filter_type" class="form-select form-select-sm" style="min-width: 160px;">
                                        <option value="biasa">Pinjaman Biasa</option>
                                        <option value="kredit">Pinjaman Kredit</option>
                                      </select>
                                    </div>
                                    <div class="col-auto">
                                      <button id="btn_apply_filters" class="btn btn-sm btn-primary">Terapkan</button>
                                    </div>
                                    <?php else: ?>
                                      <select id="filter_status" class="form-select form-select-sm" style="min-width: 160px;">
                                        <option value="tunai">Uang Tunai</option>
                                        <option value="saldo">Saldo Tabungan</option>
                                      </select>
                                    </div>
                                    <div class="col-auto">
                                      <button id="btn_apply_filters" class="btn btn-sm btn-primary">Terapkan</button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                              </div>
                            </div>

                            <!-- DataTable -->
                            <div class="table-responsive">
                              <table class="table table-bordered table-hover mb-0 text-nowrap border-bottom w-100" id="approval_table">
                                <thead></thead>
                                <tbody></tbody>
                              </table>
                            </div>
                          <?php endif; ?>
                      </div>
                  </div>
              </div>
          </div>

        </main>

      </div>
    </div>

    <!-- Detail modal -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Detail Pengajuan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="text-center text-muted">Memuat...</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Confirm Approve Modal -->
    <div class="modal fade" id="confirmApproveModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Konfirmasi Persetujuan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p>Apakah Anda yakin menyetujui pinjaman ini?</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-success" id="confirmApproveBtn">Terima</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Confirm Reject Modal -->
    <div class="modal fade" id="confirmRejectModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content compact-reject">
          <div class="modal-header">
            <h6 class="modal-title">Konfirmasi Penolakan</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2">Masukkan alasan penolakan <strong>(wajib)</strong>:</p>
            <textarea id="rejectReason" class="form-control form-control-sm" rows="2" placeholder="Alasan penolakan..."></textarea>
            <div id="rejectReasonFeedback" class="invalid-feedback d-none">Alasan penolakan wajib diisi.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-danger btn-sm" id="confirmRejectBtn">Tolak</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Confirm Cash Payment Reject Modal -->
    <div class="modal fade" id="confirmCashRejectModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content compact-reject">
          <div class="modal-header">
            <h6 class="modal-title">Konfirmasi Penolakan Pembayaran</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <p class="mb-2">Apakah Anda yakin ingin menolak seluruh cicilan pinjaman yang masuk dalam baris ini?</p>
            <p class="mb-2 text-danger"><strong>Alasan penolakan (wajib diisi):</strong></p>
            <textarea id="cashRejectReason" class="form-control" rows="3" placeholder="Masukkan alasan penolakan pembayaran..."></textarea>
            <div id="cashRejectReasonFeedback" class="invalid-feedback d-none" style="display: block !important;">Alasan penolakan wajib diisi sebelum menolak pembayaran.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="button" class="btn btn-danger btn-sm" id="confirmCashRejectBtn">Tolak Pembayaran</button>
          </div>
        </div>
      </div>
    </div>

    <style>
    .modal-content.compact-reject { padding: 6px; border-radius: 8px; }
    .modal-dialog.modal-sm { max-width: 420px; }
    #manualPaymentModal .modal-dialog { max-width: 820px; }
    #manual_results .manual-payment-table { width: 100%; table-layout: auto; }
    #manual_results .manual-payment-table thead th { text-align: center !important; }
    #manual_results .manual-payment-table th,
    #manual_results .manual-payment-table td { padding: .6rem .65rem; vertical-align: middle; }
    #manual_results .manual-payment-table th,
    #manual_results .manual-payment-table td:not(.manual-col-ket) { white-space: nowrap; }
    #manual_results .manual-col-ket { white-space: normal; overflow: visible; text-overflow: clip; word-break: break-word; }
    </style>

    <!-- Manual payment modal -->
    <div class="modal fade" id="manualPaymentModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Pembayaran Pinjaman Manual</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Pilih pengguna (akun disetujui)</label>
              <div class="input-group">
                <select id="manual_user_id" class="form-select form-select-sm">
                  <option value="">Memuat pengguna...</option>
                </select>
                <button id="manual_search_btn" class="btn btn-sm btn-primary" disabled>Cari</button>
              </div>
            </div>
            <div id="manualPaymentAlertContainer" style="display:none;" class="mb-2">
              <div id="manualPaymentAlert" class="alert alert-success d-flex justify-content-between align-items-center" role="alert">
                <div id="manualPaymentAlertText">Berhasil menandai cicilan.</div>
                <div><button id="manualPaymentAlertOk" class="btn btn-sm btn-light">OK</button></div>
              </div>
            </div>
            <div id="manual_results">
              <div class="text-muted">Pilih pengguna lalu klik <strong>Cari</strong> untuk melihat cicilan berstatus menunggu/ditolak.</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            <button id="manual_mark_paid_btn" type="button" class="btn btn-success btn-sm" disabled>Tandai Lunas</button>
          </div>
        </div>
      </div>
    </div>

    <?php include "../dashboard/js.php"; ?>

    <!-- DATA TABLE JS --> 
    <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
    <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
    <script src="../../../assets/plugins/datatable/dataTables.responsive.min.js"></script>

    <script>
    // Manual payment modal logic
    (function(){
      var apiBase = '/gas/gas_web/flutter_api';
      var $modal = $('#manualPaymentModal');
      var $results = $('#manual_results');
      var $searchBtn = $('#manual_search_btn');
      var $userSelect = $('#manual_user_id');
      var $markBtn = $('#manual_mark_paid_btn');
      var selectedIds = new Set();
      var approvedUsers = [];

      function loadApprovedUsers(callback) {
        var url = apiBase + '/get_approved_users.php';
        $searchBtn.prop('disabled', true);
        $userSelect.prop('disabled', true);
        $.ajax({
          url: url, method: 'GET', dataType: 'json', timeout: 15000
        }).done(function(resp){
          if (resp && resp.success) {
            approvedUsers = resp.data || [];
            var opts = [];
            if (approvedUsers.length === 0) {
              opts.push('<option value="">(tidak ada pengguna disetujui)</option>');
              $searchBtn.prop('disabled', true);
            } else {
              opts.push('<option value="">-- pilih pengguna --</option>');
              approvedUsers.forEach(function(u){
                opts.push('<option value="'+u.id_pengguna+'">'+u.name+' ('+u.id_pengguna+')</option>');
              });
              $searchBtn.prop('disabled', false);
            }
            $userSelect.html(opts.join('\n'));
            $userSelect.prop('disabled', false);
            if (typeof callback === 'function') callback();
          } else {
            $results.html('<div class="text-danger">Gagal memuat daftar pengguna: '+(resp && resp.message ? resp.message : 'Unknown')+'</div>');
          }
        }).fail(function(xhr, status, err){
          $results.html('<div class="text-danger">Gagal memuat daftar pengguna (permintaan gagal).</div>');
        });
      }

      $(document).on('click', '#btn_setor_manual', function(e){
        e.preventDefault();
        $results.html('<div class="text-muted">Pilih pengguna lalu klik <strong>Cari</strong> untuk melihat cicilan berstatus menunggu/ditolak.</div>');
        selectedIds.clear();
        $markBtn.prop('disabled', true);
        $('#manualPaymentAlertContainer').hide();
        loadApprovedUsers();
        var m = new bootstrap.Modal(document.getElementById('manualPaymentModal'));
        m.show();
      });

      function renderResults(rows) {
        if (!rows || rows.length === 0) {
          $results.html('<div class="text-muted">Tidak ditemukan cicilan berstatus menunggu/ditolak untuk pengguna tersebut.</div>');
          return;
        }
        var html = [];
        html.push('<div class="table-responsive">');
        html.push('<table class="table table-sm table-hover manual-payment-table mb-0">');
        html.push('<colgroup><col style="width:38px;"><col style="width:58px;"><col style="width:112px;"><col style="width:112px;"><col style="width:108px;"><col></colgroup>');
        html.push('<thead><tr><th class="text-center"></th><th class="text-center">No</th><th class="text-center">Jumlah</th><th class="text-center">Jatuh Tempo</th><th class="text-center">Status</th><th class="text-center">Keterangan</th></tr></thead>');
        html.push('<tbody>');
        rows.forEach(function(r){
          var id = r.id;
          html.push('<tr>');
          html.push('<td class="text-center"><input type="checkbox" class="manual-cicilan-checkbox" data-id="'+id+'" /></td>');
          html.push('<td class="text-center">'+ (r.no_cicilan || '') +'</td>');
          html.push('<td class="text-center">'+ (r.jumlah_cicilan ? formatRupiah(r.jumlah_cicilan) : '-') +'</td>');
          html.push('<td class="text-center">'+ (r.tanggal_jatuh_tempo ? formatDateOnly(r.tanggal_jatuh_tempo) : '-') +'</td>');
          html.push('<td class="text-center">'+ formatPaymentStatusBadge(r.status) +'</td>');
          var desc = extractKeteranganBase(r.keterangan || '');
          var method = 'Uang Tunai';
          var finalDesc = desc ? desc + ', Metode Pembayaran "' + method + '".' : '';
          var escapedDesc = $('<div>').text(finalDesc).html();
          html.push('<td class="text-start manual-col-ket" title="'+ escapedDesc +'">'+ escapedDesc +'</td>');
          html.push('</tr>');
        });
        html.push('</tbody></table></div>');
        $results.html(html.join('\n'));
      }

      function formatPaymentStatusBadge(status) {
        var s = String(status || 'pending').trim().toLowerCase();
        if (s === 'pending' || s === 'menunggu' || s === 'proses') return '<span class="badge bg-warning">Menunggu</span>';
        if (s === 'rejected' || s === 'ditolak') return '<span class="badge bg-danger">Ditolak</span>';
        if (s === 'approved' || s === 'disetujui' || s === 'paid' || s === 'lunas' || s === 'dibayar' || s === 'success' || s === 'berhasil') return '<span class="badge bg-success">Disetujui</span>';
        return '<span class="badge bg-secondary">' + (s ? (s.charAt(0).toUpperCase() + s.slice(1)) : '-') + '</span>';
      }

      function doSearch() {
        var uid = ($userSelect.val()||'').trim();
        if (!uid) { alert('Pilih pengguna terlebih dahulu.'); return; }
        $results.html('<div class="text-muted">Mencari cicilan...</div>');
        $.ajax({
          url: apiBase + '/get_unpaid_cicilan_by_user.php',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ id_pengguna: uid }),
          dataType: 'json',
          timeout: 15000
        }).done(function(resp){
          if (resp && resp.success) {
            renderResults(resp.data || []);
            selectedIds.clear();
            $markBtn.prop('disabled', true);
          } else {
            $results.html('<div class="text-danger">Gagal mengambil data: '+(resp && resp.message ? resp.message : 'Unknown')+'</div>');
          }
        }).fail(function(xhr, s, e){
          $results.html('<div class="text-danger">Terjadi kesalahan saat mengambil data cicilan.</div>');
        });
      }

      $searchBtn.on('click', function(e){ e.preventDefault(); doSearch(); });
      $userSelect.on('change', function(){ if ($(this).val()) doSearch(); });

      $(document).on('change', '.manual-cicilan-checkbox', function(){
        var id = $(this).data('id');
        if (this.checked) selectedIds.add(String(id)); else selectedIds.delete(String(id));
        $markBtn.prop('disabled', selectedIds.size === 0);
      });

      $markBtn.on('click', async function(){
        if (selectedIds.size === 0) return;
        var confirmed = await showAdminConfirmationDialog({
          title: 'Konfirmasi Pelunasan',
          message: 'Apakah Anda yakin ingin menandai cicilan terpilih sebagai lunas?',
          confirmText: 'Ya, Tandai Lunas',
          cancelText: 'Batal',
          confirmButtonClass: 'btn-success'
        });
        if (!confirmed) return;
        var ids = Array.from(selectedIds).map(function(x){return parseInt(x,10);});
        $markBtn.prop('disabled', true).text('Memproses...');
        $.ajax({
          url: apiBase + '/manual_mark_paid.php',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ cicilan_ids: ids }),
          dataType: 'json',
          timeout: 20000
        }).done(function(resp){
          $markBtn.prop('disabled', false).text('Tandai Lunas');
          if (resp && resp.success) {
            selectedIds.clear();
            $('#manualPaymentAlertContainer').hide();
            $markBtn.prop('disabled', true).text('Tandai Lunas');
            $results.html('<div class="text-muted">Pilih pengguna lalu klik <strong>Cari</strong> untuk melihat cicilan berstatus menunggu/ditolak.</div>');
            if (approvalTable) approvalTable.ajax.reload(null, false);
            try {
              var modalInst = bootstrap.Modal.getInstance(document.getElementById('manualPaymentModal'));
              if (modalInst) modalInst.hide();
            } catch(e) {}
            showAdminInfoDialog({ title: 'Pelunasan Berhasil', message: 'Cicilan berhasil ditandai lunas: ' + (resp.updated||[]).join(', ') });
          } else {
            showAdminInfoDialog({ title: 'Pelunasan Gagal', message: (resp && resp.message ? resp.message : 'Terjadi kesalahan yang tidak diketahui.') });
          }
        }).fail(function(){
          showAdminInfoDialog({ title: 'Gangguan Proses Pembayaran', message: 'Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.' });
          $markBtn.prop('disabled', false).text('Tandai Lunas');
        });
      });

      $(document).on('click', '#manualPaymentAlertOk', function(){
        $('#manualPaymentAlertContainer').hide();
        try { var m = bootstrap.Modal.getInstance(document.getElementById('manualPaymentModal')); if (m) m.hide(); } catch(e) {}
      });

      function formatRupiah(value){
        if (value === null || value === undefined || value === '') return '-';
        var s = String(value).trim().replace(/[^0-9\-,\.]/g, '');
        if (s.indexOf('.') !== -1 && s.indexOf(',') !== -1) { s = s.replace(/\./g, ''); s = s.replace(/,/g, '.'); }
        else if (s.indexOf('.') !== -1) { var parts = s.split('.'); if (parts.length>1 && parts[parts.length-1].length===3) s = s.replace(/\./g,''); }
        else if (s.indexOf(',') !== -1) { s = s.replace(/,/g,'.'); }
        var n = Number(s) || 0; return 'Rp ' + n.toLocaleString('id-ID');
      }
      function formatDateOnly(dateString){ if (!dateString) return '-'; var d = new Date(dateString.replace(' ', 'T')); if (isNaN(d.getTime())) { var parts=dateString.split(' ')[0].split('-'); if (parts.length===3) return parts[2]+'/'+parts[1]+'/'+parts[0]; return dateString; } var pad=function(n){return('0'+n).slice(-2)}; return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear(); }
    })();
    </script>

    <script>
    var approvalTable = null;
    var activeType = '<?php echo $current_type; ?>';
    var isPayment = <?php echo json_encode($isPayment); ?>;
    var CURRENT_STATUS = isPayment ? '<?php echo $filter; ?>' : 'all';

    function formatRupiah(value){
      if (value === null || value === undefined || value === '') return '-';
      var s = String(value).trim().replace(/[^0-9\-,\.]/g, '');
      if (s.indexOf('.') !== -1 && s.indexOf(',') !== -1) { s = s.replace(/\./g, ''); s = s.replace(/,/g, '.'); }
      else if (s.indexOf('.') !== -1) { var parts = s.split('.'); if (parts.length > 1 && parts[parts.length-1].length === 3) s = s.replace(/\./g, ''); }
      else if (s.indexOf(',') !== -1) { s = s.replace(/,/g, '.'); }
      var n = Number(s) || 0;
      return 'Rp ' + n.toLocaleString('id-ID');
    }

    function formatDateOnly(dateString) {
      if (!dateString) return '-';
      var d = new Date(dateString.replace(' ', 'T'));
      if (isNaN(d.getTime())) {
        var parts = dateString.split(' ')[0].split('-');
        if (parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
        return dateString;
      }
      var pad = function(n){ return ('0'+n).slice(-2); };
      return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear();
    }

    function extractKeteranganBase(value) {
      if (!value) return '';
      var raw = String(value);
      var compact = raw.replace(/\r?\n/g, ' ').replace(/\s+/g, ' ').trim();
      var m = compact.match(/Cicilan ke-\d+\s+dari\s+\d+/i);
      if (m && m[0]) return m[0].replace(/\s+/g, ' ').trim();
      return compact.replace(/\[[^\]]*\]/g, ' ').replace(/\b\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}\b/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function formatKeterangan(value) {
      if (!value) return '';
      var base = extractKeteranganBase(value);
      var method = '';
      if (/\[CASH_REQUESTED/i.test(String(value))) method = 'Metode Pembayaran "Uang Tunai".';
      else if (/\[CASH_PAID/i.test(String(value))) method = 'Lunas';
      return base + (method ? ', ' + method : '');
    }

    function formatDateIndo(dateString){
      if (!dateString) return '-';
      var s = String(dateString).trim();
      var d = new Date(s.replace(' ', 'T'));
      if (isNaN(d.getTime())) {
        var parts = s.split(' '); var datePart = parts[0] || ''; var timePart = parts[1] || '00:00:00';
        var dp = datePart.split('-'); var tp = timePart.split(':');
        if (dp.length === 3) d = new Date(dp[0], dp[1]-1, dp[2], parseInt(tp[0]||0,10), parseInt(tp[1]||0,10), parseInt(tp[2]||0,10));
      }
      if (!d || isNaN(d.getTime())) return s;
      function pad(n){ return ('0'+n).slice(-2); }
      return pad(d.getDate()) + '/' + pad(d.getMonth()+1) + '/' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()) + ' WIB';
    }

    function columnsFor(type) {
      if (isPayment) {
        return [
          { data: null, title: 'No', orderable:false, className: 'text-center' },
          { data: 'id_pengguna', title: 'ID Akun', className: 'text-center' },
          { data: 'name', title: 'Nama Anggota', className: 'text-start' },
          { data: 'amount', title: 'Jumlah (Rp)', className: 'text-end', render: function(d){ return formatRupiah(d); } },
          { data: 'date', title: 'Jatuh Tempo', className: 'text-center', render: function(d){ return formatDateOnly(d); } },
          { data: 'keterangan', title: 'Keterangan', className: 'text-start', render: function(d){ return formatKeterangan(d); } },
          { data: 'status', title: 'Status', className: 'text-center', render: function(d){ var s = String(d||'pending').trim().toLowerCase(); var map = { 'pending':'bg-warning','menunggu':'bg-warning','proses':'bg-warning','approved':'bg-success','disetujui':'bg-success','paid':'bg-success','lunas':'bg-success','dibayar':'bg-success','success':'bg-success','berhasil':'bg-success','rejected':'bg-danger','ditolak':'bg-danger' }; var labelMap = { 'pending':'Menunggu','menunggu':'Menunggu','proses':'Menunggu','approved':'Disetujui','disetujui':'Disetujui','paid':'Dibayar','lunas':'Dibayar','dibayar':'Dibayar','success':'Dibayar','berhasil':'Dibayar','rejected':'Ditolak','ditolak':'Ditolak' }; var label = labelMap[s] || (s ? (s.charAt(0).toUpperCase()+s.slice(1)) : '-'); return '<span class="badge '+(map[s]||'bg-secondary')+'">'+label+'</span>'; } },
          { data: null, title: 'Aksi', orderable:false, searchable:false, className: 'text-center' }
        ];
      }
      if (type === 'kredit') {
        return [
          { data: null, title: 'No', orderable:false, className: 'text-center' },
          { data: 'date', title: 'Tanggal Pengajuan', className: 'text-center', render: function(d){ return formatDateIndo(d); } },
          { data: 'name', title: 'Nama Anggota', className: 'text-start' },
          { data: 'nama_barang', title: 'Nama Barang', className: 'text-start' },
          { data: 'harga', title: 'Harga', className: 'text-end', render: function(d){ return formatRupiah(d); } },
          { data: 'dp', title: 'DP', className: 'text-end', render: function(d){ return formatRupiah(d); } },
          { data: 'total_bayar', title: 'Total Bayar', className: 'text-end', render: function(d){ return formatRupiah(d); } },
          { data: 'status', title: 'Status', className: 'text-center', render: function(d){ var s = (d||'pending'); var map = { 'pending':'bg-warning','approved':'bg-success','rejected':'bg-danger' }; var labelMap = { 'pending':'Menunggu','approved':'Disetujui','rejected':'Ditolak' }; var label = labelMap[s] || (s.charAt(0).toUpperCase()+s.slice(1)); return '<span class="badge '+(map[s]||'bg-secondary')+'">'+label+'</span>'; } },
          { data: null, title: 'Aksi', orderable:false, searchable:false, className: 'text-center' }
        ];
      }
      return [
        { data: null, title: 'No', orderable:false, className: 'text-center' },
        { data: 'date', title: 'Tanggal', className: 'text-center', render: function(d){ return formatDateIndo(d); } },
        { data: 'name', title: 'Nama Anggota', className: 'text-start' },
        { data: 'amount', title: 'Jumlah Pinjaman', className: 'text-end', render: function(d){ return formatRupiah(d); } },
        { data: 'tenor', title: 'Tenor', className: 'text-center', render: function(d){ return (d && parseInt(d) > 0) ? (parseInt(d) + ' bulan') : '-'; } },
        { data: 'status', title: 'Status', className: 'text-center', render: function(d){ var s = (d||'pending'); var map = { 'pending':'bg-warning','approved':'bg-success','rejected':'bg-danger' }; var labelMap = { 'pending':'Menunggu','approved':'Disetujui','rejected':'Ditolak' }; var label = labelMap[s] || (s.charAt(0).toUpperCase()+s.slice(1)); return '<span class="badge '+(map[s]||'bg-secondary')+'">'+label+'</span>'; } },
        { data: null, title: 'Aksi', orderable:false, searchable:false, className: 'text-center', render: function(d){ return d || ''; } }
      ];
    }

    function initApprovalTable(type) {
      if (approvalTable) {
        approvalTable.clear().destroy();
        $('#approval_table').empty();
        $('#approval_table').append('<thead></thead><tbody></tbody>');
      }
      var cols = columnsFor(type);
      var $thead = $('#approval_table thead');
      var tr = '<tr>' + cols.map(function(c){ return '<th>' + (c.title||'') + '</th>'; }).join('') + '</tr>';
      $thead.html(tr);

      approvalTable = $('#approval_table').DataTable({
        ajax: {
          url: '../../../api/approval_pinjaman.php' + (isPayment ? '?mode=pembayaran' : ''),
          type: 'GET',
          data: function(d){
            if (!isPayment) { d.type = type; d.status = CURRENT_STATUS; }
            else { d.filter = CURRENT_STATUS; }
          },
          dataSrc: function(json) {
            if (!json || typeof json !== 'object') { console.error('Invalid JSON response', json); return []; }
            if (json.error) { console.warn('API error:', json.error); return json.data || []; }
            return json.data || [];
          }
        },
        columns: cols,
        order: isPayment ? [[4, 'asc']] : [[1, 'asc']],
        pageLength: 10,
        lengthChange: false,
        searching: false,
        responsive: !isPayment,
        autoWidth: false,
        createdRow: function(row, data, dataIndex){
          var start = 0;
          try { var pinfo = approvalTable.page.info(); start = pinfo.start || 0; } catch(e) { start = 0; }
          $('td:eq(0)', row).html(start + dataIndex + 1);

          var $actionCell = $('td:last', row);
          var id = data.id;
          if (isPayment) {
            var status = String(data.status||'').trim().toLowerCase();
            if (status === 'pending') {
              var actionHtml = '<div class="action-wrapper">'
                + '<button class="action-toggle" data-id="'+id+'" title="Opsi aksi">&#x22EE;</button>'
                + '<div class="action-dropdown">'
                + '<button class="dropdown-item btn-approve" data-id="'+id+'">✓ Setujui</button>'
                + '<button class="dropdown-item btn-reject" data-id="'+id+'">✗ Tolak</button>'
                + '</div></div>';
              $actionCell.html(actionHtml);
            } else { $actionCell.empty(); }
          } else {
            var status = String(data.status||'').trim().toLowerCase();
            var actionHtml = '<div class="action-wrapper">'
              + '<button class="action-toggle" data-id="'+id+'" title="Opsi aksi">&#x22EE;</button>'
              + '<div class="action-dropdown">'
              + '<button class="dropdown-item btn-detail" data-id="'+id+'">📄 Detail</button>';
            if (status === 'pending') {
              actionHtml += '<button class="dropdown-item btn-approve" data-id="'+id+'">✓ Terima</button>'
                         + '<button class="dropdown-item btn-reject" data-id="'+id+'">✗ Tolak</button>';
            }
            actionHtml += '</div></div>';
            $actionCell.html(actionHtml);
          }
        },
        error: function(xhr, error, thrown){ console.error('DataTables error', error, thrown); }
      });

      try {
        if ($('#filter_status').length) $('#filter_status').val(CURRENT_STATUS);
        if ($('#filter_type').length) $('#filter_type').val(activeType || 'biasa');
      } catch(e) {}
      activeType = type;
    }

    $(document).ready(function(){
      initApprovalTable(activeType);
      if (isPayment) {
        var f = '<?php echo isset($_GET['filter']) ? $_GET['filter'] : ''; ?>';
        if (f) { CURRENT_STATUS = f; $('#filter_status').val(f); }
      }

      $(document).ajaxError(function(event, jqXHR, ajaxSettings){
        if (ajaxSettings && ajaxSettings.url && ajaxSettings.url.indexOf('approval_pinjaman.php') !== -1) {
          console.error('AJAX failed for approval_pinjaman.php:', jqXHR && jqXHR.responseText ? jqXHR.responseText : '(no response)');
        }
      });
      if ($.fn && $.fn.dataTable && $.fn.dataTable.ext) $.fn.dataTable.ext.errMode = 'none';

      if (!isPayment) {
        $('#btn_apply_filters').on('click', function(e){
          e.preventDefault();
          CURRENT_STATUS = $('#filter_status').val() || 'all';
          var newType = $('#filter_type').val() || 'biasa';
          if (newType !== activeType) initApprovalTable(newType);
          else if (approvalTable) approvalTable.ajax.reload(null, false);
        });
      }
      if (isPayment) {
        $('#btn_apply_filters').on('click', function(e){
          e.preventDefault();
          CURRENT_STATUS = $('#filter_status').val() || 'tunai';
          if (approvalTable) approvalTable.ajax.reload(null, false);
          if (history && history.replaceState) {
            var base = window.location.protocol + '//' + window.location.host + window.location.pathname;
            history.replaceState(null, '', base + '?mode=pembayaran&filter=' + encodeURIComponent(CURRENT_STATUS));
          }
        });
      }

      if (isPayment) {
        var baseUrl = window.location.protocol + '//' + window.location.host;
        var approveUrl = baseUrl + '/gas/gas_web/flutter_api/approve_cash_payment.php';
        var rejectUrl  = baseUrl + '/gas/gas_web/flutter_api/reject_cash_payment.php';

        async function approveCash(id) {
          var confirmed = await showAdminConfirmationDialog({ title: 'Konfirmasi Pembayaran Tunai', message: 'Apakah Anda yakin ingin menandai cicilan #' + id + ' sebagai dibayar tunai?', confirmText: 'Ya, Tandai Dibayar', cancelText: 'Batal', confirmButtonClass: 'btn-success' });
          if (!confirmed) return;
          var $btn = $('button[data-id="'+id+'"].btn-approve').prop('disabled', true);
          var originalText = $btn.text(); $btn.text('Memproses...');
          $.ajax({ url: approveUrl, method: 'POST', contentType: 'application/json', data: JSON.stringify({cicilan_id: id}), dataType: 'json', timeout: 15000 })
          .done(function(resp){
            if (resp && resp.success) {
              if (approvalTable) approvalTable.ajax.reload(null, false);
              $('.action-dropdown.visible').removeClass('visible');
              showAdminInfoDialog({ title: 'Pembayaran Berhasil', message: 'Cicilan berhasil ditandai sebagai dibayar tunai.' });
            } else {
              showAdminInfoDialog({ title: 'Pembayaran Gagal', message: (resp && resp.message ? resp.message : 'Gagal menandai cicilan.') });
              $btn.prop('disabled', false).text(originalText);
            }
          }).fail(function(jqxhr, status, err){
            var errMsg = status === 'timeout' ? 'Request timeout. Coba lagi.' : 'Gagal menghubungi server.';
            showAdminInfoDialog({ title: 'Gangguan Layanan', message: errMsg });
            $btn.prop('disabled', false).text(originalText);
          });
        }

        function rejectCash(id) {
          window.pendingRejectCicilanId = id;
          $('#cashRejectReason').val('');
          $('#cashRejectReasonFeedback').addClass('d-none');
          new bootstrap.Modal(document.getElementById('confirmCashRejectModal')).show();
        }

        $(document).on('click', '#confirmCashRejectBtn', function(){
          var id = window.pendingRejectCicilanId;
          var reason = $('#cashRejectReason').val().trim();
          if (!reason) { $('#cashRejectReasonFeedback').removeClass('d-none'); $('#cashRejectReason').addClass('is-invalid'); return; }
          var $btn = $('#confirmCashRejectBtn').prop('disabled', true);
          var originalText = $btn.text(); $btn.text('Memproses...');
          $.ajax({ url: rejectUrl, method: 'POST', contentType: 'application/json', data: JSON.stringify({cicilan_id: id, rejection_reason: reason}), dataType: 'json', timeout: 15000 })
          .done(function(resp){
            if (resp && resp.success) {
              if (approvalTable) approvalTable.ajax.reload(null, false);
              $('.action-dropdown.visible').removeClass('visible');
              bootstrap.Modal.getInstance(document.getElementById('confirmCashRejectModal')).hide();
              alert('Cicilan berhasil ditolak.');
            } else { alert('Error: ' + (resp && resp.message ? resp.message : 'Gagal menolak cicilan')); }
            $btn.prop('disabled', false).text(originalText);
          }).fail(function(){ alert('Gagal menghubungi server.'); $btn.prop('disabled', false).text(originalText); });
        });

        $(document).on('click', '.btn-approve', function(){ var id = $(this).data('id'); if (id) approveCash(id); });
        $(document).on('click', '.btn-reject', function(){ var id = $(this).data('id'); if (id) rejectCash(id); });
      }

      // Action menu open/close
      $(document).on('click touchstart', '.action-toggle', function(e){
        try {
          e.preventDefault(); e.stopPropagation();
          var $btn = $(this);
          var id = $btn.attr('data-id') || $btn.data('id');
          $('.action-dropdown.visible').removeClass('visible');
          var $wrapper = $btn.closest('.action-wrapper');
          var $dropdown = $wrapper.find('.action-dropdown');
          if ($dropdown.length === 0) $dropdown = $('#action-dropdown-' + id);
          if ($dropdown.length === 0) {
            var rowData = null;
            try { var rr = approvalTable.row(function(idx, d){ return String(d.id) === String(id); }); if (rr && typeof rr.data === 'function') rowData = rr.data(); } catch(e) {}
            var isPending = (rowData && String(rowData.status||'').toLowerCase() === 'pending');
            $dropdown = $('<div class="action-dropdown" id="action-dropdown-' + id + '">');
            if (!isPayment) $dropdown.append('<button class="dropdown-item btn-detail" data-id="' + id + '">📄 Detail</button>');
            if (isPending) { $dropdown.append('<button class="dropdown-item btn-approve" data-id="' + id + '">✓ Terima</button>'); $dropdown.append('<button class="dropdown-item btn-reject" data-id="' + id + '">✗ Tolak</button>'); }
            $dropdown.appendTo('body');
          }
          $btn.attr('aria-controls', 'action-dropdown-' + id);
          $dropdown.attr('id', 'action-dropdown-' + id);
          var isVisible = $dropdown.hasClass('visible');
          if (isVisible) { $dropdown.removeClass('visible'); $btn.attr('aria-expanded','false'); return; }
          $dropdown.appendTo('body');
          var offset = $btn.offset(); var btnH = $btn.outerHeight(); var ddW = $dropdown.outerWidth(); var ddH = $dropdown.outerHeight();
          var winW = $(window).width(); var winH = $(window).height();
          var top = offset.top + btnH + 8; var left = offset.left - Math.round((ddW - $btn.outerWidth()) / 2);
          if (left < 8) left = 8; if (left + ddW > winW - 8) left = winW - ddW - 8;
          if (top + ddH > $(document).scrollTop() + winH - 8) top = offset.top - ddH - 8;
          $dropdown.css({ top: top+'px', left: left+'px', 'pointer-events':'auto' }).addClass('visible');
          $btn.attr('aria-expanded','true');
        } catch(ex){ console.error('action-toggle error', ex); }
      });

      $(document).on('click', function(e){ if (!$(e.target).closest('.action-dropdown, .action-toggle').length) { $('.action-dropdown.visible').removeClass('visible'); $('.action-toggle[aria-expanded="true"]').attr('aria-expanded','false'); } });
      $(document).on('keydown', function(e){ if (e.key === 'Escape') { $('.action-dropdown.visible').removeClass('visible'); $('.action-toggle[aria-expanded="true"]').attr('aria-expanded','false'); } });
      $(window).on('scroll resize', function(){ $('.action-dropdown.visible').removeClass('visible'); });
      $('#approval_table').on('draw.dt', function(){ $('.action-dropdown.visible').removeClass('visible'); });

      function hideAllModals() {
        try {
          ['detailModal','confirmApproveModal','confirmRejectModal'].forEach(function(id){
            var el = document.getElementById(id); if (!el) return;
            try { var m = bootstrap.Modal.getInstance(el); if (m) { m.hide(); try { m.dispose(); } catch(e){} } } catch(e) {}
            el.classList.remove('show');
            try { $(el).find('.modal-body').html(''); } catch(e) {}
          });
          $('.modal-backdrop').remove();
          $('body').removeClass('modal-open').css('padding-right','');
          $('.action-toggle[aria-expanded="true"]').attr('aria-expanded','false');
          $('.action-dropdown.visible').removeClass('visible');
        } catch(ex){ console.error('hideAllModals error', ex); }
      }

      $(document).on('keydown', '.action-toggle', function(e){ if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); } });

      function isRowPending(id) {
        try {
          var rr = approvalTable.row(function(idx, d){ return String(d.id) === String(id); });
          if (rr && typeof rr.data === 'function') return String(rr.data().status||'').toLowerCase() === 'pending';
        } catch(e){}
        return false;
      }

      function loadDetailModal(id){
        if (!id) { alert('ID tidak valid'); return; }
        $('#detailModal .modal-body').html('<div class="text-center text-muted">Memuat...</div>');
        new bootstrap.Modal(document.getElementById('detailModal')).show();
        var detailUrl = (activeType === 'kredit') ? '/gas/gas_web/login/admin/pinjaman_kredit/detail.php' : '/gas/gas_web/login/admin/pinjaman_biasa/detail.php';
        $.ajax({ url: detailUrl, method: 'GET', data: {id:id, ajax:1}, dataType: 'html', timeout: 15000,
          success: function(html){
            var lower = (html||'').toLowerCase();
            if (lower.indexOf('<!doctype') !== -1 || lower.indexOf('<html') !== -1) { $('#detailModal .modal-body').html('<div class="text-danger">Respon tidak valid. Membuka di tab baru...</div>'); window.open(detailUrl+'?id='+encodeURIComponent(id), '_blank'); return; }
            $('#detailModal .modal-body').html(html);
          },
          error: function(){ $('#detailModal .modal-body').html('<div class="text-danger">Gagal memuat detail.</div>'); }
        });
      }

      $(document).on('click', '.btn-detail', function(e){
        e.preventDefault(); e.stopPropagation();
        var id = $(this).data('id') || $(this).attr('data-id'); if (!id) return;
        $('.action-dropdown.visible').removeClass('visible');
        loadDetailModal(id);
      });

      function showApproveModal(id){
        $('.action-dropdown.visible').removeClass('visible');
        window._pendingActionId = id; window._pendingActionKind = 'approve';
        new bootstrap.Modal(document.getElementById('confirmApproveModal')).show();
      }

      function showRejectModal(id){
        $('.action-dropdown.visible').removeClass('visible');
        window._pendingActionId = id; window._pendingActionKind = 'reject';
        $('#rejectReason').val('').removeClass('is-invalid');
        $('#rejectReasonFeedback').addClass('d-none');
        $('#confirmRejectBtn').prop('disabled', true);
        $('#rejectReason').off('.rejectValidation').on('input.rejectValidation', function(){
          var v = ($(this).val()||'').trim();
          $('#confirmRejectBtn').prop('disabled', v === '');
          if (v !== '') { $(this).removeClass('is-invalid'); $('#rejectReasonFeedback').addClass('d-none'); }
        });
        new bootstrap.Modal(document.getElementById('confirmRejectModal')).show();
        setTimeout(function(){ try { $('#rejectReason').focus(); } catch(e){} }, 250);
      }

      if (!isPayment) {
        $(document).on('click', '.action-dropdown .btn-approve, .btn-approve', function(){ var id = $(this).data('id'); if (!isRowPending(id)) { alert('Aksi hanya untuk pengajuan status pending.'); return; } showApproveModal(id); });
        $(document).on('click', '.action-dropdown .btn-reject, .btn-reject', function(){ var id = $(this).data('id'); if (!isRowPending(id)) { alert('Aksi hanya untuk pengajuan status pending.'); return; } showRejectModal(id); });
      }

      $('#confirmApproveBtn').on('click', function(){ if (!window._pendingActionId) return; performActionAjax(window._pendingActionId, 'approve', null); });
      $('#confirmRejectBtn').on('click', function(){
        if (!window._pendingActionId) return;
        var reason = ($('#rejectReason').val()||'').trim();
        if (reason === '') { $('#rejectReason').addClass('is-invalid'); $('#rejectReasonFeedback').removeClass('d-none'); $('#rejectReason').focus(); return; }
        performActionAjax(window._pendingActionId, 'reject', reason);
      });

      $(document).on('hidden.bs.modal', '#confirmRejectModal, #confirmApproveModal, #detailModal', function(){
        setTimeout(function(){
          try {
            $('.modal-backdrop').remove(); $('body').removeClass('modal-open').css('padding-right','');
            $('.action-dropdown.visible').removeClass('visible'); $('.action-toggle[aria-expanded="true"]').attr('aria-expanded','false');
            try { $('#rejectReason').off('.rejectValidation'); } catch(e){}
            try { $('#confirmRejectBtn').prop('disabled', false).text('Tolak'); } catch(e){}
            try { $('#rejectReason').removeClass('is-invalid'); $('#rejectReasonFeedback').addClass('d-none'); } catch(e){}
          } catch(e){ console.error('modal hidden cleanup failed', e); }
        }, 10);
      });

      $(document).on('show.bs.modal', '#confirmRejectModal, #confirmApproveModal, #detailModal', function(){
        $('.action-dropdown.visible').removeClass('visible');
      });
    });

    var currentTable = function(){ return (activeType === 'kredit') ? 'pinjaman_kredit' : 'pinjaman_biasa'; };

    function performActionAjax(id, action, reason) {
      if (currentTable() === 'pinjaman_kredit') {
        $('#confirmApproveBtn, #confirmRejectBtn').prop('disabled', true).text('Mohon tunggu...');
        var payload = { id: id, action: action, reason: reason || '', note: '' };
        $.ajax({ url: '/gas/gas_web/api/pinjaman_kredit/admin_action.php', method: 'POST', data: payload, dataType: 'json', timeout: 15000,
          success: function(data){
            $('#confirmApproveBtn').prop('disabled', false).text('Terima');
            $('#confirmRejectBtn').prop('disabled', false).text('Tolak');
            if (!data || typeof data !== 'object') { alert('Respon server tidak valid.'); return; }
            try { hideAllModals(); } catch(e){}
            try { $('body').css('padding-right',''); $('.modal-backdrop').remove(); setTimeout(function(){ $('.modal-backdrop').remove(); $('body').removeClass('modal-open').css('padding-right',''); }, 200); } catch(e){}
            if (data.status) {
              updateRowAfterAction(id, action);
              if (approvalTable) approvalTable.ajax.reload(null, false);
              alert(data.message || (action === 'approve' ? 'Pengajuan disetujui' : 'Pengajuan ditolak'));
            } else { alert('Error: ' + (data.message || 'Tidak diketahui')); }
          },
          error: function(jqxhr, status, err){
            $('#confirmApproveBtn').prop('disabled', false).text('Terima');
            $('#confirmRejectBtn').prop('disabled', false).text('Tolak');
            try { hideAllModals(); } catch(e){}
            alert('Terjadi kesalahan saat menghubungi server.');
          }
        });
        return;
      }

      var payload = { id_pending: id, action: action, reason: reason || null, note: '', table: currentTable() };
      $('#confirmApproveBtn, #confirmRejectBtn').prop('disabled', true).text('Mohon tunggu...');
      $.post('approve_process.php', payload, function(data){
        $('#confirmApproveBtn').prop('disabled', false).text('Terima');
        $('#confirmRejectBtn').prop('disabled', false).text('Tolak');
        if (!data || typeof data !== 'object') { try { hideAllModals(); } catch(e){} alert('Respon server tidak valid.'); return; }
        var ok = (typeof data.status !== 'undefined') ? data.status : (data.success ? true : false);
        try { hideAllModals(); } catch(e){}
        try { $('body').css('padding-right',''); $('.modal-backdrop').remove(); setTimeout(function(){ $('.modal-backdrop').remove(); $('body').removeClass('modal-open').css('padding-right',''); }, 200); } catch(e){}
        if (ok) {
          updateRowAfterAction(id, action);
          if (approvalTable) approvalTable.ajax.reload(null, false);
          alert(data.message || (action === 'approve' ? 'Pengajuan disetujui' : 'Pengajuan ditolak'));
        } else { alert('Error: ' + (data.message || 'Tidak diketahui')); }
      }, 'json').fail(function(){
        $('#confirmApproveBtn').prop('disabled', false).text('Terima');
        $('#confirmRejectBtn').prop('disabled', false).text('Tolak');
        try { hideAllModals(); } catch(e){}
        alert('Terjadi kesalahan saat menghubungi server.');
      });
    }

    function updateRowAfterAction(id, action) {
      var newStatus = (action === 'approve') ? 'approved' : 'rejected';
      var found = false;
      approvalTable.rows().every(function(idx){
        var d = this.data();
        if (String(d.id) === String(id)) {
          d.status = newStatus;
          d.actions = '<button class="btn btn-sm btn-secondary btn-detail" data-id="' + String(d.id) + '">📄 Detail</button>';
          this.data(d).invalidate();
          found = true;
        }
      });
      if (found) {
        approvalTable.draw(false);
        var rowNode = approvalTable.row(function(idx, data){ return String(data.id) === String(id); }).node();
        if (rowNode) $(rowNode).find('td').last().html('<span class="text-muted">-</span>');
        $('.action-dropdown.visible').removeClass('visible');
      }
    }
    </script>

  </body>
</html>