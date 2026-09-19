<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<body>

  <?php include "../dashboard/icon.php"; ?>

  <?php include "../dashboard/header.php"; ?>

  <?php
  include "../../koneksi/fungsi_indotgl.php";
  include "../../koneksi/fungsi_waktu.php";
  $hariini = date('Y-m-d');

    $jenis_list = [];
    if (isset($con) && $con instanceof mysqli) {
      $rj = $con->query("SELECT id, nama_jenis FROM jenis_tabungan ORDER BY id");
      $ordered = [
        'Tabungan Aqiqah' => null,
        'Tabungan Daerah' => null,
        'Tabungan Investasi' => null,
        'Tabungan Lebaran' => null,
        'Tabungan Pelajar' => null,
        'Tabungan Qurban' => null,
        'Tabungan Sukarela' => null,
        'Tabungan Umrah' => null,
      ];

      if ($rj) {
        while ($jr = $rj->fetch_assoc()) {
          $rawName = trim((string)($jr['nama_jenis'] ?? ''));
          if ($rawName === '') continue;

          $displayName = preg_replace('/\s+/', ' ', $rawName);
          $displayName = trim((string)$displayName);

          // Exclude non-filterable savings types.
          if (strcasecmp($displayName, 'Simpanan Pokok') === 0 || strcasecmp($displayName, 'Simpanan Wajib') === 0) {
            continue;
          }

          // Normalize legacy labels.
          if (strcasecmp($displayName, 'Simpanan Sukarela') === 0 || strcasecmp($displayName, 'Tabungan Reguler') === 0) {
            $displayName = 'Tabungan Sukarela';
          } elseif (strcasecmp($displayName, 'Aqiqah') === 0) {
            $displayName = 'Tabungan Aqiqah';
          } elseif (strcasecmp($displayName, 'Daerah') === 0) {
            $displayName = 'Tabungan Daerah';
          } elseif (strcasecmp($displayName, 'Investasi') === 0) {
            $displayName = 'Tabungan Investasi';
          } elseif (strcasecmp($displayName, 'Lebaran') === 0) {
            $displayName = 'Tabungan Lebaran';
          } elseif (strcasecmp($displayName, 'Pelajar') === 0) {
            $displayName = 'Tabungan Pelajar';
          } elseif (strcasecmp($displayName, 'Qurban') === 0) {
            $displayName = 'Tabungan Qurban';
          } elseif (strcasecmp($displayName, 'Umroh') === 0 || strcasecmp($displayName, 'Umrah') === 0) {
            $displayName = 'Tabungan Umrah';
          } elseif (stripos($displayName, 'Tabungan ') !== 0) {
            $displayName = 'Tabungan ' . $displayName;
          }

          if (array_key_exists($displayName, $ordered) && $ordered[$displayName] === null) {
            $ordered[$displayName] = [
              'id' => (int)($jr['id'] ?? 0),
              'nama_jenis' => $displayName,
            ];
          }
        }
      }

      foreach ($ordered as $item) {
        if ($item !== null) $jenis_list[] = $item;
      }
    }
  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <div class="btn-toolbar mb-2 mb-md-0"></div>
        </div>

        <div class="row row-sm">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-header text-center">
                <h5 class="mb-0">Pencairan Tabungan (Tunai Kantor)</h5>
              </div>
              <div class="card-body">

                <style>
                  #user_data { font-size: 0.88rem; table-layout: auto; width: 100%; }
                  #user_data th {
                    padding: 10px 8px; white-space: nowrap; font-weight: 700;
                    background-color: #f6f7fb; border: 1px solid #e8e9ed;
                    color: #344054; font-size: 0.9rem; text-align: center !important;
                  }
                  #user_data thead th.sorting:after, #user_data thead th.sorting_asc:after,
                  #user_data thead th.sorting_desc:after, #user_data thead th.sorting:before,
                  #user_data thead th.sorting_asc:before, #user_data thead th.sorting_desc:before,
                  #user_data thead th:after, #user_data thead th:before {
                    display: none !important; content: none !important; background-image: none !important;
                  }
                  #user_data td {
                    padding: 10px 8px; vertical-align: middle;
                    border: 1px solid #eef0f4; color: #222; white-space: nowrap; text-overflow: ellipsis;
                  }
                  .table-responsive { overflow-x: auto; max-width: 100%; }
                  .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }

                  /* 7 columns */
                  #user_data th:nth-child(1), #user_data td:nth-child(1) { width: 3%; min-width: 36px; text-align: center; }
                  #user_data th:nth-child(2), #user_data td:nth-child(2) { width: 14%; min-width: 110px; text-align: center; }
                  #user_data th:nth-child(3), #user_data td:nth-child(3) { width: 16%; min-width: 100px; text-align: left; }
                  #user_data th:nth-child(4), #user_data td:nth-child(4) { width: 14%; min-width: 100px; text-align: right; padding-right: 12px; }
                  #user_data th:nth-child(5), #user_data td:nth-child(5) { width: 11%; min-width: 90px; text-align: center; }
                  #user_data th:nth-child(6), #user_data td:nth-child(6) { width: 12%; min-width: 90px; text-align: center; }
                  #user_data th:nth-child(7), #user_data td:nth-child(7) { width: 20%; min-width: 180px; text-align: center; overflow: visible; }

                  .table { margin-bottom: 0; border-radius: 8px; }
                  #user_data tbody tr:hover { background: #fbfcff; }

                  .badge-pending  { background-color: #f59e0b; color: #fff; }
                  .badge-approved { background-color: #3b82f6; color: #fff; }
                  .badge-completed{ background-color: #16a34a; color: #fff; }
                  .badge-rejected { background-color: #dc2626; color: #fff; }

                  /* Growl error = merah */
                  .growl-item.growl-error { background-color: #dc2626 !important; border-color: #b91c1c !important; }
                  .growl-item.growl-error .growl-title,
                  .growl-item.growl-error .growl-message { color: #fff !important; }
                  .detail-table td { padding: 6px 10px; }
                  .detail-table td:first-child { font-weight: 600; white-space: nowrap; width: 40%; color: #555; }
                </style>

                <!-- FILTERS -->
                <div class="mb-3">
                  <div class="row g-2 align-items-end">
                    <div class="col-auto">
                      <label class="form-label mb-1 small fw-semibold">Status</label>
                      <select id="filter_status" class="form-select form-select-sm" style="min-width: 140px;">
                        <option value="all">Semua</option>
                        <option value="pending">Menunggu</option>
                        <option value="approved">Disetujui</option>
                        <option value="completed">Selesai</option>
                        <option value="rejected">Ditolak</option>
                      </select>
                    </div>
                    <div class="col-auto">
                      <label class="form-label mb-1 small fw-semibold">Jenis Tabungan</label>
                      <select id="filter_jenis" class="form-select form-select-sm" style="min-width: 140px;">
                        <option value="0">Semua Jenis</option>
                        <?php foreach ($jenis_list as $jt): ?>
                          <option value="<?php echo (int)$jt['id']; ?>"><?php echo htmlspecialchars($jt['nama_jenis']); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-auto">
                      <label class="form-label mb-1 small fw-semibold">Dari</label>
                      <input type="date" id="filter_date_from" class="form-control form-control-sm" style="min-width: 130px;">
                    </div>
                    <div class="col-auto">
                      <label class="form-label mb-1 small fw-semibold">Sampai</label>
                      <input type="date" id="filter_date_to" class="form-control form-control-sm" style="min-width: 130px;">
                    </div>
                    <div class="col-auto">
                      <button id="btn_apply_filters" class="btn btn-sm btn-primary">Terapkan</button>
                      <button id="btn_reset_filters" class="btn btn-sm btn-outline-secondary">Reset</button>
                    </div>
                  </div>
                </div>

                <div class="table-responsive">
                  <table class="table table-bordered table-hover mb-0 text-nowrap border-bottom w-100" id="user_data" border="1">
                    <thead>
                      <tr>
                        <th class="text-center">No</th>
                        <th class="text-center">Tanggal Pengajuan</th>
                        <th class="text-start">Nama Pengguna</th>
                        <th class="text-end">Jumlah Pencairan</th>
                        <th class="text-center">Jadwal Ambil</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                      </tr>
                    </thead>
                  </table>
                </div>

              </div>
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <!-- REJECT MODAL -->
  <div class="modal fade" id="modalReject" tabindex="-1" aria-labelledby="modalRejectLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="modalRejectLabel">Tolak Pencairan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="reject_no_keluar">
          <div class="mb-3">
            <label for="reject_reason" class="form-label fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
            <textarea id="reject_reason" class="form-control" rows="3" placeholder="Masukkan alasan penolakan..." required></textarea>
            <div class="invalid-feedback">Alasan penolakan wajib diisi.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-danger" id="btn_confirm_reject">
            <i class="fe fe-x-circle"></i> Tolak
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- APPROVE MODAL -->
  <div class="modal fade" id="modalApprove" tabindex="-1" aria-labelledby="modalApproveLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title" id="modalApproveLabel"><i class="fe fe-check-circle"></i> Konfirmasi Persetujuan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="approve_no_keluar">
          <p>Anda yakin ingin menyetujui pencairan ini?</p>
          <p class="text-muted mb-0"><small>Pengguna akan mendapat notifikasi dan dapat mengambil dana pencairan tunai di kantor.</small></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-success" id="btn_confirm_approve">
            <i class="fe fe-check"></i> Ya, Setujui
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MARK COMPLETED MODAL -->
  <div class="modal fade" id="modalComplete" tabindex="-1" aria-labelledby="modalCompleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="modalCompleteLabel"><i class="fe fe-check-square"></i> Konfirmasi Penyelesaian</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="complete_no_keluar">
          <p>Tandai pencairan sebagai <strong>SELESAI</strong>?</p>
          <p class="text-muted mb-0"><small>Pastikan pengguna sudah menerima dana pencairan tunai. Saldo tabungan akan langsung dipotong.</small></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="btn_confirm_complete">
            <i class="fe fe-check-square"></i> Ya, Selesai
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- DETAIL MODAL -->
  <div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalDetailLabel">Detail Pencairan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="detail_body"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.buttons.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.bootstrap5.min.js"></script>
  <script src="../../../assets/plugins/datatable/dataTables.responsive.min.js"></script>
  <script src="../../../assets/plugins/datatable/responsive.bootstrap5.min.js"></script>
  <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>
  <script src="../../../assets/plugins/notify/js/notifIt.js"></script>

  <script type="text/javascript">
  (function(){
    var ADMIN_ID = <?php echo isset($_SESSION['id_user']) ? intval($_SESSION['id_user']) : 0; ?>;
    var FILTERS = { status: 'all', jenis_tabungan: 0, date_from: '', date_to: '' };

    var dataTable = $('#user_data').DataTable({
      processing: true,
      serverSide: true,
      order: [[1, 'asc']],
      dom: 'rtp',           // FIX: hapus 'i' agar teks "Menampilkan..." tidak muncul
      searching: false,
      lengthChange: false,
      pageLength: 10,
      info: false,          // FIX: sembunyikan info text
      language: {
        processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"></div> Memuat...',
        emptyTable: "Belum ada pencairan tunai kantor",
        paginate: { previous: "«", next: "»" }
      },
      ajax: {
        url: "../../function/fetch_keluar_admin.php",
        type: "POST",
        data: function(d){
          d.status = FILTERS.status;
          d.jenis_tabungan = FILTERS.jenis_tabungan;
          d.date_from = FILTERS.date_from;
          d.date_to = FILTERS.date_to;
        },
        error: function(xhr, status, error) {
          console.error('DataTables Ajax error:', status, error, xhr.responseText);
        }
      },
      columnDefs: [
        { targets: [0,1,4,5,6], className: "text-center" },
        { targets: 2, className: "text-start" },
        { targets: 3, className: "text-end" },
        { targets: [0,6], orderable: false },
        { targets: 5, render: function(data){
            var s = (data||'').toString().toLowerCase();
            var map = {
              'menunggu':  { css: 'badge-pending',   icon: '' },
              'disetujui': { css: 'badge-approved',  icon: '' },
              'selesai':   { css: 'badge-completed', icon: '✓ ' },
              'ditolak':   { css: 'badge-rejected',  icon: '✗ ' }
            };
            var m = map[s] || { css: 'bg-secondary', icon: '' };
            return '<span class="badge '+m.css+'">'+m.icon+data+'</span>';
          }
        },
        { targets: 6, orderable: false, searchable: false, render: function(data){
            if (!data) return '';
            try {
              var p = (typeof data === 'string') ? JSON.parse(data) : data;
              var st = (p.status||'').toLowerCase();
              var no = p.no || '';
              var dj = encodeURIComponent(JSON.stringify(p));
              var html = '';
              if (st === 'pending') {
                html += '<button class="btn btn-sm btn-success action-approve" data-no="'+no+'" title="Setujui"><i class="fe fe-check"></i> Setujui</button> ';
                html += '<button class="btn btn-sm btn-danger action-reject" data-no="'+no+'" title="Tolak"><i class="fe fe-x"></i> Tolak</button>';
              } else if (st === 'approved') {
                html += '<button class="btn btn-sm btn-primary action-complete" data-no="'+no+'" title="Tandai Selesai"><i class="fe fe-check-circle"></i> Selesai</button>';
              } else if (st === 'completed') {
                html += '<button class="btn btn-sm btn-outline-success action-detail" data-detail="'+dj+'"><i class="fe fe-eye"></i> Detail</button>';
              } else if (st === 'rejected') {
                var reason = p.rejected_reason || '-';
                html += '<button class="btn btn-sm btn-outline-danger action-detail" data-detail="'+dj+'" title="'+reason.replace(/"/g,'&quot;')+'"><i class="fe fe-eye"></i> Detail</button>';
              }
              return html;
            } catch(e){ return ''; }
          }
        }
      ]
    });

    $('#btn_apply_filters').on('click', function(e){
      e.preventDefault();
      FILTERS.status = $('#filter_status').val() || 'all';
      FILTERS.jenis_tabungan = parseInt($('#filter_jenis').val()) || 0;
      FILTERS.date_from = $('#filter_date_from').val() || '';
      FILTERS.date_to = $('#filter_date_to').val() || '';
      dataTable.ajax.reload(null, true);
    });

    $('#btn_reset_filters').on('click', function(e){
      e.preventDefault();
      $('#filter_status').val('all');
      $('#filter_jenis').val('0');
      $('#filter_date_from').val('');
      $('#filter_date_to').val('');
      FILTERS = { status: 'all', jenis_tabungan: 0, date_from: '', date_to: '' };
      dataTable.ajax.reload(null, true);
    });

    $(document).on('click', '.action-approve', function(e){
      e.preventDefault();
      var no = $(this).data('no');
      if (!no) return;
      $('#approve_no_keluar').val(no);
      $('#approve_no_label').text(no);
      new bootstrap.Modal(document.getElementById('modalApprove')).show();
    });

    $('#btn_confirm_approve').on('click', function(){
      var no = $('#approve_no_keluar').val();
      bootstrap.Modal.getInstance(document.getElementById('modalApprove')).hide();
      doAction(no, 'approve', '');
    });

    $(document).on('click', '.action-reject', function(e){
      e.preventDefault();
      var no = $(this).data('no');
      if (!no) return;
      $('#reject_no_keluar').val(no);
      $('#reject_reason').val('').removeClass('is-invalid');
      new bootstrap.Modal(document.getElementById('modalReject')).show();
    });

    $('#btn_confirm_reject').on('click', function(){
      var reason = $('#reject_reason').val().trim();
      if (!reason) { $('#reject_reason').addClass('is-invalid'); return; }
      var no = $('#reject_no_keluar').val();
      bootstrap.Modal.getInstance(document.getElementById('modalReject')).hide();
      doAction(no, 'reject', reason);
    });

    $(document).on('click', '.action-complete', function(e){
      e.preventDefault();
      var no = $(this).data('no');
      if (!no) return;
      $('#complete_no_keluar').val(no);
      $('#complete_no_label').text(no);
      new bootstrap.Modal(document.getElementById('modalComplete')).show();
    });

    $('#btn_confirm_complete').on('click', function(){
      var no = $('#complete_no_keluar').val();
      bootstrap.Modal.getInstance(document.getElementById('modalComplete')).hide();
      doAction(no, 'mark_completed', '');
    });

    $(document).on('click', '.action-detail', function(e){
      e.preventDefault();
      var raw = $(this).attr('data-detail');
      if (!raw) return;
      try {
        var p = JSON.parse(decodeURIComponent(raw));
        showDetailModal(p);
      } catch(err){ console.error('detail parse error', err); }
    });

    function doAction(no_keluar, action, catatan) {
      var postData = { no_keluar: no_keluar, action: action };
      if (catatan) postData.catatan = catatan;
      $.ajax({
        url: '../../../flutter_api/approve_penarikan.php',
        type: 'POST',
        data: postData,
        dataType: 'json',
        success: function(response) {
          if (response && response.success) {
            if (action === 'reject') {
              $.growl.error({ title: 'Pencairan Ditolak', message: response.message || 'Pencairan ditolak. Notifikasi sudah dikirim ke pengguna.' });
            } else if (action === 'mark_completed') {
              $.growl.notice({ title: 'Pencairan Selesai', message: response.message || 'Pencairan selesai. Saldo tabungan sudah dipotong.' });
            } else {
              $.growl.notice({ title: 'Pencairan Disetujui', message: response.message || 'Pencairan disetujui. Menunggu pengguna mengambil dana pencairan tunai.' });
            }
            dataTable.ajax.reload(null, false);
          } else {
            $.growl.error({ title: 'Gagal', message: (response && response.message) || 'Gagal memproses pencairan. Silakan coba lagi.' });
          }
        },
        error: function(xhr) {
          console.error('Action error:', xhr.status, xhr.responseText);
          $.growl.error({ title: 'Error', message: 'Server Error: ' + xhr.status });
        }
      });
    }

    function showDetailModal(p) {
      var st = (p.status||'').toLowerCase();
      var badgeMap = {
        'pending':   '<span class="badge badge-pending">Menunggu</span>',
        'approved':  '<span class="badge badge-approved">Disetujui</span>',
        'completed': '<span class="badge badge-completed">✓ Selesai</span>',
        'rejected':  '<span class="badge badge-rejected">✗ Ditolak</span>'
      };
      var badge = badgeMap[st] || '<span class="badge bg-secondary">'+escapeHtml(p.status||'-')+'</span>';
      var html = '';
      html += '<div class="mb-3"><table class="table table-borderless detail-table mb-0">';
      html += '<tr><td class="text-muted" style="width:40%">Nama Pengguna</td><td>'+(p.nama||'-')+'</td></tr>';
      html += '<tr><td class="text-muted">Nominal</td><td><strong>'+(p.nominal_fmt||'-')+'</strong></td></tr>';
      html += '<tr><td class="text-muted">Jenis Tabungan</td><td>'+(p.jenis_tabungan||'-')+'</td></tr>';
      html += '</table></div><hr class="my-2">';
      html += '<div class="mb-3"><table class="table table-borderless detail-table mb-0">';
      html += '<tr><td class="text-muted" style="width:40%">Metode</td><td>Tunai Kantor</td></tr>';
      html += '<tr><td class="text-muted">Status</td><td>'+badge+'</td></tr>';
      html += '<tr><td class="text-muted">Jadwal Ambil</td><td>'+(p.schedule_date||'-')+'</td></tr>';
      html += '</table></div><hr class="my-2">';
      html += '<div><table class="table table-borderless detail-table mb-0">';
      html += '<tr><td class="text-muted" style="width:40%">Tanggal Pengajuan</td><td>'+(p.created_at||'-')+'</td></tr>';
      html += '<tr><td class="text-muted">Tanggal Disetujui</td><td>'+(p.approved_at||'-')+'</td></tr>';
      html += '<tr><td class="text-muted">Tanggal Selesai</td><td>'+(p.completed_at||'-')+'</td></tr>';
      if (st === 'rejected' && p.rejected_reason) {
        html += '<tr><td class="text-muted">Alasan Penolakan</td><td class="text-danger fw-semibold">'+ escapeHtml(p.rejected_reason) +'</td></tr>';
      }
      html += '</table></div>';
      $('#detail_body').html(html);
      new bootstrap.Modal(document.getElementById('modalDetail')).show();
    }

    function escapeHtml(str) {
      var div = document.createElement('div');
      div.appendChild(document.createTextNode(str));
      return div.innerHTML;
    }

    $('#user_data_wrapper .table-responsive').css('overflow', 'visible');
  })();
  </script>

</body>
</html>