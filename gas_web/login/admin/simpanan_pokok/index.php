<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">
<?php include "../dashboard/head.php"; ?>
<body>
<?php include "../dashboard/icon.php"; ?>
<?php include "../dashboard/header.php"; ?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <div class="btn-toolbar mb-2 mb-md-0"></div>
      </div>

      <div class="card">
        <div class="card-header text-center">
          <h5 class="mb-0">Persetujuan Simpanan Pokok</h5>
        </div>
        <div class="card-body">
          <style>
            #tblRequest { font-size: 0.88rem; table-layout: auto; width: 100%; }
            #tblRequest th {
              padding: 10px 8px;
              white-space: nowrap;
              font-weight: 700;
              background-color: #f6f7fb;
              border: 1px solid #e8e9ed;
              color: #344054;
              font-size: 0.9rem;
              text-align: center !important;
            }
            #tblRequest td {
              padding: 10px 8px;
              vertical-align: middle;
              border: 1px solid #eef0f4;
              color: #222;
              white-space: nowrap;
              text-overflow: ellipsis;
            }
            .table-responsive { overflow-x: auto; max-width: 100%; }
            #tblRequest tbody tr:hover { background: #fbfcff; }

            /* Professional alignment by data type */
            #tblRequest td:nth-child(1),
            #tblRequest td:nth-child(5),
            #tblRequest td:nth-child(6),
            #tblRequest td:nth-child(8) { text-align: center; }

            #tblRequest td:nth-child(3) { text-align: right; font-weight: 600; }

            #tblRequest td:nth-child(2),
            #tblRequest td:nth-child(4),
            #tblRequest td:nth-child(7) {
              text-align: left;
              white-space: normal;
              line-height: 1.35;
            }

            #tblRequest td small { font-size: 0.82em; }

            #actionToast {
              background: #ffffff;
              border: 1px solid #e4e7ec;
              border-radius: 12px;
              box-shadow: 0 14px 30px rgba(16, 24, 40, 0.14);
              min-width: 340px;
            }

            #actionToastWrap {
              border-left: 3px solid #667085;
              border-radius: 10px;
              padding: 12px 14px;
            }

            #actionToastIcon {
              width: 22px;
              height: 22px;
              border-radius: 999px;
              font-size: 12px;
              font-weight: 700;
              margin-top: 1px;
            }

            #actionToastTitle {
              font-size: 0.9rem;
              font-weight: 700;
              color: #101828;
              line-height: 1.2;
            }

            #actionToastMessage {
              font-size: 0.82rem;
              color: #475467;
              line-height: 1.35;
              margin-top: 2px;
            }

            #actionToast .btn-close {
              opacity: 0.45;
              transform: scale(0.9);
            }

            #actionToast .btn-close:hover {
              opacity: 0.75;
            }
          </style>

          <div class="mb-3">
            <div class="row g-2 align-items-end">
              <div class="col-auto">
                <label class="form-label mb-1 small fw-semibold">Status</label>
                <select id="filterStatus" class="form-select form-select-sm" style="min-width: 150px;">
                  <option value="all" selected>Semua</option>
                  <option value="pending">Menunggu</option>
                  <option value="approved">Disetujui</option>
                  <option value="berhasil">Berhasil</option>
                  <option value="rejected">Ditolak</option>
                </select>
              </div>
              <div class="col-auto">
                <label class="form-label mb-1 small fw-semibold">Cari (Nama/No HP)</label>
                <input id="filterKeyword" type="text" class="form-control form-control-sm" style="min-width: 320px;" placeholder="Masukkan kata kunci">
              </div>
              <div class="col-auto">
                <button id="btnFilter" class="btn btn-sm btn-primary">Terapkan</button>
              </div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle" id="tblRequest">
              <thead>
                <tr>
                  <th class="text-center">No</th>
                  <th class="text-center">Pengguna</th>
                  <th class="text-center">Nominal</th>
                  <th class="text-center">Rekening Tujuan</th>
                  <th class="text-center">Bukti</th>
                  <th class="text-center">Status</th>
                  <th class="text-center">Waktu</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="paginationContainer" class="mt-2"></div>
        </div>
      </div>
    </main>
  </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tolak Pengajuan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="rejectRequestId">
        <label class="form-label">Alasan Penolakan</label>
        <textarea id="rejectReason" class="form-control" rows="4" placeholder="Contoh: nominal transfer tidak sesuai"></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="btnConfirmReject">Tolak</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="actionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-sm">
      <div class="modal-header">
        <h5 class="modal-title" id="actionModalTitle">Konfirmasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0" id="actionModalMessage">Apakah Anda yakin ingin melanjutkan aksi ini?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal" id="actionModalCancelBtn">Batal</button>
        <button type="button" class="btn btn-primary" id="actionModalConfirmBtn">Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<div class="position-fixed top-0 start-0 end-0 p-3 d-flex justify-content-center" style="z-index: 1080; pointer-events: none;">
  <div id="actionToast" class="toast border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-autohide="true" style="overflow: hidden; width: min(92vw, 520px); pointer-events: auto;">
    <div class="d-flex align-items-start" id="actionToastWrap">
      <div id="actionToastIcon" class="me-2 d-inline-flex align-items-center justify-content-center">i</div>
      <div class="flex-grow-1">
        <div id="actionToastTitle">Informasi</div>
        <div id="actionToastMessage">-</div>
      </div>
      <button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>

<?php include "../dashboard/js.php"; ?>
<script>
(function() {
  let currentPage = 1;
  const tbody = document.querySelector('#tblRequest tbody');
  const filterStatus = document.getElementById('filterStatus');
  const filterKeyword = document.getElementById('filterKeyword');
  const btnFilter = document.getElementById('btnFilter');
  const rejectModalEl = document.getElementById('rejectModal');
  const rejectModal = new bootstrap.Modal(rejectModalEl);
  const rejectRequestId = document.getElementById('rejectRequestId');
  const rejectReason = document.getElementById('rejectReason');
  const btnConfirmReject = document.getElementById('btnConfirmReject');
  const actionModalEl = document.getElementById('actionModal');
  const actionModal = new bootstrap.Modal(actionModalEl);
  const actionModalTitle = document.getElementById('actionModalTitle');
  const actionModalMessage = document.getElementById('actionModalMessage');
  const actionModalConfirmBtn = document.getElementById('actionModalConfirmBtn');
  const actionModalCancelBtn = document.getElementById('actionModalCancelBtn');
  const actionToastEl = document.getElementById('actionToast');
  const actionToastWrap = document.getElementById('actionToastWrap');
  const actionToastIcon = document.getElementById('actionToastIcon');
  const actionToastTitle = document.getElementById('actionToastTitle');
  const actionToastMessage = document.getElementById('actionToastMessage');
  const actionToast = new bootstrap.Toast(actionToastEl, { delay: 3800 });

  function esc(text) {
    return String(text ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/\"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRupiah(num) {
    const n = Number(num || 0);
    return 'Rp ' + n.toLocaleString('id-ID');
  }

  function statusBadge(status) {
    const s = String(status || '').toLowerCase();
    if (s === 'approved') return '<span class="badge bg-success">Disetujui</span>';
    if (s === 'berhasil') return '<span class="badge bg-success">Berhasil</span>';
    if (s === 'rejected') return '<span class="badge bg-danger">Ditolak</span>';
    return '<span class="badge bg-warning text-dark">Menunggu</span>';
  }

  function formatDateTime(raw, addHours = 0) {
    if (!raw || raw === '-' || raw === '0000-00-00 00:00:00') return '-';
    const dt = new Date(String(raw).replace(' ', 'T'));
    if (isNaN(dt.getTime())) return esc(raw);
    if (addHours !== 0) {
      dt.setHours(dt.getHours() + addHours);
    }
    const pad = (n) => String(n).padStart(2, '0');
    const hh = pad(dt.getHours());
    const mm = pad(dt.getMinutes());
    const ss = pad(dt.getSeconds());
    const dd = pad(dt.getDate());
    const mo = pad(dt.getMonth() + 1);
    const yy = dt.getFullYear();
    return `${hh}:${mm}:${ss} | ${dd}-${mo}-${yy}`;
  }

  function showToast(message, type = 'info') {
    const themes = {
      success: {
        accent: '#ea580c',
        iconBg: '#fff7ed',
        iconColor: '#c2410c',
        icon: '✓',
        title: 'Berhasil'
      },
      error: {
        accent: '#b42318',
        iconBg: '#fef3f2',
        iconColor: '#b42318',
        icon: '!',
        title: 'Gagal'
      },
      info: {
        accent: '#344054',
        iconBg: '#f2f4f7',
        iconColor: '#344054',
        icon: 'i',
        title: 'Informasi'
      }
    };

    const selected = themes[type] || themes.info;
    actionToastWrap.style.borderLeft = `4px solid ${selected.accent}`;
    actionToastIcon.style.background = selected.iconBg;
    actionToastIcon.style.color = selected.iconColor;
    actionToastIcon.textContent = selected.icon;
    actionToastTitle.textContent = selected.title;
    actionToastMessage.textContent = message;
    actionToast.show();
  }

  function showConfirmDialog({ title, message, confirmText = 'Lanjutkan', confirmClass = 'btn-primary' }) {
    return new Promise((resolve) => {
      actionModalTitle.textContent = title || 'Konfirmasi';
      actionModalMessage.textContent = message || 'Apakah Anda yakin ingin melanjutkan?';
      actionModalConfirmBtn.textContent = confirmText;
      actionModalConfirmBtn.className = `btn ${confirmClass}`;

      let resolved = false;

      const cleanup = () => {
        actionModalConfirmBtn.removeEventListener('click', onConfirm);
        actionModalCancelBtn.removeEventListener('click', onCancel);
        actionModalEl.removeEventListener('hidden.bs.modal', onHidden);
      };

      const onConfirm = () => {
        resolved = true;
        cleanup();
        actionModal.hide();
        resolve(true);
      };

      const onCancel = () => {
        resolved = true;
        cleanup();
        resolve(false);
      };

      const onHidden = () => {
        if (!resolved) {
          cleanup();
          resolve(false);
        }
      };

      actionModalConfirmBtn.addEventListener('click', onConfirm);
      actionModalCancelBtn.addEventListener('click', onCancel);
      actionModalEl.addEventListener('hidden.bs.modal', onHidden);
      actionModal.show();
    });
  }

  function renderRows(rows) {
    if (!Array.isArray(rows) || rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Tidak ada data</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((row, idx) => {
      const buktiUrl = row.bukti_transfer_url || '';
      const buktiHtml = (row.bukti_transfer === 'admin_manual')
        ? '<span class="text-muted">-</span>'
        : buktiUrl
          ? `<a href="${esc(buktiUrl)}" target="_blank" class="btn btn-sm btn-outline-primary">Lihat Bukti</a>`
          : '<span class="text-muted">-</span>';

      let actionHtml = '<span class="text-muted">-</span>';
      if (String(row.status).toLowerCase() === 'pending') {
        actionHtml = `
          <button class="btn btn-sm btn-success btn-approve" data-id="${row.id}">Setujui</button>
          <button class="btn btn-sm btn-danger btn-reject" data-id="${row.id}">Tolak</button>
        `;
      }

      return `
        <tr>
          <td class="text-center">${((currentPage - 1) * 10) + idx + 1}</td>
          <td class="text-center">
            <div>${esc(row.nama_lengkap || '-')}</div>
          </td>
          <td class="text-end">${formatRupiah(row.jumlah)}</td>
          <td class="text-start">
            <div>${esc(row.bank_tujuan || '-')}</div>
            <div class="text-muted">${esc(row.no_rekening_tujuan || '-')}</div>
            <div class="text-muted">a.n ${esc(row.atas_nama_tujuan || '-')}</div>
          </td>
          <td class="text-center">${buktiHtml}</td>
          <td class="text-center">
            ${statusBadge(row.status)}
          </td>
          <td class="text-start">
            <div>${formatDateTime(row.submitted_at || '-')}</div>
            <small class="text-muted">Diselesaikan: ${formatDateTime(row.decided_at || '-')}</small>
          </td>
          <td class="text-center">${actionHtml}</td>
        </tr>
      `;
    }).join('');
  }

  function renderPagination(pagination) {
    const container = document.getElementById('paginationContainer');
    if (!pagination || pagination.total_pages <= 1) {
      container.innerHTML = '';
      return;
    }
    let html = '<nav><ul class="pagination pagination-sm justify-content-end mb-0">';
    html += `<li class="page-item ${pagination.page <= 1 ? 'disabled' : ''}">
      <a class="page-link" href="#" onclick="return changePage(${pagination.page - 1})">«</a></li>`;
    for (let i = 1; i <= pagination.total_pages; i++) {
      html += `<li class="page-item ${i === pagination.page ? 'active' : ''}">
        <a class="page-link" href="#" onclick="return changePage(${i})">${i}</a></li>`;
    }
    html += `<li class="page-item ${pagination.page >= pagination.total_pages ? 'disabled' : ''}">
      <a class="page-link" href="#" onclick="return changePage(${pagination.page + 1})">»</a></li>`;
    html += '</ul></nav>';
    container.innerHTML = html;
  }

  function changePage(page) {
    currentPage = page;
    loadData();
    return false;
  }

  window.changePage = changePage;

  async function loadData() {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Memuat...</td></tr>';
    const params = new URLSearchParams({
      status: filterStatus.value,
      q: filterKeyword.value || '',
      limit: '10',
      page: currentPage
    });
    try {
      const resp = await fetch('list.php?' + params.toString(), { credentials: 'same-origin' });
      const json = await resp.json();
      if (!json.success) {
        showToast(json.message || 'Gagal memuat data', 'error');
        renderRows([]);
        renderPagination(null);
        return;
      }
      renderRows(json.data || []);
      renderPagination(json.pagination);
    } catch (e) {
      showToast('Terjadi kesalahan saat memuat data', 'error');
      renderRows([]);
      renderPagination(null);
    }
  }

  async function processRequest(id, action, reason = '') {
    const body = new URLSearchParams({
      request_id: String(id),
      action,
      reason,
    });

    const resp = await fetch('process.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString(),
    });

    return resp.json();
  }

  tbody.addEventListener('click', async (e) => {
    const approveBtn = e.target.closest('.btn-approve');
    if (approveBtn) {
      const id = approveBtn.getAttribute('data-id');
      const ok = await showConfirmDialog({
        title: 'Konfirmasi Persetujuan',
        message: 'Setujui pengajuan Simpanan Pokok ini?',
        confirmText: 'Setujui',
        confirmClass: 'btn-success'
      });
      if (!ok) return;
      approveBtn.disabled = true;
      try {
        const res = await processRequest(id, 'approve', '');
        if (!res.success) {
          showToast(res.message || 'Gagal menyetujui pengajuan', 'error');
        } else {
          showToast('Pengajuan Simpanan Pokok telah disetujui.', 'success');
        }
        await loadData();
      } finally {
        approveBtn.disabled = false;
      }
      return;
    }

    const rejectBtn = e.target.closest('.btn-reject');
    if (rejectBtn) {
      rejectRequestId.value = rejectBtn.getAttribute('data-id');
      rejectReason.value = '';
      rejectModal.show();
    }
  });

  btnConfirmReject.addEventListener('click', async () => {
    const id = rejectRequestId.value;
    const reason = rejectReason.value.trim();
    if (!reason) {
      rejectReason.classList.add('is-invalid');
      rejectReason.focus();
      showToast('Alasan penolakan wajib diisi', 'error');
      return;
    }
    rejectReason.classList.remove('is-invalid');

    rejectModal.hide();

    const ok = await showConfirmDialog({
      title: 'Konfirmasi Penolakan',
      message: 'Yakin menolak pengajuan Simpanan Pokok ini?',
      confirmText: 'Tolak',
      confirmClass: 'btn-danger'
    });
    if (!ok) return;

    btnConfirmReject.disabled = true;
    try {
      const res = await processRequest(id, 'reject', reason);
      if (!res.success) {
        showToast(res.message || 'Gagal menolak pengajuan', 'error');
      } else {
        rejectModal.hide();
        showToast('Pengajuan Simpanan Pokok telah ditolak.', 'success');
      }
      await loadData();
    } finally {
      btnConfirmReject.disabled = false;
    }
  });

  btnFilter.addEventListener('click', loadData);
  filterKeyword.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      loadData();
    }
  });

  loadData();
})();
</script>
</body>
</html>
