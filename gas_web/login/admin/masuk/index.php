<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "../dashboard/head.php"; ?>

<head>
  <!-- TAMBAHAN: CSS UNTUK MODERN ACTION BUTTONS -->
  <!-- Tambahkan line ini sebelum </head> -->
  <link rel="stylesheet" href="../../../assets/css/action_buttons_modern.css">
  <!-- END TAMBAHAN -->
</head>

<body>

  <?php include "../dashboard/icon.php"; ?>

  <?php include "../dashboard/header.php"; ?>

  <?php
  // Koneksi sudah ada dari head.php
  //fungsi tanggal
  include "../../koneksi/fungsi_indotgl.php";
  //fungsi tanggal
  include "../../koneksi/fungsi_waktu.php";

  //hari ini
  $hariini = date('Y-m-d');
  
  // Cek apakah ada pesan sukses dari confirm_topup.php
  $success_message = null;
  if (session_status() === PHP_SESSION_NONE) {
      session_start();
  }
  if (isset($_SESSION['success_message'])) {
      $success_message = $_SESSION['success_message'];
      unset($_SESSION['success_message']);
  }

  ?>


  <div class="container-fluid">
    <div class="row">

      <?php include "../dashboard/menu.php"; ?>


      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
          <div class="btn-toolbar mb-2 mb-md-0"></div>
        </div>

        <!-- ISI HALAMAN -->

        <!-- Row -->
        <div class="row row-sm">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-header" align="center">
                <h5 style="margin: 0;">Setoran Tabungan</h5>
              </div>
              <div class="card-body">
                <style>
                  #user_data {
                    font-size: 0.88rem;
                    table-layout: auto;
                    width: 100%;
                  }
                  #user_data th {
                    padding: 10px 8px;
                    white-space: nowrap;
                    font-weight: 700;
                    background-color: #f6f7fb;
                    border: 1px solid #e8e9ed;
                    color: #344054;
                    font-size: 0.9rem;
                  }
                  #user_data thead th.sorting:after,
                  #user_data thead th.sorting_asc:after,
                  #user_data thead th.sorting_desc:after,
                  #user_data thead th.sorting:before,
                  #user_data thead th.sorting_asc:before,
                  #user_data thead th.sorting_desc:before,
                  #user_data thead th:after,
                  #user_data thead th:before {
                    display: none !important;
                    content: none !important;
                    background-image: none !important;
                  }
                  #user_data thead th { text-align: center !important; }
                  #user_data thead th.text-start { text-align: center !important; }
                  #user_data thead th.text-end { text-align: center !important; }
                  #user_data thead th.text-center { text-align: center !important; }

                  #user_data td {
                    padding: 10px 8px;
                    vertical-align: middle;
                    overflow: visible;
                    border: 1px solid #eef0f4;
                    color: #222;
                  }
                  #user_data tbody tr { height: auto; }

                  .table-responsive { overflow-x: auto; max-width: 100%; }

                  .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
                  .btn-approve, .btn-reject { min-width: 48px; border-radius: 6px; }

                  .cell-ellipsis { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px; }
                  .cell-wrap { display: block; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; max-width: 320px; }

                  #user_data { table-layout: fixed; }
                  #user_data th { white-space: nowrap; }
                  #user_data td { overflow: hidden; text-overflow: ellipsis; }
                  #user_data td:nth-child(3) .cell-wrap { white-space: normal; }

                  #user_data th:nth-child(1),
                  #user_data td:nth-child(1) { width: 4%; min-width: 40px; white-space: nowrap; text-align: center; }
                  
                  #user_data th:nth-child(2),
                  #user_data td:nth-child(2) { width: 10%; min-width: 90px; white-space: nowrap; text-align: center; }
                  
                  #user_data th:nth-child(3),
                  #user_data td:nth-child(3) { width: 22%; min-width: 140px; text-align: left; }
                  
                  #user_data th:nth-child(4),
                  #user_data td:nth-child(4) { width: 18%; min-width: 100px; white-space: nowrap; text-align: center; }
                  
                  #user_data th:nth-child(5),
                  #user_data td:nth-child(5) { width: 12%; min-width: 80px; white-space: nowrap; text-align: right; padding-right: 12px; }
                  
                  #user_data th:nth-child(6),
                  #user_data td:nth-child(6) { width: 12%; min-width: 80px; white-space: nowrap; text-align: center; }
                  
                  #user_data th:nth-child(7),
                  #user_data td:nth-child(7) { width: 12%; min-width: 90px; white-space: nowrap; text-align: center; }

                  .table { margin-bottom: 0; border-radius: 8px; }

                  #user_data tbody tr:hover { background: #fbfcff; }

                  .btn-setor-manual {
                    background: linear-gradient(135deg, var(--gas-primary) 0%, #e85a00 100%);
                    border: none;
                    color: white;
                    font-weight: 600;
                    font-size: 0.85rem;
                    padding: 0.45rem 1rem;
                    border-radius: 8px;
                    transition: all 0.3s ease;
                    box-shadow: 0 2px 8px rgba(255, 107, 0, 0.2);
                    display: inline-flex;
                    align-items: center;
                    gap: 0.5rem;
                    letter-spacing: 0.3px;
                  }

                  .btn-setor-manual:hover {
                    background: linear-gradient(135deg, #e85a00 0%, #d64e00 100%);
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(255, 107, 0, 0.3);
                    color: white;
                    text-decoration: none;
                  }

                  .btn-setor-manual:active {
                    transform: translateY(0);
                    box-shadow: 0 2px 6px rgba(255, 107, 0, 0.2);
                  }

                  .btn-setor-manual i {
                    font-size: 1rem;
                  }

                  #modalSetorManual .select2-container { width: 100% !important; }
                  #modalSetorManual .select2-container--default .select2-selection--single {
                    height: 50px;
                    padding: 0.375rem 0.75rem;
                    font-size: 1rem;
                    line-height: 1.5;
                    color: #495057;
                    background-color: #fff;
                    border: 2px solid #ced4da;
                    border-radius: 0.25rem;
                  }
                  #modalSetorManual .select2-container--default .select2-selection--single .select2-selection__rendered {
                    line-height: 38px;
                    padding-left: 0;
                    color: #495057;
                  }
                  #modalSetorManual .select2-container--default .select2-selection--single .select2-selection__arrow {
                    height: 48px;
                    right: 8px;
                  }
                  #modalSetorManual .select2-container--default .select2-selection--single .select2-selection__placeholder {
                    color: #6c757d;
                  }
                  #modalSetorManual .select2-container--default.select2-container--open .select2-selection--single,
                  #modalSetorManual .select2-container--default.select2-container--focus .select2-selection--single {
                    border-color: #FF4D00;
                    outline: 0;
                    box-shadow: 0 0 0 0.2rem rgba(255,77,0,.25);
                  }
                  #modalSetorManual .select2-results__option--highlighted[aria-selected] {
                    background-color: #FF4D00 !important;
                    color: white !important;
                  }
                  #modalSetorManual .select2-results__option--highlighted.select2-results__option--selectable {
                    background-color: #FF4D00 !important;
                  }
                  .select2-container--default .select2-search--dropdown .select2-search__field {
                    padding: 8px 12px;
                    border: 1px solid #ddd !important;
                    border-radius: 4px !important;
                    font-size: 0.9rem;
                    outline: none !important;
                    box-shadow: none !important;
                  }
                  .select2-dropdown {
                    border: 1px solid #ddd !important;
                    border-radius: 0.375rem !important;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
                  }
                  .select2-search--dropdown {
                    padding: 6px !important;
                  }
                </style>
                
                <div class="mb-3">
                  <button type="button" class="btn-setor-manual" data-bs-toggle="modal" data-bs-target="#modalSetorManual">
                    <i class="fas fa-plus-circle"></i> Setor Manual
                  </button>
                </div>

                <div class="mb-3">
                  <div class="row g-2 align-items-center">
                    <div class="col-auto">
                      <select id="filter_status" class="form-select form-select-sm" style="min-width: 160px;">
                        <option value="all">Semua</option>
                        <option value="pending">Menunggu</option>
                        <option value="approved">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                      </select>
                    </div>
                    <div class="col-auto">
                      <button id="btn_apply_filters" class="btn btn-sm btn-primary">Terapkan</button>
                    </div>
                  </div>
                </div>

                <div class="table-responsive">
                  <table class="table table-bordered table-hover mb-0 border-bottom" id="user_data" border="1" style="width:100%; table-layout:fixed;">
                    <thead>
                      <tr>
                        <th class="text-center">No</th>
                        <th class="text-center" style="width:110px">Tanggal</th>
                        <th class="text-center">Nama Pengguna</th>
                        <th class="text-center">Jenis Tabungan</th>
                        <th class="text-center">Jumlah</th>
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
        <!-- End Row -->


      </main>


    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

  <script src="../../../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
  <script src="../../../assets/plugins/datatable/js/dataTables.buttons.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.bootstrap5.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/jszip.min.js"></script>
  <script src="../../../assets/plugins/datatable/pdfmake/pdfmake.min.js"></script>
  <script src="../../../assets/plugins/datatable/pdfmake/vfs_fonts.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.html5.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.print.min.js"></script>
  <script src="../../../assets/plugins/datatable/js/buttons.colVis.min.js"></script>
  <script src="../../../assets/plugins/datatable/dataTables.responsive.min.js"></script>
  <script src="../../../assets/plugins/datatable/responsive.bootstrap5.min.js"></script>
  <script src="../../../assets/js/table-data.js"></script>

  <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>
  <script src="../../../assets/plugins/notify/js/notifIt.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script type="text/javascript" language="javascript">
    var currentFilter = 'all';
    var pendingActionId = null;
    var pendingActionType = null;

    function setFilter(f) {
      currentFilter = f || 'all';
      if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(); }
    }

    $(document).on('click', '#modal_confirm_reject_yes_btn', function(e) {
      e.preventDefault();
      if (!pendingActionId) return;
      
      var id = pendingActionId;
      var $row = $('#user_data').find('[data-id="' + id + '"]').closest('tr');
      
      $.ajax({
        url: '/gas_web/flutter_api/admin_verifikasi_mulai_nabung.php',
        method: 'POST',
        dataType: 'json',
        data: { id_mulai_nabung: id, action: 'tolak' },
        success: function(j) {
          if (j && j.success) {
            var statusCol = $row.find('td:eq(4)');
            if (statusCol.length) { statusCol.html('<span class="badge bg-danger">ditolak</span>'); statusCol.attr('title','ditolak'); }
            var actionCol = $row.find('td:eq(5)');
            if (actionCol.length) { actionCol.html('<span class="text-muted">-</span>'); }
            $row.find('.btn-reject, .btn-approve').prop('disabled', true).css('opacity','0.5');
            if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(null, false); }
            $.growl.error({ title: 'Ditolak', message: 'Setoran tabungan berhasil ditolak' });
          } else {
            $.growl.error({ title: 'Gagal', message: (j && j.message) ? j.message : 'Gagal memproses verifikasi' });
          }
        },
        error: function(xhr, status, err) {
          var msg = 'Request gagal';
          try {
            var txt = xhr && xhr.responseText ? xhr.responseText.trim() : '';
            if (txt) {
              var parsed = null;
              try { parsed = JSON.parse(txt); } catch(e) { parsed = null; }
              if (parsed && parsed.message) msg = parsed.message;
              else msg = txt.length > 200 ? txt.substr(0,200) + '...' : txt;
            }
          } catch(e){}
          $.growl.error({ title: 'Error', message: msg });
        },
        complete: function() {
          pendingActionId = null;
          pendingActionType = null;
          var modalEl = document.getElementById('modal_confirm_reject');
          var modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();
        }
      });
    });

    $(document).on('click', '#modal_confirm_approve_yes_btn', function(e) {
      e.preventDefault();
      if (!pendingActionId) return;
      
      var id = pendingActionId;
      pendingActionId = null;
      pendingActionType = null;
      
      var modalEl = document.getElementById('modal_confirm_approve');
      var modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
      
      window.location.href = './confirm_topup.php?id=' + encodeURIComponent(id);
    });

    var dataTable = $('#user_data').DataTable({
      "processing": true,
      "serverSide": true,
      "ordering": false,
      "order": [[0, 'asc']],
      "pageLength": 10,
      "lengthChange": false,
      "responsive": true,
      "autoWidth": false,
      "language": {
        "sEmptyTable": "Tidak ada data yang tersedia dalam tabel.",
        "oPaginate": { "sPrevious": "«", "sNext": "»" }
      },
      "ajax": {
        url: "/gas_web/login/function/fetch_masuk.php",
        type: "POST",
        data: function(d) {
          d.status_filter = currentFilter;
        },
        error: function(xhr, status, error) {
          console.error('DataTables Ajax error:', status, error);
        }
      },
      "columnDefs": [
        { "targets": 0, "orderable": false, "className": "dt-center" },
        { "targets": 1, "className": "dt-center" },
        { "targets": 2, "className": "dt-left" },
        { "targets": 3, "className": "dt-center" },
        { "targets": 4, "className": "dt-right" },
        { "targets": 5, "orderable": false, "className": "dt-center" },
        { "targets": 6, "orderable": false, "className": "dt-center" },
        { "targets": [1,2,3,4], "orderable": true },
        { "targets": [0,5,6], "responsivePriority": 1 }
      ],
      "drawCallback": function(settings) {
        var api = this.api();
        var pageInfo = api.page.info();
        api.column(0, {page: 'current'}).nodes().each(function(cell, i) {
          cell.innerHTML = '<div class="text-center">' + (pageInfo.start + i + 1) + '</div>';
        });
      },
      "dom": "tp",
      "bPaginate": true,
      "bInfo": false
    });

    $('#btn_apply_filters').on('click', function(){ setFilter($('#filter_status').val()); });
    setFilter($('#filter_status').val() || 'all');

    function approveMasuk(id){
      pendingActionId = id;
      pendingActionType = 'approve';
      var modalEl = document.getElementById('modal_confirm_approve');
      var modal = new bootstrap.Modal(modalEl);
      modal.show();
    }

    function rejectMasuk(id){
      pendingActionId = id;
      pendingActionType = 'reject';
      var modalEl = document.getElementById('modal_confirm_reject');
      var modal = new bootstrap.Modal(modalEl);
      modal.show();
    }

    function showDetailMasuk(e, el){
      e.preventDefault();
      var id = el.getAttribute('data-id');
      $('#myModal').modal('show');
      $.ajax({
        type: 'post',
        url: 'detail_masuk.php',
        data: { no_masuk: id },
        success: function(data){ $('.fetched-data').html(data); },
        error: function(xhr){ $('.fetched-data').html('<div class="text-danger">Gagal mengambil detail: ' + (xhr.responseText || 'Server error') + '</div>'); }
      });
    }

    function editMasuk(id) {
      $.ajax({
        url: 'get_edit_masuk.php',
        type: 'GET',
        data: { id: id },
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            var d = res.data;
            $('#editId').val(d.id_mulai_nabung);
            $('#editNamaPengguna').val(d.nama_pengguna);
            var parts = d.tanggal.split('-');
            $('#editTanggal').val(parts[2] + '/' + parts[1] + '/' + parts[0]);
            $('#editJenisTabungan').val(d.jenis_tabungan);
            $('#editJumlah').val(d.jumlah);
            $('#editStatus').val(d.status);
            $('#editKeterangan').val(d.keterangan || '');
            var modal = new bootstrap.Modal(document.getElementById('modalEditMasuk'));
            modal.show();
          } else {
            $.growl.error({ title: 'Error', message: res.message || 'Gagal memuat data' });
          }
        },
        error: function() {
          $.growl.error({ title: 'Error', message: 'Gagal menghubungi server' });
        }
      });
    }
 
    $(document).off('click', '#btnSimpanEdit').on('click', '#btnSimpanEdit', function() {
      var id      = $('#editId').val();
      var tanggal = $('#editTanggal').val();
      var jenis   = $('#editJenisTabungan').val();
      var jumlah  = $('#editJumlah').val();
      var status  = $('#editStatus').val();
      var ket     = $('#editKeterangan').val();

      if (!tanggal || !jenis || !jumlah) {
        $.growl.error({ title: 'Error', message: 'Semua field wajib diisi' });
        return;
      }

      $.ajax({
        url: 'save_edit_masuk.php',
        type: 'POST',
        data: { id_mulai_nabung: id, tanggal: tanggal, jenis_tabungan: jenis, jumlah: jumlah, status: status, keterangan: ket },
        dataType: 'json',
        success: function(res) {
          if (res.success) {
            $.growl.notice({ title: 'Berhasil ✓', message: 'Data setoran berhasil diperbarui' });
            var modal = bootstrap.Modal.getInstance(document.getElementById('modalEditMasuk'));
            if (modal) modal.hide();
            if (typeof dataTable !== 'undefined') dataTable.ajax.reload(null, false);
          } else {
            $.growl.error({ title: 'Gagal', message: res.message || 'Gagal menyimpan' });
          }
        },
        error: function(xhr) {
          console.error('AJAX error:', xhr.responseText);
          $.growl.error({ title: 'Error', message: 'Gagal menghubungi server' });
        }
      });
    });
 
    $(document).on('click', '.btn-edit', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      editMasuk(id);
    });

    $(document).on('click', '.btn-approve', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      approveMasuk(id);
    });

    $(document).on('click', '.btn-reject', function(e) {
      e.preventDefault();
      var id = $(this).data('id');
      rejectMasuk(id);
    });
  </script>

  <script>
    function initTooltips() {
      try {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (el) {
          if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            if (!el._tooltipInit) {
              new bootstrap.Tooltip(el);
              el._tooltipInit = true;
            }
          }
        });
      } catch (e) {
        console.error('Tooltip init error', e);
      }
    }

    $(document).on('draw.dt', '#user_data', function() {
      initTooltips();
    });

    <?php if ($success_message): ?>
      setTimeout(function() {
        $.growl.notice({
          title: 'Berhasil',
          message: '<?php echo htmlspecialchars(addslashes($success_message), ENT_QUOTES, 'UTF-8'); ?>'
        });
      }, 500);
    <?php endif; ?>

    document.addEventListener('DOMContentLoaded', function() { setTimeout(initTooltips, 300); });
  </script>

  <style>
    #user_data_wrapper .table-responsive { overflow: visible !important; }
    #user_data .dropdown-menu, body > .dropdown-menu { z-index: 3000 !important; }
  </style>

  <script>
  (function(){
    $(document).off('show.bs.dropdown', '#user_data .dropdown').on('show.bs.dropdown', '#user_data .dropdown', function(e){
      var $dropdown = $(this);
      var $toggle = $dropdown.find('.dropdown-toggle');
      var $menu = $dropdown.find('.dropdown-menu');
      if (!$menu.length || !$toggle.length) return;
      try {
        $menu.data('__orig_parent', $menu.parent());
        $menu.appendTo('body').css({ position: 'absolute', display: 'block', zIndex: 3000 });
        var rect = $toggle[0].getBoundingClientRect();
        var mw = $menu.outerWidth();
        var left = rect.left + window.scrollX;
        if (left + mw > window.scrollX + window.innerWidth) {
          left = rect.right + window.scrollX - mw;
        }
        if (left < window.scrollX + 5) left = window.scrollX + 5;
        var top = rect.bottom + window.scrollY;
        $menu.css({ left: left + 'px', top: top + 'px' }).attr('data-appended-to-body','1');
      } catch (err) { console.error('dropdown move error', err); }
    });

    $(document).off('hide.bs.dropdown', '#user_data .dropdown').on('hide.bs.dropdown', '#user_data .dropdown', function(e){
      var $dropdown = $(this);
      var $menu = $dropdown.find('.dropdown-menu');
      if (!$menu.length) return;
      try {
        if ($menu.attr('data-appended-to-body') === '1') {
          $menu.removeAttr('data-appended-to-body');
          var $orig = $menu.data('__orig_parent');
          $menu.css({ position: '', left: '', top: '', zIndex: ''});
          if ($orig && $orig.length) { $menu.appendTo($orig); }
        }
      } catch (err) { console.error('dropdown restore error', err); }
    });

    $('#user_data').closest('.table-responsive').off('scroll.dropfix').on('scroll.dropfix', function(){
      $('.dropdown.show .dropdown-toggle').each(function(){
        try { $(this).dropdown('hide'); } catch(e) {}
      });
    });

    $(document).off('draw.dt', '#user_data').on('draw.dt', '#user_data', function(){
      $('#user_data .dropdown-toggle').each(function(){ try{ $(this).dropdown(); }catch(e){} });
    });

    $(function(){ $('#user_data .dropdown-toggle').each(function(){ try{ $(this).dropdown(); }catch(e){} }); });
  })();
  </script>

  <!-- Modal Detail -->
  <div id="myModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Detail Setoran Tabungan</h5>
        </div>
        <div class="modal-body">
          <div class="fetched-data"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    $(document).ready(function() {
      $('#myModal').on('show.bs.modal', function(e) {
        var related = e.relatedTarget;
        if (related && related.dataset && related.dataset.id) {
          var rowid = related.dataset.id;
          $.ajax({ type: 'post', url: 'detail_masuk.php', data: { no_masuk: rowid }, success: function(data){ $('.fetched-data').html(data); } });
        }
      });
    });
  </script>

  <?php
  include('../../koneksi/config.php');
  if (isset($_POST['ttambah'])) {
    $no_masuk           = $_POST['no'];
    $tanggal_masuk      = $_POST['tanggal'];
    $nama_pengguna      = $_POST['nama_siswa'];
    $id_tabungan        = $_POST['id_tabungan'];
    $kelas_pengguna     = $_POST['nama_kelas'];
    $jumlah             = $_POST['jumlah'];
    $username           = $_POST['user'];
    $kegiatan           = $_POST['kegiatan'];

    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
      $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
      $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
      $ip = $_SERVER['REMOTE_ADDR'];
    }
    $ipa = $ip;

    $query1 = mysqli_query($con, 'select * from pengguna where id_tabungan = "' . $id_tabungan . '"');
    $row    = mysqli_fetch_array($query1);
    $saldo  = $row['saldo'];
    $hasil  = $row['saldo'] + $_POST['jumlah'];
    $tgl    = $_POST['tanggal'];

    include_once __DIR__ . '/../../function/ledger_helpers.php';
    $user_id_numeric = intval($row['id']);
    $ok = insert_ledger_masuk($con, $user_id_numeric, floatval($_POST['jumlah']), 'Setoran Admin: ' . $kegiatan, 1, null);
    $sql  = 'update pengguna set transaksi_terakhir="' . $tgl . '" where id_tabungan="' . $id_tabungan . '"';
    $sql1 = "INSERT INTO t_masuk VALUES(NULL, '$no_masuk','$nama_pengguna','$id_tabungan','$kelas_pengguna','$tanggal_masuk','$jumlah',CURRENT_TIMESTAMP(),'$kegiatan')";
    $sql2 = "INSERT INTO transaksi VALUES(NULL, '$no_masuk','','$nama_pengguna','$id_tabungan','$kelas_pengguna','$kegiatan','$jumlah','0','$tanggal_masuk','$username','$kegiatan','$ipa',CURRENT_TIMESTAMP())";

    $query2 = mysqli_query($con, $sql);
    $query3 = mysqli_query($con, $sql1);
    $query4 = mysqli_query($con, $sql2);

    if ($query2) {
  ?>
      <script language="JavaScript">
        setTimeout(function() {
          $.growl.notice({
            title: "Berhasil",
            message: "Transaksi Setoran Tabungan Berhasil Di Tambah !"
          });
          window.setTimeout(function() {
            window.location.replace('../masuk/');
          }, 1000);
        });
      </script>
  <?php
    } else {
      echo "<script language='JavaScript'>
        setTimeout(function () { 
          $.growl.error({ title: 'Gagal', message: 'Transaksi Gagal Di Tambah !!!' });   
          window.setTimeout(function(){ window.location.replace('../masuk/tambah'); }, 1000);
        });
      </script>";
    }
  }
  ?>

  <!-- modal delete -->
  <div id="mdDelete" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Hapus Transaksi</h5>
        </div>
        <div class="modal-body">
          <div class="fetched-data"></div>
        </div>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    $(document).ready(function() {
      $('#mdDelete').on('show.bs.modal', function(e) {
        var rowid = $(e.relatedTarget).data('id');
        $.ajax({
          type: 'post',
          url: 'hapus_transaksi.php',
          data: 'no_masuk=' + rowid,
          success: function(data) { $('.fetched-data').html(data); }
        });
      });
    });
  </script>

  <!-- Modal Setor Manual Admin -->
  <div id="modalSetorManual" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Setor Saldo Manual</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="formSetorManual">
            <div class="mb-3">
              <label for="idPengguna" class="form-label">Pengguna <span class="text-danger">*</span></label>
              <select class="form-control" id="idPengguna" name="id_pengguna" required>
                <option value="">-- Pilih Pengguna --</option>
              </select>
              <small class="form-text text-muted">Hanya pengguna aktif yang ditampilkan</small>
            </div>
            <div class="mb-3">
              <label for="idJenisTabungan" class="form-label">Jenis Tabungan <span class="text-danger">*</span></label>
              <select class="form-control" id="idJenisTabungan" name="id_jenis_tabungan" required>
                <option value="">-- Pilih Jenis Tabungan --</option>
              </select>
            </div>
            <div class="mb-3" id="divBulanTahun" style="display:none;">
              <label class="form-label">Periode</label>
              <div class="row">
                <div class="col-6">
                  <select class="form-control" id="bulanWajib">
                    <option value="1">Januari</option><option value="2">Februari</option>
                    <option value="3">Maret</option><option value="4">April</option>
                    <option value="5">Mei</option><option value="6">Juni</option>
                    <option value="7">Juli</option><option value="8">Agustus</option>
                    <option value="9">September</option><option value="10">Oktober</option>
                    <option value="11">November</option><option value="12">Desember</option>
                  </select>
                </div>
                <div class="col-6">
                  <input type="number" class="form-control" id="tahunWajib" value="2026">
                </div>
              </div>
            </div>
            <div class="mb-3">
              <label for="jumlahSetor" class="form-label">Nominal Setoran <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="number" class="form-control text-end" id="jumlahSetor" name="jumlah" 
                       placeholder="0" min="1" max="1000000000" step="100" required>
              </div>
              <small id="jumlahSetorHint" class="form-text text-muted d-block">Nominal harus lebih dari Rp 0</small>
              <small id="jumlahSetorError" class="form-text text-danger d-none d-block"></small>
            </div>
            <div class="mb-3">
              <label for="tanggalSetor" class="form-label">Tanggal Setor</label>
              <input type="date" class="form-control" id="tanggalSetor" name="tanggal_setor">
            </div>
            <div class="mb-3">
              <label for="keteranganSetor" class="form-label">Keterangan (Opsional)</label>
              <textarea class="form-control" id="keteranganSetor" name="keterangan" 
                        rows="3" placeholder="Catatan atau alasan setor manual..."></textarea>
            </div>
            <input type="hidden" id="adminId" name="admin_id" value="<?php echo isset($id) ? intval($id) : ''; ?>">
            <input type="hidden" id="hiddenNamaPengguna" name="nama_pengguna" value="">
            <input type="hidden" id="hiddenNoHp" name="no_hp" value="">
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="btnSimpanSetor">Simpan Setor</button>
        </div>
      </div>
    </div>
  </div>

  <script type="text/javascript">
    var currentAdminId = parseInt($('#adminId').val()) || 0;

    $('#modalSetorManual').on('show.bs.modal', function() {
      if (!$('#adminId').val()) { $('#adminId').val(currentAdminId); }
      var today = new Date().toISOString().split('T')[0];
      $('#tanggalSetor').val(today);
      var $userSelect = $('#idPengguna');
      if ($userSelect.data('select2')) {
        $userSelect.select2('destroy');
      }
      $userSelect.find('option:not(:first)').remove();
      loadPenggunaList();
      if ($('#idJenisTabungan option').length <= 1) { loadJenisTabunganList(); }
    });

    $('#modalSetorManual').on('select2:open', function() {
      $('.select2-search__field').attr('placeholder', 'Cari nama pengguna...');
    });

    function loadPenggunaList() {
      $.ajax({
        url: '/gas_web/flutter_api/get_pengguna_aktif.php?t=' + new Date().getTime(),
        type: 'GET',
        dataType: 'json',
        success: function(response) {
          if (response && response.success && Array.isArray(response.data)) {
            var $select = $('#idPengguna');
            $select.find('option:not(:first)').remove();
            response.data.forEach(function(pengguna) {
              var $option = $('<option></option>')
                .attr('value', pengguna.id)
                .attr('data-hp', pengguna.nomor_hp || '')
                .attr('data-nama', pengguna.nama || '')
                .html(pengguna.nama + (pengguna.nomor_hp ? ' (' + pengguna.nomor_hp + ')' : ''));
              $select.append($option);
            });
            if (response.data.length === 0) {
              $select.append($('<option></option>').text('Tidak ada data pengguna'));
            }
            if (!$select.data('select2')) {
              $select.select2({
                dropdownParent: $('#modalSetorManual'),
                placeholder: '-- Pilih Pengguna --',
                allowClear: true,
                width: '100%',
                matcher: function(params, data) {
                  if ($.trim(params.term) === '') return data;
                  if (typeof data.text === 'undefined') return null;
                  var term = params.term.toLowerCase();
                  var fullText = data.text.toLowerCase();
                  if (fullText.indexOf(term) > -1) return data;
                  return null;
                },
                language: {
                  searching: function() { return 'Mencari...'; },
                  noResults: function() { return 'Pengguna tidak ditemukan'; }
                }
              });
              $select.on('change', function() {
                var selectedOption = $(this).find('option:selected');
                $('#hiddenNamaPengguna').val(selectedOption.attr('data-nama') || '');
                $('#hiddenNoHp').val(selectedOption.attr('data-hp') || '');
              });
            }
          } else {
            $.growl.warning({ title: 'Warning', message: 'Data pengguna kosong' });
          }
        },
        error: function() {
          $.growl.error({ title: 'Error', message: 'Gagal memuat data pengguna' });
        }
      });
    }

    var MAX_SETOR_MANUAL = 1000000000;

    function validateJumlahSetor() {
      var $jumlahSetor = $('#jumlahSetor');
      var jumlahRaw = $jumlahSetor.val();
      var jumlahValue = parseFloat(jumlahRaw);
      var $error = $('#jumlahSetorError');
      var $button = $('#btnSimpanSetor');

      if (!jumlahRaw || isNaN(jumlahValue) || jumlahValue <= 0) {
        $error.addClass('d-none').text('');
        $button.prop('disabled', false);
        $jumlahSetor.removeClass('is-invalid');
        return;
      }

      if (jumlahValue > MAX_SETOR_MANUAL) {
        $error.removeClass('d-none').text('Nominal melebihi batas maksimum per transaksi: Rp 1.000.000.000');
        $button.prop('disabled', true);
        $jumlahSetor.addClass('is-invalid');
      } else {
        $error.addClass('d-none').text('');
        $button.prop('disabled', false);
        $jumlahSetor.removeClass('is-invalid');
      }
    }

    function loadJenisTabunganList() {
      $.ajax({
        url: '/gas_web/flutter_api/get_jenis_tabungan.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
          if (response && response.success && Array.isArray(response.data)) {
            var $select = $('#idJenisTabungan');
            $select.find('option:not(:first)').remove();
            $select.append($('<option></option>').attr('value', 'simpanan_pokok').attr('data-special', 'true').text('Simpanan Pokok'));
            $select.append($('<option></option>').attr('value', 'simpanan_wajib').attr('data-special', 'true').text('Simpanan Wajib'));

            var jenisItems = [];
            var seen = {};
            var allowedOrder = [
              'Dividen',
              'SHU',
              'Tabungan Aqiqah',
              'Tabungan Daerah',
              'Tabungan Investasi',
              'Tabungan Lebaran',
              'Tabungan Pelajar',
              'Tabungan Qurban',
              'Tabungan Sukarela',
              'Tabungan Umrah'
            ];
            var allowedSet = {};
            allowedOrder.forEach(function(name, idx) { allowedSet[name.toLowerCase()] = idx; });

            response.data.forEach(function(jenis) {
              var rawName = ((jenis.nama_jenis || jenis.nama || '') + '').trim();
              if (!rawName) return;

              var displayText = rawName.replace(/^tabungan\s+simpanan\s+/i, 'Simpanan ');
              displayText = displayText.replace(/\s+/g, ' ').trim();

              // Normalisasi nama legacy
              if (/^simpanan\s+sukarela$/i.test(displayText) || /^tabungan\s+reguler$/i.test(displayText)) {
                displayText = 'Tabungan Sukarela';
              } else if (/^pelajar$/i.test(displayText)) {
                displayText = 'Tabungan Pelajar';
              } else if (/^aqiqah$/i.test(displayText)) {
                displayText = 'Tabungan Aqiqah';
              } else if (/^daerah$/i.test(displayText)) {
                displayText = 'Tabungan Daerah';
              } else if (/^investasi$/i.test(displayText)) {
                displayText = 'Tabungan Investasi';
              } else if (/^lebaran$/i.test(displayText)) {
                displayText = 'Tabungan Lebaran';
              } else if (/^qurban$/i.test(displayText)) {
                displayText = 'Tabungan Qurban';
              } else if (/^umroh$/i.test(displayText) || /^umrah$/i.test(displayText)) {
                displayText = 'Tabungan Umrah';
              }

              // Skip simpanan pokok & wajib
              if (displayText.toLowerCase() === 'simpanan pokok') return;
              if (displayText.toLowerCase() === 'simpanan wajib') return;

              // =====================================================
              // FIX: Jangan tambahkan prefix 'Tabungan' ke Dividen & SHU
              // =====================================================
              if (!/^simpanan\b/i.test(displayText) 
                  && !/^tabungan\b/i.test(displayText)
                  && displayText.toLowerCase() !== 'dividen'
                  && displayText.toLowerCase() !== 'shu') {
                displayText = 'Tabungan ' + displayText;
              }

              // Hanya tampilkan yang ada di allowedOrder
              if (typeof allowedSet[displayText.toLowerCase()] === 'undefined') return;

              var dedupeKey = displayText.toLowerCase();
              if (seen[dedupeKey]) return;
              seen[dedupeKey] = true;

              jenisItems.push({ id: jenis.id, name: displayText });
            });

            jenisItems.sort(function(a, b) {
              var ai = allowedSet[a.name.toLowerCase()];
              var bi = allowedSet[b.name.toLowerCase()];
              if (typeof ai === 'number' && typeof bi === 'number') return ai - bi;
              if (typeof ai === 'number') return -1;
              if (typeof bi === 'number') return 1;
              return a.name.localeCompare(b.name, 'id', { sensitivity: 'base' });
            });

            jenisItems.forEach(function(item) {
              $select.append($('<option></option>').attr('value', item.id).text(item.name));
            });

            if (jenisItems.length === 0) {
              $select.append($('<option></option>').text('Tidak ada data jenis tabungan'));
            }
          } else {
            $.growl.warning({ title: 'Warning', message: 'Data jenis tabungan kosong' });
          }
        },
        error: function() {
          $.growl.error({ title: 'Error', message: 'Gagal memuat data jenis tabungan' });
        }
      });
    }

    $('#idJenisTabungan').on('change', function() {
      var val = $(this).val();
      if (val === 'simpanan_wajib') {
        $('#divBulanTahun').show();
        $('#jumlahSetor').closest('.mb-3').show();
        $('#jumlahSetor').val(15000).prop('readonly', true);
      } else if (val === 'simpanan_pokok') {
        $('#divBulanTahun').hide();
        $('#jumlahSetor').closest('.mb-3').show();
        $('#jumlahSetor').val(100000).prop('readonly', true);
      } else {
        $('#divBulanTahun').hide();
        $('#jumlahSetor').closest('.mb-3').show();
        $('#jumlahSetor').val('').prop('readonly', false);
      }
      validateJumlahSetor();
    });

    $('#jumlahSetor').on('input', validateJumlahSetor);

    $('#btnSimpanSetor').on('click', function() {
      var idPengguna = $('#idPengguna').val();
      var idJenisTabungan = $('#idJenisTabungan').val();
      var jumlah = $('#jumlahSetor').val();
      var tanggalSetor = $('#tanggalSetor').val();
      var keterangan = $('#keteranganSetor').val();
      var adminId = $('#adminId').val();

      if (!idPengguna) { $.growl.error({ title: 'Error', message: 'Pilih pengguna terlebih dahulu' }); return; }
      if (!idJenisTabungan) { $.growl.error({ title: 'Error', message: 'Pilih jenis tabungan terlebih dahulu' }); return; }

      var selectedJenis = $('#idJenisTabungan').find('option:selected');
      var isSpecialJenis = selectedJenis.attr('data-special') === 'true';
      if (isSpecialJenis) {
        var type = idJenisTabungan;
        var bulan = $('#bulanWajib').val();
        var tahun = $('#tahunWajib').val();

        var payload = {
          type: type,
          id_pengguna: idPengguna,
          admin_id: adminId,
        };

        if (type === 'simpanan_wajib') {
          payload.bulan = bulan;
          payload.tahun = tahun;
        }

        $.ajax({
          url: '/gas_web/flutter_api/admin_bayar_simpanan.php',
          type: 'POST',
          data: payload,
          dataType: 'json',
          success: function(response) {
            if (response.success) {
              $.growl.notice({ title: 'Berhasil ✓', message: response.message || 'Pembayaran simpanan berhasil diproses.' });
              var modalSpecial = bootstrap.Modal.getInstance(document.getElementById('modalSetorManual'));
              if (modalSpecial) modalSpecial.hide();
              $('#formSetorManual')[0].reset();
              $('#tanggalSetor').val(new Date().toISOString().split('T')[0]);
              $('#divBulanTahun').hide();
              $('#jumlahSetor').closest('.mb-3').show();
              if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(); }
            } else {
              $.growl.error({ title: 'Gagal', message: response.message || 'Gagal memproses pembayaran simpanan.' });
            }
          },
          error: function(xhr) {
            var errorMsgSpecial = 'Terjadi kesalahan pada server';
            try { var rs = JSON.parse(xhr.responseText); errorMsgSpecial = rs.message || errorMsgSpecial; } catch(e) {}
            $.growl.error({ title: 'Error', message: errorMsgSpecial });
          }
        });
        return;
      }

      var jumlahValue = parseFloat(jumlah);
      if (!jumlah || jumlahValue <= 0) { $.growl.error({ title: 'Error', message: 'Nominal harus lebih dari 0' }); return; }
      if (jumlahValue > MAX_SETOR_MANUAL) { $.growl.error({ title: 'Error', message: 'Nominal melebihi batas maksimum per transaksi: Rp 1.000.000.000' }); return; }
      if (!tanggalSetor) { $.growl.error({ title: 'Error', message: 'Pilih tanggal setor' }); return; }

      $.ajax({
        url: '/gas_web/flutter_api/setor_manual_admin.php',
        type: 'POST',
        data: {
          id_pengguna: idPengguna,
          id_jenis_tabungan: idJenisTabungan,
          jumlah: jumlah,
          tanggal_setor: tanggalSetor,
          keterangan: keterangan,
          admin_id: adminId,
          nama_pengguna: $('#hiddenNamaPengguna').val(),
          no_hp: $('#hiddenNoHp').val()
        },
        dataType: 'json',
        success: function(response) {
          if (response.success) {
            $.growl.notice({ title: 'Berhasil ✓', message: 'Setor saldo manual berhasil! Saldo user sudah diupdate.' });
            var modal = bootstrap.Modal.getInstance(document.getElementById('modalSetorManual'));
            if (modal) modal.hide();
            $('#formSetorManual')[0].reset();
            $('#tanggalSetor').val(new Date().toISOString().split('T')[0]);
            if (typeof dataTable !== 'undefined' && dataTable.ajax) { dataTable.ajax.reload(); }
          } else {
            $.growl.error({ title: 'Gagal', message: response.message || 'Gagal melakukan setor manual' });
          }
        },
        error: function(xhr) {
          var errorMsg = 'Terjadi kesalahan pada server';
          try { var r = JSON.parse(xhr.responseText); errorMsg = r.message || errorMsg; } catch(e) {}
          $.growl.error({ title: 'Error', message: errorMsg });
        }
      });
    });

    $('#formSetorManual').on('keypress', function(e) {
      if (e.which === 13) { e.preventDefault(); $('#btnSimpanSetor').click(); }
    });
  </script>

  <script>
  document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
      document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
        var toggle = menu.previousElementSibling || menu.parentElement.querySelector('.dropdown-toggle');
        if (toggle && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
          var instance = bootstrap.Dropdown.getInstance(toggle);
          if (instance) instance.hide();
        }
      });
    }
  });

  document.addEventListener('scroll', function() {
    document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
      var toggle = menu.previousElementSibling || menu.parentElement.querySelector('.dropdown-toggle');
      if (toggle && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
        var instance = bootstrap.Dropdown.getInstance(toggle);
        if (instance) instance.hide();
      }
    });
  }, true);
  </script>
  
  <!-- Modal Edit Setoran -->
  <div id="modalEditMasuk" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Setoran Tabungan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="formEditMasuk">
            <input type="hidden" id="editId" name="id_mulai_nabung">
            <div class="mb-3">
              <label class="form-label">Nama Pengguna</label>
              <input type="text" class="form-control bg-light" id="editNamaPengguna" readonly>
            </div>
            <div class="mb-3">
              <label class="form-label">Tanggal <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="editTanggal" name="tanggal" placeholder="DD/MM/YYYY" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Jenis Tabungan <span class="text-danger">*</span></label>
              <select class="form-select" id="editJenisTabungan" name="jenis_tabungan" required>
                <option value="">-- Pilih Jenis Tabungan --</option>
                <option value="Dividen">Dividen</option>
                <option value="SHU">SHU</option>
                <option value="Tabungan Aqiqah">Tabungan Aqiqah</option>
                <option value="Tabungan Daerah">Tabungan Daerah</option>
                <option value="Tabungan Investasi">Tabungan Investasi</option>
                <option value="Tabungan Lebaran">Tabungan Lebaran</option>
                <option value="Tabungan Pelajar">Tabungan Pelajar</option>
                <option value="Tabungan Qurban">Tabungan Qurban</option>
                <option value="Tabungan Sukarela">Tabungan Sukarela</option>
                <option value="Tabungan Umrah">Tabungan Umrah</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Jumlah <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text">Rp</span>
                <input type="number" class="form-control text-end" id="editJumlah" name="jumlah" min="1" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Status <span class="text-secondary">(Tidak dapat diubah)</span></label>
              <select class="form-select bg-light" id="editStatus" name="status" disabled>
                <option value="menunggu">Menunggu</option>
                <option value="berhasil">Berhasil</option>
                <option value="ditolak">Ditolak</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Keterangan</label>
              <textarea class="form-control" id="editKeterangan" name="keterangan" rows="2" placeholder="Opsional..."></textarea>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="btnSimpanEdit">
            <i class="fas fa-save"></i> Simpan Perubahan
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Confirmation Modal Reject -->
  <div class="modal fade" id="modal_confirm_reject" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Konfirmasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          Apakah Anda yakin ingin menolak setoran tabungan ini?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-danger" id="modal_confirm_reject_yes_btn">Ya, Tolak</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Confirmation Modal Approve -->
  <div class="modal fade" id="modal_confirm_approve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Konfirmasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          Apakah Anda yakin ingin menyetujui setoran tabungan ini?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-primary" id="modal_confirm_approve_yes_btn">Ya, Setujui</button>
        </div>
      </div>
    </div>
  </div>

</body>

</html>