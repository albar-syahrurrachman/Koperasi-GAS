<?php
date_default_timezone_set('Asia/Jakarta');
include "../dashboard/head.php";

$configCandidates = [ 
    realpath(__DIR__ . '/../koneksi/config.php'), 
    realpath(__DIR__ . '/../../koneksi/config.php'), 
    realpath(dirname(__DIR__, 2) . '/koneksi/config.php') 
];
$cfgOk = false; 
foreach ($configCandidates as $c) { 
    if ($c && file_exists($c)) { require_once $c; $cfgOk = true; break; } 
}
if (!$cfgOk) { 
    http_response_code(500); 
    echo 'Server configuration error.'; 
    exit(); 
}

$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($userId <= 0) {
    header("Location: index.php");
    exit();
}

// Query user data
$userStmt = $con->prepare("SELECT id, no_hp, nama_lengkap, alamat_domisili, tanggal_lahir, created_at, status_akun, foto_profil FROM pengguna WHERE id = ? LIMIT 1");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userRes = $userStmt->get_result();
$userData = $userRes ? $userRes->fetch_assoc() : null;
$userStmt->close();

if (!$userData) {
    header("Location: index.php?error=Pengguna+tidak+ditemukan");
    exit();
}

$rawStatus = strtolower(trim((string)($userData['status_akun'] ?? 'pending')));
$isPending = ($rawStatus === 'pending' || $rawStatus === 'menunggu');
$isApproved = in_array($rawStatus, ['approved', 'aktif', 'verified'], true);
$isRejected = ($rawStatus === 'rejected' || $rawStatus === 'ditolak');

// Format Tanggal Lahir & Usia
$tglLahirFormatted = '-';
$usiaStr = '';
if (!empty($userData['tanggal_lahir']) && $userData['tanggal_lahir'] !== '0000-00-00') {
    try {
        $dob = new DateTime($userData['tanggal_lahir']);
        $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $tglLahirFormatted = $dob->format('d') . ' ' . $bulanIndo[intval($dob->format('n'))] . ' ' . $dob->format('Y');
        
        $now = new DateTime();
        $diff = $now->diff($dob);
        $usiaStr = $diff->y . ' Tahun';
    } catch (Exception $e) {}
}

// Format Tanggal Registrasi
$daftarStr = '-';
if (!empty($userData['created_at'])) {
    try {
        $dt = new DateTime($userData['created_at']);
        $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $daftarStr = $dt->format('d') . ' ' . $bulanIndo[intval($dt->format('n'))] . ' ' . $dt->format('Y') . ', ' . $dt->format('H:i') . ' WIB';
    } catch (Exception $e) {}
}

// Load storage_config.php for KYC token signing
$storageCandidates = [
    realpath(__DIR__ . '/../../flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 2) . '/flutter_api/storage_config.php'),
    realpath(dirname(__DIR__, 3) . '/flutter_api/storage_config.php'),
];
foreach ($storageCandidates as $s) {
    if ($s && file_exists($s)) { require_once $s; break; }
}

if (!function_exists('generateKycToken')) {
    function generateKycToken($uid, $type) {
        if (!defined('PROFILE_IMAGE_SECRET')) return '';
        $exp = time() + 7200; // 2 jam valid
        $payload = $uid . '|' . $type . '|' . $exp;
        $hmac = hash_hmac('sha256', $payload, PROFILE_IMAGE_SECRET);
        return base64_encode($uid . ':' . $type . ':' . $exp . ':' . $hmac);
    }
}

// Query Dokumen KYC (KTP & Selfie)
$hasKtp = false;
$hasSelfie = false;
$ktpUrl = '';
$selfieUrl = '';
$ktpFallback = '';
$selfieFallback = '';

try {
    $verOrderCol = 'id';
    $chkVerCreated = @$con->query("SHOW COLUMNS FROM verifikasi_pengguna LIKE 'created_at'");
    if ($chkVerCreated && $chkVerCreated->num_rows > 0) {
        $verOrderCol = 'created_at';
    }
    $verStmt = $con->prepare("SELECT foto_ktp, foto_selfie FROM verifikasi_pengguna WHERE id_pengguna = ? ORDER BY {$verOrderCol} DESC LIMIT 1");
    if (!$verStmt) {
        $verStmt = $con->prepare("SELECT foto_ktp, foto_selfie FROM verifikasi_pengguna WHERE id_pengguna = ? LIMIT 1");
    }
    if ($verStmt) {
        $verStmt->bind_param("i", $userId);
        $verStmt->execute();
        $verRes = $verStmt->get_result();
        $verRow = $verRes ? $verRes->fetch_assoc() : null;
        $verStmt->close();

        if ($verRow) {
            $ktpRaw = trim((string)($verRow['foto_ktp'] ?? ''));
            $selfieRaw = trim((string)($verRow['foto_selfie'] ?? ''));

            if (!empty($ktpRaw)) {
                $hasKtp = true;
                $tToken = generateKycToken($userId, 'ktp');
                $tokenParam = $tToken ? '&token=' . rawurlencode($tToken) : '';
                $ktpUrl = '../verification_image.php?user_id=' . $userId . '&type=ktp' . $tokenParam;
                $ktpFallback = '../../../flutter_api/foto_verifikasi/' . rawurlencode(basename($ktpRaw));
            }
            if (!empty($selfieRaw)) {
                $hasSelfie = true;
                $sToken = generateKycToken($userId, 'selfie');
                $tokenParam = $sToken ? '&token=' . rawurlencode($sToken) : '';
                $selfieUrl = '../verification_image.php?user_id=' . $userId . '&type=selfie' . $tokenParam;
                $selfieFallback = '../../../flutter_api/foto_verifikasi/' . rawurlencode(basename($selfieRaw));
            }
        }
    }
} catch (Throwable $e) {}

// Helper WhatsApp URL
$phoneClean = preg_replace('/[^0-9]/', '', (string)($userData['no_hp'] ?? ''));
if (strncmp($phoneClean, '0', 1) === 0) {
    $phoneClean = '62' . substr($phoneClean, 1);
}
$waUrl = 'https://wa.me/' . $phoneClean . '?text=' . urlencode('Halo ' . ($userData['nama_lengkap'] ?? '') . ', kami dari Koperasi GAS menginfokan terkait pengajuan aktivasi akun Anda.');
$initial = strtoupper(mb_substr(trim($userData['nama_lengkap'] ?? 'U'), 0, 1, 'UTF-8'));
if ($initial === '') $initial = 'U';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="auto">
<head>
  <style>
    body, * {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }
    .kyc-full-card {
      background: #FFFFFF;
      border: 1px solid #EAECF0;
      border-radius: 14px;
      box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
      transition: all 0.15s ease;
    }
    .kyc-doc-box {
      background: #F8FAFC;
      border: 1.5px dashed #D0D5DD;
      border-radius: 12px;
      padding: 12px;
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 280px;
      max-height: 380px;
      cursor: zoom-in;
    }
    .kyc-doc-box img {
      max-width: 100%;
      max-height: 350px;
      object-fit: contain;
      border-radius: 8px;
      box-shadow: 0 4px 14px rgba(16, 24, 40, 0.08);
      transition: transform 0.2s ease;
    }
    .kyc-doc-box:hover img {
      transform: scale(1.02);
    }
    .kyc-doc-toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-top: 10px;
      padding: 8px 12px;
      background: #F8FAFC;
      border: 1px solid #EAECF0;
      border-radius: 8px;
    }
    .badge-kyc-ready {
      background: #ECFDF3;
      color: #027A48;
      border: 1px solid #A6F4C5;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 8px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }
    .badge-kyc-empty {
      background: #FEF3F2;
      color: #B42318;
      border: 1px solid #FECDCA;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 8px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }
  </style>
</head>
<body>
<?php include "../dashboard/icon.php"; ?>
<?php include "../dashboard/header.php"; ?>

<div class="container-fluid">
  <div class="row">
    <?php include "../dashboard/menu.php"; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 pb-5" style="background:#F8F9FA; min-height:100vh;">
      
      <!-- TOP NAVIGATION BAR -->
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 pb-4 mb-4 border-bottom" style="border-color:#EAECF0 !important;">
        <div class="d-flex align-items-center" style="gap:20px;">
          <a href="./" class="btn btn-sm shadow-none d-inline-flex align-items-center flex-shrink-0" 
             style="gap:6px; background:#FFFFFF; border:1px solid #D0D5DD; color:#344054; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; text-decoration:none; white-space:nowrap;">
            <i class="fe fe-arrow-left"></i>
            <span>Kembali</span>
          </a>
          <div style="border-left:2px solid #EAECF0; padding-left:20px;">
            <h4 class="mb-0" style="font-weight:700; color:#101828; font-size:19px; letter-spacing:-0.3px;">
              Verifikasi Berkas Identitas (KYC)
            </h4>
            <div class="text-muted" style="font-size:12px; margin-top:2px;">
              <span>Terdaftar: <?= htmlspecialchars($daftarStr) ?></span>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          <?php if (!empty($phoneClean)): ?>
          <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank" rel="noopener noreferrer" 
             class="btn btn-sm shadow-none d-inline-flex align-items-center" 
             style="gap:6px; background:#FFFFFF; border:1px solid #D0D5DD; color:#027A48; border-radius:8px; font-weight:600; font-size:12.5px; padding:7px 14px; text-decoration:none;">
            <i class="fa-brands fa-whatsapp" style="font-size:14px; color:#25D366;"></i>
            <span>Hubungi WhatsApp</span>
          </a>
          <?php endif; ?>

          <?php if ($isApproved): ?>
          <span class="badge" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:12px; font-weight:600; padding:6px 12px; border-radius:8px;">
            <i class="fe fe-check-circle me-1"></i> Akun Telah Aktif
          </span>
          <?php elseif ($isRejected): ?>
          <span class="badge" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:12px; font-weight:600; padding:6px 12px; border-radius:8px;">
            <i class="fe fe-x-circle me-1"></i> Pengajuan Ditolak
          </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- MAIN CONTENT: 2-COLUMN ENTERPRISE KYC VIEW -->
      <div class="row g-4">
        
        <!-- LEFT COLUMN: PROFIL & DATA FORMULIR (4 COLS) -->
        <div class="col-12 col-lg-4">
          <div class="kyc-full-card p-4">
            
            <!-- User Header -->
            <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom" style="border-color:#F2F4F7 !important;">
              <div style="width:52px; height:52px; border-radius:50%; background:#FFF0E6; color:#FF5F0A; font-weight:700; font-size:18px; display:flex; align-items:center; justify-content:center; border:2px solid #FFD6AE; flex-shrink:0;">
                <?= htmlspecialchars($initial) ?>
              </div>
              <div class="min-w-0">
                <h5 class="fw-bold text-dark mb-1 text-truncate" style="font-size:16px;">
                  <?= htmlspecialchars($userData['nama_lengkap'] ?? 'Tanpa Nama') ?>
                </h5>
                <div>
                  <?php if ($isPending): ?>
                  <span class="badge" style="background:#FFF9EB; color:#B54708; border:1px solid #FEDF89; font-size:11px; font-weight:600; padding:3px 8px; border-radius:6px;">
                    <span style="width:5px; height:5px; border-radius:50%; background:#F79009; display:inline-block; margin-right:4px;"></span>Menunggu Aktivasi
                  </span>
                  <?php elseif ($isApproved): ?>
                  <span class="badge" style="background:#ECFDF3; color:#027A48; border:1px solid #A6F4C5; font-size:11px; font-weight:600; padding:3px 8px; border-radius:6px;">
                    <i class="fe fe-check me-1"></i>Disetujui / Aktif
                  </span>
                  <?php else: ?>
                  <span class="badge" style="background:#FEF3F2; color:#B42318; border:1px solid #FECDCA; font-size:11px; font-weight:600; padding:3px 8px; border-radius:6px;">
                    <i class="fe fe-x me-1"></i>Ditolak
                  </span>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Details List -->
            <div class="mb-3 pb-3 border-bottom" style="border-color:#F2F4F7 !important;">
              <label class="text-muted d-block mb-1" style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Nomor WhatsApp / HP</label>
              <div class="d-flex align-items-center justify-content-between">
                <span class="fw-bold text-dark" style="font-size:13.5px;">
                  <?= htmlspecialchars($userData['no_hp'] ?? '-') ?>
                </span>
                <?php if (!empty($phoneClean)): ?>
                <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank" class="btn btn-xs btn-outline-success py-1 px-2" style="font-size:11px; border-radius:6px;">
                  <i class="fa-brands fa-whatsapp me-1"></i> Chat
                </a>
                <?php endif; ?>
              </div>
            </div>

            <div class="mb-3 pb-3 border-bottom" style="border-color:#F2F4F7 !important;">
              <label class="text-muted d-block mb-1" style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Tanggal Lahir &amp; Usia</label>
              <div class="d-flex align-items-center gap-2">
                <span class="fw-semibold text-dark" style="font-size:13.5px;"><?= htmlspecialchars($tglLahirFormatted) ?></span>
                <?php if (!empty($usiaStr)): ?>
                <span class="badge bg-light text-dark border px-2 py-1" style="font-size:11px; font-weight:600;"><?= htmlspecialchars($usiaStr) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="mb-3 pb-3 border-bottom" style="border-color:#F2F4F7 !important;">
              <label class="text-muted d-block mb-1" style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Alamat Domisili Lengkap</label>
              <div class="p-2.5 rounded-2" style="background:#F8FAFC; border:1px solid #EAECF0; font-size:12.5px; line-height:1.45; color:#344054;">
                <?= nl2br(htmlspecialchars($userData['alamat_domisili'] ?? 'Alamat belum diisi.')) ?>
              </div>
            </div>

            <div>
              <label class="text-muted d-block mb-1" style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Waktu Pendaftaran</label>
              <span class="fw-semibold text-dark" style="font-size:13px;"><?= htmlspecialchars($daftarStr) ?></span>
            </div>

          </div>
        </div>

        <!-- RIGHT COLUMN: INSPEKSI BERKAS IDENTITAS (8 COLS) -->
        <div class="col-12 col-lg-8">
          
          <div class="kyc-full-card p-4 mb-4">
            <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom text-start" style="border-color:#F2F4F7 !important; text-align:left !important;">
              <div class="text-start" style="text-align:left !important;">
                <h5 class="fw-bold text-dark mb-1 text-start" style="font-size:16px; text-align:left !important; margin:0;">Inspeksi Dokumen Identitas (Side-by-Side)</h5>
                <p class="text-muted mb-0 text-start" style="font-size:12.5px; text-align:left !important; margin:0;">Bandingkan kecocokan wajah selfie dengan foto pada fisik KTP secara seksama.</p>
              </div>
              <span class="badge" style="background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; font-size:11.5px; padding:5px 9px;">
                <i class="fe fe-info me-1"></i> Klik foto untuk perbesar
              </span>
            </div>

            <div class="row g-3">
              
              <!-- 1. FOTO KTP ASLI -->
              <div class="col-12 col-md-6">
                <div class="p-3 rounded-3" style="background:#FFFFFF; border:1px solid #EAECF0;">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-dark" style="font-size:13px;">
                      <i class="fe fe-credit-card me-1 text-primary"></i> Foto KTP Asli
                    </span>
                    <?php if ($hasKtp): ?>
                    <span class="badge-kyc-ready"><i class="fe fe-check"></i> Tersedia</span>
                    <?php else: ?>
                    <span class="badge-kyc-empty"><i class="fe fe-alert-circle"></i> Belum Diunggah</span>
                    <?php endif; ?>
                  </div>

                  <div class="kyc-doc-box" onclick="openLightbox('<?= htmlspecialchars($ktpUrl) ?>', 'Foto KTP Asli - <?= htmlspecialchars(addslashes($userData['nama_lengkap'])) ?>', '<?= htmlspecialchars($ktpFallback) ?>')">
                    <?php if ($hasKtp): ?>
                    <img src="<?= htmlspecialchars($ktpUrl) ?>" 
                         data-fallback="<?= htmlspecialchars($ktpFallback) ?>" 
                         alt="Foto KTP" 
                         id="imgKtpPreview"
                         onerror="if(this.dataset.fallback && this.src !== this.dataset.fallback){ this.src = this.dataset.fallback; }">
                    <?php else: ?>
                    <div class="text-center text-muted py-4">
                      <i class="fe fe-file-text mb-2" style="font-size:2.5rem; opacity:0.35;"></i>
                      <div style="font-size:12.5px; font-weight:500;">Foto KTP Belum Diunggah</div>
                    </div>
                    <?php endif; ?>
                  </div>

                  <?php if ($hasKtp): ?>
                  <div class="kyc-doc-toolbar">
                    <span class="text-muted" style="font-size:11px;">Fisik KTP Resmi</span>
                    <div class="d-flex align-items-center gap-1.5">
                      <a href="<?= htmlspecialchars($ktpUrl) ?>" target="_blank" class="btn btn-xs btn-outline-secondary" id="linkKtpTab" style="font-size:11px; padding:3px 8px; border-radius:6px;">
                        <i class="fe fe-external-link me-1"></i>Tab Baru
                      </a>
                    </div>
                  </div>
                  <?php endif; ?>
                </div>
              </div>

              <!-- 2. FOTO SELFIE -->
              <div class="col-12 col-md-6">
                <div class="p-3 rounded-3" style="background:#FFFFFF; border:1px solid #EAECF0;">
                  <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-dark" style="font-size:13px;">
                      <i class="fe fe-user me-1 text-primary"></i> Foto Wajah (Selfie)
                    </span>
                    <?php if ($hasSelfie): ?>
                    <span class="badge-kyc-ready"><i class="fe fe-check"></i> Tersedia</span>
                    <?php else: ?>
                    <span class="badge-kyc-empty"><i class="fe fe-alert-circle"></i> Belum Diunggah</span>
                    <?php endif; ?>
                  </div>

                  <div class="kyc-doc-box" onclick="openLightbox('<?= htmlspecialchars($selfieUrl) ?>', 'Foto Wajah Selfie - <?= htmlspecialchars(addslashes($userData['nama_lengkap'])) ?>', '<?= htmlspecialchars($selfieFallback) ?>')">
                    <?php if ($hasSelfie): ?>
                    <img src="<?= htmlspecialchars($selfieUrl) ?>" 
                         data-fallback="<?= htmlspecialchars($selfieFallback) ?>" 
                         alt="Foto Selfie" 
                         id="imgSelfiePreview"
                         onerror="if(this.dataset.fallback && this.src !== this.dataset.fallback){ this.src = this.dataset.fallback; }">
                    <?php else: ?>
                    <div class="text-center text-muted py-4">
                      <i class="fe fe-user-x mb-2" style="font-size:2.5rem; opacity:0.35;"></i>
                      <div style="font-size:12.5px; font-weight:500;">Foto Selfie Belum Diunggah</div>
                    </div>
                    <?php endif; ?>
                  </div>

                  <?php if ($hasSelfie): ?>
                  <div class="kyc-doc-toolbar">
                    <span class="text-muted" style="font-size:11px;">Swafoto Pengguna</span>
                    <div class="d-flex align-items-center gap-1.5">
                      <a href="<?= htmlspecialchars($selfieUrl) ?>" target="_blank" class="btn btn-xs btn-outline-secondary" id="linkSelfieTab" style="font-size:11px; padding:3px 8px; border-radius:6px;">
                        <i class="fe fe-external-link me-1"></i>Tab Baru
                      </a>
                    </div>
                  </div>
                  <?php endif; ?>
                </div>
              </div>

            </div>

            <!-- Panduan Verifikasi -->
            <div class="mt-4 p-3 rounded-2" style="background:#F8FAFC; border:1px solid #EAECF0;">
              <div class="d-flex gap-3" style="align-items:flex-start;">
                <div style="width:34px; height:34px; min-width:34px; border-radius:9px; background:#EFF8FF; color:#175CD3; border:1px solid #B2DDFF; display:flex; align-items:center; justify-content:center; font-size:15px; flex-shrink:0; margin-top:1px;">
                  <i class="fe fe-shield"></i>
                </div>
                <div style="font-size:12.5px; line-height:1.6; color:#475467;">
                  <strong style="color:#344054; font-size:13px;">Panduan Verifikasi KYC:</strong>
                  <ul class="mb-0 mt-2 ps-3" style="line-height:1.75;">
                    <li>Pastikan nama lengkap, tanggal lahir, dan NIK pada fisik KTP cocok dengan data pendaftaran.</li>
                    <li>Pastikan wajah pada foto selfie identik dengan foto pada KTP dan tidak buram / diedit.</li>
                    <li>Setelah disetujui, akun anggota otomatis aktif dan sistem akan otomatis mengirimkan notifikasi WhatsApp konfirmasi aktivasi akun.</li>
                  </ul>
                </div>
              </div>
            </div>

          </div>

          <!-- BOTTOM ACTION CARD (IF PENDING) -->
          <?php if ($isPending): ?>
          <div class="kyc-full-card p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="text-muted" style="font-size:13px;">
              <i class="fe fe-clock me-1 text-warning"></i>
              Menunggu keputusan aktivasi admin koperasi.
            </div>
            <div class="d-flex align-items-center gap-2">
              <button type="button" class="btn btn-outline-danger shadow-none" id="btnBottomReject" style="border-radius:8px; font-weight:600; font-size:13px; padding:7px 18px;">
                <i class="fe fe-x-circle me-1"></i> Tolak Pengajuan
              </button>
              <button type="button" class="btn btn-success shadow-none" id="btnBottomApprove" style="background:#12B76A; border-color:#12B76A; border-radius:8px; font-weight:600; font-size:13px; padding:7px 20px;">
                <i class="fe fe-check-circle me-1"></i> Setujui &amp; Aktifkan Akun
              </button>
            </div>
          </div>
          <?php endif; ?>

        </div>
      </div>

    </main>
  </div>
</div>

<!-- MODAL 1: LIGHTBOX ZOOM BERKAS -->
<div class="modal fade" id="lightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:16px; overflow:hidden;">
      <div class="modal-header py-2.5 px-4 bg-white border-bottom" style="border-color:#EAECF0;">
        <h6 class="modal-title fw-bold text-dark mb-0" id="lightboxTitle">Lihat Berkas Identitas</h6>
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-xs btn-outline-secondary" id="btnRotateLightbox" title="Putar Gambar" style="font-size:11.5px; padding:4px 9px; border-radius:6px;">
            <i class="fa-solid fa-rotate-right me-1"></i>Putar
          </button>
          <a href="#" target="_blank" class="btn btn-xs btn-outline-primary" id="btnOpenTabLightbox" style="font-size:11.5px; padding:4px 9px; border-radius:6px;">
            <i class="fe fe-external-link me-1"></i>Ukuran Penuh
          </a>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      </div>
      <div class="modal-body p-3 text-center" style="background:#0C111D; min-height:350px; display:flex; align-items:center; justify-content:center;">
        <img src="" id="lightboxImg" alt="Pratinjau Berkas" style="max-width:100%; max-height:70vh; object-fit:contain; border-radius:8px; transition:transform 0.2s ease;">
      </div>
    </div>
  </div>
</div>

<!-- MODAL 2: KONFIRMASI SETUJUI AKTIVASI -->
<div class="modal fade" id="confirmApproveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
    <div class="modal-content border-0 shadow-lg" style="border-radius:16px; overflow:hidden;">
      <div class="modal-body p-4 text-center">
        <div style="width:56px; height:56px; border-radius:50%; background:#ECFDF3; color:#12B76A; font-size:26px; display:inline-flex; align-items:center; justify-content:center; margin-bottom:16px;">
          <i class="fe fe-check-circle"></i>
        </div>
        <h5 class="fw-bold text-dark mb-1">Setujui Pengajuan Aktivasi?</h5>
        <p class="text-muted small mb-3">
          Apakah Anda yakin ingin mengaktifkan akun calon anggota <strong><?= htmlspecialchars($userData['nama_lengkap'] ?? '') ?></strong>? Pengguna akan langsung dapat masuk ke aplikasi dan menerima pesan WhatsApp.
        </p>
        <div class="d-flex gap-2 justify-content-center">
          <button type="button" class="btn btn-light px-4 fw-semibold" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-success px-4 fw-semibold" id="btnConfirmApproveSubmit">
            <span class="spinner-border spinner-border-sm me-1" style="display:none;" id="approveSpinner"></span>
            <span>Ya, Setujui</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL 3: PENOLAKAN DENGAN PRESET ALASAN -->
<div class="modal fade" id="confirmRejectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
    <div class="modal-content border-0 shadow-lg" style="border-radius:16px; overflow:hidden;">
      <div class="modal-header py-3 px-4 bg-white border-bottom" style="border-color:#EAECF0;">
        <div class="d-flex align-items-center gap-2">
          <div style="width:32px; height:32px; border-radius:8px; background:#FEE4E2; color:#D92D20; display:flex; align-items:center; justify-content:center; font-size:14px;">
            <i class="fe fe-alert-triangle"></i>
          </div>
          <h6 class="modal-title fw-bold text-dark mb-0">Tolak Pengajuan Aktivasi</h6>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-muted small mb-2">Tuliskan alasan penolakan agar calon anggota mengetahui kendala berkas identitasnya:</p>
        
        <label class="form-label fw-semibold text-dark small mb-1.5">Pilih Alasan Cepat:</label>
        <div class="d-flex flex-wrap gap-1.5 mb-3">
          <button type="button" class="btn btn-xs btn-light border btn-preset-reason" data-reason="Foto KTP buram atau tidak terbaca">Foto KTP buram</button>
          <button type="button" class="btn btn-xs btn-light border btn-preset-reason" data-reason="Foto wajah selfie tidak cocok dengan foto di KTP">Wajah tidak cocok</button>
          <button type="button" class="btn btn-xs btn-light border btn-preset-reason" data-reason="Nama atau tanggal lahir pada KTP tidak cocok dengan data formulir">Data tidak sesuai</button>
          <button type="button" class="btn btn-xs btn-light border btn-preset-reason" data-reason="Dokumen identitas bukan KTP resmi yang berlaku">Bukan KTP resmi</button>
        </div>

        <label class="form-label fw-semibold text-dark small mb-1">Rincian Alasan Penolakan:</label>
        <textarea id="rejectReasonInput" class="form-control" rows="3" placeholder="Tuliskan keterangan penolakan..." style="font-size:13px; border-radius:8px;"></textarea>
      </div>
      <div class="modal-footer py-2.5 px-4 bg-white border-top" style="border-color:#EAECF0;">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-sm btn-danger px-3 fw-semibold" id="btnConfirmRejectSubmit">
          <span class="spinner-border spinner-border-sm me-1" style="display:none;" id="rejectSpinner"></span>
          <span>Tolak Pengajuan</span>
        </button>
      </div>
    </div>
  </div>
</div>

<?php include "../dashboard/js.php"; ?>

<script>
(function() {
  const userId = <?= $userId ?>;
  const userName = <?= json_encode($userData['nama_lengkap'] ?? 'Pengguna') ?>;
  let currentRotation = 0;

  // Lightbox
  const lightboxModal = new bootstrap.Modal(document.getElementById('lightboxModal'));
  const lightboxImg = document.getElementById('lightboxImg');
  const lightboxTitle = document.getElementById('lightboxTitle');
  const btnOpenTabLightbox = document.getElementById('btnOpenTabLightbox');
  const btnRotateLightbox = document.getElementById('btnRotateLightbox');

  window.openLightbox = function(url, title, fallbackUrl) {
    if (!url) return;
    currentRotation = 0;
    lightboxImg.style.transform = 'rotate(0deg)';
    lightboxImg.dataset.fallback = fallbackUrl || '';
    lightboxImg.src = url;
    lightboxImg.onerror = function() {
      if (this.dataset.fallback && this.src !== this.dataset.fallback) {
        this.src = this.dataset.fallback;
        btnOpenTabLightbox.href = this.dataset.fallback;
      }
    };
    lightboxTitle.textContent = title || 'Lihat Berkas Identitas';
    btnOpenTabLightbox.href = url;
    lightboxModal.show();
  };

  btnRotateLightbox.addEventListener('click', function() {
    currentRotation = (currentRotation + 90) % 360;
    lightboxImg.style.transform = `rotate(${currentRotation}deg)`;
  });

  // Modals
  const approveModalEl = document.getElementById('confirmApproveModal');
  const approveModal = approveModalEl ? new bootstrap.Modal(approveModalEl) : null;
  const rejectModalEl = document.getElementById('confirmRejectModal');
  const rejectModal = rejectModalEl ? new bootstrap.Modal(rejectModalEl) : null;

  const btnTopApprove = document.getElementById('btnTopApprove');
  const btnBottomApprove = document.getElementById('btnBottomApprove');
  const btnTopReject = document.getElementById('btnTopReject');
  const btnBottomReject = document.getElementById('btnBottomReject');

  if (btnTopApprove) btnTopApprove.addEventListener('click', () => approveModal && approveModal.show());
  if (btnBottomApprove) btnBottomApprove.addEventListener('click', () => approveModal && approveModal.show());
  if (btnTopReject) btnTopReject.addEventListener('click', () => rejectModal && rejectModal.show());
  if (btnBottomReject) btnBottomReject.addEventListener('click', () => rejectModal && rejectModal.show());

  // Preset chips
  document.querySelectorAll('.btn-preset-reason').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById('rejectReasonInput');
      input.value = btn.getAttribute('data-reason');
      input.focus();
    });
  });

  // Submit Approval
  const btnConfirmApproveSubmit = document.getElementById('btnConfirmApproveSubmit');
  const approveSpinner = document.getElementById('approveSpinner');

  if (btnConfirmApproveSubmit) {
    btnConfirmApproveSubmit.addEventListener('click', async function() {
      btnConfirmApproveSubmit.disabled = true;
      approveSpinner.style.display = 'inline-block';

      try {
        const resp = await fetch('../approval/approve_user_process.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: userId, action: 'approve' })
        });
        const res = await resp.json();

        if (res.success) {
          approveModal.hide();
          alert('Akun ' + userName + ' berhasil disetujui dan diaktifkan!');
          window.location.href = './';
        } else {
          alert('Gagal menyetujui: ' + (res.message || 'Terjadi kesalahan'));
        }
      } catch (err) {
        alert('Kesalahan jaringan: ' + err.message);
      } finally {
        btnConfirmApproveSubmit.disabled = false;
        approveSpinner.style.display = 'none';
      }
    });
  }

  // Submit Rejection
  const btnConfirmRejectSubmit = document.getElementById('btnConfirmRejectSubmit');
  const rejectSpinner = document.getElementById('rejectSpinner');
  const rejectReasonInput = document.getElementById('rejectReasonInput');

  if (btnConfirmRejectSubmit) {
    btnConfirmRejectSubmit.addEventListener('click', async function() {
      const reason = (rejectReasonInput.value || '').trim();
      if (!reason) {
        alert('Silakan tuliskan alasan penolakan terlebih dahulu.');
        rejectReasonInput.focus();
        return;
      }

      btnConfirmRejectSubmit.disabled = true;
      rejectSpinner.style.display = 'inline-block';

      try {
        const resp = await fetch('../approval/approve_user_process.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: userId, action: 'reject', reason: reason })
        });
        const res = await resp.json();

        if (res.success) {
          rejectModal.hide();
          alert('Pengajuan ' + userName + ' telah ditolak.');
          window.location.href = './';
        } else {
          alert('Gagal menolak: ' + (res.message || 'Terjadi kesalahan'));
        }
      } catch (err) {
        alert('Kesalahan jaringan: ' + err.message);
      } finally {
        btnConfirmRejectSubmit.disabled = false;
        rejectSpinner.style.display = 'none';
      }
    });
  }

})();
</script>
</body>
</html>
