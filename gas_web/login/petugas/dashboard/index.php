<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "head.php"; ?>

<body>

  <?php include "icon.php"; ?>

  <?php include "header.php"; ?>

  <?php
  // Koneksi sudah ada dari head.php

  //fungsi tanggal
  include "../../koneksi/fungsi_indotgl.php";
  //fungsi tanggal
  include "../../koneksi/fungsi_waktu.php";

  require_once __DIR__ . '/../../dashboard_helpers.php';

  $kpis = dashboard_collect_kpis($con);
  $transactionSummary = dashboard_transaction_summary($con);

  $depositStats = array_map('dashboard_format_currency', $transactionSummary['deposit']);
  $withdrawStats = array_map('dashboard_format_currency', $transactionSummary['withdraw']);
  $transferStats = array_map('dashboard_format_currency', $transactionSummary['transfer']);

  $loanDisbursedStats = array_map('dashboard_format_currency_no_dot', $transactionSummary['loan_disbursed']);
  $loanPaymentStats = array_map('dashboard_format_currency_no_dot', $transactionSummary['loan_payments']);

  $chartPayload = dashboard_generate_chart_payload($con, 6);

  $highlightCards = [
    [
      'key' => 'members',
      'icon' => 'fa fa-users',
      'title' => 'Total Anggota',
      'value' => number_format($kpis['members'] ?? 0, 0, ',', '.'),
    ],
    [
      'key' => 'balance',
      'icon' => 'fa fa-money',
      'title' => 'Total Saldo Koperasi',
      'value' => dashboard_format_currency($kpis['balance'] ?? 0),
    ],
    [
      'key' => 'transactions',
      'icon' => 'fa fa-dollar',
      'title' => 'Total Transaksi',
      'value' => number_format($kpis['transactions'] ?? 0, 0, ',', '.'),
    ],
    [
      'key' => 'pending_topups',
      'icon' => 'fa fa-clock',
      'title' => 'Pending Top-Up',
      'value' => number_format($kpis['pending_topups_count'] ?? 0, 0, ',', '.'),
    ],
  ];

  $transactionCards = [
    [
      'key' => 'deposit',
      'title' => 'Transaksi Tabungan Masuk',
      'icon' => 'zmdi zmdi-money',
      'color' => '#16a34a',
      'label' => 'Masuk',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $depositStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $depositStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $depositStats['month']],
      ],
    ],
    [
      'key' => 'withdraw',
      'title' => 'Transaksi Pencairan Tabungan',
      'icon' => 'zmdi zmdi-money-off',
      'color' => '#dc2626',
      'label' => 'Keluar',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $withdrawStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $withdrawStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $withdrawStats['month']],
      ],
    ],
    [
      'key' => 'transfer',
      'title' => 'Transaksi Transfer',
      'icon' => 'zmdi zmdi-money-box',
      'color' => '#ea580c',
      'label' => 'Transfer',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $transferStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $transferStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $transferStats['month']],
      ],
    ],
    [
      'key' => 'loan_disbursed',
      'title' => 'Pinjaman Disetujui',
      'icon' => 'fa fa-handshake-o',
      'color' => '#2563eb',
      'label' => 'Pinjaman',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $loanDisbursedStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $loanDisbursedStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $loanDisbursedStats['month']],
      ],
    ],
    [
      'key' => 'loan_payments',
      'title' => 'Pembayaran Pinjaman',
      'icon' => 'fa fa-credit-card',
      'color' => '#8b5cf6',
      'label' => 'Pembayaran',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $loanPaymentStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $loanPaymentStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $loanPaymentStats['month']],
      ],
    ],
  ];

  ?>

  <div class="container-fluid">
    <div class="row">

      <?php include "menu.php"; ?>

      <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-4 mb-4" style="padding-bottom: 24px;">
          <div class="btn-toolbar mb-2 mb-md-0">
            <h3 class="dashboard-title">Selamat Datang, Petugas GAS <span style="font-family: 'Segoe UI Emoji','Noto Color Emoji','Apple Color Emoji',sans-serif;">👋</span></h3>
          </div>
        </div>

        <!-- ROW: Stats Cards -->
        <div class="row" style="margin-bottom: 32px;">
          <?php foreach ($highlightCards as $card) : ?>
            <div class="col-sm-12 col-md-6 col-lg-6 col-xl-3 mb-3">
              <div class="stat-card">
                <div class="stat-card-icon">
                  <i class="<?php echo $card['icon']; ?>"></i>
                </div>
                <div class="stat-card-content">
                  <h6 class="stat-card-title"><?php echo $card['title']; ?></h6>
                  <div class="stat-card-value <?php echo $card['valueClass'] ?? ''; ?>" id="kpi-<?php echo $card['key'] ?? 'unknown'; ?>"><?php echo $card['value']; ?></div>
                </div>
                <?php if (!empty($card['meta'])) : ?>
                  <div class="stat-card-change <?php echo $card['metaTone'] ?? ''; ?>" id="kpi-<?php echo $card['key'] ?? 'unknown'; ?>-meta">
                    <i class="<?php echo $card['metaIcon'] ?? ''; ?>"></i> <?php echo $card['meta']; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- ROW: Transaction Cards -->
        <div class="row mb-4">
          <?php foreach (array_slice($transactionCards, 0, 3) as $card) : ?>
            <?php $accent = $card['color'] ?? '#FF4D00'; ?>
            <div class="col-sm-12 col-md-6 col-lg-6 col-xl-4 mb-3">
              <div class="card h-100 transaction-card <?php echo $card['key']; ?>" style="border-left: 4px solid <?php echo $accent; ?>;">
                <div class="card-body">
                  <div class="card-widget">
                    <h6 class="mb-2"><?php echo $card['title']; ?></h6>
                    <h2 class="text-end">
                      <i class="icon-size <?php echo $card['icon']; ?> float-start" style="color: <?php echo $accent; ?>;"></i>
                      <span><?php echo $card['label']; ?></span>
                    </h2>
                    <div class="transaction-stats">
                      <?php foreach ($card['stats'] as $stat) : ?>
                        <div class="transaction-row">
                          <div class="label"><?php echo $stat['label']; ?></div>
                          <div class="value" id="<?php echo $card['key'] . '-' . ($stat['code'] ?? 'value'); ?>"><?php echo $stat['value']; ?></div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- ROW: Loan Cards -->
        <div class="row mb-4">
          <?php foreach (array_slice($transactionCards, 3) as $card) : ?>
            <?php $accent = $card['color'] ?? '#FF4D00'; ?>
            <div class="col-sm-12 col-md-6 col-lg-6 col-xl-4 mb-3">
              <div class="card h-100 transaction-card <?php echo $card['key']; ?>" style="border-left: 4px solid <?php echo $accent; ?>;">
                <div class="card-body">
                  <div class="card-widget">
                    <h6 class="mb-2"><?php echo $card['title']; ?></h6>
                    <h2 class="text-end">
                      <i class="icon-size <?php echo $card['icon']; ?> float-start" style="color: <?php echo $accent; ?>;"></i>
                      <span><?php echo $card['label']; ?></span>
                    </h2>
                    <div class="transaction-stats">
                      <?php foreach ($card['stats'] as $stat) : ?>
                        <div class="transaction-row">
                          <div class="label"><?php echo $stat['label']; ?></div>
                          <div class="value" id="<?php echo $card['key'] . '-' . ($stat['code'] ?? 'value'); ?>"><?php echo $stat['value']; ?></div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

      </main>

    </div>
  </div>

  <?php include "js.php"; ?>

  <script src="../../../assets/plugins/chart/Chart.bundle.js?v=2"></script>

  <script>
    (function() {
      const ctx = document.getElementById("chartLine");
      if (!ctx) return;

      let chartLabels = <?php echo json_encode($chartPayload['labels']); ?>;
      let chartDates = <?php echo json_encode($chartPayload['date_keys'] ?? []); ?>;
      let depositData = <?php echo json_encode($chartPayload['deposit'], JSON_NUMERIC_CHECK); ?>;
      let withdrawData = <?php echo json_encode($chartPayload['withdraw'], JSON_NUMERIC_CHECK); ?>;
      let transferData = <?php echo json_encode($chartPayload['transfer'], JSON_NUMERIC_CHECK); ?>;

      const chartCtx = ctx.getContext('2d');

      const formatCurrency = (value) => {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
      };

      const formatCurrencyShort = (value) => {
        const v = Number(value || 0);
        const abs = Math.abs(v);
        if (abs >= 1000000) {
          const millions = v / 1000000;
          const display = Math.abs(millions) >= 10 ? Math.round(millions) : parseFloat(millions.toFixed(1));
          return display + ' jt';
        }
        if (abs >= 1000) return Math.round(v / 1000) + ' rb';
        return 'Rp ' + v.toLocaleString('id-ID');
      };

      const formatDateYmdToDmy = (d) => {
        if (!d) return '';
        const parts = d.split('-');
        if (parts.length !== 3) return d;
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
      };

      window.dashboardChart = new Chart(chartCtx, {
        type: 'line',
        data: {
          labels: chartLabels,
          datasets: [{
              label: 'Tabungan Masuk',
              data: depositData,
              borderColor: '#16a34a',
              backgroundColor: 'transparent',
              borderWidth: 2,
              pointBackgroundColor: '#ffffff',
              pointBorderColor: '#16a34a',
              pointRadius: 2,
              pointHoverRadius: 4,
              fill: false,
              tension: 0.3
            },
            {
              label: 'Pencairan Tabungan',
              data: withdrawData,
              borderColor: '#dc2626',
              backgroundColor: 'transparent',
              borderWidth: 2,
              pointBackgroundColor: '#ffffff',
              pointBorderColor: '#dc2626',
              pointRadius: 2,
              pointHoverRadius: 4,
              fill: false,
              tension: 0.3
            },
            {
              label: 'Transfer',
              data: transferData,
              borderColor: '#2563eb',
              backgroundColor: 'transparent',
              borderWidth: 2,
              pointBackgroundColor: '#ffffff',
              pointBorderColor: '#2563eb',
              pointRadius: 2,
              pointHoverRadius: 4,
              fill: false,
              tension: 0.3
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: {
              position: 'top',
              labels: {
                usePointStyle: true,
                boxWidth: 10,
                padding: 8,
                color: '#374151',
                font: { size: 12, weight: '600' }
              }
            },
            tooltip: {
              callbacks: {
                title: function(items) {
                  if (!items || !items.length) return '';
                  const idx = items[0].dataIndex;
                  const date = (Array.isArray(chartDates) && chartDates[idx]) ? formatDateYmdToDmy(chartDates[idx]) : items[0].label;
                  return 'Tanggal: ' + date;
                },
                label: function(context) {
                  return `${context.dataset.label}: ${formatCurrency(context.parsed.y)}`;
                }
              },
              bodyFont: { weight: '600', size: 13 }
            }
          },
          scales: {
            x: {
              ticks: { color: '#6b7280' },
              grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false, borderDash: [2,2] }
            },
            y: {
              ticks: {
                color: '#6b7280',
                callback: function(value) { return formatCurrencyShort(value); }
              },
              grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false, borderDash: [2,2] }
            }
          }
        }
      });

      // Poll API every 10 seconds
      function updateFromApi(payload) {
        if (!payload) return;
        const k = payload.kpis || {};
        const setText = (id, text) => {
          const el = document.getElementById(id);
          if (el) el.textContent = text;
        };
        setText('kpi-members', (k.members !== undefined) ? Number(k.members).toLocaleString('id-ID') : '');
        setText('kpi-balance', formatCurrency(k.balance));
        setText('kpi-pending_topups', (k.pending_topups_count !== undefined) ? Number(k.pending_topups_count).toLocaleString('id-ID') : '');
        setText('kpi-transactions', (k.transactions !== undefined) ? Number(k.transactions).toLocaleString('id-ID') : '');

        const ts = payload.transaction_summary || {};
        if (ts.deposit) {
          ['today','week','month'].forEach(code => {
            const el = document.getElementById('deposit-' + code);
            if (el) el.textContent = formatCurrency(ts.deposit[code]);
          });
        }
        if (ts.withdraw) {
          ['today','week','month'].forEach(code => {
            const el = document.getElementById('withdraw-' + code);
            if (el) el.textContent = formatCurrency(ts.withdraw[code]);
          });
        }
        if (ts.transfer) {
          ['today','week','month'].forEach(code => {
            const el = document.getElementById('transfer-' + code);
            if (el) el.textContent = formatCurrency(ts.transfer[code]);
          });
        }

        if (payload.chart) {
          try {
            window.dashboardChart.data.labels = payload.chart.labels;
            window.dashboardChart.data.datasets[0].data = payload.chart.deposit;
            window.dashboardChart.data.datasets[1].data = payload.chart.withdraw;
            window.dashboardChart.data.datasets[2].data = payload.chart.transfer;
            if (payload.chart.date_keys) chartDates = payload.chart.date_keys;
            window.dashboardChart.update();
          } catch (e) { console.warn('Chart update error', e); }
        }
      }

      async function fetchDashboard() {
        try {
          const res = await fetch('../../admin/dashboard/api.php', {cache: 'no-store'});
          if (!res.ok) throw new Error('Network response was not ok');
          const json = await res.json();
          updateFromApi(json);
        } catch (err) {
          console.warn('Dashboard polling failed', err);
        }
      }

      setTimeout(fetchDashboard, 2000);
      setInterval(fetchDashboard, 10000);

    })();
  </script>

</body>

</html>