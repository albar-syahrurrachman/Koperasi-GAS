import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tabungan/services/notification_service.dart';
import 'dart:convert';
import 'package:intl/intl.dart';
import 'package:get/get.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/config/api.dart';
import 'package:http/http.dart' as http;
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/page/transaction_detail_page.dart';
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class RiwayatTransaksiPage extends StatefulWidget {
  const RiwayatTransaksiPage({Key? key}) : super(key: key);

  @override
  State<RiwayatTransaksiPage> createState() => _RiwayatTransaksiPageState();
}

class _RiwayatTransaksiPageState extends State<RiwayatTransaksiPage> {
  List<Map<String, dynamic>> items = [];
  bool loading = true;
  int _activeLoads = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    super.dispose();
  }

  void _applyJenisTransaksiPresentation(Map<String, dynamic> item) {
    final jenisTrans = (item['jenis_transaksi'] ?? '')
        .toString()
        .toLowerCase()
        .trim();
    final jenisPinjaman = (item['jenis_pinjaman'] ?? '')
        .toString()
        .toLowerCase()
        .trim();

    if (jenisTrans.isEmpty) return;

    if (jenisTrans == 'setoran') {
      final jenisSimpanan = (item['jenis_tabungan'] ?? '').toString().toLowerCase();
      if (jenisSimpanan.contains('pokok')) {
        item['type'] = 'topup';
        item['title'] = 'Pembayaran Simpanan';
      } else if (jenisSimpanan.contains('wajib')) {
        item['type'] = 'topup';
        item['title'] = 'Pembayaran Simpanan';
      } else {
        final ket = (item['keterangan'] ?? '').toString().toLowerCase();
        if (ket.contains('transfer dari')) {
          item['type'] = 'transfer_masuk';
          item['title'] = 'Terima Uang';
        } else {
          item['type'] = 'topup';
          item['title'] = 'Setoran Tabungan';
        }
      }
      return;
    }

    if (jenisTrans == 'transfer_keluar') {
      item['type'] = 'transfer';
      item['title'] = 'Kirim Uang';
      return;
    }

    if (jenisTrans == 'transfer_masuk') {
      item['type'] = 'transfer_masuk';
      item['title'] = 'Terima Uang';
      return;
    }

    if (jenisTrans == 'penarikan' ||
        jenisTrans == 'withdrawal_approved' ||
        jenisTrans == 'withdrawal_rejected') {
      item['type'] = 'penarikan';
      item['title'] = 'Pencairan Tabungan';
      return;
    }

    if (jenisTrans.startsWith('pembayaran_pinjaman')) {
      item['type'] = 'pembayaran_pinjaman';
      item['title'] = jenisTrans.contains('kredit')
          ? 'Pembayaran Pinjaman Kredit'
          : 'Pembayaran Pinjaman';
      return;
    }

    if (jenisTrans == 'simpanan_pokok') {
      item['type'] = 'simpanan_pokok';
      item['title'] = 'Simpanan Pokok';
      return;
    }

    if (jenisTrans == 'simpanan_wajib') {
      item['type'] = 'simpanan_wajib';
      item['title'] = 'Simpanan Wajib';
      return;
    }

    final isPinjamanKredit =
        jenisTrans == 'pinjaman_kredit' ||
        jenisTrans == 'pinjaman_kredit_approved' ||
        (jenisTrans == 'pinjaman' && jenisPinjaman == 'kredit');
    if (isPinjamanKredit) {
      item['type'] = 'pinjaman_kredit';
      item['title'] = 'Pinjaman Kredit';
      return;
    }

    final isPinjamanBiasa =
        jenisTrans == 'pinjaman' ||
        jenisTrans == 'pinjaman_biasa' ||
        jenisTrans == 'pinjaman_approved' ||
        (jenisTrans == 'pinjaman' && jenisPinjaman == 'biasa');
    if (isPinjamanBiasa) {
      item['type'] = 'pinjaman_biasa';
      item['title'] = 'Pinjaman Biasa';
      return;
    }

    item['type'] = 'lainnya';
    item['title'] = jenisTrans;
  }

  String _normalizeNotificationType(String notificationType) {
    final normalized = notificationType.toLowerCase().trim();
    if (normalized == 'topup') return 'topup';
    if (normalized == 'transaksi' || normalized == 'transfer_keluar') {
      return 'transfer';
    }
    if (normalized == 'transfer_masuk') return 'transfer_masuk';
    if (normalized == 'withdrawal_approved' ||
        normalized == 'withdrawal_rejected') {
      return 'penarikan';
    }
    if (normalized == 'pinjaman_kredit') return 'pinjaman_kredit';
    if (normalized == 'pinjaman') return 'pinjaman_biasa';
    return normalized;
  }

  // FIXED: Icon untuk Kirim Uang dan Terima Uang diganti agar selaras
  IconData _getTransactionIcon(String type) {
    switch (type.toLowerCase().trim()) {
      case 'transfer_masuk':
        return Icons.south_west;      // Terima Uang — panah masuk (kiri bawah)
      case 'transfer':
      case 'transfer_keluar':
        return Icons.north_east;      // Kirim Uang — panah keluar (kanan atas)
      case 'penarikan':
      case 'withdrawal_approved':
      case 'withdrawal_rejected':
        return Icons.arrow_downward;
      case 'topup':
      case 'setoran':
        return Icons.arrow_upward;
      case 'pinjaman_biasa':
        return Icons.account_balance;
      case 'pinjaman_kredit':
        return Icons.credit_card;
      case 'pembayaran_pinjaman':
        return Icons.receipt_long;
      case 'listrik':
        return Icons.flash_on;
      case 'pulsa':
        return Icons.phone_android;
      case 'kuota':
        return Icons.cloud_download;
      default:
        return Icons.receipt;
    }
  }

  Future<void> _load() async {
    _activeLoads += 1;
    if (_activeLoads == 1) {
      loading = true;
    }
    setState(() {});
    try {
      List<Map<String, dynamic>> list = [];
      final prefs = await SharedPreferences.getInstance();

      // Keep last successful cache as fallback to prevent temporary API glitches
      // from wiping the visible transaction history.
      try {
        final cachedRaw = prefs.getString('transactions') ?? '[]';
        final cached = (jsonDecode(cachedRaw) as List)
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        list = cached;
      } catch (_) {}

      // Get user ID from controller
      int userId = 0;
      try {
        final userCtrl = Get.find<CUser>();
        userId = int.tryParse(userCtrl.user.id ?? '0') ?? 0;
      } catch (_) {}
      if (userId <= 0) {
        try {
          final localUser = await EventPref.getUser();
          userId = int.tryParse(localUser?.id ?? '0') ?? 0;
        } catch (_) {}
      }

      // Helper function to create a dedup key based on ID or full timestamp
      // Prefer database ID if available (from API), fallback to id_mulai_nabung or timestamp
      String _makeDedupKey(Map<String, dynamic> item) {
        try {
          // PRIORITY 1: If item has id_transaksi (from API), use that as PRIMARY key
          if (item.containsKey('id_transaksi') &&
              item['id_transaksi'] != null &&
              item['id_transaksi'].toString().isNotEmpty) {
            return 'txn:${item['id_transaksi'].toString()}';
          }

          // PRIORITY 2: If item has id_mulai_nabung (from local or API), use that
          // This links local pending transactions to their approved counterparts
          if (item.containsKey('id_mulai_nabung') &&
              item['id_mulai_nabung'] != null &&
              item['id_mulai_nabung'].toString().isNotEmpty) {
            return 'mulai:${item['id_mulai_nabung'].toString()}';
          }

          // PRIORITY 3: If item has plain id (from API or local), use that
          if (item.containsKey('id') &&
              item['id'] != null &&
              item['id'].toString().isNotEmpty) {
            return 'id:${item['id'].toString()}';
          }

          // FALLBACK: Use full timestamp + type + amount for local transactions without IDs
          String tsStr = '';
          if (item.containsKey('created_at')) {
            tsStr = item['created_at'].toString();
          } else if (item.containsKey('tanggal')) {
            tsStr = item['tanggal'].toString();
          } else if (item.containsKey('updated_at')) {
            tsStr = item['updated_at'].toString();
          }

          if (tsStr.isEmpty) {
            return '';
          }

          // Extract amount and type for additional uniqueness
          final amountVal =
              item['amount'] ?? item['jumlah'] ?? item['nominal'] ?? 0;
          final amountStr = amountVal.toString();
          String typeStr = item['type'] ?? item['jenis_transaksi'] ?? 'unknown';
          typeStr = typeStr.toString().toLowerCase();

          // Create composite key with full timestamp
          return 'ts:$tsStr|$amountStr|$typeStr';
        } catch (_) {
          return '';
        }
      }

      // STEP 1: Fetch fresh data from API get_riwayat_transaksi.php (approved/completed transactions)
      final Set<String> seenDedupKeys =
          {}; // Track dedup keys to avoid duplicates
      bool apiFetchSuccess = false;
      final List<Map<String, dynamic>> apiList = [];

      if (userId > 0) {
        try {
          final resp = await http
              .post(
                Uri.parse('${Api.baseUrl}/get_riwayat_transaksi.php'),
                body: {'id_pengguna': userId.toString()},
              )
              .timeout(const Duration(seconds: 10));

          if (resp.statusCode == 200) {
            final json = jsonDecode(resp.body);
            print('[RiwayatTransaksi] API Response: ${json.toString()}');

            if (json['success'] == true && json['data'] != null) {
              apiFetchSuccess = true;
              final transactions = (json['data'] as List)
                  .cast<Map<String, dynamic>>();
              print(
                '[RiwayatTransaksi] Got ${transactions.length} transactions from API',
              );

              for (var txn in transactions) {
                final item = Map<String, dynamic>.from(txn);
                print(
                  '[RiwayatTransaksi] Processing transaction: ${item['id']} - status: ${item['status']}',
                );

                // Track dedup key - use both PRIORITY 1 AND PRIORITY 2 to catch all duplicates
                final dedupKey1 = _makeDedupKey(item);
                if (dedupKey1.isNotEmpty) {
                  seenDedupKeys.add(dedupKey1);
                }

                // ALSO add id_mulai_nabung key if it exists (to match local pending entries)
                if (item.containsKey('id_mulai_nabung') &&
                    item['id_mulai_nabung'] != null &&
                    item['id_mulai_nabung'].toString().isNotEmpty) {
                  seenDedupKeys.add(
                    'mulai:${item['id_mulai_nabung'].toString()}',
                  );
                }

                // MAP jenis_transaksi ke type presentasi yang spesifik
                if (item.containsKey('jenis_transaksi')) {
                  _applyJenisTransaksiPresentation(item);
                }

                // MAP jumlah ke amount jika belum ada
                if (!item.containsKey('amount') && item.containsKey('jumlah')) {
                  item['amount'] = item['jumlah'];
                }

                // STATUS: normalize to 'success', 'pending', 'rejected'
                if (item['status'] != null) {
                  final statusStr = item['status']
                      .toString()
                      .toLowerCase()
                      .trim();
                  if (statusStr == 'approved' ||
                      statusStr == 'disetujui' ||
                      statusStr == 'done' ||
                      statusStr == 'selesai' ||
                      statusStr == 'berhasil' ||
                      statusStr == 'sukses' ||
                      statusStr == 'success' ||
                      statusStr == 'aktif' ||
                      statusStr == 'berjalan' ||
                      statusStr == 'lunas' ||
                      statusStr == 'paid' ||
                      statusStr == 'dibayar') {
                    item['status'] = 'success';
                    item['processing'] = false;
                  } else if (statusStr == 'rejected' ||
                      statusStr == 'cancelled' ||
                      statusStr == 'dibatalkan' ||
                      statusStr == 'ditolak' ||
                      statusStr == 'tolak' ||
                      statusStr == 'gagal' ||
                      statusStr == 'failed') {
                    item['status'] = 'rejected';
                    item['processing'] = false;
                    if (item['keterangan'] == null ||
                        item['keterangan'].toString().trim().isEmpty) {
                      item['keterangan'] = 'Pengajuan Anda ditolak oleh admin.';
                    }
                    if (item['type'] == 'pembayaran_pinjaman') {
                      item['title'] = 'Pembayaran Pinjaman';
                    }
                  } else if (statusStr == 'pending' ||
                      statusStr == 'proses' ||
                      statusStr == 'menunggu' ||
                      statusStr == 'menunggu_admin' ||
                      statusStr == 'menunggu_penyerahan') {
                    item['status'] = 'pending';
                    item['processing'] = true;
                  } else {
                    print(
                      '[RiwayatTransaksi] Unknown status: $statusStr - treating as pending',
                    );
                    item['status'] = 'pending';
                    item['processing'] = true;
                  }
                } else {
                  item['status'] = 'pending';
                  item['processing'] = true;
                }

                apiList.add(item);
                print(
                  '[RiwayatTransaksi] Added transaction to list: ${item['id']} - final status: ${item['status']}',
                );
              }
            }
          } else {
            print(
              '[RiwayatTransaksi] API error: HTTP ${resp.statusCode} - ${resp.body}',
            );
          }
        } catch (e) {
          print('[RiwayatTransaksi] API error: $e');
        }
      }

      if (apiFetchSuccess) {
        list = apiList;
      } else {
        for (final item in list) {
          final key = _makeDedupKey(item);
          if (key.isNotEmpty) {
            seenDedupKeys.add(key);
          }
        }
      }

      List<dynamic> cachedNotifications = const [];
      try {
        final notifRaw = prefs.getString('notifications') ?? '[]';
        final List<dynamic> notifList = jsonDecode(notifRaw);
        cachedNotifications = notifList;
        for (final n in notifList) {
          try {
            if (n == null || n is! Map) continue;
            final title = (n['title'] ?? '').toString().toLowerCase();
            final ttype = (n['type'] ?? '').toString().toLowerCase();

            final isFinalNotif =
                title.contains('disetujui') ||
                title.contains('diterima') ||
                title.contains('ditolak') ||
                title.contains('berhasil') ||
                title.contains('gagal');
            if (!isFinalNotif) continue;

            if (!(ttype == 'topup' ||
                ttype == 'transaksi' ||
                ttype == 'transfer_masuk' ||
                ttype == 'pinjaman' ||
                ttype == 'pinjaman_kredit' ||
                ttype == 'withdrawal_approved' ||
                ttype == 'withdrawal_rejected'))
              continue;

            if (ttype == 'cicilan_paid') {
              continue;
            }

            final data = (n['data'] is Map)
                ? Map<String, dynamic>.from(n['data'])
                : <String, dynamic>{};
            final createdAt =
                n['created_at'] ?? DateTime.now().toIso8601String();
            final status =
                (title.contains('ditolak') || title.contains('gagal'))
                ? 'rejected'
                : 'success';

            final amountVal =
                data['amount'] ??
                data['jumlah'] ??
                data['nominal'] ??
                data['amount_raw'];

            final appId = _extractTrailingNumericId(
              data['application_id'] ?? data['id'] ?? data['id_pinjaman'],
            );

            String keterangan = (n['message'] ?? '').toString();
            String normalizedTitle = (n['title'] ?? '').toString();
            String jenisTransaksi = '';
            String? syntheticIdTransaksi;

            if (ttype == 'pinjaman_kredit') {
              jenisTransaksi = 'pinjaman_kredit';
              normalizedTitle = 'Pinjaman Kredit';
              if (appId != null && appId > 0) {
                syntheticIdTransaksi = 'pinjaman_kredit_$appId';
                if (!keterangan.toLowerCase().contains(
                  '[pinjaman_kredit_id:',
                )) {
                  keterangan = '$keterangan [PINJAMAN_KREDIT_ID:$appId]';
                }
              }
            } else if (ttype == 'pinjaman') {
              jenisTransaksi = 'pinjaman_biasa';
              normalizedTitle = 'Pinjaman Biasa';
              if (appId != null && appId > 0) {
                syntheticIdTransaksi = 'pinjaman_biasa_$appId';
                if (!keterangan.toLowerCase().contains('[pinjaman_biasa_id:')) {
                  keterangan = '$keterangan [PINJAMAN_BIASA_ID:$appId]';
                }
              }
            }

            final entry = <String, dynamic>{
              'id_transaksi':
                  data['id_transaksi'] ?? data['id'] ?? syntheticIdTransaksi,
              'id_mulai_nabung': data['mulai_id'] ?? data['id_mulai_nabung'],
              'title': normalizedTitle,
              if (jenisTransaksi.isNotEmpty) 'jenis_transaksi': jenisTransaksi,
              'type': _normalizeNotificationType(ttype),
              'amount': amountVal,
              'jumlah': amountVal,
              'created_at': createdAt,
              'status': status,
              'keterangan': keterangan,
              'data': data,
            };

            final dedupKey = _makeDedupKey(entry);
            if (dedupKey.isNotEmpty && !seenDedupKeys.contains(dedupKey)) {
              list.add(entry);
              seenDedupKeys.add(dedupKey);
            }
          } catch (_) {}
        }
      } catch (_) {}

      _applyAdminActionTimeForSetoranRiwayat(list, cachedNotifications);

      // STEP 3: Final dedup guard
      final Set<String> finalSeenKeys = <String>{};
      final List<Map<String, dynamic>> dedupedList = <Map<String, dynamic>>[];
      for (final item in list) {
        final Map<String, dynamic> safeItem = Map<String, dynamic>.from(item);

        String dedupKey = '';
        final jenisTrans =
            (safeItem['jenis_transaksi'] ?? safeItem['type'] ?? '')
                .toString()
                .toLowerCase()
                .trim();
        final title = (safeItem['title'] ?? '').toString().toLowerCase().trim();
        final keterangan = (safeItem['keterangan'] ?? '').toString();
        final keteranganLower = keterangan.toLowerCase();
        final isPembayaranPinjamanTx =
            jenisTrans.startsWith('pembayaran_pinjaman') ||
            title.contains('pembayaran pinjaman') ||
            keteranganLower.contains('[pembayaran_pinjaman]');
        final isPinjamanTx =
            jenisTrans.contains('pinjaman') || title.contains('pinjaman');

        if (isPembayaranPinjamanTx) {
          final cicilanMarker = _extractCicilanMarker(keterangan);
          if (cicilanMarker.isNotEmpty) {
            final txId = safeItem['id_transaksi']?.toString().trim() ?? '';
            dedupKey = txId.isNotEmpty
                ? 'cicilan:$cicilanMarker:$txId'
                : 'cicilan:$cicilanMarker';
          }
        }

        if (dedupKey.isEmpty && isPinjamanTx && !isPembayaranPinjamanTx) {
          final marker = _extractPinjamanMarker(keterangan);
          if (marker.isNotEmpty) {
            dedupKey = 'loan:$marker';
          } else {
            final createdAt =
                (safeItem['created_at'] ?? safeItem['tanggal'] ?? '')
                    .toString()
                    .trim();
            final jumlah =
                (safeItem['jumlah'] ??
                        safeItem['amount'] ??
                        safeItem['nominal'] ??
                        '')
                    .toString()
                    .trim();
            final status = (safeItem['status'] ?? '').toString().toLowerCase();
            final tenor = (safeItem['tenor'] ?? '').toString().trim();
            dedupKey =
                'loan-fallback:$createdAt|$jumlah|$status|$tenor|$jenisTrans';
          }
        }

        final idTransaksi = safeItem['id_transaksi']?.toString().trim() ?? '';
        final id = safeItem['id']?.toString().trim() ?? '';
        final noTransaksi = safeItem['no_transaksi']?.toString().trim() ?? '';

        if (dedupKey.isEmpty && idTransaksi.isNotEmpty) {
          dedupKey = 'txn:$idTransaksi';
        } else if (dedupKey.isEmpty && id.isNotEmpty) {
          dedupKey = 'id:$id';
        } else if (dedupKey.isEmpty && noTransaksi.isNotEmpty) {
          dedupKey = 'no:$noTransaksi';
        } else if (dedupKey.isEmpty) {
          final createdAt =
              (safeItem['created_at'] ?? safeItem['tanggal'] ?? '').toString();
          final jenis = (safeItem['jenis_transaksi'] ?? safeItem['type'] ?? '')
              .toString();
          final jumlah =
              (safeItem['jumlah'] ??
                      safeItem['amount'] ??
                      safeItem['nominal'] ??
                      '')
                  .toString();
          final status = (safeItem['status'] ?? '').toString();
          dedupKey = 'fallback:$createdAt|$jenis|$jumlah|$status';
        }

        if (dedupKey.isEmpty || finalSeenKeys.contains(dedupKey)) {
          continue;
        }
        finalSeenKeys.add(dedupKey);
        dedupedList.add(safeItem);
      }
      list = dedupedList;

      list = list.where((item) {
        final title = (item['title'] ?? '').toString().toLowerCase().trim();
        if (title.isEmpty) return true;
        if (title == 'pengajuan pinjaman disetujui') return false;
        if (title == 'pengajuan pinjaman kredit disetujui') return false;
        return true;
      }).toList();

      list = _removeAnomalousGenericPinjamanRows(list);
      list = NotifikasiHelper.sortNotificationsNewestFirst(list);

      items = list;
      loading = false;

      await _saveAll(list);
      setState(() {});

      try {
        final args = Get.arguments;
        if (args != null && args is Map && args['open_id'] != null) {
          final openId = args['open_id'];
          final idx = items.indexWhere(
            (e) => e['id'] == openId || e['id'].toString() == openId.toString(),
          );
          if (idx != -1) {
            final it = Map<String, dynamic>.from(items[idx]);
            WidgetsBinding.instance.addPostFrameCallback((_) {
              _showDetail(it);
            });
          }
        }
      } catch (_) {}

      await _checkPendingTopups();
    } finally {
      _activeLoads -= 1;
      if (_activeLoads < 0) {
        _activeLoads = 0;
      }
      if (_activeLoads == 0) {
        loading = false;
      }
      if (mounted) {
        setState(() {});
      }
    }
  }

  String _extractPinjamanMarker(String text) {
    if (text.isEmpty) return '';
    final biasa = RegExp(
      r'\[PINJAMAN_BIASA_ID:(\d+)\]',
      caseSensitive: false,
    ).firstMatch(text);
    if (biasa != null) {
      return 'biasa:${biasa.group(1)}';
    }
    final kredit = RegExp(
      r'\[PINJAMAN_KREDIT_ID:(\d+)\]',
      caseSensitive: false,
    ).firstMatch(text);
    if (kredit != null) {
      return 'kredit:${kredit.group(1)}';
    }
    return '';
  }

  String _extractCicilanMarker(String text) {
    if (text.isEmpty) return '';

    final cicilan = RegExp(
      r'\[CICILAN_ID:(\d+)\]',
      caseSensitive: false,
    ).firstMatch(text);
    if (cicilan != null) {
      return cicilan.group(1) ?? '';
    }

    final cashRequested = RegExp(
      r'\[CASH_REQUESTED\s+cicilan\s+(\d+)\]',
      caseSensitive: false,
    ).firstMatch(text);
    if (cashRequested != null) {
      return cashRequested.group(1) ?? '';
    }

    return '';
  }

  String _normalizeFinalStatus(dynamic statusValue) {
    final status = (statusValue ?? '').toString().toLowerCase().trim();
    if (status.isEmpty) return '';

    if (status == 'success' ||
        status == 'approved' ||
        status == 'disetujui' ||
        status == 'done' ||
        status == 'selesai' ||
        status == 'berhasil' ||
        status == 'sukses' ||
        status == 'aktif' ||
        status == 'berjalan' ||
        status == 'lunas' ||
        status == 'paid' ||
        status == 'dibayar') {
      return 'success';
    }

    if (status == 'rejected' ||
        status == 'cancelled' ||
        status == 'dibatalkan' ||
        status == 'ditolak' ||
        status == 'tolak' ||
        status == 'gagal' ||
        status == 'failed') {
      return 'rejected';
    }

    return '';
  }

  String _toSecondBucket(dynamic rawDate) {
    final raw = (rawDate ?? '').toString().trim();
    if (raw.isEmpty) return '';

    try {
      final dt = DateTime.parse(raw).toLocal();
      return DateFormat('yyyy-MM-dd HH:mm:ss').format(dt);
    } catch (_) {
      if (raw.length >= 19) return raw.substring(0, 19);
      return raw;
    }
  }

  double _toAmountValue(Map<String, dynamic> item) {
    final value =
        item['jumlah'] ?? item['amount'] ?? item['nominal'] ?? item['price'];
    if (value is num) return value.toDouble();

    final raw = (value ?? '').toString().trim();
    if (raw.isEmpty) return 0;

    final digitsOnly = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (digitsOnly.isEmpty) return 0;

    return double.tryParse(digitsOnly) ?? 0;
  }

  String _extractRejectionReason(String text) {
    if (text.isEmpty) return '';
    final m = RegExp(
      r'Alasan\s*:\s*([^\[\n\r]+)',
      caseSensitive: false,
    ).firstMatch(text);
    if (m == null) return '';
    return (m.group(1) ?? '').trim();
  }

  String _buildBulkCashKeterangan({
    required String status,
    required int count,
    required int totalAmount,
    required String rejectionReason,
  }) {
    final amountFormatted =
        'Rp ${NumberFormat('#,##0', 'id_ID').format(totalAmount)}';
    if (status == 'rejected') {
      var msg =
          'Pembayaran $count cicilan pinjaman sebesar $amountFormatted dengan metode Cash (Bayar di kantor) ditolak oleh admin.';
      if (rejectionReason.isNotEmpty) {
        msg += ' Alasan: $rejectionReason';
      }
      return msg;
    }
    return 'Pembayaran $count cicilan pinjaman sebesar $amountFormatted dengan metode Cash (Bayar di kantor) telah disetujui oleh admin.';
  }

  List<Map<String, dynamic>> _collapseBulkCashLoanPayments(
    List<Map<String, dynamic>> source,
  ) {
    final groupedRows = <String, List<Map<String, dynamic>>>{};
    final groupedCicilanIds = <String, Set<String>>{};
    final groupedTotals = <String, double>{};
    final groupedReasons = <String, String>{};
    final passthrough = <Map<String, dynamic>>[];

    for (final raw in source) {
      final item = Map<String, dynamic>.from(raw);
      if (!_isLoanPaymentTransaction(item)) {
        passthrough.add(item);
        continue;
      }

      final finalStatus = _normalizeFinalStatus(item['status']);
      if (finalStatus.isEmpty) {
        passthrough.add(item);
        continue;
      }

      final keterangan = (item['keterangan'] ?? '').toString();
      final keteranganLower = keterangan.toLowerCase();
      final cicilanId = _extractCicilanMarker(keterangan);
      final hasCashMarker =
          cicilanId.isNotEmpty || keteranganLower.contains('[cash_requested');
      if (!hasCashMarker) {
        passthrough.add(item);
        continue;
      }

      final createdAt =
          item['created_at'] ?? item['tanggal'] ?? item['updated_at'] ?? '';
      final bucket = _toSecondBucket(createdAt);
      final loanMarker = _extractPinjamanMarker(keterangan);
      final jenis = (item['jenis_transaksi'] ?? item['type'] ?? '')
          .toString()
          .toLowerCase()
          .trim();
      final groupKey = '$finalStatus|$bucket|$loanMarker|$jenis';

      groupedRows.putIfAbsent(groupKey, () => <Map<String, dynamic>>[]);
      groupedRows[groupKey]!.add(item);

      groupedCicilanIds.putIfAbsent(groupKey, () => <String>{});
      if (cicilanId.isNotEmpty) {
        groupedCicilanIds[groupKey]!.add(cicilanId);
      }

      groupedTotals[groupKey] =
          (groupedTotals[groupKey] ?? 0) + _toAmountValue(item);

      final reason = _extractRejectionReason(keterangan);
      if (reason.isNotEmpty && !groupedReasons.containsKey(groupKey)) {
        groupedReasons[groupKey] = reason;
      }
    }

    final collapsed = <Map<String, dynamic>>[];
    groupedRows.forEach((groupKey, rows) {
      final cicilanIds = groupedCicilanIds[groupKey] ?? <String>{};
      final isBulk = rows.length > 1 && cicilanIds.length > 1;

      if (!isBulk) {
        collapsed.addAll(rows);
        return;
      }

      final representative = Map<String, dynamic>.from(rows.first);
      for (final row in rows) {
        final currentId =
            int.tryParse(
              (representative['id_transaksi'] ?? representative['id'] ?? '')
                  .toString(),
            ) ??
            0;
        final candidateId =
            int.tryParse((row['id_transaksi'] ?? row['id'] ?? '').toString()) ??
            0;
        if (candidateId > currentId) {
          representative
            ..['id'] = row['id']
            ..['id_transaksi'] = row['id_transaksi']
            ..['no_transaksi'] = row['no_transaksi']
            ..['created_at'] =
                row['created_at'] ?? representative['created_at'];
        }
      }

      final status = groupKey.split('|').first;
      final totalAmount = (groupedTotals[groupKey] ?? 0).round();
      final sortedCicilanIds = cicilanIds.toList()..sort();
      final reason = groupedReasons[groupKey] ?? '';

      representative['title'] = 'Pembayaran Pinjaman';
      representative['type'] = 'pembayaran_pinjaman';
      representative['jumlah'] = totalAmount;
      representative['amount'] = totalAmount;
      representative['nominal'] = totalAmount;
      representative['is_aggregated_bulk_cash'] = true;
      representative['keep_keterangan_verbatim'] = true;
      representative['aggregated_count'] = sortedCicilanIds.length;
      representative['cicilan_ids'] = sortedCicilanIds;
      representative['keterangan'] = _buildBulkCashKeterangan(
        status: status,
        count: sortedCicilanIds.length,
        totalAmount: totalAmount,
        rejectionReason: reason,
      );

      collapsed.add(representative);
    });

    return [...passthrough, ...collapsed];
  }

  List<Map<String, dynamic>> _removeAnomalousGenericPinjamanRows(
    List<Map<String, dynamic>> source,
  ) {
    final Set<String> specificLoanKeys = <String>{};

    String makeLoanKey(Map<String, dynamic> item) {
      final createdAt = (item['created_at'] ?? item['tanggal'] ?? '')
          .toString()
          .trim();
      final amount = (item['jumlah'] ?? item['amount'] ?? item['nominal'] ?? '')
          .toString()
          .trim();
      final status = (item['status'] ?? '').toString().toLowerCase().trim();
      return '$createdAt|$amount|$status';
    }

    for (final raw in source) {
      final item = Map<String, dynamic>.from(raw);
      final title = (item['title'] ?? '').toString().toLowerCase().trim();
      final jenis = (item['jenis_transaksi'] ?? item['type'] ?? '')
          .toString()
          .toLowerCase()
          .trim();

      final isSpecificLoan =
          title == 'pinjaman disetujui' ||
          title == 'pinjaman kredit' ||
          jenis == 'pinjaman_biasa' ||
          jenis == 'pinjaman_kredit';

      if (isSpecificLoan) {
        specificLoanKeys.add(makeLoanKey(item));
      }
    }

    final List<Map<String, dynamic>> cleaned = <Map<String, dynamic>>[];

    for (final raw in source) {
      final item = Map<String, dynamic>.from(raw);
      final title = (item['title'] ?? '').toString().toLowerCase().trim();
      final jenis = (item['jenis_transaksi'] ?? item['type'] ?? '')
          .toString()
          .toLowerCase()
          .trim();
      final keterangan = (item['keterangan'] ?? '').toString().toLowerCase();

      final isSpecificLoan =
          title == 'pinjaman disetujui' ||
          title == 'pinjaman kredit' ||
          jenis == 'pinjaman_biasa' ||
          jenis == 'pinjaman_kredit';

      if (isSpecificLoan) {
        cleaned.add(item);
        continue;
      }

      final isGenericPinjaman =
          title == 'pinjaman' || (title.isEmpty && jenis == 'pinjaman');

      if (isGenericPinjaman) {
        final looksLikePembayaranPinjaman =
            keterangan.contains('[pembayaran_pinjaman]') ||
            keterangan.contains('[cicilan_id:') ||
            keterangan.contains('pembayaran cicilan') ||
            keterangan.contains('pembayaran pinjaman');

        if (looksLikePembayaranPinjaman) {
          continue;
        }

        final key = makeLoanKey(item);
        if (specificLoanKeys.contains(key)) {
          continue;
        }
      }

      cleaned.add(item);
    }

    return cleaned;
  }

  String _createUniqueKeyForTransaction(Map<String, dynamic> item) {
    try {
      if (item.containsKey('id_transaksi') && item['id_transaksi'] != null) {
        final id = item['id_transaksi'].toString().trim();
        if (id.isNotEmpty) {
          return 'txn_${item['id_transaksi']}';
        }
      }

      if (item.containsKey('id_mulai_nabung') &&
          item['id_mulai_nabung'] != null) {
        final id = item['id_mulai_nabung'].toString().trim();
        if (id.isNotEmpty) {
          return 'mulai_${item['id_mulai_nabung']}';
        }
      }

      if (item.containsKey('id') && item['id'] != null) {
        final id = item['id'].toString().trim();
        if (id.isNotEmpty) {
          return 'id_${item['id']}';
        }
      }

      final createdAt =
          item['created_at'] ?? item['tanggal'] ?? item['updated_at'] ?? '';
      final amount = item['amount'] ?? item['jumlah'] ?? item['nominal'] ?? 0;
      final type = item['type'] ?? item['jenis_transaksi'] ?? 'unknown';

      if (createdAt.toString().isNotEmpty) {
        return 'composite_${createdAt}_${amount}_$type';
      }

      return 'item_${item.hashCode}';
    } catch (_) {
      return 'key_${DateTime.now().millisecondsSinceEpoch}_${item.hashCode}';
    }
  }

  Future<bool> _checkPendingTopups() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      int userId = 0;
      try {
        final userCtrl = Get.find<CUser>();
        userId = int.tryParse(userCtrl.user.id ?? '0') ?? 0;
      } catch (_) {}
      if (userId <= 0) {
        try {
          final localUser = await EventPref.getUser();
          userId = int.tryParse(localUser?.id ?? '0') ?? 0;
        } catch (_) {}
      }

      if (userId <= 0) return false;

      final resp = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_riwayat_transaksi.php'),
            body: {'id_pengguna': userId.toString()},
          )
          .timeout(const Duration(seconds: 10));

      if (resp.statusCode != 200) return false;

      final json = jsonDecode(resp.body);
      if (json['success'] != true || json['data'] == null) return false;

      if (kDebugMode) {
        debugPrint(
          '[_checkPendingTopups] API response received: ${json['meta']}',
        );
      }

      final transactions = (json['data'] as List).cast<Map<String, dynamic>>();

      if (kDebugMode && transactions.isNotEmpty) {
        final firstTx = transactions.first;
        debugPrint(
          '[_checkPendingTopups] First TX from API: id=${firstTx['id_transaksi']} jenis_tabungan="${firstTx['jenis_tabungan']}" jumlah=${firstTx['jumlah']}',
        );
      }
      final txns = prefs.getString('transactions');
      final list = txns != null
          ? (jsonDecode(txns) as List).cast<Map<String, dynamic>>()
          : <Map<String, dynamic>>[];

      var changed = false;

      for (final apiTxn in transactions) {
        final jenisTransaksi = (apiTxn['jenis_transaksi'] ?? '')
            .toString()
            .toLowerCase();
        if (jenisTransaksi != 'setoran') {
          continue;
        }

        final statusNow = (apiTxn['status'] ?? '').toString().toLowerCase();
        final isFinalStatus =
            statusNow == 'approved' ||
            statusNow == 'done' ||
            statusNow == 'berhasil' ||
            statusNow == 'sukses' ||
            statusNow == 'rejected' ||
            statusNow == 'ditolak' ||
            statusNow == 'tolak' ||
            statusNow == 'failed';
        if (!isFinalStatus) {
          continue;
        }

        final apiId = apiTxn['id_transaksi'] ?? apiTxn['id'];
        final apiIdMulai = apiTxn['id_mulai_nabung'];

        final existingIdx = list.indexWhere((m) {
          if (m['id_transaksi'] != null && m['id_transaksi'] == apiId)
            return true;
          if (m['id'] != null && m['id'] == apiId) return true;
          if (apiIdMulai != null &&
              m['id_mulai_nabung'] != null &&
              m['id_mulai_nabung'] == apiIdMulai)
            return true;
          return false;
        });

        if (existingIdx == -1) {
          if (kDebugMode) {
            debugPrint(
              '[_checkPendingTopups] NEW TX from API: id=${apiTxn['id_transaksi']} status=${apiTxn['status']}',
            );
          }

          final newEntry = Map<String, dynamic>.from(apiTxn);

          if (newEntry.containsKey('jenis_transaksi')) {
            _applyJenisTransaksiPresentation(newEntry);
          }

          final statusStr = (newEntry['status'] ?? '').toString().toLowerCase();
          if (statusStr == 'approved' ||
              statusStr == 'done' ||
              statusStr == 'berhasil' ||
              statusStr == 'sukses') {
            newEntry['status'] = 'success';
          } else if (statusStr == 'rejected' ||
              statusStr == 'ditolak' ||
              statusStr == 'tolak' ||
              statusStr == 'failed') {
            newEntry['status'] = 'rejected';
          }

          list.add(newEntry);
          changed = true;

          try {
            final notifType = newEntry['status'] == 'rejected'
                ? 'rejected'
                : 'approved';
            final notifTitle = newEntry['status'] == 'rejected'
              ? 'Setoran Simpanan Ditolak'
              : 'Setoran Simpanan Disetujui';

            var jenisTabs = newEntry['jenis_tabungan'];

            if (jenisTabs == null || jenisTabs.toString().isEmpty) {
              jenisTabs = 'Tabungan Sukarela';
            } else {
              jenisTabs = jenisTabs.toString().trim();
              if (jenisTabs.toLowerCase() == 'simpanan sukarela' ||
                  jenisTabs.toLowerCase() == 'tabungan reguler') {
                jenisTabs = 'Tabungan Sukarela';
              }
              if (jenisTabs.isEmpty) {
                jenisTabs = 'Tabungan Sukarela';
              }
            }

            final jumlahVal = newEntry['jumlah'] ?? newEntry['amount'] ?? 0;
            final jumlahStr = jumlahVal is String
                ? jumlahVal
                : 'Rp ${NumberFormat('#,##0', 'id_ID').format(jumlahVal)}';

            final notifMsg = newEntry['status'] == 'rejected'
                ? 'Pengajuan Setoran $jenisTabs Anda sebesar $jumlahStr ditolak, silahkan hubungi admin untuk informasi lebih lanjut.'
                : 'Pengajuan Setoran $jenisTabs Anda sebesar $jumlahStr disetujui, silahkan cek saldo di halaman Tabungan';

            await NotifikasiHelper.addLocalNotification(
              type: notifType,
              title: notifTitle,
              message: notifMsg,
              data: {
                'mulai_id': apiIdMulai?.toString(),
                'status': newEntry['status'] == 'rejected'
                    ? 'ditolak'
                    : 'berhasil',
                'amount': jumlahVal,
                'jenis_tabungan': jenisTabs,
              },
            );

            await NotifikasiHelper.initializeNotifications();
          } catch (_) {}

          if (newEntry['status'] == 'success') {
            try {
              final localUser = await EventPref.getUser();
              if (localUser != null && localUser.id != null) {
                final updated = await EventDB.getProfilLengkap(localUser.id!);
                if (updated != null) {
                  await EventPref.saveUser(updated);
                  final c = Get.find<CUser>();
                  c.setUser(updated);
                }
              }
            } catch (_) {}
          }
        }
      }

      if (changed) {
        await prefs.setString('transactions', jsonEncode(list));
      }

      return changed;
    } catch (_) {
      return false;
    }
  }

  bool _isLoanPaymentTransaction(Map<String, dynamic> tx) {
    final jenisTransaksi = (tx['jenis_transaksi'] ?? '')
        .toString()
        .toLowerCase()
        .trim();
    if (jenisTransaksi.startsWith('pembayaran_pinjaman')) return true;

    final title = (tx['title'] ?? '').toString().toLowerCase().trim();
    if (title.contains('pembayaran pinjaman')) return true;

    final keterangan = (tx['keterangan'] ?? '').toString().toLowerCase();
    if (keterangan.contains('[pembayaran_pinjaman]') ||
        keterangan.contains('pembayaran cicilan pinjaman') ||
        keterangan.contains('pembayaran pinjaman')) {
      return true;
    }

    return false;
  }

  int _calculateLoanPaymentNominal(
    dynamic nominalValue,
    Map<String, dynamic> item,
  ) {
    final baseNominal = _toIntValue(nominalValue);

    if (!_isLoanPaymentTransaction(item)) {
      return baseNominal;
    }

    final keterangan = (item['keterangan'] ?? '').toString().trim();
    if (keterangan.isEmpty) {
      return baseNominal;
    }

    final countMatch = RegExp(
      r'(\d+)\s+cicilan\s+pinjaman',
      caseSensitive: false,
    ).firstMatch(keterangan);

    final cicilanCount = int.tryParse(countMatch?.group(1) ?? '') ?? 1;

    return baseNominal * cicilanCount;
  }

  int _toIntValue(dynamic value) {
    if (value == null) return 0;
    if (value is int) return value;
    if (value is double) return value.round();
    final str = value.toString();
    final clean = str.replaceAll(RegExp(r'[^0-9-]'), '');
    return int.tryParse(clean) ?? 0;
  }

  String _formatCurrency(dynamic value) {
    try {
      final numVal = value is num ? value : num.tryParse(value.toString()) ?? 0;
      final f = NumberFormat.currency(
        locale: 'id_ID',
        symbol: 'Rp ',
        decimalDigits: 0,
      );
      return f.format(numVal);
    } catch (_) {
      return value?.toString() ?? '-';
    }
  }

  String _formatTime(dynamic v) {
    try {
      final d = _parseRiwayatDate(v);
      if (d == null) return v?.toString() ?? '-';
      return DateFormat('dd MMM yyyy HH:mm').format(d);
    } catch (_) {
      return v?.toString() ?? '-';
    }
  }

  DateTime? _parseRiwayatDate(dynamic raw) {
    final value = (raw ?? '').toString().trim();
    if (value.isEmpty) return null;

    DateTime parsed;
    try {
      parsed = DateTime.parse(value).toLocal();
    } catch (_) {
      return null;
    }

    // Some server timestamps arrive shifted +7h; normalize if it looks too far in the future.
    final now = DateTime.now();
    if (parsed.isAfter(now.add(const Duration(hours: 3)))) {
      final corrected = parsed.subtract(const Duration(hours: 7));
      if (!corrected.isAfter(now.add(const Duration(hours: 3)))) {
        parsed = corrected;
      }
    }

    return parsed;
  }

  @override
  Widget build(BuildContext context) {
    final isBusy = loading || _activeLoads > 0;

    return Scaffold(
      appBar: OrangeHeader(
        title: 'Riwayat Transaksi',
        actions: [
          IconButton(
            onPressed: isBusy ? null : _load,
            icon: isBusy
                ? SizedBox(
                  width: ResponsiveHelper.wp(context, 4.8),
                  height: ResponsiveHelper.hp(context, 2.25),
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Colors.white,
                    ),
                  )
                : const Icon(Icons.refresh, color: Colors.white),
            tooltip: 'Refresh',
          ),
        ],
      ),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : Column(
              children: [
                Expanded(
                  child: RefreshIndicator(
                    onRefresh: _load,
                    child: _buildList(),
                  ),
                ),
              ],
            ),
    );
  }

  Widget _buildList() {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    var list = items.toList();

    print(
      '[RiwayatTransaksi] _buildList: Total items in state: ${list.length}',
    );

    list = list.where((it) {
      final status = (it['status'] ?? '').toString().toLowerCase();
      final isFinal =
          status == 'success' ||
          status == 'approved' ||
          status == 'disetujui' ||
          status == 'done' ||
          status == 'selesai' ||
          status == 'berhasil' ||
          status == 'sukses' ||
          status == 'aktif' ||
          status == 'berjalan' ||
          status == 'lunas' ||
          status == 'paid' ||
          status == 'dibayar' ||
          status == 'rejected' ||
          status == 'cancelled' ||
          status == 'dibatalkan' ||
          status == 'ditolak' ||
          status == 'tolak' ||
          status == 'gagal' ||
          status == 'failed';
      if (!isFinal)
        print('[RiwayatTransaksi] Filtering out: ${it['id']} - status=$status');
      if (isFinal)
        print('[RiwayatTransaksi] Including: ${it['id']} - status=$status');
      return isFinal;
    }).toList();

    list = _collapseBulkCashLoanPayments(list);

    print('[RiwayatTransaksi] After filter: ${list.length} items');

    list.sort((a, b) {
        final dateStrA =
          a['admin_action_at'] ??
          a['updated_at'] ??
          a['created_at'] ??
          a['tanggal'] ??
          '';
      final dateStrB =
          b['admin_action_at'] ??
          b['updated_at'] ??
          b['created_at'] ??
          b['tanggal'] ??
          '';

      final parsedA = _parseRiwayatDate(dateStrA);
      final parsedB = _parseRiwayatDate(dateStrB);

      if (parsedA != null && parsedB != null) {
        final cmp = parsedB.compareTo(parsedA);
        if (cmp != 0) return cmp;
      } else {
        final cmp = dateStrB.toString().compareTo(dateStrA.toString());
        if (cmp != 0) return cmp;
      }

      final idA =
          int.tryParse((a['id_transaksi'] ?? a['id'] ?? a['id_mulai_nabung'] ?? '').toString()) ??
          0;
      final idB =
          int.tryParse((b['id_transaksi'] ?? b['id'] ?? b['id_mulai_nabung'] ?? '').toString()) ??
          0;
      return idB.compareTo(idA);
    });

    if (list.isEmpty) {
      return Center(
        child: Text('Belum ada transaksi', style: GoogleFonts.roboto()),
      );
    }

    return ListView.separated(
      padding: EdgeInsets.fromLTRB(
        ResponsiveHelper.wp(context, 3.2),
        ResponsiveHelper.wp(context, 3.2),
        ResponsiveHelper.wp(context, 3.2),
        ResponsiveHelper.wp(context, 3.2) +
            ResponsiveHelper.navigationBarHeight(context),
      ),
      itemBuilder: (context, index) {
        final it = list[index];
        final originalIndex = items.indexWhere(
          (e) => e['id'] != null ? e['id'] == it['id'] : identical(e, it),
        );

        final String uniqueKey = _createUniqueKeyForTransaction(it);

        return Dismissible(
          key: ValueKey(uniqueKey),
          direction: DismissDirection.endToStart,
          background: Container(
            color: Colors.redAccent,
            alignment: Alignment.centerRight,
            padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 5.3)),
            child: const Icon(Icons.delete, color: Colors.white),
          ),
          confirmDismiss: (direction) async {
            final confirm = await showDialog<bool>(
              context: context,
              builder: (c) => AlertDialog(
                title: const Text('Konfirmasi'),
                content: const Text('Hapus transaksi ini?'),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.of(c).pop(false),
                    child: const Text('Batal'),
                  ),
                  TextButton(
                    onPressed: () => Navigator.of(c).pop(true),
                    child: const Text('Hapus'),
                  ),
                ],
              ),
            );

            if (confirm == true) {
              final removed = items.removeAt(
                originalIndex == -1 ? index : originalIndex,
              );
              setState(() {});
              await _saveAll(items);
              NotificationHelper.showSuccess('Transaksi dihapus');
              return true;
            }
            return false;
          },
          child: Card(
            elevation: 1.5,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(8),
            ),
            margin: EdgeInsets.zero,
            child: InkWell(
              onTap: () => _showDetail(it),
              child: Container(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 3.2),
                  vertical: ResponsiveHelper.hp(context, 1.5),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    // left icon box
                    Container(
                      width: ResponsiveHelper.wp(context, 14.9),
                      height: ResponsiveHelper.hp(context, 7.0),
                      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.7)),
                      decoration: BoxDecoration(
                        color: isDark
                            ? const Color(0xFF2A1810)
                            : const Color(0xFFFFF3EB),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(
                        _getTransactionIcon((it['type'] ?? '').toString()),
                        color: const Color(0xFFFF6B2C),
                        size: ResponsiveHelper.sp(context, 28),
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 3.2)),

                    // center text
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  (it['title'] != null &&
                                          it['title']
                                              .toString()
                                              .trim()
                                              .isNotEmpty)
                                      ? it['title']
                                      : (it['type'] == 'listrik'
                                            ? 'Bayar Listrik'
                                            : it['type'] == 'pulsa'
                                            ? 'Beli Pulsa'
                                            : it['type'] == 'kuota'
                                            ? 'Beli Kuota'
                                            : it['type'] == 'topup'
                                            ? 'Setoran Simpanan'
                                            : it['type'] == 'transfer_masuk'
                                            ? 'Terima Uang'
                                            : it['type'] == 'transfer'
                                            ? 'Kirim Uang'
                                            : it['type'] == 'penarikan'
                                            ? 'Pencairan Tabungan'
                                            : it['type'] == 'pinjaman_biasa'
                                            ? 'Pinjaman Biasa'
                                            : it['type'] == 'pinjaman_kredit'
                                            ? 'Pinjaman Kredit'
                                            : it['type'] ==
                                                  'pembayaran_pinjaman'
                                            ? 'Pembayaran Pinjaman'
                                            : 'Transaksi'),
                                  style: GoogleFonts.roboto(
                                    fontWeight: FontWeight.w700,
                                    fontSize: ResponsiveHelper.sp(context, 14),
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                              Builder(
                                builder: (c) {
                                  final keterangan = (it['keterangan'] ?? '')
                                      .toString()
                                      .toLowerCase();
                                  final status = (it['status'] ?? '')
                                      .toString()
                                      .toLowerCase();
                                  final processingFlag =
                                      it['processing'] == true;

                                  final isRejected =
                                      status == 'rejected' ||
                                      status == 'ditolak' ||
                                      status == 'tolak' ||
                                      keterangan.contains('ditolak') ||
                                      keterangan.contains('gagal') ||
                                      status == 'failed' ||
                                      status == 'error';

                                  final isSuccess =
                                      status == 'success' ||
                                      status == 'done' ||
                                      status == 'approved' ||
                                      status == 'berhasil' ||
                                      status == 'sukses' ||
                                      keterangan.contains('berhasil') ||
                                      keterangan.contains('sukses');

                                  final isProcessing =
                                      !isRejected &&
                                      !isSuccess &&
                                      (status == 'pending' || processingFlag);

                                  if (isRejected) {
                                    return Icon(
                                      Icons.cancel,
                                      color: Colors.red,
                                      size: ResponsiveHelper.sp(context, 18),
                                    );
                                  } else if (isSuccess) {
                                    return Icon(
                                      Icons.check_circle,
                                      color: Colors.green,
                                      size: ResponsiveHelper.sp(context, 18),
                                    );
                                  } else if (isProcessing) {
                                    return SizedBox(
                                      width: ResponsiveHelper.wp(context, 4.8),
                                      height: ResponsiveHelper.hp(context, 2.25),
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: Colors.orange,
                                      ),
                                    );
                                  }
                                  return const SizedBox.shrink();
                                },
                              ),
                            ],
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                          Text(
                            _formatTime(
                              it['admin_action_at'] ??
                                  it['created_at'] ??
                                  it['id'],
                            ),
                            style: GoogleFonts.roboto(
                              color: isDark
                                  ? Colors.grey.shade400
                                  : Colors.grey,
                              fontSize: ResponsiveHelper.sp(context, 12),
                            ),
                          ),
                          if ((it['keterangan'] ?? '')
                              .toString()
                              .toLowerCase()
                              .contains('gagal'))
                            Padding(
                              padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.75)),
                              child: Text(
                                (it['keterangan'] ?? '').toString(),
                                style: GoogleFonts.roboto(
                                  color: isDark
                                      ? Colors.grey.shade400
                                      : Colors.grey,
                                  fontSize: ResponsiveHelper.sp(context, 12),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),

                    // right amount
                    SizedBox(
                      width: ResponsiveHelper.wp(context, 29.3),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            _formatCurrency(
                              _calculateLoanPaymentNominal(
                                it['price'] ?? it['nominal'] ?? it['amount'],
                                it,
                              ),
                            ),
                            style: GoogleFonts.roboto(
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                          IconButton(
                            padding: EdgeInsets.zero,
                            constraints: const BoxConstraints(),
                            onPressed: () => _showDetail(it),
                            icon: Icon(
                              Icons.info_outline,
                              size: ResponsiveHelper.sp(context, 18),
                              color: isDark
                                  ? Colors.grey.shade500
                                  : Colors.grey,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        );
      },
      separatorBuilder: (_, __) => SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
      itemCount: list.length,
    );
  }

  Future<void> _saveAll(List<Map<String, dynamic>> list) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('transactions', jsonEncode(list));
  }

  Future<void> _refreshMulaiNabungStatusIfNeeded(
    Map<String, dynamic> it,
  ) async {
    try {
      if ((it['type'] ?? '') != 'topup') return;
      final idMulai = it['id_mulai_nabung']?.toString();
      if (idMulai == null || idMulai.isEmpty) return;
      final resp = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_mulai_nabung.php'),
            body: {'id_mulai_nabung': idMulai},
          )
          .timeout(const Duration(seconds: 10));
      if (resp.statusCode != 200) return;
      final json = jsonDecode(resp.body);
      if (json['success'] != true) return;
      final data = json['data'] ?? {};
      final ns = (data['status'] ?? '').toString().toLowerCase();
      if (ns.isEmpty) return;

      final idx = items.indexWhere(
        (m) => m['id_mulai_nabung']?.toString() == idMulai,
      );
      if (idx == -1) return;
      final m = Map<String, dynamic>.from(items[idx]);
      m['status'] = ns;
      final finalStatuses = [
        'sukses',
        'berhasil',
        'done',
        'success',
        'failed',
        'ditolak',
        'tolak',
        'rejected',
      ];
      m['processing'] = !finalStatuses.contains(ns);
      if (data.containsKey('keterangan') &&
          (data['keterangan'] ?? '').toString().trim().isNotEmpty) {
        m['keterangan'] = data['keterangan'];
      } else if (!m['processing'] &&
          (ns == 'ditolak' || ns == 'tolak' || ns == 'rejected')) {
        m['keterangan'] =
            'Pengajuan Setoran Tabungan Sukarela Anda ditolak oleh admin. Silakan hubungi admin untuk informasi lebih lanjut.';
      }
      m['updated_at'] = data['updated_at'] ?? DateTime.now().toIso8601String();
      items[idx] = m;
      await _saveAll(items);
      setState(() {});
    } catch (_) {}
  }

  int? _extractTrailingNumericId(dynamic value) {
    if (value == null) return null;
    final raw = value.toString().trim();
    if (raw.isEmpty) return null;

    final direct = int.tryParse(raw);
    if (direct != null && direct > 0) return direct;

    final match = RegExp(r'(\d+)$').firstMatch(raw);
    if (match == null) return null;
    final parsed = int.tryParse(match.group(1)!);
    if (parsed == null || parsed <= 0) return null;
    return parsed;
  }

  Map<String, String>? _buildDetailRequestBodyFromRiwayat(
    Map<String, dynamic> tx,
  ) {
    final idCandidates = <dynamic>[
      tx['id_transaksi'],
      tx['id'],
      tx['no_transaksi'],
    ];

    final nested = tx['data'];
    if (nested is Map) {
      final nestedMap = Map<String, dynamic>.from(nested);
      idCandidates.addAll([
        nestedMap['id_transaksi'],
        nestedMap['id'],
        nestedMap['no_transaksi'],
      ]);
    }

    for (final candidate in idCandidates) {
      if (candidate == null) continue;
      final raw = candidate.toString().trim();
      if (raw.isEmpty || raw == '0') continue;

      final lower = raw.toLowerCase();
      if (lower.startsWith('pinjaman_biasa_')) {
        final pbId = _extractTrailingNumericId(raw);
        if (pbId != null && pbId > 0) {
          return {'pinjaman_biasa_id': pbId.toString()};
        }
        continue;
      }
      if (lower.startsWith('pinjaman_kredit_')) {
        final pkId = _extractTrailingNumericId(raw);
        if (pkId != null && pkId > 0) {
          return {'pinjaman_kredit_id': pkId.toString()};
        }
        continue;
      }

      final numeric = int.tryParse(raw);
      if (numeric != null && numeric > 0) {
        return {'id_transaksi': numeric.toString()};
      }

      final fromNoTransaksi = _extractTrailingNumericId(raw);
      if (fromNoTransaksi != null && fromNoTransaksi > 0) {
        return {'id_transaksi': fromNoTransaksi.toString()};
      }
    }

    final keterangan = (tx['keterangan'] ?? '').toString();
    final pbMatch = RegExp(
      r'\[PINJAMAN_BIASA_ID:(\d+)\]',
      caseSensitive: false,
    ).firstMatch(keterangan);
    if (pbMatch != null) {
      return {'pinjaman_biasa_id': pbMatch.group(1)!};
    }

    final pkMatch = RegExp(
      r'\[PINJAMAN_KREDIT_ID:(\d+)\]',
      caseSensitive: false,
    ).firstMatch(keterangan);
    if (pkMatch != null) {
      return {'pinjaman_kredit_id': pkMatch.group(1)!};
    }

    return null;
  }

  Future<Map<String, dynamic>> _prefetchDetailForOpen(
    Map<String, dynamic> original,
  ) async {
    final base = Map<String, dynamic>.from(original);
    if (!_isLoanPaymentTransaction(base)) return base;

    final keepVerbatim =
        base['keep_keterangan_verbatim'] == true ||
        base['is_aggregated_bulk_cash'] == true;
    if (keepVerbatim) {
      return base;
    }

    final requestBody = _buildDetailRequestBodyFromRiwayat(base);
    if (requestBody == null || requestBody.isEmpty) return base;

    try {
      final resp = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_detail_transaksi.php'),
            body: requestBody,
          )
          .timeout(const Duration(seconds: 10));

      if (resp.statusCode != 200) return base;
      final json = jsonDecode(resp.body);
      if (json is! Map || json['success'] != true || json['data'] is! Map) {
        return base;
      }

      final fresh = Map<String, dynamic>.from(json['data'] as Map);
      final merged = Map<String, dynamic>.from(base);
      for (final entry in fresh.entries) {
        if (entry.value == null) continue;
        final valueStr = entry.value.toString().trim();
        if (valueStr.isEmpty) continue;
        merged[entry.key] = entry.value;
      }

      for (final key in ['type', 'title', 'processing']) {
        if (base.containsKey(key) &&
            (!merged.containsKey(key) || merged[key] == null)) {
          merged[key] = base[key];
        }
      }

      return merged;
    } catch (_) {
      return base;
    }
  }

  int _parseRupiahToInt(dynamic value) {
    if (value == null) return 0;
    if (value is num) return value.round();

    final raw = value.toString();
    final digits = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return 0;
    return int.tryParse(digits) ?? 0;
  }

  int _extractNotifAmount(dynamic notifMessage) {
    final text = (notifMessage ?? '').toString();
    if (text.isEmpty) return 0;

    final m = RegExp(r'Rp\s*([0-9\.]+)', caseSensitive: false).firstMatch(text);
    if (m == null) return 0;
    return _parseRupiahToInt(m.group(1) ?? '0');
  }

  int _toEpochSeconds(dynamic raw) {
    final parsed = _parseRiwayatDate(raw);
    if (parsed == null) return 0;
    return parsed.millisecondsSinceEpoch ~/ 1000;
  }

  int? _extractMulaiId(dynamic raw) {
    if (raw == null) return null;
    final parsed = int.tryParse(raw.toString().trim());
    if (parsed == null || parsed <= 0) return null;
    return parsed;
  }

  String _normalizeSetoranFinalStatusFromNotifTitle(String title) {
    final t = title.toLowerCase();
    if (t.contains('ditolak') || t.contains('gagal')) return 'rejected';
    if (t.contains('disetujui') || t.contains('diterima') || t.contains('berhasil')) {
      return 'success';
    }
    return '';
  }

  void _applyAdminActionTimeForSetoranRiwayat(
    List<Map<String, dynamic>> txList,
    List<dynamic> notifications,
  ) {
    if (txList.isEmpty || notifications.isEmpty) return;

    final usedNotifIdx = <int>{};

    for (final tx in txList) {
      final normalizedStatus = _normalizeFinalStatusForNotif(tx);
      if (normalizedStatus.isEmpty) continue;

      final txType = (tx['type'] ?? tx['jenis_transaksi'] ?? '')
          .toString()
          .toLowerCase();
      final txTitle = (tx['title'] ?? '').toString().toLowerCase();
      final isSetoran =
          txType == 'topup' || txType == 'setoran' || txTitle.contains('setoran');
      if (!isSetoran) continue;

      final txMulaiId =
          _extractMulaiId(tx['id_mulai_nabung'] ?? tx['mulai_id'] ?? tx['application_id']);
      final txAmount = _parseRupiahToInt(
        tx['jumlah'] ?? tx['amount'] ?? tx['nominal'] ?? tx['price'],
      );
      final txEpoch = _toEpochSeconds(
        tx['created_at'] ?? tx['tanggal'] ?? tx['updated_at'],
      );

      int bestIdx = -1;
      int bestScore = -1;
      int bestDistance = 1 << 30;
      String bestCreatedAt = '';

      for (int i = notifications.length - 1; i >= 0; i--) {
        if (usedNotifIdx.contains(i)) continue;

        final raw = notifications[i];
        if (raw is! Map) continue;

        final notif = Map<String, dynamic>.from(raw);
        final title = (notif['title'] ?? '').toString().trim();
        final lowerTitle = title.toLowerCase();
        if (title.isEmpty ||
            !(lowerTitle.contains('setoran tabungan') ||
                lowerTitle.contains('setoran simpanan'))) {
          continue;
        }

        final notifStatus = _normalizeSetoranFinalStatusFromNotifTitle(title);
        if (notifStatus != normalizedStatus) continue;

        final data = notif['data'] is Map
            ? Map<String, dynamic>.from(notif['data'])
            : <String, dynamic>{};

        final notifMulaiId = _extractMulaiId(
          data['mulai_id'] ?? data['id_mulai_nabung'] ?? data['application_id'],
        );

        final notifAmountRaw =
            data['amount'] ?? data['jumlah'] ?? data['nominal'] ?? data['amount_raw'];
        final notifAmount = notifAmountRaw != null
            ? _parseRupiahToInt(notifAmountRaw)
            : _extractNotifAmount(notif['message']);

        int score = 0;

        if (txMulaiId != null && notifMulaiId != null) {
          if (txMulaiId != notifMulaiId) continue;
          score += 100;
        }

        if (txAmount > 0 && notifAmount > 0) {
          if (txAmount != notifAmount) continue;
          score += 30;
        }

        final notifCreatedAt = (notif['created_at'] ?? '').toString().trim();
        if (notifCreatedAt.isEmpty) continue;
        final notifEpoch = _toEpochSeconds(notifCreatedAt);
        final distance =
            (txEpoch > 0 && notifEpoch > 0) ? (txEpoch - notifEpoch).abs() : 0;

        if (score > bestScore || (score == bestScore && distance < bestDistance)) {
          bestScore = score;
          bestDistance = distance;
          bestIdx = i;
          bestCreatedAt = notifCreatedAt;
        }
      }

      if (bestIdx >= 0 && bestCreatedAt.isNotEmpty) {
        tx['admin_action_at'] = bestCreatedAt;
        usedNotifIdx.add(bestIdx);
      }
    }
  }

  String _normalizeFinalStatusForNotif(Map<String, dynamic> tx) {
    final status = (tx['status'] ?? '').toString().toLowerCase().trim();
    if (status == 'rejected' ||
        status == 'cancelled' ||
        status == 'dibatalkan' ||
        status == 'ditolak' ||
        status == 'tolak' ||
        status == 'gagal' ||
        status == 'failed') {
      return 'rejected';
    }

    if (status == 'success' ||
        status == 'approved' ||
        status == 'disetujui' ||
        status == 'done' ||
        status == 'selesai' ||
        status == 'berhasil' ||
        status == 'sukses' ||
        status == 'aktif' ||
        status == 'berjalan' ||
        status == 'lunas' ||
        status == 'paid' ||
        status == 'dibayar') {
      return 'success';
    }

    return '';
  }

  bool _isMatchingLoanPaymentFinalNotif({
    required String normalizedStatus,
    required String title,
  }) {
    final titleLower = title.toLowerCase();
    if (!titleLower.contains('pembayaran cicilan')) return false;

    if (normalizedStatus == 'rejected') {
      return titleLower.contains('ditolak') || titleLower.contains('gagal');
    }

    if (normalizedStatus == 'success') {
      return titleLower.contains('disetujui') ||
          titleLower.contains('berhasil');
    }

    return false;
  }

  Future<Map<String, dynamic>> _attachNotifDescriptionForDetail(
    Map<String, dynamic> original,
  ) async {
    final tx = Map<String, dynamic>.from(original);
    if (!_isLoanPaymentTransaction(tx)) return tx;

    final isAggregatedBulkCash =
        tx['is_aggregated_bulk_cash'] == true ||
        tx['keep_keterangan_verbatim'] == true;
    if (!isAggregatedBulkCash) return tx;

    final normalizedStatus = _normalizeFinalStatusForNotif(tx);
    if (normalizedStatus.isEmpty) return tx;

    try {
      final prefs = await SharedPreferences.getInstance();
      final notifRaw = prefs.getString('notifications') ?? '[]';
      final decoded = jsonDecode(notifRaw);
      if (decoded is! List) return tx;

      final txAmount = _parseRupiahToInt(
        tx['jumlah'] ?? tx['amount'] ?? tx['nominal'] ?? tx['price'],
      );
      final txEpoch = _toEpochSeconds(
        tx['created_at'] ?? tx['tanggal'] ?? tx['updated_at'],
      );

      Map<String, dynamic>? fallbackCandidate;
      int fallbackDistance = 1 << 30;

      final reversed = decoded.reversed;
      for (final raw in reversed) {
        if (raw is! Map) continue;
        final notif = Map<String, dynamic>.from(raw);
        final title = (notif['title'] ?? '').toString().trim();
        final message = (notif['message'] ?? '').toString().trim();
        if (title.isEmpty || message.isEmpty) continue;

        if (!_isMatchingLoanPaymentFinalNotif(
          normalizedStatus: normalizedStatus,
          title: title,
        )) {
          continue;
        }

        final notifAmount = _extractNotifAmount(message);
        if (txAmount > 0 && notifAmount > 0 && txAmount == notifAmount) {
          tx['keterangan'] = message;
          tx['keep_keterangan_verbatim'] = true;
          tx['keterangan_source'] = 'notification';
          return tx;
        }

        final notifEpoch = _toEpochSeconds(notif['created_at']);
        if (txEpoch > 0 && notifEpoch > 0) {
          final distance = (txEpoch - notifEpoch).abs();
          if (distance < fallbackDistance) {
            fallbackDistance = distance;
            fallbackCandidate = notif;
          }
          continue;
        }

        fallbackCandidate ??= notif;
      }

      if (fallbackCandidate != null) {
        final fallbackMessage = (fallbackCandidate['message'] ?? '')
            .toString()
            .trim();
        if (fallbackMessage.isNotEmpty) {
          tx['keterangan'] = fallbackMessage;
          tx['keep_keterangan_verbatim'] = true;
          tx['keterangan_source'] = 'notification';
        }
      }
    } catch (_) {
      return tx;
    }

    return tx;
  }

  void _showDetail(Map<String, dynamic> it) async {
    await _refreshMulaiNabungStatusIfNeeded(it);

    final preparedTransaction = await _prefetchDetailForOpen(it);
    final transactionForDetail = await _attachNotifDescriptionForDetail(
      preparedTransaction,
    );

    final result = await Get.to(
      () => TransactionDetailPage(transaction: transactionForDetail),
    );

    if (result == true) {
      await _load();
    }
  }
}