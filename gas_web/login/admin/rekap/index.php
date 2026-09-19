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
            <div class="card card-nooverflow">
              <div class="card-header" align="center">
                <h5 class="mb-0">Pengajuan Aktivasi</h5>
              </div>
              <div class="card-body">
                <style>
                  #user_data { font-size: 0.88rem; table-layout: fixed; width: 100%; }
                  #user_data th { padding: 10px 8px; white-space: nowrap; font-weight: 700; background-color: #f6f7fb; border: 1px solid #e8e9ed; color: #344054; font-size: 0.9rem; text-align: center !important; }
                  #user_data thead th:after, #user_data thead th:before { display:none !important; }
                  #user_data td { padding: 10px 8px; vertical-align: middle; overflow: hidden; border: 1px solid #eef0f4; color: #222; text-overflow: ellipsis; }
                  .table-responsive { overflow-x: auto; max-width: 100%; }
                  .table-wrapper-nooverflow { overflow: visible !important; }
                  #user_data_wrapper, #user_data_wrapper .dataTables_wrapper { overflow: visible !important; }
                  #user_data_wrapper .table-responsive { overflow: visible !important; }
                  .btn-sm { padding: 0.35rem 0.5rem; font-size: 0.78rem; margin: 2px; }
                  .cell-ellipsis { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 220px; }
                  .cell-wrap { display: block; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; max-width: 320px; }
                  .table { margin-bottom: 0; border-radius: 8px; }
                  #user_data tbody tr:hover { background: #fbfcff; }
                  #user_data th:nth-child(1), #user_data td:nth-child(1) { width: 5%; min-width: 40px; white-space: nowrap; text-align: center; }
                  #user_data th:nth-child(2), #user_data td:nth-child(2) { width: 30%; min-width: 150px; text-overflow: ellipsis; text-align: left; }
                  #user_data th:nth-child(3), #user_data td:nth-child(3) { width: 25%; min-width: 120px; white-space: nowrap; text-align: center; }
                  #user_data th:nth-child(4), #user_data td:nth-child(4) { width: 20%; min-width: 80px; white-space: nowrap; text-align: center; }
                  #user_data th:nth-child(5), #user_data td:nth-child(5) { width: 20%; min-width: 80px; white-space: nowrap; text-align: center; }
                  .card-nooverflow { overflow: visible !important; }
                  .card-nooverflow .card-body { overflow: visible !important; }
                  .card-nooverflow .table-responsive { overflow: visible !important; }
                </style>

                <div class="table-responsive table-wrapper-nooverflow">
                  <table class="table table-bordered table-hover mb-0 text-nowrap border-bottom w-100" id="user_data" border="1" style="width:100%; table-layout:fixed;">
                    <thead>
                      <tr>
                        <th class="text-center" style="width:5%;">No</th>
                        <th class="text-center" style="width:30%;">Nama Pengguna</th>
                        <th class="text-center" style="width:25%;">Nomor HP</th>
                        <th class="text-center" style="width:20%;">Status</th>
                        <th class="text-center" style="width:20%;">Aksi</th>
                      </tr>
                    </thead>
                    <tbody></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal reject reason -->
        <div class="modal fade" id="reject_modal" tabindex="-1" aria-labelledby="reject_modal_label" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="reject_modal_label">Konfirmasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <textarea id="reject_reason_input" class="form-control" rows="3" placeholder="Alasan Tolak Pengajuan Aktivasi" required></textarea>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="reject_confirm_btn" disabled>OK</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal generic alert -->
        <div class="modal fade" id="generic_alert_modal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body"></div>
              <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Modal confirm approve -->
        <div class="modal fade" id="confirm_approve_modal" tabindex="-1" aria-labelledby="confirm_approve_label" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="confirm_approve_label">Konfirmasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">Apakah Anda yakin ingin menyetujui aktivasi pengguna ini?</div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="confirm_approve_yes_btn">Ya, Setujui</button>
              </div>
            </div>
          </div>
        </div>

        <script type="text/javascript" language="javascript">
          (function initPendingUsersTable(){
            function create() {
              if (typeof $.fn !== 'object' || typeof $.fn.DataTable !== 'function') {
                window._retryInitPendingUsers = (window._retryInitPendingUsers || 0) + 1;
                if (window._retryInitPendingUsers < 50) {
                  setTimeout(initPendingUsersTable, 100);
                  return;
                }
                console.error('DataTables plugin not loaded; cannot initialize pending users table');
                return;
              }

              window.dataTable = $('#user_data').DataTable({
                "processing": true,
                "serverSide": true,
                "order": [[1, 'asc']],
                "ajax": {
                  url: "../../function/fetch_pending_users_impl.php",
                  type: "POST"
                },
                "columnDefs": [{
                  "targets": [0, 4],
                  "orderable": false,
                }],
                "lengthChange": false,
                "searching": false,
                "info": false,
                "language": {
                  "sEmptyTable": "Tidak ada data yang tersedia dalam tabel.",
                  "oPaginate": {
                    "sPrevious": "«",
                    "sNext": "»"
                  }
                }
              });
            }

            if (document.readyState === 'complete' || document.readyState === 'interactive') {
              try { create(); } catch (e) { console.error('Failed to create pending users table', e); }
            } else {
              document.addEventListener('DOMContentLoaded', create);
            }
          })();

          function approveUser(id){
            var modalEl = document.getElementById('confirm_approve_modal');
            var yesBtn = document.getElementById('confirm_approve_yes_btn');
            if (!modalEl || !yesBtn) { console.error('confirm_approve_modal not found'); return; }
            yesBtn.onclick = null;
            var modal = new bootstrap.Modal(modalEl);
            modal.show();
            yesBtn.onclick = function() {
              modal.hide();
              fetch('../approval/approve_user_process.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id:id, action:'approve'})})
                .then(async r=>{
                  const text = await r.text();
                  try{
                    const j = text ? JSON.parse(text) : {};
                    if (j.success) { showAlert('Berhasil','Akun pengguna telah berhasil disetujui'); if (window.dataTable && window.dataTable.ajax) dataTable.ajax.reload(null,false); } else showAlert('Gagal', j.message || text || 'Tidak diketahui');
                  } catch(err){ console.error('approve parse error', err, text); showAlert('Gagal','Response parsing failed (server error)'); }
                }).catch(e=>{ console.error('approve error', e); showAlert('Gagal', 'Network or server error: ' + (e.message || e)); });
            };
          }

          function showAlert(title, message) {
            var m = document.getElementById('generic_alert_modal');
            if (!m) { alert(message); return; }
            m.querySelector('.modal-title').textContent = title;
            m.querySelector('.modal-body').textContent = message;
            var mod = new bootstrap.Modal(m);
            mod.show();
          }

          document.addEventListener('DOMContentLoaded', function(){
            var inp = document.getElementById('reject_reason_input');
            var btn = document.getElementById('reject_confirm_btn');
            if (inp && btn) {
              inp.addEventListener('input', function(){
                btn.disabled = (inp.value.trim() === '');
              });
            }
          });

          function rejectUser(id){
            document.getElementById('reject_reason_input').value = '';
            document.getElementById('reject_confirm_btn').disabled = true;
            var modalObj = new bootstrap.Modal(document.getElementById('reject_modal'));
            modalObj.show();
            document.getElementById('reject_confirm_btn').onclick = function(){
              var reason = document.getElementById('reject_reason_input').value.trim();
              if (reason === '') return;
              modalObj.hide();
              fetch('../approval/approve_user_process.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id:id, action:'reject', reason:reason})})
                .then(async r=>{
                  const text = await r.text();
                  try{
                    const j = text ? JSON.parse(text) : {};
                    if (j.success) { showAlert('Informasi','Pengajuan Aktivasi Akun Pengguna Berhasil Ditolak'); if (window.dataTable && window.dataTable.ajax) dataTable.ajax.reload(null,false); }
                    else showAlert('Error', j.message || text || 'unknown');
                  } catch(err){ console.error('reject parse error', err, text); showAlert('Error','Response parsing failed (server error)'); }
                }).catch(e=>{ console.error('reject error', e); showAlert('Error','Network or server error: ' + (e.message || e)); });
            };
          }

          function showUserDetailFromRekap(e, el){
            e.preventDefault();
            var id = el && (el.getAttribute('data-id') || el.dataset.id) ? (el.getAttribute('data-id') || el.dataset.id) : null;
            if (!id) return showAlert('Error','User ID tidak tersedia');

            // Remove old modal if exists to force fresh render
            var oldModal = document.getElementById('ud_modal_rekap');
            if (oldModal) {
              var bsModal = bootstrap.Modal.getInstance(oldModal);
              if (bsModal) bsModal.dispose();
              oldModal.remove();
            }

            var modalHtml = `
            <div class="modal fade" id="ud_modal_rekap" tabindex="-1" aria-labelledby="ud_modal_rekap_label" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="ud_modal_rekap_label">Detail Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                    <dl class="row mb-0 view-mode">
                      <dt class="col-sm-4">ID Pengguna</dt><dd class="col-sm-8" id="ud_id_r">...</dd>
                      <dt class="col-sm-4">Nomor HP</dt><dd class="col-sm-8" id="ud_no_r">...</dd>
                      <dt class="col-sm-4">Nama</dt><dd class="col-sm-8" id="ud_nama_r">...</dd>
                      <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8" id="ud_alamat_r">...</dd>
                      <dt class="col-sm-4">Tanggal Lahir</dt><dd class="col-sm-8" id="ud_tgl_r">...</dd>
                      <dt class="col-sm-4">Waktu Daftar</dt><dd class="col-sm-8" id="ud_created_r">...</dd>
                      <dt class="col-sm-4">Foto KTP</dt>
                      <dd class="col-sm-8" id="ud_foto_ktp_r">
                        <img id="ud_img_ktp_r" src="" alt="Foto KTP" loading="lazy" style="max-width:240px; display:none; cursor:pointer;" />
                        <a id="ud_link_ktp_r" href="#" data-title="Foto KTP" style="display:none; margin-left:8px;">Lihat</a>
                      </dd>
                      <dt class="col-sm-4">Foto Selfie</dt>
                      <dd class="col-sm-8" id="ud_foto_selfie_r">
                        <img id="ud_img_selfie_r" src="" alt="Foto Selfie" loading="lazy" style="max-width:240px; display:none; cursor:pointer;" />
                        <a id="ud_link_selfie_r" href="#" data-title="Foto Selfie" style="display:none; margin-left:8px;">Lihat</a>
                      </dd>
                    </dl>
                  </div>
                </div>
              </div>
            </div>`;

            document.body.insertAdjacentHTML('beforeend', modalHtml);
            var modalEl = document.getElementById('ud_modal_rekap');

            fetch('../../../flutter_api/get_profil.php?id_pengguna=' + encodeURIComponent(id))
              .then(async r=>{
                var text = await r.text();
                try { var j = text ? JSON.parse(text) : {}; } catch(err){ if (!r.ok) throw new Error('HTTP status ' + r.status); throw err; }
                if (!r.ok) throw new Error(j.message || ('HTTP status ' + r.status));
                return j;
              }).then(j=>{
                if (!j.success) { showAlert('Error','Gagal mengambil detail: ' + (j.message||'')); return; }
                var data = j.data || {};

                function formatDateDDMMYYYY(dateStr) {
                  if (!dateStr) return '';
                  var d = new Date(dateStr + 'T00:00:00');
                  if (isNaN(d)) return dateStr;
                  return String(d.getDate()).padStart(2,'0') + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + d.getFullYear();
                }

                // ✅ FIXED: Tidak ada konversi timezone — API sudah return WIB, tinggal reformat saja
                function formatDateTimeWIB(dateTimeStr) {
                  if (!dateTimeStr) return '';
                  var s = String(dateTimeStr).trim();
                  var m = s.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/);
                  if (m) {
                    return m[4] + ':' + m[5] + ':' + (m[6] || '00') + ' | ' +
                           m[3] + '-' + m[2] + '-' + m[1];
                  }
                  return s;
                }

                document.getElementById('ud_id_r').textContent = data.id || '';
                document.getElementById('ud_no_r').textContent = data.no_hp || '';
                document.getElementById('ud_nama_r').textContent = data.nama_lengkap || '';
                document.getElementById('ud_alamat_r').textContent = data.alamat_domisili || '';
                document.getElementById('ud_tgl_r').textContent = formatDateDDMMYYYY(data.tanggal_lahir);
                document.getElementById('ud_created_r').textContent = formatDateTimeWIB(data.created_at);

                var ktpEl = document.getElementById('ud_img_ktp_r');
                var ktpLink = document.getElementById('ud_link_ktp_r');
                var selfieEl = document.getElementById('ud_img_selfie_r');
                var selfieLink = document.getElementById('ud_link_selfie_r');

                if (data.has_ktp) {
                  (function(userId){
                    var base = '../verification_image.php?user_id=' + encodeURIComponent(userId) + '&type=ktp';
                    fetch('../kyc_token.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'user_id='+encodeURIComponent(userId)+'&type=ktp' })
                      .then(r=>r.json()).then(j=>{
                        var url = base;
                        if (j && j.success && j.token) url = base + '&token=' + encodeURIComponent(j.token);
                        ktpEl.src=url; ktpEl.style.display='inline-block'; ktpEl.onclick=function(){ openImageLightbox(url,'Foto KTP'); };
                        ktpLink.href=url; ktpLink.style.display='inline-block'; ktpLink.dataset.url=url; ktpLink.onclick=function(e){ e.preventDefault(); openImageLightbox(url,'Foto KTP'); };
                      }).catch(()=>{ ktpEl.src=base; ktpEl.style.display='inline-block'; ktpLink.href=base; ktpLink.style.display='inline-block'; });
                  })(data.id);
                } else { ktpEl.style.display='none'; ktpLink.style.display='none'; }

                if (data.has_selfie) {
                  (function(userId){
                    var base = '../verification_image.php?user_id=' + encodeURIComponent(userId) + '&type=selfie';
                    fetch('../kyc_token.php', { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'user_id='+encodeURIComponent(userId)+'&type=selfie' })
                      .then(r=>r.json()).then(j=>{
                        var url = base;
                        if (j && j.success && j.token) url = base + '&token=' + encodeURIComponent(j.token);
                        selfieEl.src=url; selfieEl.style.display='inline-block'; selfieEl.onclick=function(){ openImageLightbox(url,'Foto Selfie'); };
                        selfieLink.href=url; selfieLink.style.display='inline-block'; selfieLink.dataset.url=url; selfieLink.onclick=function(e){ e.preventDefault(); openImageLightbox(url,'Foto Selfie'); };
                      }).catch(()=>{ selfieEl.src=base; selfieEl.style.display='inline-block'; selfieLink.href=base; selfieLink.style.display='inline-block'; });
                  })(data.id);
                } else { selfieEl.style.display='none'; selfieLink.style.display='none'; }

                var modal = new bootstrap.Modal(modalEl);
                modal.show();
              }).catch(e=>{ console.error('showUserDetail fetch error', e); showAlert('Error','Error mengambil data pengguna: ' + (e.message || '')); });
          }

          function openImageLightbox(url, title){
            if (!url) return showAlert('Error','Gambar tidak tersedia');
            var modal = document.getElementById('imagePreviewModal');
            if (!modal) {
              document.body.insertAdjacentHTML('beforeend', '<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content"><div class="modal-body text-center"><h5 id="imgPreviewTitle" style="margin-bottom:8px;"></h5><img id="imgPreview" src="" style="max-width:100%; height:auto;" alt="Preview" /></div><div class="modal-footer"><a id="imgPreviewLink" href="#" target="_blank" class="btn btn-light">Buka di tab baru</a><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button></div></div></div></div>');
            }
            document.getElementById('imgPreview').src = url;
            document.getElementById('imgPreviewTitle').textContent = title || '';
            document.getElementById('imgPreviewLink').href = url;
            new bootstrap.Modal(document.getElementById('imagePreviewModal')).show();
          }
        </script>

      </main>
    </div>
  </div>

  <?php include "../dashboard/js.php"; ?>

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

  <style>
    .dropdown-portal { position: absolute !important; z-index: 99999 !important; min-width: 160px; box-shadow: 0 10px 30px rgba(0,0,0,0.12); border-radius: 8px; background: #fff; }
    .dropdown-portal-placeholder { display: none; }
  </style>

  <script>
    (function(){
      var selector = '#user_data .dropdown';
      function applyPortal($dropdown) {
        var $toggle = $dropdown.find('[data-bs-toggle="dropdown"]').first();
        var toggleId = $toggle.attr('id');
        if (!toggleId) { toggleId = 'dd_toggle_' + Math.random().toString(36).slice(2,9); $toggle.attr('id', toggleId); }
        var $menu = $dropdown.find('.dropdown-menu[aria-labelledby="' + toggleId + '"]').first();
        if (!$menu.length) return;
        if ($menu.data('portalApplied')) return;
        $menu.data('portalApplied', true);
        $menu.data('originalParent', $menu.parent());
        var $placeholder = $('<div class="dropdown-portal-placeholder" aria-hidden="true"></div>');
        $menu.before($placeholder);
        $menu.data('placeholder', $placeholder);
        $menu.appendTo(document.body);
        $menu.addClass('dropdown-portal');
        function positionMenu(){
          var rect = $toggle[0].getBoundingClientRect();
          $menu.css({display:'block', visibility:'hidden', position:'absolute', top:0, left:-9999});
          var menuW = $menu.outerWidth();
          var top = rect.bottom + window.scrollY;
          var left = rect.left + window.scrollX;
          if ($menu.hasClass('dropdown-menu-end')) left = rect.right + window.scrollX - menuW;
          var padding = 8;
          if (left < padding) left = padding;
          var maxLeft = window.scrollX + window.innerWidth - menuW - padding;
          if (left > maxLeft) left = maxLeft;
          $menu.css({top: top + 'px', left: left + 'px', zIndex: 99999, visibility:'visible'});
        }
        positionMenu();
        $(window).on('resize.dropdownPortal scroll.dropdownPortal', positionMenu);
        $menu.data('repositionHandler', positionMenu);
      }
      function removePortal($dropdown) {
        var $toggle = $dropdown.find('[data-bs-toggle="dropdown"]').first();
        var toggleId = $toggle.attr('id');
        var $menu = $('[aria-labelledby="' + toggleId + '"]').first();
        if (!$menu.length) return;
        var $placeholder = $menu.data('placeholder');
        var $originalParent = $menu.data('originalParent');
        var handler = $menu.data('repositionHandler');
        $(window).off('resize.dropdownPortal scroll.dropdownPortal', handler);
        if ($placeholder && $placeholder.length) { $menu.insertBefore($placeholder); $placeholder.remove(); }
        else if ($originalParent && $originalParent.length) { $menu.appendTo($originalParent); }
        else { $dropdown.append($menu); }
        $menu.removeClass('dropdown-portal');
        $menu.removeAttr('style');
        $menu.removeData(['portalApplied','originalParent','placeholder','repositionHandler']);
      }
      $(document).on('shown.bs.dropdown', selector, function(e){ try { applyPortal($(this)); } catch (err) { console.error('portal apply error', err); } });
      $(document).on('hidden.bs.dropdown', selector, function(e){ try { removePortal($(this)); } catch (err) { console.error('portal remove error', err); } });
      $(window).on('load', function(){ $('#user_data .dropdown.show').each(function(){ applyPortal($(this)); }); });
    })();
  </script>

  <script src="../../../assets/plugins/notify/js/rainbow.js"></script>
  <script src="../../../assets/plugins/notify/js/jquery.growl.js"></script>
  <script src="../../../assets/plugins/notify/js/notifIt.js"></script>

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

</body>
</html>