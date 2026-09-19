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
      <style>
        .tbl-sw { font-size: 0.88rem; table-layout: auto; width: 100%; }
        .tbl-sw th {
          padding: 10px 8px; white-space: nowrap; font-weight: 700;
          background-color: #f6f7fb; border: 1px solid #e8e9ed;
          color: #344054; font-size: 0.9rem; text-align: center !important;
        }
        .tbl-sw td {
          padding: 10px 8px; vertical-align: middle;
          border: 1px solid #eef0f4; color: #222; white-space: nowrap;
        }
        .tbl-sw tbody tr:hover { background: #fbfcff; }

        .sw-kpi { border-radius: 10px; border: 1px solid #e7eaf0; padding: 12px 16px; background: #ffffff; height: 100%; }
        .sw-kpi .label { font-size: 0.78rem; color: #667085; margin-bottom: 4px; }
        .sw-kpi .value { font-size: 1.4rem; font-weight: 700; color: #101828; line-height: 1.2; }
        .sw-kpi.kpi-green  { border-left: 3px solid #12B76A; }
        .sw-kpi.kpi-orange { border-left: 3px solid #F79009; }
        .sw-kpi.kpi-red    { border-left: 3px solid #F04438; }
        .sw-kpi.kpi-blue   { border-left: 3px solid #2E90FA; }

        .badge-status   { font-size: 0.75rem; padding: 5px 10px; border-radius: 999px; font-weight: 500; }
        .badge-sudah    { background: #ECFDF3; color: #027A48; }
        .badge-menunggu { background: #FFFAEB; color: #B54708; }
        .badge-belum    { background: #FFF1F3; color: #C01048; }
        .badge-h3       { background: #FFF5EA; color: #9A4A00; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
        .badge-h1       { background: #FFF1F3; color: #C01048; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
        .badge-fcm-ok   { background: #ECFDF3; color: #027A48; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
        .badge-fcm-fail { background: #FFF1F3; color: #C01048; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }

        .btn-setujui { font-size: 0.78rem; padding: 4px 10px; border-radius: 6px;
                       background: #ECFDF3; color: #027A48; border: 1px solid #A6F4C5;
                       cursor: pointer; font-weight: 600; }
        .btn-setujui:hover { background: #D1FADF; }
        .btn-tolak { font-size: 0.78rem; padding: 4px 10px; border-radius: 6px;
                     background: #FFF1F3; color: #C01048; border: 1px solid #FECDD6;
                     cursor: pointer; font-weight: 600; }
        .btn-tolak:hover { background: #FFE4E8; }

        .nav-tabs .nav-link { color: #667085; font-weight: 500; font-size: 0.9rem; border: none; padding: 10px 18px; }
        .nav-tabs .nav-link.active { color: #FF4D00; border-bottom: 2px solid #FF4D00 !important; font-weight: 600; background: transparent; }
        .nav-tabs .nav-link:hover { color: #FF4D00; }
      </style>

      <div class="card mt-3">
        <div class="card-header text-center">
          <h5 class="mb-0">Monitoring Simpanan Wajib</h5>
        </div>
        <div class="card-body">

          <!-- TABS -->
          <ul class="nav nav-tabs mb-3" id="swTabs">
            <li class="nav-item">
              <button class="nav-link active" data-tab="pembayaran">
                <i class="zmdi zmdi-calendar-note me-1"></i> Monitoring Pembayaran
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" data-tab="reminder">
                <i class="fe fe-bell me-1"></i> Monitoring Reminder
              </button>
            </li>
          </ul>

          <!-- ============================================================
               TAB 1 — MONITORING PEMBAYARAN
               ============================================================ -->
          <div id="pane-pembayaran">
            <div class="mb-3">
              <div class="row g-2 align-items-end">
                <div class="col-md-2">
                  <label class="form-label mb-1 small fw-semibold">Status</label>
                  <select id="filterStatus" class="form-select form-select-sm">
                    <option value="all">Semua</option>
                    <option value="sudah_bayar">Sudah Bayar</option>
                    <option value="belum_bayar">Belum Bayar</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label mb-1 small fw-semibold">Cari (Nama / No HP)</label>
                  <input id="filterKeyword" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
                </div>
                <div class="col-md-2">
                  <label class="form-label mb-1 small fw-semibold">Bulan</label>
                  <select id="filterBulan" class="form-select form-select-sm"></select>
                </div>
                <div class="col-md-2">
                  <label class="form-label mb-1 small fw-semibold">Tahun</label>
                  <input id="filterTahun" type="number" min="2020" max="2100" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                  <button id="btnLoad" class="btn btn-sm btn-primary w-100">Terapkan</button>
                </div>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6 col-md-4">
                <div class="sw-kpi kpi-blue">
                  <div class="label">Total Anggota</div>
                  <div class="value" id="kpiTotal" style="color:#1570EF">0</div>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="sw-kpi kpi-green">
                  <div class="label">Sudah Bayar</div>
                  <div class="value" id="kpiPaid" style="color:#027A48">0</div>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="sw-kpi kpi-red">
                  <div class="label">Belum Bayar</div>
                  <div class="value" id="kpiBelum" style="color:#C01048">0</div>
                </div>
              </div>
            </div>

            <div class="small text-muted mb-2" id="metaInfo">Periode: -</div>

            <div class="table-responsive">
              <table class="table table-bordered table-hover align-middle mb-0 tbl-sw">
                <thead>
                  <tr>
                    <th style="width:40px">No</th>
                    <th>Pengguna</th>
                    <th style="width:110px">Nominal</th>
                    <th style="width:150px">Jatuh Tempo</th>
                    <th style="width:150px">Tanggal Bayar</th>
                    <th style="width:180px">Status</th>
                    <th style="width:170px">Aksi</th>
                  </tr>
                </thead>
                <tbody id="tbodyWajib"></tbody>
              </table>
            </div>
          </div>

          <!-- ============================================================
               TAB 2 — MONITORING REMINDER
               ============================================================ -->
          <div id="pane-reminder" style="display:none;">
            <div class="mb-3">
              <div class="row g-2 align-items-end">
                <div class="col-md-2">
                  <label class="form-label mb-1 small fw-semibold">Tanggal</label>
                  <input type="date" id="rmFilterTanggal" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                  <label class="form-label mb-1 small fw-semibold">Tipe</label>
                  <select id="rmFilterTipe" class="form-select form-select-sm">
                    <option value="all">Semua</option>
                    <option value="h3_reminder">H-3</option>
                    <option value="h1_reminder">H-1</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label mb-1 small fw-semibold">Cari (Nama / No HP)</label>
                  <input id="rmFilterKeyword" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
                </div>
                <div class="col-md-2">
                  <button id="rmBtnLoad" class="btn btn-sm btn-primary w-100">Terapkan</button>
                </div>
                <div class="col-md-3 text-end">
                  <button id="rmBtnToday" class="btn btn-sm btn-outline-secondary">Hari Ini</button>
                  <button id="rmBtnReset" class="btn btn-sm btn-outline-secondary ms-1">Semua</button>
                </div>
              </div>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6 col-md-3">
                <div class="sw-kpi kpi-blue">
                  <div class="label">Total Reminder</div>
                  <div class="value" id="rmKpiTotal" style="color:#1570EF">0</div>
                </div>
              </div>
              <div class="col-6 col-md-3">
                <div class="sw-kpi kpi-orange">
                  <div class="label">Reminder H-3</div>
                  <div class="value" id="rmKpiH3" style="color:#DC6803">0</div>
                </div>
              </div>
              <div class="col-6 col-md-3">
                <div class="sw-kpi kpi-red">
                  <div class="label">Reminder H-1</div>
                  <div class="value" id="rmKpiH1" style="color:#C01048">0</div>
                </div>
              </div>
              <div class="col-6 col-md-3">
                <div class="sw-kpi kpi-green">
                  <div class="label">FCM Berhasil</div>
                  <div class="value" id="rmKpiBerhasil" style="color:#027A48">0</div>
                </div>
              </div>
            </div>

            <div class="small text-muted mb-2" id="rmMetaInfo">Menampilkan: semua data</div>

            <div class="table-responsive">
              <table class="table table-bordered table-hover align-middle mb-0 tbl-sw">
                <thead>
                  <tr>
                    <th style="width:40px">No</th>
                    <th>Pengguna</th>
                    <th style="width:80px">Tipe</th>
                    <th>Pesan</th>
                    <th style="width:100px">Status FCM</th>
                    <th style="width:150px">Waktu Kirim</th>
                  </tr>
                </thead>
                <tbody id="tbodyReminder"></tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    </main>
  </div>
</div>

<?php include "../dashboard/js.php"; ?>
<script>
(function () {
  function esc(v) {
    return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }
  function toRupiah(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); }
  function formatDateTime(raw) {
    if (!raw) return '-';
    const dt = new Date(String(raw).replace(' ','T'));
    if (isNaN(dt.getTime())) return esc(raw);
    const p = n => String(n).padStart(2,'0');
    return `${p(dt.getDate())}-${p(dt.getMonth()+1)}-${dt.getFullYear()} | ${p(dt.getHours())}:${p(dt.getMinutes())}`;
  }
  function todayStr() {
    const d = new Date(), p = n => String(n).padStart(2,'0');
    return `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}`;
  }
  const BULAN = ['','Januari','Februari','Maret','April','Mei','Juni',
                 'Juli','Agustus','September','Oktober','November','Desember'];

  /* ---- Tab switching ---- */
  let rmLoaded = false;
  document.querySelectorAll('#swTabs .nav-link').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#swTabs .nav-link').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const tab = btn.dataset.tab;
      document.getElementById('pane-pembayaran').style.display = tab === 'pembayaran' ? '' : 'none';
      document.getElementById('pane-reminder').style.display   = tab === 'reminder'   ? '' : 'none';
      if (tab === 'reminder' && !rmLoaded) { rmLoaded = true; loadReminder(); }
    });
  });

  /* ================================================================
     TAB 1 — PEMBAYARAN
     ================================================================ */
  const tbodyWajib    = document.getElementById('tbodyWajib');
  const filterStatus  = document.getElementById('filterStatus');
  const filterKeyword = document.getElementById('filterKeyword');
  const filterBulan   = document.getElementById('filterBulan');
  const filterTahun   = document.getElementById('filterTahun');
  const metaInfo      = document.getElementById('metaInfo');

  function badgeStatus(k, l) {
    const t = esc(l || '-');
    if (k === 'sudah_bayar')          return `<span class="badge-status badge-sudah">${t}</span>`;
    if (k === 'menunggu_persetujuan') return `<span class="badge-status badge-menunggu">${t}</span>`;
    return `<span class="badge-status badge-belum">${t}</span>`;
  }

  window.handleAction = async function (swId, action) {
    if (!confirm(`Yakin ingin ${action === 'approve' ? 'menyetujui' : 'menolak'} pembayaran ini?`)) return;
    try {
      const res  = await fetch('approve.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin', body: JSON.stringify({ action, sw_id: swId }),
      });
      const json = await res.json();
      json.success ? loadPembayaran() : alert('Gagal: ' + (json.message || 'Terjadi kesalahan'));
    } catch (e) { alert('Terjadi kesalahan jaringan.'); }
  };

  function fillBulanSelect() {
    const now = new Date();
    filterBulan.innerHTML = BULAN.map((nm, i) => i === 0 ? '' :
      `<option value="${i}" ${i === now.getMonth()+1 ? 'selected' : ''}>${nm}</option>`).join('');
    filterTahun.value = String(now.getFullYear());
  }

  async function loadPembayaran() {
    tbodyWajib.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Memuat data...</td></tr>';
    const params = new URLSearchParams({
      status: filterStatus.value, q: filterKeyword.value || '',
      bulan: filterBulan.value, tahun: filterTahun.value, limit: '1000',
    });
    try {
      const res  = await fetch('list.php?' + params, { credentials: 'same-origin' });
      const json = await res.json();
      if (!json.success) {
        metaInfo.textContent = json.message || 'Gagal memuat data';
        tbodyWajib.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data</td></tr>';
        return;
      }
      const s = json.summary || {};
      document.getElementById('kpiTotal').textContent = s.total_anggota || 0;
      document.getElementById('kpiPaid').textContent  = s.sudah_bayar    || 0;
      document.getElementById('kpiBelum').textContent = s.belum_bayar    || 0;
      const meta = json.meta || {};
      metaInfo.textContent = `Periode: ${meta.periode || '-'} | ${meta.due_policy || ''}`;
      const rows = json.data || [];
      if (!rows.length) {
        tbodyWajib.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data</td></tr>';
        return;
      }
      tbodyWajib.innerHTML = rows.map((row, idx) => {
        let aksi = '<span class="text-muted small">—</span>';
        return `<tr>
          <td class="text-center">${idx+1}</td>
          <td class="text-center">${esc(row.nama_lengkap||'-')}</td>
          <td class="text-end">${toRupiah(row.nominal)}</td>
          <td class="text-center">${formatDateTime(row.due_date)}</td>
          <td class="text-center">${formatDateTime(row.paid_at)}</td>
          <td class="text-center">${badgeStatus(row.status_kategori, row.status_label)}</td>
          <td class="text-center">${aksi}</td>
        </tr>`;
      }).join('');
    } catch (e) {
      metaInfo.textContent = 'Terjadi kesalahan saat memuat data';
      tbodyWajib.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Gagal memuat</td></tr>';
    }
  }

  document.getElementById('btnLoad').addEventListener('click', loadPembayaran);
  filterKeyword.addEventListener('keydown', e => { if (e.key==='Enter') { e.preventDefault(); loadPembayaran(); } });

  /* ================================================================
     TAB 2 — REMINDER
     ================================================================ */
  const tbodyReminder   = document.getElementById('tbodyReminder');
  const rmFilterTanggal = document.getElementById('rmFilterTanggal');
  const rmFilterTipe    = document.getElementById('rmFilterTipe');
  const rmFilterKeyword = document.getElementById('rmFilterKeyword');
  const rmMetaInfo      = document.getElementById('rmMetaInfo');

  async function loadReminder() {
    tbodyReminder.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Memuat data...</td></tr>';
    const params = new URLSearchParams({
      tanggal: rmFilterTanggal.value || '', tipe: rmFilterTipe.value, q: rmFilterKeyword.value || '',
    });
    try {
      const res  = await fetch('reminder_list.php?' + params, { credentials: 'same-origin' });
      const json = await res.json();
      if (!json.success) {
        rmMetaInfo.textContent = json.message || 'Gagal memuat data';
        tbodyReminder.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data</td></tr>';
        return;
      }
      const data = json.data || [];
      document.getElementById('rmKpiTotal').textContent    = data.length;
      document.getElementById('rmKpiH3').textContent       = data.filter(r => r.type === 'h3_reminder').length;
      document.getElementById('rmKpiH1').textContent       = data.filter(r => r.type === 'h1_reminder').length;
      document.getElementById('rmKpiBerhasil').textContent = data.filter(r => String(r.message).toLowerCase().includes('success')).length;
      const tgl = rmFilterTanggal.value ? ` | Tanggal: ${rmFilterTanggal.value}` : '';
      rmMetaInfo.textContent = `Menampilkan ${data.length} data${tgl}`;
      if (!data.length) {
        tbodyReminder.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data reminder</td></tr>';
        return;
      }
      tbodyReminder.innerHTML = data.map((row, idx) => {
        const tipe = row.type === 'h3_reminder'
          ? '<span class="badge-h3">H-3</span>'
          : '<span class="badge-h1">H-1</span>';
        const fcm = String(row.message).toLowerCase().includes('success')
          ? '<span class="badge-fcm-ok">Berhasil</span>'
          : '<span class="badge-fcm-fail">Gagal</span>';
        return `<tr>
          <td class="text-center">${idx+1}</td>
          <td class="text-center"><div class="fw-semibold">${esc(row.nama_lengkap||'-')}</div></td>
          <td class="text-center">${tipe}</td>
          <td style="white-space:normal;max-width:350px">${esc(row.message)}</td>
          <td class="text-center">${fcm}</td>
          <td class="text-center">${formatDateTime(row.created_at)}</td>
        </tr>`;
      }).join('');
    } catch (e) {
      rmMetaInfo.textContent = 'Terjadi kesalahan saat memuat data';
      tbodyReminder.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Gagal memuat</td></tr>';
    }
  }

  document.getElementById('rmBtnLoad').addEventListener('click', loadReminder);
  document.getElementById('rmBtnToday').addEventListener('click', () => { rmFilterTanggal.value = todayStr(); loadReminder(); });
  document.getElementById('rmBtnReset').addEventListener('click', () => {
    rmFilterTanggal.value = ''; rmFilterTipe.value = 'all'; rmFilterKeyword.value = '';
    loadReminder();
  });
  rmFilterKeyword.addEventListener('keydown', e => { if (e.key==='Enter') { e.preventDefault(); loadReminder(); } });

  /* ---- Init ---- */
  fillBulanSelect();
  loadPembayaran();
  rmFilterTanggal.value = todayStr();

})();
</script>
</body>
</html>