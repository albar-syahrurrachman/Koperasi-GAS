<?php
// API: Get riwayat tabungan untuk pengguna (via nomor_hp atau id_pengguna)
// Params (GET/POST): nomor_hp (REQUIRED) or id_pengguna, jenis_tabungan, periode (number of days)
// UPDATED: Use nomor_hp to fetch history across all tabungan types
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
include 'connection.php';

// Support both nomor_hp and id_tabungan for flexibility
$nomor_hp = isset($_REQUEST['nomor_hp']) ? trim($_REQUEST['nomor_hp']) : '';
$id_pengguna_param = isset($_REQUEST['id_pengguna']) ? intval($_REQUEST['id_pengguna']) : 0;
$id_tabungan = isset($_REQUEST['id_tabungan']) ? trim($_REQUEST['id_tabungan']) : '';
$jenis = isset($_REQUEST['jenis_tabungan']) ? trim($_REQUEST['jenis_tabungan']) : '';
$periode = isset($_REQUEST['periode']) ? trim($_REQUEST['periode']) : '';

if (!function_exists('riwayat_tabungan_normalize_key')) {
    function riwayat_tabungan_normalize_key($value) {
        $value = strtolower(trim((string)$value));
        $value = preg_replace('/\s+/', ' ', $value);
        $value = preg_replace('/^(tabungan|simpanan)\s+/i', '', $value);
        return trim($value);
    }
}

if (!function_exists('riwayat_tabungan_build_regex')) {
    function riwayat_tabungan_build_regex($value) {
        $value = riwayat_tabungan_normalize_key($value);
        if ($value === '') {
            return '.*';
        }

        if (in_array($value, ['sukarela', 'reguler'], true)) {
            return '^(tabungan\\s+)?(sukarela|reguler)$|^simpanan\\s+sukarela$';
        }

        $escaped = preg_quote($value, '/');
        return '^(tabungan\\s+)?' . $escaped . '$|^' . $escaped . '$';
    }
}

// Normalize input: try to resolve nomor_hp first, then fallback
if (empty($nomor_hp) && !empty($id_tabungan)) {
    $res = $connect->query("SELECT nomor_hp FROM mulai_nabung WHERE id_tabungan='{$id_tabungan}' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $r = $res->fetch_assoc();
        $nomor_hp = $r['nomor_hp'];
    }
}

if ($id_pengguna_param <= 0 && ctype_digit((string)$id_tabungan)) {
    $id_pengguna_param = intval($id_tabungan);
}

if (empty($nomor_hp) && $id_pengguna_param > 0) {
    $res = $connect->query("SELECT no_hp FROM pengguna WHERE id={$id_pengguna_param} LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $r = $res->fetch_assoc();
        $nomor_hp = $r['no_hp'];
    }
}

if (empty($nomor_hp) && $id_pengguna_param <= 0) { 
    echo json_encode(["success"=>false,"message"=>"Parameter nomor_hp, id_tabungan, atau id_pengguna diperlukan"]); 
    exit(); 
}
if (empty($jenis)) { 
    echo json_encode(["success"=>false,"message"=>"Parameter jenis_tabungan wajib diisi"]); 
    exit(); 
}

if (empty($connect)) { 
    echo json_encode(["success"=>false,"message"=>"Internal server error"]); 
    exit(); 
}

try {
    $data = [];
    $use_all_periode = ($periode === '' || strtolower($periode) === 'all');

    // Support both schema variants on jenis_tabungan: `nama_jenis` and `nama`.
    $jenisNameCol = 'nama_jenis';
    $chkJenisNama = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama_jenis'");
    if (!($chkJenisNama && $chkJenisNama->num_rows > 0)) {
        $chkJenisNama2 = $connect->query("SHOW COLUMNS FROM jenis_tabungan LIKE 'nama'");
        if ($chkJenisNama2 && $chkJenisNama2->num_rows > 0) {
            $jenisNameCol = 'nama';
        }
    }
    
    @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] FETCH START: nomor_hp={$nomor_hp}, jenis={$jenis}, periode={$periode}\n", FILE_APPEND);
    
    // =========================================================================
    // RESOLVE ID_PENGGUNA dari nomor_hp (reliable path)
    // =========================================================================
    $id_pengguna = ($id_pengguna_param > 0) ? intval($id_pengguna_param) : null;
    if (!empty($nomor_hp)) {
        $stmt_resolve_user = $connect->prepare("SELECT id FROM pengguna WHERE no_hp = ? LIMIT 1");
        if ($stmt_resolve_user) {
            $stmt_resolve_user->bind_param('s', $nomor_hp);
            if (!$stmt_resolve_user->execute()) {
                @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] Error resolving id_pengguna from nomor_hp: ".$stmt_resolve_user->error."\n", FILE_APPEND);
            } else {
                $res_user = $stmt_resolve_user->get_result();
                if ($res_user && $res_user->num_rows > 0) {
                    $row_user = $res_user->fetch_assoc();
                    $id_pengguna = intval($row_user['id']);
                    @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] Resolved id_pengguna={$id_pengguna} from nomor_hp={$nomor_hp}\n", FILE_APPEND);
                }
            }
            $stmt_resolve_user->close();
        }
    }
    
    // =========================================================================
    // RESOLVE filter jenis_tabungan ke id + nama_jenis kanonis
    // =========================================================================
    $id_jenis_tabungan = null;
    $jenis_filter_name = $jenis;

    if (ctype_digit((string)$jenis)) {
        $requested_id = intval($jenis);
        $stmt_resolve_jenis = $connect->prepare("SELECT id, $jenisNameCol AS nama_jenis FROM jenis_tabungan WHERE id = ? LIMIT 1");
        if ($stmt_resolve_jenis) {
            $stmt_resolve_jenis->bind_param('i', $requested_id);
            if ($stmt_resolve_jenis->execute()) {
                $res_jenis = $stmt_resolve_jenis->get_result();
                if ($res_jenis && $res_jenis->num_rows > 0) {
                    $row_jenis = $res_jenis->fetch_assoc();
                    $id_jenis_tabungan = intval($row_jenis['id']);
                    $jenis_filter_name = (string)($row_jenis['nama_jenis'] ?? $jenis_filter_name);
                }
            }
            $stmt_resolve_jenis->close();
        }
    } else {
        // Step 1: exact name
        $stmt_resolve_jenis = $connect->prepare("SELECT id, $jenisNameCol AS nama_jenis FROM jenis_tabungan WHERE $jenisNameCol = ? LIMIT 1");
        if ($stmt_resolve_jenis) {
            $stmt_resolve_jenis->bind_param('s', $jenis);
            if ($stmt_resolve_jenis->execute()) {
                $res_jenis = $stmt_resolve_jenis->get_result();
                if ($res_jenis && $res_jenis->num_rows > 0) {
                    $row_jenis = $res_jenis->fetch_assoc();
                    $id_jenis_tabungan = intval($row_jenis['id']);
                    $jenis_filter_name = (string)($row_jenis['nama_jenis'] ?? $jenis_filter_name);
                }
            }
            $stmt_resolve_jenis->close();
        }

        // Step 2: case-insensitive match
        if ($id_jenis_tabungan === null || $id_jenis_tabungan <= 0) {
            $stmt_resolve_jenis = $connect->prepare("SELECT id, $jenisNameCol AS nama_jenis FROM jenis_tabungan WHERE LOWER(TRIM($jenisNameCol)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stmt_resolve_jenis) {
                $stmt_resolve_jenis->bind_param('s', $jenis);
                if ($stmt_resolve_jenis->execute()) {
                    $res_jenis = $stmt_resolve_jenis->get_result();
                    if ($res_jenis && $res_jenis->num_rows > 0) {
                        $row_jenis = $res_jenis->fetch_assoc();
                        $id_jenis_tabungan = intval($row_jenis['id']);
                        $jenis_filter_name = (string)($row_jenis['nama_jenis'] ?? $jenis_filter_name);
                    }
                }
                $stmt_resolve_jenis->close();
            }
        }

        // Step 3: normalized match (ignore 'tabungan' word)
        if ($id_jenis_tabungan === null || $id_jenis_tabungan <= 0) {
            $jenis_key_raw = preg_replace('/\btabungan\b/i', '', (string)$jenis);
            $jenis_key = strtolower(trim((string)$jenis_key_raw));
            if ($jenis_key !== '') {
                $stmt_resolve_jenis = $connect->prepare("SELECT id, $jenisNameCol AS nama_jenis FROM jenis_tabungan WHERE REPLACE(LOWER(TRIM($jenisNameCol)), 'tabungan', '') = ? LIMIT 1");
                if ($stmt_resolve_jenis) {
                    $stmt_resolve_jenis->bind_param('s', $jenis_key);
                    if ($stmt_resolve_jenis->execute()) {
                        $res_jenis = $stmt_resolve_jenis->get_result();
                        if ($res_jenis && $res_jenis->num_rows > 0) {
                            $row_jenis = $res_jenis->fetch_assoc();
                            $id_jenis_tabungan = intval($row_jenis['id']);
                            $jenis_filter_name = (string)($row_jenis['nama_jenis'] ?? $jenis_filter_name);
                        }
                    }
                    $stmt_resolve_jenis->close();
                }
            }
        }
    }

    $jenis_id_filter = ($id_jenis_tabungan !== null && $id_jenis_tabungan > 0) ? intval($id_jenis_tabungan) : 0;
    $jenis_filter_key = preg_replace('/\btabungan\b/i', '', (string)$jenis_filter_name);
    $jenis_filter_key = strtolower(trim((string)$jenis_filter_key));
    if ($jenis_filter_key === '') {
        $jenis_filter_key = strtolower(trim((string)$jenis_filter_name));
    }
    $jenis_filter_regex = riwayat_tabungan_build_regex($jenis_filter_name);
    if ($jenis_id_filter <= 0) {
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] WARNING: jenis tidak ter-resolve ke id, gunakan name filter: {$jenis_filter_name}\n", FILE_APPEND);
    }
    
    // =========================================================================
    // STEP 1: Fetch from mulai_nabung (pending only) - via nomor_hp
    // =========================================================================
    try {
        if (empty($nomor_hp)) {
            throw new Exception('nomor_hp kosong, skip STEP 1 (mulai_nabung)');
        }
        $status_in_clause = "('menunggu_admin','menunggu_penyerahan','pending')";
        if ($use_all_periode) {
            $sql_mulai = "SELECT
                            DATE_FORMAT(m.tanggal, '%Y-%m-%d') AS tanggal,
                            COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ?) AS jenis_tabungan,
                            m.jumlah,
                            m.status
                          FROM mulai_nabung m
                          LEFT JOIN jenis_tabungan jt
                              ON (
                                  (m.jenis_tabungan REGEXP '^[0-9]+$' AND jt.id = CAST(m.jenis_tabungan AS UNSIGNED))
                                  OR LOWER(TRIM(jt.$jenisNameCol)) = LOWER(TRIM(m.jenis_tabungan))
                              )
                          WHERE m.nomor_hp = ?
                              AND m.status IN $status_in_clause
                              AND (
                                  (? > 0 AND jt.id = ?)
                                  OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ''))) = LOWER(TRIM(?))
                                  OR REPLACE(LOWER(TRIM(COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ''))), 'tabungan', '') = ?
                                  OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ''))) REGEXP ?
                              )
                          ORDER BY m.tanggal DESC";
            if (!($stmt_mulai = $connect->prepare($sql_mulai))) throw new Exception('Gagal prepare mulai_nabung: '.$connect->error);
            $stmt_mulai->bind_param('ssiisss', $jenis_filter_name, $nomor_hp, $jenis_id_filter, $jenis_id_filter, $jenis_filter_name, $jenis_filter_key, $jenis_filter_regex);
        } else {
            $days = intval($periode);
            if ($days <= 0) $days = 30;
            $sql_mulai = "SELECT
                            DATE_FORMAT(m.tanggal, '%Y-%m-%d') AS tanggal,
                            COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ?) AS jenis_tabungan,
                            m.jumlah,
                            m.status
                          FROM mulai_nabung m
                          LEFT JOIN jenis_tabungan jt
                              ON (
                                  (m.jenis_tabungan REGEXP '^[0-9]+$' AND jt.id = CAST(m.jenis_tabungan AS UNSIGNED))
                                  OR LOWER(TRIM(jt.$jenisNameCol)) = LOWER(TRIM(m.jenis_tabungan))
                              )
                          WHERE m.nomor_hp = ?
                              AND m.status IN $status_in_clause
                              AND (
                                  (? > 0 AND jt.id = ?)
                                  OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ''))) = LOWER(TRIM(?))
                                  OR REPLACE(LOWER(TRIM(COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ''))), 'tabungan', '') = ?
                                  OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, m.jenis_tabungan, ''))) REGEXP ?
                              )
                              AND m.tanggal >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                          ORDER BY m.tanggal DESC";
            if (!($stmt_mulai = $connect->prepare($sql_mulai))) throw new Exception('Gagal prepare mulai_nabung: '.$connect->error);
            $stmt_mulai->bind_param('ssiisssi', $jenis_filter_name, $nomor_hp, $jenis_id_filter, $jenis_id_filter, $jenis_filter_name, $jenis_filter_key, $jenis_filter_regex, $days);
        }
        if (!$stmt_mulai->execute()) throw new Exception('Gagal execute mulai_nabung: '.$stmt_mulai->error);
        $res_mulai = $stmt_mulai->get_result();
        $count_mulai = 0;
        while ($r = $res_mulai->fetch_assoc()) {
            $data[] = [
                'tanggal' => $r['tanggal'] ?? '',
                'jenis_tabungan' => $r['jenis_tabungan'] ?? '',
                'nama_jenis_tabungan' => $r['jenis_tabungan'] ?? '',
                'jumlah' => intval($r['jumlah']),
                'status' => $r['status'] ?? 'unknown',
                'tipe' => 'masuk',
                'sumber' => 'mulai_nabung',
                'metode' => '',
                'keterangan' => '',
            ];
            $count_mulai++;
        }
        $stmt_mulai->close();
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 1 (mulai_nabung): Fetched {$count_mulai} rows. Total data now: ".count($data)."\n", FILE_APPEND);
    } catch (Exception $e) {
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 1 ERROR (mulai_nabung): ". $e->getMessage()."\n", FILE_APPEND);
    }
    
    // =========================================================================
    // STEP 2: Fetch from tabungan_masuk (setor manual admin)
    // =========================================================================
    try {
        if ($id_pengguna === null || $id_pengguna <= 0) {
            throw new Exception('id_pengguna tidak valid, skip STEP 2 (tabungan_masuk)');
        }
        if ($use_all_periode) {
            $sql_masuk = "SELECT
                            DATE_FORMAT(m.created_at, '%Y-%m-%d') AS tanggal,
                            COALESCE(jt.$jenisNameCol, ?) AS jenis_tabungan,
                            m.jumlah,
                            COALESCE(m.keterangan, '') AS keterangan
                          FROM tabungan_masuk m
                          LEFT JOIN jenis_tabungan jt ON jt.id = m.id_jenis_tabungan
                          WHERE m.id_pengguna = ?
                              AND (
                                  (? > 0 AND m.id_jenis_tabungan = ?)
                                  OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) = LOWER(TRIM(?))
                                  OR REPLACE(LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))), 'tabungan', '') = ?
                                   OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) REGEXP ?
                              )
                          ORDER BY m.created_at DESC";
            if (!($stmt_masuk = $connect->prepare($sql_masuk))) throw new Exception('Gagal prepare tabungan_masuk: '.$connect->error);
                $stmt_masuk->bind_param('siiisss', $jenis_filter_name, $id_pengguna, $jenis_id_filter, $jenis_id_filter, $jenis_filter_name, $jenis_filter_key, $jenis_filter_regex);
        } else {
            $days = intval($periode);
            if ($days <= 0) $days = 30;
            $sql_masuk = "SELECT
                            DATE_FORMAT(m.created_at, '%Y-%m-%d') AS tanggal,
                            COALESCE(jt.$jenisNameCol, ?) AS jenis_tabungan,
                            m.jumlah,
                            COALESCE(m.keterangan, '') AS keterangan
                          FROM tabungan_masuk m
                          LEFT JOIN jenis_tabungan jt ON jt.id = m.id_jenis_tabungan
                          WHERE m.id_pengguna = ?
                              AND (
                                  (? > 0 AND m.id_jenis_tabungan = ?)
                                  OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) = LOWER(TRIM(?))
                                  OR REPLACE(LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))), 'tabungan', '') = ?
                                   OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) REGEXP ?
                              )
                              AND m.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                          ORDER BY m.created_at DESC";
            if (!($stmt_masuk = $connect->prepare($sql_masuk))) throw new Exception('Gagal prepare tabungan_masuk: '.$connect->error);
                $stmt_masuk->bind_param('siiisssi', $jenis_filter_name, $id_pengguna, $jenis_id_filter, $jenis_id_filter, $jenis_filter_name, $jenis_filter_key, $jenis_filter_regex, $days);
        }
        if (!$stmt_masuk->execute()) throw new Exception('Gagal execute tabungan_masuk: '.$stmt_masuk->error);
        $res_masuk = $stmt_masuk->get_result();
        $count_masuk = 0;
        while ($r = $res_masuk->fetch_assoc()) {
            $data[] = [
                'tanggal' => $r['tanggal'] ?? '',
                'jenis_tabungan' => $r['jenis_tabungan'] ?? '',
                'nama_jenis_tabungan' => $r['jenis_tabungan'] ?? '',
                'jumlah' => intval($r['jumlah']),
                'tipe' => 'masuk',
                'sumber' => 'tabungan_masuk',
                'metode' => '',
                'keterangan' => $r['keterangan'] ?? '',
            ];
            $count_masuk++;
        }
        $stmt_masuk->close();
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 2 (tabungan_masuk): Fetched {$count_masuk} rows. Total data now: ".count($data)."\n", FILE_APPEND);
    } catch (Exception $e) {
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 2 ERROR (tabungan_masuk): ". $e->getMessage()."\n", FILE_APPEND);
    }
    
    // =========================================================================
    // STEP 3: Fetch from tabungan_keluar (withdrawal requests)
    // FIXED:
    // - tunai_kantor  → hanya tampil kalau status = 'completed'
    //   (saldo baru dipotong saat admin tandai selesai = user sudah terima uang)
    // - saldo_bebas   → tampil kalau status = 'approved' atau 'completed'
    //   (saldo langsung dipotong saat approve)
    // - pending & rejected → TIDAK ditampilkan
    // =========================================================================
    try {
        if ($id_pengguna === null || $id_pengguna <= 0) {
            throw new Exception('id_pengguna tidak valid, skip STEP 3 (tabungan_keluar)');
        }
        
        if ($use_all_periode) {
            // PERUBAHAN: tambah k.keterangan di SELECT
            $sql_keluar = "SELECT
                             DATE_FORMAT(k.created_at, '%Y-%m-%d') AS tanggal,
                             COALESCE(jt.$jenisNameCol, ?) AS jenis_tabungan,
                             k.jumlah,
                             k.status,
                             k.metode,
                             COALESCE(k.keterangan, '') AS keterangan
                           FROM tabungan_keluar k
                           LEFT JOIN jenis_tabungan jt ON jt.id = k.id_jenis_tabungan
                           WHERE k.id_pengguna = ?
                           AND (
                               (? > 0 AND k.id_jenis_tabungan = ?)
                               OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) = LOWER(TRIM(?))
                               OR REPLACE(LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))), 'tabungan', '') = ?
                               OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) REGEXP ?
                           )
                           AND (
                               (LOWER(TRIM(COALESCE(k.metode,''))) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND k.status = 'completed')
                               OR
                               (LOWER(TRIM(COALESCE(k.metode,''))) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND k.status IN ('approved','completed'))
                           )
                           ORDER BY k.created_at DESC";
            if (!($stmt_keluar = $connect->prepare($sql_keluar))) throw new Exception('Gagal prepare tabungan_keluar: '.$connect->error);
            $stmt_keluar->bind_param('siiisss', $jenis_filter_name, $id_pengguna, $jenis_id_filter, $jenis_id_filter, $jenis_filter_name, $jenis_filter_key, $jenis_filter_regex);
        } else {
            $days = intval($periode);
            if ($days <= 0) $days = 30;
            // PERUBAHAN: tambah k.keterangan di SELECT
            $sql_keluar = "SELECT
                             DATE_FORMAT(k.created_at, '%Y-%m-%d') AS tanggal,
                             COALESCE(jt.$jenisNameCol, ?) AS jenis_tabungan,
                             k.jumlah,
                             k.status,
                             k.metode,
                             COALESCE(k.keterangan, '') AS keterangan
                           FROM tabungan_keluar k
                           LEFT JOIN jenis_tabungan jt ON jt.id = k.id_jenis_tabungan
                           WHERE k.id_pengguna = ?
                           AND (
                               (? > 0 AND k.id_jenis_tabungan = ?)
                               OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) = LOWER(TRIM(?))
                               OR REPLACE(LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))), 'tabungan', '') = ?
                               OR LOWER(TRIM(COALESCE(jt.$jenisNameCol, ''))) REGEXP ?
                           )
                           AND (
                               (LOWER(TRIM(COALESCE(k.metode,''))) IN ('tunai_kantor','tunai kantor','tunai-kantor') AND k.status = 'completed')
                               OR
                               (LOWER(TRIM(COALESCE(k.metode,''))) NOT IN ('tunai_kantor','tunai kantor','tunai-kantor') AND k.status IN ('approved','completed'))
                           )
                           AND k.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                           ORDER BY k.created_at DESC";
            if (!($stmt_keluar = $connect->prepare($sql_keluar))) throw new Exception('Gagal prepare tabungan_keluar: '.$connect->error);
            $stmt_keluar->bind_param('siiisssi', $jenis_filter_name, $id_pengguna, $jenis_id_filter, $jenis_id_filter, $jenis_filter_name, $jenis_filter_key, $jenis_filter_regex, $days);
        }
        if (!$stmt_keluar->execute()) throw new Exception('Gagal execute tabungan_keluar: '.$stmt_keluar->error);
        $res_keluar = $stmt_keluar->get_result();
        $count_keluar = 0;
        while ($r = $res_keluar->fetch_assoc()) {
            // PERUBAHAN: tambah metode dan keterangan di array item
            $item = [
                'tanggal' => $r['tanggal'] ?? '',
                'jenis_tabungan' => $r['jenis_tabungan'] ?? '',
                'nama_jenis_tabungan' => $r['jenis_tabungan'] ?? '',
                'jumlah' => intval($r['jumlah']),
                'status' => $r['status'] ?? 'unknown',
                'tipe' => 'keluar',
                'sumber' => 'tabungan_keluar',
                'metode' => $r['metode'] ?? '',
                'keterangan' => $r['keterangan'] ?? '',
            ];
            $data[] = $item;
            $count_keluar++;
        }
        $stmt_keluar->close();
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 3 (tabungan_keluar): Fetched {$count_keluar} rows. Total data now: ".count($data)."\n", FILE_APPEND);
    } catch (Exception $e) {
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 3 ERROR (tabungan_keluar): ". $e->getMessage()."\n", FILE_APPEND);
    }
    
    // =========================================================================
    // STEP 4: Sort combined data by tanggal DESC
    // =========================================================================
    if (count($data) > 1) {
        usort($data, function($a, $b) {
            $dateA = strtotime($a['tanggal'] ?? '');
            $dateB = strtotime($b['tanggal'] ?? '');
            return $dateB - $dateA;
        });
        @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] STEP 4: Sorted ".count($data)." combined records by tanggal DESC\n", FILE_APPEND);
    }
    
    // =========================================================================
    // RESPONSE
    // =========================================================================
    echo json_encode(["success"=>true, "data"=>$data, "meta" => ["total" => count($data)]]);
    @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] SUCCESS: Returned ".count($data)." records\n", FILE_APPEND);
    exit();
} catch (Exception $e) {
    @file_put_contents(__DIR__.'/api_debug.log', date('c')." [get_riwayat_tabungan] FATAL ERROR: ". $e->getMessage()."\n", FILE_APPEND);
    echo json_encode(["success"=>false,"message"=>"Internal server error"]);
    exit();
}