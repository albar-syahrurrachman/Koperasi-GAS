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
        .rm-kpi {
          border-radius: 10px;
          border: 1px solid #e7eaf0;
          padding: 14px 16px;
          background: #ffffff;
          height: 100%;
        }
        .rm-kpi .label { font-size: 0.78rem; color: #667085; margin-bottom: 4px; }
        .rm-kpi .value { font-size: 1.5rem; font-weight: 700; line-height: 1.2; }
        .rm-kpi.kpi-blue   { border-left: 3px solid #2E90FA; }
        .rm-kpi.kpi-orange { border-left: 3px solid #F79009; }
        .rm-kpi.kpi-green  { border-left: 3px solid #12B76A; }
        .rm-kpi.kpi-red    { border-left: 3px solid #F04438; }

        #tblReminder { font-size: 0.88rem; width: 100%; }
        #tblReminder th {
          padding: 10px 8px;
          white-space: nowrap;
          font-weight: 700;
          background-color: #f6f7fb;
          border: 1px solid #e8e9ed;
          color: #344054;
          font-size: 0.85rem;
          text-align: center !important;
        }
        #tblReminder td {
          padding: 10px 8px;
          vertical-align: middle;
          border: 1px solid #eef0f4;
          color: #222;
        }
        #tblReminder tbody tr:hover { background: #fbfcff; }

        .badge-h3    { background: #FFF5EA; color: #9A4A00; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
        .badge-h1    { background: #FFF1F3; color: #C01048; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
        .badge-ok    { background: #ECFDF3; color: #027A48; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
        .badge-fail  { background: #FFF1F3; color: #C01048; font-size: 0.75rem; padding: 4px 10px; border-radius: 999px; font-weight: 500; }
      </style>

      <div class="card mt-3">
        <div class="card-header text-center">
          <h5 class="mb-0">Monitoring Reminder Simpanan Wajib</h5>
        </div>
        <div class="card-body">

          <!-- Filter -->
          <div class="mb-3">
            <div class="row g-2 align-items-end">
              <div class="col-md-2">
                <label class="form-label mb-1 small fw-semibold">Tanggal</label>
                <input type="date" id="filterTanggal" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label mb-1 small fw-semibold">Tipe</label>
                <select id="filterTipe" class="form-select form-select-sm">
                  <option value="all">Semua</option>
                  <option value="h3_reminder">H-3</option>
                  <option value="h1_reminder">H-1</option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label mb-1 small fw-semibold">Cari (Nama / No HP)</label>
                <input id="filterKeyword" class="form-control form-control-sm" placeholder="Ketik kata kunci...">
              </div>
              <div class="col-md-2">
                <button id="btnLoad" class="btn btn-sm btn-primary w-100">Terapkan</button>
              </div>
              <div class="col-md-3 text-end">
                <button id="btnToday" class="btn btn-sm btn-outline-secondary">Hari Ini</button>
                <button id="btnReset" class="btn btn-sm btn-outline-secondary ms-1">Semua</button>
              </div>
            </div>
          </div>

          <!-- KPI Cards -->
          <div class="row g-2 mb-3">
            <div class="col-6 col-md-3">
              <div class="rm-kpi kpi-blue">
                <div class="label">Total Reminder</div>
                <div class="value" id="kpiTotal" style="color:#1570EF">0</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="rm-kpi kpi-orange">
                <div class="label">Reminder H-3</div>
                <div class="value" id="kpiH3" style="color:#DC6803">0</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="rm-kpi kpi-red">
                <div class="label">Reminder H-1</div>
                <div class="value" id="kpiH1" style="color:#C01048">0</div>
              </div>
            </div>
            <div class="col-6 col-md-3">
              <div class="rm-kpi kpi-green">
                <div class="label">FCM Berhasil</div>
                <div class="value" id="kpiBerhasil" style="color:#027A48">0</div>
              </div>
            </div>
          </div>

          <div class="small text-muted mb-2" id="metaInfo">Menampilkan: semua data</div>

          <!-- Tabel -->
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0" id="tblReminder">
              <thead>
                <tr>
                  <th style="width:40px">No</th>
                  <th>Pengguna</th>
                  <th style="width:100px">Tipe</th>
                  <th>Pesan</th>
                  <th style="width:100px">Status FCM</th>
                  <th style="width:150px">Waktu Kirim</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

        </div>
      </div>
    </main>
  </div>
</div>

<?php include "../dashboard/js.php"; ?>
<script>
(function () {
  const tbody         = document.querySelector('#tblReminder tbody');
  const filterTanggal = document.getElementById('filterTanggal');
  const filterTipe    = document.getElementById('filterTipe');
  const filterKeyword = document.getElementById('filterKeyword');
  const btnLoad       = document.getElementById('btnLoad');
  const btnToday      = document.getElementById('btnToday');
  const btnReset      = document.getElementById('btnReset');
  const metaInfo      = document.getElementById('metaInfo');
  const kpiTotal      = document.getElementById('kpiTotal');
  const kpiH3         = document.getElementById('kpiH3');
  const kpiH1         = document.getElementById('kpiH1');
  const kpiBerhasil   = document.getElementById('kpiBerhasil');

  function esc(v) {
    return String(v ?? '')
      .replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  function formatDateTime(raw) {
    if (!raw) return '-';
    const dt = new Date(String(raw).replace(' ','T'));
    if (isNaN(dt.getTime())) return esc(raw);
    const p = n => String(n).padStart(2,'0');
    return `${p(dt.getDate())}-${p(dt.getMonth()+1)}-${dt.getFullYear()} | ${p(dt.getHours())}:${p(dt.getMinutes())}`;
  }

  function todayStr() {
    const now = new Date();
    const p   = n => String(n).padStart(2,'0');
    return `${now.getFullYear()}-${p(now.getMonth()+1)}-${p(now.getDate())}`;
  }

  function badgeTipe(type) {
    if (type === 'h3_reminder') return '<span class="badge-h3">H-3</span>';
    if (type === 'h1_reminder') return '<span class="badge-h1">H-1</span>';
    return `<span class="badge-h3">${esc(type)}</span>`;
  }

  function badgeFCM(msg) {
    const ok = String(msg).toLowerCase().includes('success');
    return ok
      ? '<span class="badge-ok">Berhasil</span>'
      : '<span class="badge-fail">Gagal</span>';
  }

  function renderSummary(data) {
    const total    = data.length;
    const h3       = data.filter(r => r.type === 'h3_reminder').length;
    const h1       = data.filter(r => r.type === 'h1_reminder').length;
    const berhasil = data.filter(r => String(r.message).toLowerCase().includes('success')).length;

    kpiTotal.textContent    = total;
    kpiH3.textContent       = h3;
    kpiH1.textContent       = h1;
    kpiBerhasil.textContent = berhasil;
  }

  function renderRows(data) {
    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data reminder</td></tr>';
      return;
    }

    tbody.innerHTML = data.map((row, idx) => `
      <tr>
        <td class="text-center">${idx + 1}</td>
        <td class="text-center">
          <div class="fw-semibold">${esc(row.nama_lengkap || '-')}</div>
        </td>
        <td class="text-center">${badgeTipe(row.type)}</td>
        <td style="white-space:normal;max-width:350px">${esc(row.message)}</td>
        <td class="text-center">${badgeFCM(row.message)}</td>
        <td class="text-center">${formatDateTime(row.created_at)}</td>
      </tr>
    `).join('');
  }

  async function loadData() {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Memuat data...</td></tr>';

    const params = new URLSearchParams({
      tanggal: filterTanggal.value || '',
      tipe:    filterTipe.value,
      q:       filterKeyword.value || '',
    });

    try {
      const res  = await fetch('reminder_list.php?' + params.toString(), { credentials: 'same-origin' });
      const json = await res.json();

      if (!json.success) {
        metaInfo.textContent = json.message || 'Gagal memuat data';
        renderSummary([]);
        renderRows([]);
        return;
      }

      const data = json.data || [];
      const tgl  = filterTanggal.value ? ` | Tanggal: ${filterTanggal.value}` : '';
      metaInfo.textContent = `Menampilkan ${data.length} data${tgl}`;
      renderSummary(data);
      renderRows(data);
    } catch (e) {
      metaInfo.textContent = 'Terjadi kesalahan saat memuat data';
      renderSummary([]);
      renderRows([]);
    }
  }

  btnLoad.addEventListener('click', loadData);
  btnToday.addEventListener('click', () => {
    filterTanggal.value = todayStr();
    loadData();
  });
  btnReset.addEventListener('click', () => {
    filterTanggal.value = '';
    filterTipe.value    = 'all';
    filterKeyword.value = '';
    loadData();
  });
  filterKeyword.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); loadData(); }
  });

  // Default: tampilkan hari ini
  filterTanggal.value = todayStr();
  loadData();
})();
</script>
</body>
</html>