<!DOCTYPE html>
<html lang="en" data-bs-theme="auto">

<?php include "head.php"; ?>

<body>

  <?php include "icon.php"; ?>

  <?php include "header.php"; ?>

  <?php
  // Koneksi sudah di-load dari head.php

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

  // Calculate net balance (GROSS accounting model)
  $netBalanceStats = [
    ['label' => 'Hari Ini', 'code' => 'today', 'value' => dashboard_format_currency(dashboard_sum_net_balance_range($con, 'today'))],
    ['label' => 'Minggu Ini', 'code' => 'week', 'value' => dashboard_format_currency(dashboard_sum_net_balance_range($con, 'week'))],
    ['label' => 'Bulan Ini', 'code' => 'month', 'value' => dashboard_format_currency(dashboard_sum_net_balance_range($con, 'month'))],
  ];

  // loan-related stats using the no-dot formatter per requirement
  $loanDisbursedStats = array_map('dashboard_format_currency_no_dot', $transactionSummary['loan_disbursed']);
  $loanPaymentStats = array_map('dashboard_format_currency_no_dot', $transactionSummary['loan_payments']);

  $chartPayload = dashboard_generate_chart_payload($con, 6);

  // Pending activation count (for optional alert card)
  $pendingActivationCount = dashboard_count_pending_activations($con);

  $highlightCards = [
    [
      'key' => 'members',
      'icon' => 'fa fa-users',
      'title' => 'Total Anggota',
      'value' => number_format($kpis['members'] ?? 0, 0, ',', '.'),
      // meta (small green pill) removed per user request
    ],
    [
      'key' => 'balance',
      'icon' => 'fas fa-rupiah-sign',
      'title' => 'Total Saldo Koperasi',
      'value' => dashboard_format_currency($kpis['balance'] ?? 0),
      'helper' => 'Termasuk Simpanan Pokok & Wajib',
      'helperValue' => dashboard_format_currency($kpis['balance_pengguna'] ?? 0),
      'helperLabel' => 'Saldo Anggota (Dapat Dicairkan)',
      // removing meta information (deprecated small green card) per user request
    ],

    [
      'key' => 'transactions',
      'icon' => 'fas fa-money-bill-wave',
      'title' => 'Total Transaksi',
      'value' => number_format($kpis['transactions'] ?? 0, 0, ',', '.'),
      // meta removed to simplify UI
    ],
    [
      'key' => 'pending_topups',
      'icon' => 'fa fa-clock',
      'title' => 'Setoran Pending',
      'value' => number_format($kpis['pending_topups_count'] ?? 0, 0, ',', '.'),
      // meta removed per request
    ],
        [
      'key' => 'kas_pinjaman',
      'icon' => 'fas fa-box',
      'title' => 'KAS PINJAMAN',
      'value' => dashboard_format_currency($kpis['kas_pinjaman'] ?? 0),
      'helper' => 'Cicilan - Pinjaman Dicairkan',
    ],
  ];

  // colors chosen to match design spec (green, red, orange)
  $transactionCards = [
    [
      'key' => 'deposit',
      'title' => 'Transaksi Setoran Tabungan',
      'icon' => 'fas fa-circle-arrow-down',
      // tailwind green-600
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
      'icon' => 'fas fa-circle-arrow-up',
      // crimson red
      'color' => '#dc2626',
      'label' => 'Keluar',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $withdrawStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $withdrawStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $withdrawStats['month']],
      ],
    ],
    [
      'key' => 'net_balance',
      'title' => 'Saldo Simpanan',
      'icon' => 'fa fa-wallet',
      // tailwind blue-600
      'color' => '#2563eb',
      'iconColor' => '#2563eb',
      'label' => 'Saldo Bersih',
      'stats' => $netBalanceStats,
    ],
    [
      'key' => 'transfer',
      'title' => 'Transaksi Transfer',
      'icon' => 'fas fa-money-bill-transfer',
      // orange as before
      'color' => '#ea580c',
      'label' => 'Transfer',
      'stats' => [
        ['label' => 'Hari Ini', 'code' => 'today', 'value' => $transferStats['today']],
        ['label' => 'Minggu Ini', 'code' => 'week', 'value' => $transferStats['week']],
        ['label' => 'Bulan Ini', 'code' => 'month', 'value' => $transferStats['month']],
      ],
    ],
    // loan summary cards (rendered separately in markup)
    [
      'key' => 'loan_disbursed',
      'title' => 'Pinjaman Disetujui',
      'icon' => 'fa fa-handshake-o',
      'color' => '#6d28d9',    // darker purple, close to Pembayaran Pinjaman but not identical
      'iconColor' => '#6d28d9',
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
      'color' => '#8b5cf6',    // purple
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
<!-- border-bottom removed as per user request -->
                            <div class="btn-toolbar mb-2 mb-md-0">
                              <h3 class="dashboard-title">Selamat Datang, Admin GAS <span style="font-family: 'Segoe UI Emoji','Noto Color Emoji','Apple Color Emoji',sans-serif;">🎯</span></h3>
                            </div>
                          </div>

                          <!-- ISI HALAMAN -->

                          <!-- Pending activations notification (display-only) -->
                          <?php if (!empty($pendingActivationCount) && intval($pendingActivationCount) > 0) : ?>
                          <div class="row mb-3">
                            <div class="col-12">
                              <div class="alert alert-warning d-flex justify-content-between align-items-center" role="alert">
                                <div>
                                  <strong>⚠️ <?php echo intval($pendingActivationCount); ?> pengajuan aktivasi akun menunggu persetujuan admin</strong>
                                </div>
                                <div>
                                  <a href="../rekap/" class="btn btn-sm btn-outline-dark">Lihat Pengajuan</a>
                                </div>
                              </div>
                            </div>
                          </div>
                          <?php endif; ?>

                          <!-- ROW: Stats Cards -->
                          <div class="row" style="margin-bottom: 32px;">
                            <?php foreach ($highlightCards as $card) : ?>
                              <div class="col-sm-12 col-md-6 col-lg-6 col-xl-3 mb-3">
                                <div class="stat-card <?php echo (!empty($card['helper']) || !empty($card['helperLabel'])) ? 'stat-card--with-helper' : ''; ?>">
                                  <div class="stat-card-icon">
                                    <?php if (($card['key'] ?? '') === 'balance') : ?>
                                      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" width="30" height="30">
                                        <circle cx="18" cy="18" r="17" fill="none" stroke="white" stroke-width="2"/>
                                        <text x="50%" y="53%" dominant-baseline="middle" text-anchor="middle"
                                          font-size="13" font-weight="900" font-family="Arial Black, Arial, sans-serif"
                                          fill="white">Rp</text>
                                      </svg>
                                    <?php else : ?>
                                      <i class="<?php echo $card['icon']; ?>" style="font-size: 1.2rem; width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center;"></i>
                                    <?php endif; ?>
                                  </div>
                                  <div class="stat-card-content">
                                    <h6 class="stat-card-title"><?php echo $card['title']; ?></h6>
                                    <div class="stat-card-value <?php echo $card['valueClass'] ?? ''; ?>" id="kpi-<?php echo $card['key'] ?? 'unknown'; ?>"><?php echo $card['value']; ?></div>
                                    <?php if (!empty($card['helper']) || !empty($card['helperLabel'])) : ?>
                                      <div class="stat-card-helper">
                                        <?php if (!empty($card['helper'])) : ?>
                                          <div class="stat-card-helper-note">
                                            <span class="stat-card-helper-note-icon" aria-hidden="true"><i class="fa fa-info-circle"></i></span>
                                            <span><?php echo $card['helper']; ?></span>
                                          </div>
                                        <?php endif; ?>
                                        <?php if (!empty($card['helperLabel'])) : ?>
                                          <div class="stat-card-helper-row">
                                            <span class="stat-card-helper-label"><?php echo $card['helperLabel']; ?></span>
                                            <span class="stat-card-helper-value" id="kpi-<?php echo $card['key'] ?? 'unknown'; ?>-helper-value"><?php echo $card['helperValue'] ?? ''; ?></span>
                                          </div>
                                        <?php endif; ?>
                                      </div>
                                    <?php endif; ?>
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
                                        <i class="icon-size <?php echo $card['icon']; ?> float-start" style="color: <?php echo $card['iconColor'] ?? $accent; ?>;"></i>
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
                                        <i class="icon-size <?php echo $card['icon']; ?> float-start" style="color: <?php echo $card['iconColor'] ?? $accent; ?>;"></i>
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
                          <!-- ROW END -->

                        </main>


                      </div>
                    </div>

                    <?php include "js.php"; ?>

                    <!-- CHARTJS JS (local bundle) - cache-bust for testing -->
                    <script src="../../../assets/plugins/chart/Chart.bundle.js?v=2"></script>
                    <!-- <script src="../../../assets/js/chart.js"></script> -->

                    <script>
                      (function() {
                        const ctx = document.getElementById("chartLine");
                        if (!ctx) return;

                        // initial payload from server
                        let chartLabels = <?php echo json_encode($chartPayload['labels']); ?>;
                        // date_keys map label indices -> actual calendar date (YYYY-MM-DD) for exact tooltip dates
                        let chartDates = <?php echo json_encode($chartPayload['date_keys']); ?>;
                        let depositData = <?php echo json_encode($chartPayload['deposit'], JSON_NUMERIC_CHECK); ?>;
                        let withdrawData = <?php echo json_encode($chartPayload['withdraw'], JSON_NUMERIC_CHECK); ?>;
                        let transferData = <?php echo json_encode($chartPayload['transfer'], JSON_NUMERIC_CHECK); ?>;

                        const chartCtx = ctx.getContext('2d');

                        const gradientIn = chartCtx.createLinearGradient(0, 0, 0, 300);
                        gradientIn.addColorStop(0, 'rgba(255,122,0,0.32)');
                        gradientIn.addColorStop(1, 'rgba(255,122,0,0.04)');

                        // Small helpers for formatting
                        const formatCurrency = (value) => {
                          return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                        };

                        const formatCurrencyShort = (value) => {
                          const v = Number(value || 0);
                          const abs = Math.abs(v);
                          if (abs >= 1000000) {
                            const millions = v / 1000000;
                            // show one decimal for values under 10 million (e.g., 1.5 jt), otherwise integer (e.g., 15 jt)
                            const display = Math.abs(millions) >= 10 ? Math.round(millions) : parseFloat(millions.toFixed(1));
                            return display + ' jt';
                          }
                          if (abs >= 1000) {
                            return Math.round(v / 1000) + ' rb';
                          }
                          // small values show the full rupiah with separators for clarity
                          return 'Rp ' + v.toLocaleString('id-ID');
                        };

                        // Convert YYYY-MM-DD to DD/MM/YYYY for tooltip display
                        const formatDateYmdToDmy = (d) => {
                          if (!d) return '';
                          const parts = d.split('-');
                          if (parts.length !== 3) return d;
                          return `${parts[2]}/${parts[1]}/${parts[0]}`;
                        };

                        // create chart and keep reference for updates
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
                            interaction: {
                              mode: 'index',
                              intersect: false
                            },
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
                                ticks: {
                                  color: '#6b7280'
                                },
                                grid: {
                                  color: 'rgba(0,0,0,0.05)',
                                  drawBorder: false,
                                  borderDash: [2,2]
                                }
                              },
                              y: {
                                ticks: {
                                  color: '#6b7280',
                                  callback: function(value) {
                                    return formatCurrencyShort(value);
                                  }
                                },
                                grid: {
                                  color: 'rgba(0,0,0,0.05)',
                                  drawBorder: false,
                                  borderDash: [2,2]
                                }
                              }
                            }
                          }
                        });

                        // Update DOM from API payload
                        function updateFromApi(payload) {
                          if (!payload) return;
                          const k = payload.kpis || {};
                          // KPIs
                          const setText = (id, text) => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = text;
                          };

                          setText('kpi-members', (k.members !== undefined) ? Number(k.members).toLocaleString('id-ID') : (document.getElementById('kpi-members') ? document.getElementById('kpi-members').textContent : ''));
                          setText('kpi-balance', formatCurrency(k.balance));
                          if (typeof k.balance_pengguna !== 'undefined') {
                            setText('kpi-balance-helper-value', formatCurrency(k.balance_pengguna));
                          }
                          setText('kpi-pending_topups', (k.pending_topups_count !== undefined) ? Number(k.pending_topups_count).toLocaleString('id-ID') : (document.getElementById('kpi-pending_topups') ? document.getElementById('kpi-pending_topups').textContent : ''));
                          setText('kpi-transactions', (k.transactions !== undefined) ? Number(k.transactions).toLocaleString('id-ID') : (document.getElementById('kpi-transactions') ? document.getElementById('kpi-transactions').textContent : ''));

                          // Transaction summaries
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

                          // Chart
                          if (payload.chart) {
                            try {
                              window.dashboardChart.data.labels = payload.chart.labels;
                              window.dashboardChart.data.datasets[0].data = payload.chart.deposit;
                              window.dashboardChart.data.datasets[1].data = payload.chart.withdraw;
                              window.dashboardChart.data.datasets[2].data = payload.chart.transfer;
                              // update date key mapping (for tooltip titles)
                              if (payload.chart.date_keys && Array.isArray(payload.chart.date_keys)) {
                                chartDates = payload.chart.date_keys;
                              }
                              window.dashboardChart.update();
                            } catch (e) {
                              console.warn('Chart update error', e);
                            }
                          }
                        }

                        // Poll the API every 10 seconds
                        async function fetchDashboard() {
                          try {
                            const res = await fetch('api.php', {cache: 'no-store'});
                            if (!res.ok) throw new Error('Network response was not ok');
                            const json = await res.json();
                            updateFromApi(json);
                          } catch (err) {
                            console.warn('Dashboard polling failed', err);
                          }
                        }

                        // initial refresh after a short delay, then polling
                        setTimeout(fetchDashboard, 2000);
                        setInterval(fetchDashboard, 10000);

                        // Real-time updates via local WebSocket broadcaster (best-effort)
                        (function() {
                          const wsUrl = (location.protocol === 'https:') ? 'wss://192.168.43.151:6001' : 'ws://192.168.43.151:6001';
                          let ws;
                          function connectWS() {
                            try {
                              ws = new WebSocket(wsUrl);
                            } catch (e) {
                              console.warn('WS connect failed', e);
                              return setTimeout(connectWS, 3000);
                            }
                            ws.onopen = () => console.log('Dashboard WS connected');
                            ws.onmessage = (evt) => {
                              try {
                                const msg = JSON.parse(evt.data);
                                if (msg && msg.event === 'user-approved' && typeof msg.totalMembers !== 'undefined') {
                                  const el = document.getElementById('kpi-members');
                                  if (el) el.textContent = Number(msg.totalMembers).toLocaleString('id-ID');
                                }
                                // If server requests full refresh, fetch latest dashboard data
                                if (msg && msg.event === 'refresh-dashboard') {
                                  fetchDashboard();
                                }
                              } catch (e) { console.warn('WS message parse error', e); }
                            };
                            ws.onclose = () => { console.warn('WS disconnected, reconnecting in 2s'); setTimeout(connectWS, 2000); };
                            ws.onerror = (e) => { console.warn('WS error', e); ws.close(); };
                          }
                          connectWS();
                        })();

                        // ================================
                        // MONTHLY TRANSACTION CHART
                        // ================================
                        const monthlyTransactionCtx = document.getElementById('monthlyTransactionChart');
                        if (monthlyTransactionCtx) {
                          window.monthlyTransactionChart = new Chart(monthlyTransactionCtx, {
                            type: 'line',
                            data: {
                              labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Des'],
                              datasets: [
                                {
                                  label: 'Tabungan Masuk',
                                  data: [2500000, 3200000, 2800000, 3500000, 4100000, 3700000, 4200000, 4500000, 3900000, 4300000, 4700000, 5100000],
                                  borderColor: '#16a34a',
                                  backgroundColor: 'rgba(22, 163, 74, 0.05)',
                                  borderWidth: 2.5,
                                  pointBackgroundColor: '#16a34a',
                                  pointBorderColor: '#ffffff',
                                  pointBorderWidth: 2,
                                  pointRadius: 5,
                                  pointHoverRadius: 7,
                                  fill: true,
                                  tension: 0.4
                                },
                                {
                                  label: 'Pencairan Tabungan',
                                  data: [1800000, 2100000, 1900000, 2300000, 2700000, 2400000, 2900000, 3100000, 2600000, 2900000, 3200000, 3500000],
                                  borderColor: '#dc2626',
                                  backgroundColor: 'rgba(220, 38, 38, 0.05)',
                                  borderWidth: 2.5,
                                  pointBackgroundColor: '#dc2626',
                                  pointBorderColor: '#ffffff',
                                  pointBorderWidth: 2,
                                  pointRadius: 5,
                                  pointHoverRadius: 7,
                                  fill: true,
                                  tension: 0.4
                                }
                              ]
                            },
                            options: {
                              responsive: true,
                              maintainAspectRatio: true,
                              interaction: {
                                mode: 'index',
                                intersect: false
                              },
                              plugins: {
                                legend: {
                                  position: 'top',
                                  labels: {
                                    usePointStyle: true,
                                    padding: 15,
                                    font: { size: 13, weight: '600' },
                                    color: '#374151'
                                  }
                                },
                                tooltip: {
                                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                  padding: 12,
                                  titleFont: { weight: '600', size: 13 },
                                  bodyFont: { size: 12 },
                                  callbacks: {
                                    label: function(context) {
                                      return context.dataset.label + ': ' + formatCurrency(context.parsed.y);
                                    }
                                  }
                                }
                              },
                              scales: {
                                x: {
                                  grid: { display: false },
                                  ticks: { color: '#6b7280', font: { size: 12 } }
                                },
                                y: {
                                  grid: { color: 'rgba(0, 0, 0, 0.05)', drawBorder: false },
                                  ticks: {
                                    color: '#6b7280',
                                    font: { size: 12 },
                                    callback: function(value) { return formatCurrencyShort(value); }
                                  }
                                }
                              }
                            }
                          });
                        }

                        // ================================
                        // LOAN STATISTICS CHART
                        // ================================
                        const loanStatisticsCtx = document.getElementById('loanStatisticsChart');
                        if (loanStatisticsCtx) {
                          window.loanStatisticsChart = new Chart(loanStatisticsCtx, {
                            type: 'bar',
                            data: {
                              labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Des'],
                              datasets: [
                                {
                                  label: 'Pinjaman Disetujui',
                                  data: [12, 15, 10, 18, 22, 16, 25, 20, 18, 21, 24, 28],
                                  backgroundColor: '#ea580c',
                                  borderRadius: 6,
                                  borderSkipped: false
                                },
                                {
                                  label: 'Pinjaman Ditolak',
                                  data: [2, 3, 2, 4, 5, 3, 6, 4, 3, 4, 5, 6],
                                  backgroundColor: '#dc2626',
                                  borderRadius: 6,
                                  borderSkipped: false
                                }
                              ]
                            },
                            options: {
                              responsive: true,
                              maintainAspectRatio: true,
                              plugins: {
                                legend: {
                                  position: 'top',
                                  labels: {
                                    usePointStyle: true,
                                    padding: 15,
                                    font: { size: 13, weight: '600' },
                                    color: '#374151'
                                  }
                                },
                                tooltip: {
                                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                  padding: 12,
                                  titleFont: { weight: '600', size: 13 },
                                  bodyFont: { size: 12 }
                                }
                              },
                              scales: {
                                x: {
                                  grid: { display: false },
                                  ticks: { color: '#6b7280', font: { size: 12 } }
                                },
                                y: {
                                  grid: { color: 'rgba(0, 0, 0, 0.05)', drawBorder: false },
                                  ticks: {
                                    color: '#6b7280',
                                    font: { size: 12 },
                                    beginAtZero: true
                                  }
                                }
                              }
                            }
                          });
                        }

                        // ================================
                        // FINANCIAL COMPOSITION DONUT CHART
                        // ================================
                        const financialCompositionCtx = document.getElementById('financialCompositionChart');
                        if (financialCompositionCtx) {
                          window.financialCompositionChart = new Chart(financialCompositionCtx, {
                            type: 'doughnut',
                            data: {
                              labels: ['Total Tabungan', 'Total Pinjaman Aktif', 'Kas Tersedia'],
                              datasets: [
                                {
                                  data: [45250000, 32100000, 18650000],
                                  backgroundColor: ['#16a34a', '#ea580c', '#3b82f6'],
                                  borderColor: '#ffffff',
                                  borderWidth: 2,
                                  hoverBorderWidth: 3
                                }
                              ]
                            },
                            options: {
                              responsive: true,
                              maintainAspectRatio: false,
                              plugins: {
                                legend: {
                                  position: 'bottom',
                                  labels: {
                                    usePointStyle: true,
                                    padding: 15,
                                    font: { size: 12, weight: '500' },
                                    color: '#374151'
                                  }
                                },
                                tooltip: {
                                  backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                  padding: 12,
                                  titleFont: { weight: '600', size: 13 },
                                  bodyFont: { size: 12 },
                                  callbacks: {
                                    label: function(context) {
                                      const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                      const value = context.parsed;
                                      const percentage = ((value / total) * 100).toFixed(1);
                                      return context.label + ': ' + formatCurrency(value) + ' (' + percentage + '%)';
                                    }
                                  }
                                }
                              }
                            }
                          });
                        }

                        // Chart filter buttons listeners
                        document.querySelectorAll('input[name="lineChartFilter"]').forEach(radio => {
                          radio.addEventListener('change', () => {
                            console.log('Line chart filter changed to:', radio.value);
                            // TODO: Fetch data based on selected filter
                          });
                        });

                        document.querySelectorAll('input[name="loanChartFilter"]').forEach(radio => {
                          radio.addEventListener('change', () => {
                            console.log('Loan chart filter changed to:', radio.value);
                            // TODO: Fetch data based on selected filter
                          });
                        });

                      })();
                    </script>

</body>

</html>
