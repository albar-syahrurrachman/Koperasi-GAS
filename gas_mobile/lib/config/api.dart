import 'package:flutter_dotenv/flutter_dotenv.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter/foundation.dart';

class Api {
  // =====================================================================
  // BASE URL CONFIGURATION
  // =====================================================================
  // URL production Hostinger — dipakai sebagai default jika .env tidak terbaca
  static const String _defaultUrl =
      'https://koperasi.coglinetech.com/gas_web/flutter_api';

  // Override manual (untuk testing)
  static String? _override;
  static const String overrideAuto     = 'auto';
  static const String overrideLan      = 'lan';
  static const String overrideEmulator = 'emulator';

  static Future<void> init() async {}

  static Future<void> setOverride(String? value) async {
    _override = value;
  }

  static Future<String?> getOverride() async {
    return _override;
  }

  // Resolve base URL — coba baca dari .env, fallback ke production URL
  // TIDAK pakai late final agar selalu fresh setiap akses
  static String _resolveBaseUrl() {
    // Coba baca dari .env
    try {
      final envUrl = dotenv.env['API_BASE_URL'];
      if (envUrl != null && envUrl.trim().isNotEmpty) {
        final resolved = _sanitizeBaseUrl(envUrl);
        if (kDebugMode) print('🌍 Base URL from .env: $resolved');
        return resolved;
      }
    } catch (_) {}

    // Fallback ke URL production Hostinger
    if (kDebugMode) print('🌍 Using production URL: $_defaultUrl');
    return _defaultUrl;
  }

  static String _sanitizeBaseUrl(String url) {
    var sanitized = url.trim();
    while (sanitized.endsWith('/')) {
      sanitized = sanitized.substring(0, sanitized.length - 1);
    }
    return sanitized;
  }

  // ✅ FIXED: Hapus 'late final' — pakai getter biasa agar selalu resolve fresh
  static String get baseUrl => _resolveBaseUrl();

  static String _endpoint(String file) => '${baseUrl}/$file';

  static String _apiPath(String file) {
    var root = baseUrl;
    if (root.endsWith('/flutter_api')) root = root.replaceAll('/flutter_api', '');
    while (root.endsWith('/')) root = root.substring(0, root.length - 1);
    return '$root/api/$file';
  }

  // ── Endpoints ────────────────────────────────────────────────────────────────

  // Pinjaman
  static const String pinjamanEligibility = '{baseUrl}/pinjaman_eligibility.php';
  static String get pinjamanKreditSubmit => _apiPath('pinjaman_kredit/submit.php');

  // Auth
  static String get login              => _endpoint('login.php');
  static String get register           => _endpoint('register_tahap1.php');
  static String get registerTahap1     => _endpoint('register_tahap1.php');
  static String get registerTahap2     => _endpoint('register_tahap2.php');
  static String get getFotoVerifikasi  => _endpoint('get_foto_verifikasi.php');
  static String get aktivasiAkun       => _endpoint('aktivasi_akun.php');
  static String get setPin             => _endpoint('set_pin.php');
  static String get forgotPassword     => _endpoint('forgot_password.php');
  static String get verifyOtpReset     => _endpoint('verify_otp_reset.php');
  static String get resetPassword      => _endpoint('reset_password.php');
  static String get resetPin           => _endpoint('reset_pin.php');
  static String get changePassword     => _endpoint('change_password.php');
  static String get changePin          => _endpoint('change_pin.php');

  // User
  static String get getUsers           => _endpoint('get_users.php');
  static String get addUser            => _endpoint('add_user.php');
  static String get deleteUser         => _endpoint('delete_user.php');
  static String get updateUser         => _endpoint('update_user.php');
  static String get updateBiodata      => _endpoint('update_biodata.php');
  static String get updateFoto         => _endpoint('update_foto.php');
  static String get uploadFoto         => _endpoint('upload_foto.php');
  static String get getProfilLengkap   => _endpoint('get_profil.php');
  static String get checkPin           => _endpoint('check_pin.php');

  // Upload foto profil
  static String get updateFotoProfil   => _endpoint('update_foto_profil.php');

  // Saldo
  static String get getSaldo           => _endpoint('get_saldo.php');

  // Payment
  static String get payPaymentRequest  => _endpoint('pay_payment_request.php');

  // Tabungan
  static String get getTabungan        => _endpoint('get_tabungan.php');
  static String get getTabungan2       => _endpoint('get_tabungan2.php');
  static String get getTabungan5       => _endpoint('get_tabungan5.php');
  static String get getTabunganToday   => _endpoint('get_tabungantoday.php');
  static String get searchTabungan     => _endpoint('search_tabungan.php');
  static String get getStabungan       => _endpoint('get_stabungan.php');

  // Summary
  static String get getJumlahTabunganAll    => _endpoint('get_jumlahtabunganall.php');
  static String get getJumlahTabunganBulan  => _endpoint('get_jumlahtabunganbulan.php');
  static String get getJumlahTabunganMinggu => _endpoint('get_jumlahtabunganminggu.php');
  static String get getJumlahTabunganToday  => _endpoint('get_jumlahtabungantoday.php');
  static String get getSummaryByJenis       => _endpoint('get_summary_by_jenis.php');
  static String get getHistoryByJenis       => _endpoint('get_history_by_jenis.php');

  // Tabungan detail
  static String get getSaldoTabungan    => _endpoint('get_saldo_tabungan.php');
  static String get getRincianTabungan  => _endpoint('get_rincian_tabungan.php');
  static String get getRiwayatTabungan  => _endpoint('get_riwayat_tabungan.php');
  static String get getTotalTabungan    => _endpoint('get_total_tabungan.php');
  static String get cairkanTabungan     => _endpoint('cairkan_tabungan.php');
  static String get getRiwayatTransaksi => _endpoint('get_riwayat_transaksi.php');

  // Transaksi
  static String get addSetoran         => _endpoint('add_setoran.php');
  static String get getSetoran         => _endpoint('get_setoran.php');
  static String get addPenarikan       => _endpoint('add_penarikan.php');
  static String get getPenarikan       => _endpoint('get_penarikan.php');
  static String get approvePenarikan   => _endpoint('approve_penarikan.php');
  static String get addTransfer        => _endpoint('add_transfer.php');
  static String get getTransfer        => _endpoint('get_transfer.php');
  static String get inspectUser        => _endpoint('inspect_user.php');
  static String get submitTransaction  => _endpoint('submit_transaction.php');

  // Notifikasi
  static String get getNotifications      => _endpoint('get_notifications.php');
  static String get updateNotifikasiRead  => _endpoint('update_notifikasi_read.php');

  // Transfer helpers
  static String get getFrequentRecipients => _endpoint('frequent_recipients.php');
  static String get findContacts          => _endpoint('find_contacts.php');

  // Assets
  static String get assetsUrl {
    final base = baseUrl.replaceAll('/flutter_api', '/assets');
    return _sanitizeBaseUrl(base);
  }

  // Health check
  static String get ping => _endpoint('ping.php');
}