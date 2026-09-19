import 'dart:async';

import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:flutter/foundation.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import 'package:intl/intl.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'package:tabungan/config/api.dart';
import 'package:http/http.dart' as http;
import 'package:tabungan/page/transaction_detail_page.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class NotifikasiPage extends StatefulWidget {
  const NotifikasiPage({Key? key}) : super(key: key);

  @override
  State<NotifikasiPage> createState() => _NotifikasiPageState();
}

class _NotifikasiPageState extends State<NotifikasiPage> {
  List<Map<String, dynamic>> _notifications = [];
  bool _isLoading = true;
  String? _errorMessage;
  Map<String, dynamic>? _initialPushData;

  Timer? _refreshTimer;
  bool _needsRefreshNotifs = false;

  @override
  void initState() {
    super.initState();

    final args = Get.arguments;
    if (args is Map) {
      final dynamic pushData = args['push_data'];
      if ((args['open_from_push'] == true) && pushData is Map) {
        _initialPushData = Map<String, dynamic>.from(pushData);
      }
    }

    if (kDebugMode) {
      debugPrint('========== [NotifikasiPage] initState() CALLED ==========');
    }

    _markAllAsReadWithDebug();
    _initializeAndLoad();

    try {
      NotifikasiHelper.onNotificationsChanged.addListener(_onNotifsChanged);
      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] ✅ Listener added for notification changes',
        );
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ❌ Error adding listener: $e');
      }
    }
  }

  Future<void> _markAllAsReadWithDebug() async {
    try {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] 🔵 STEP 1: Calling markAllAsRead()...');
      }
      await NotifikasiHelper.markAllAsRead();
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ✅ STEP 2: markAllAsRead() SUCCESS');
      }
      final unreadCount = await NotifikasiHelper.getUnreadCount();
      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] 📊 STEP 3: Unread count after markAllAsRead = $unreadCount',
        );
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ❌ ERROR in markAllAsReadWithDebug: $e');
      }
    }
  }

  @override
  void dispose() {
    if (kDebugMode) {
      debugPrint('========== [NotifikasiPage] dispose() CALLED ==========');
    }
    _refreshTimer?.cancel();
    try {
      NotifikasiHelper.onNotificationsChanged.removeListener(_onNotifsChanged);
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ✅ Listener removed');
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ⚠️ Error removing listener: $e');
      }
    }
    super.dispose();
  }

  Future<void> _initializeAndLoad() async {
    if (_initialPushData != null && _initialPushData!.isNotEmpty) {
      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] 📥 Push data detected — stay on inbox first (no direct detail navigation).',
        );
      }
    }

    await _initializeNotificationsFromServer();
    if (mounted) {
      await _loadNotifications();
    }
    _setupAutoRefresh();
  }

  void _setupAutoRefresh() {
    _refreshTimer?.cancel();
    _refreshTimer = Timer.periodic(const Duration(seconds: 30), (_) {
      if (mounted && !_isLoading) {
        _loadNotifications();
      }
    });
  }

  void _onNotifsChanged() {
    if (kDebugMode) {
      debugPrint('[NotifikasiPage] 🔔 onNotifsChanged LISTENER TRIGGERED');
    }
    try {
      _needsRefreshNotifs = true;
      if (mounted) {
        _loadNotifications();
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ❌ Error in _onNotifsChanged: $e');
      }
    }
  }

  Future<void> _initializeNotificationsFromServer() async {
    try {
      final user = await EventPref.getUser();
      if (user == null || (user.id ?? '').isEmpty) {
        if (kDebugMode) debugPrint('[NotifikasiPage] User not found');
        return;
      }

      final lastSync = await NotifikasiHelper.getLastSyncTime();

      if (kDebugMode) {
        debugPrint('[NotifikasiPage] Last sync: $lastSync');
      }

      final Map<String, dynamic> body = {'id_pengguna': user.id.toString()};
      if (lastSync != null) {
        body['created_after'] = lastSync.toIso8601String();
      }

      final response = await http
          .post(Uri.parse('${Api.baseUrl}/get_notifications.php'), body: body)
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final result = jsonDecode(response.body) as Map<String, dynamic>;
        if (result['success'] == true && result['data'] is List) {
          final serverTimestamp = result['timestamp'];
          if (serverTimestamp != null) {
            await NotifikasiHelper.setLastSyncTime(
              DateTime.parse(serverTimestamp.toString()).toLocal(),
            );
          }

          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] ✅ Server sync successful, fetched ${(result['data'] as List).length} notifications',
            );
          }
        }
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ⚠️ Server sync error: $e');
      }
    }
  }

  bool _isAllowedType(String t) {
    return t == 'transaksi' ||
        t == 'topup' ||
        t == 'tabungan' ||
        t == 'mulai_nabung' ||
        t == 'pinjaman' ||
        t == 'pinjaman_kredit' ||
        t == 'cicilan_paid' ||
        t == 'cicilan_rejected' ||
        t == 'cicilan_pending' ||
        t == 'approved' ||
        t == 'rejected' ||
        t == 'withdrawal_pending' ||
        t == 'withdrawal_approved' ||
        t == 'withdrawal_rejected' ||
        t == 'withdrawal_completed' ||
        t == 'cairkan_tabungan' ||
        t == 'simpanan_pokok' ||
        t == 'simpanan_wajib' ||
        t == 'info' ||
        t == 'maintenance' ||
        t == 'bug' ||
        t == 'update';
  }

  Future<void> _loadNotifications() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final user = await EventPref.getUser();
      final ownerId = (user?.id?.toString() ?? '').isNotEmpty
          ? user!.id.toString()
          : (user?.no_hp?.toString() ?? '');
      final prefs = await SharedPreferences.getInstance();
      final storedOwnerId = prefs.getString('notifications_owner_id') ?? '';

      try {
        if (user != null && (user.id ?? '').isNotEmpty) {
          final response = await http
              .post(
                Uri.parse('${Api.baseUrl}/get_notifications.php'),
                body: {'id_pengguna': user.id.toString()},
              )
              .timeout(const Duration(seconds: 10));

          if (response.statusCode == 200) {
            final body = jsonDecode(response.body) as Map<String, dynamic>;

            if ((body['success'] == true || body['status'] == 'SUCCESS') &&
                body['data'] is List) {
              final serverTimestamp = body['timestamp'];
              if (serverTimestamp != null) {
                await NotifikasiHelper.setLastSyncTime(
                  DateTime.parse(serverTimestamp.toString()).toLocal(),
                );
              }

              final filtered = (body['data'] as List)
                  .cast<Map<String, dynamic>>()
                  .where((n) {
                    final t = (n['type'] ?? '').toString();
                    final title = (n['title'] ?? '').toString();
                    debugPrint('[NOTIF_FILTER] type=$t title=$title allowed=${_isAllowedType(t)}');
                    if (!_isAllowedType(t)) return false;
                    try {
                      final excluded = NotifikasiHelper.isExcludedNotification(n);
                      debugPrint('[NOTIF_FILTER] excluded=$excluded title=$title');
                      if (excluded) return false;
                    } catch (_) {}
                    return true;
                  })
                  .map((n) {
                    dynamic createdAt = n['created_at'] ?? n['tanggal'];
                    if ((createdAt == null ||
                            createdAt.toString().trim().isEmpty) &&
                        n['data'] is Map) {
                      final dataMap = n['data'] as Map;
                      createdAt = dataMap['created_at'] ??
                          dataMap['tanggal'] ??
                          dataMap['waktu'] ??
                          dataMap['time'];
                    }

                    if (kDebugMode &&
                        (n['type'] ?? '').toString().toLowerCase() ==
                            'simpanan_pokok') {
                      debugPrint(
                          '[NotifikasiPage] 🔍 simpanan_pokok raw createdAt = $createdAt');
                      debugPrint(
                          '[NotifikasiPage] 🔍 simpanan_pokok data = ${n['data']}');
                    }

                    String finalCreatedAt = (createdAt ?? '').toString().trim();

                    if (finalCreatedAt.isEmpty) {
                      finalCreatedAt = '';
                    }

                    return {
                      if (n['id'] != null) 'id': n['id'],
                      'type': (n['type'] ?? 'transaksi').toString(),
                      'title': n['title'] ?? 'Notifikasi',
                      'message': n['message'] ?? '',
                      'created_at': finalCreatedAt,
                      'read': n['read'] ?? false,
                      'data': n['data'] ?? null,
                      if (ownerId.isNotEmpty) 'owner_id': ownerId,
                    };
                  })
                  .toList();

              final serverSorted =
                  NotifikasiHelper.sortNotificationsNewestFirst(
                    List<Map<String, dynamic>>.from(filtered),
                  );

              await prefs.setString('notifications', jsonEncode(serverSorted));
              if (ownerId.isNotEmpty) {
                await prefs.setString('notifications_owner_id', ownerId);
              }

              if (kDebugMode) {
                debugPrint(
                  '[NotifikasiPage] ✅ Server fetch success, saved ${filtered.length} notifications',
                );
              }
            }
          }
        }
      } catch (e) {
        if (kDebugMode) {
          debugPrint('[NotifikasiPage] ⚠️ Server fetch error: $e');
        }
      }

      final data = prefs.getString('notifications') ?? '[]';
      final List<dynamic> decoded = jsonDecode(data);

      final ownerFiltered = NotifikasiHelper.filterForOwner(
        decoded,
        ownerId,
        fallbackOwnerId: storedOwnerId,
      );

      final filteredLocal = ownerFiltered.where((n) {
        final t = (n['type'] ?? '').toString();
        if (!_isAllowedType(t)) return false;
        try {
          if (NotifikasiHelper.isExcludedNotification(n)) return false;
        } catch (_) {}
        return true;
      }).toList();

      for (var n in filteredLocal) {
        if (n is Map<String, dynamic>) {
          String createdAt = (n['created_at'] ?? n['tanggal'] ?? '')
              .toString()
              .trim();
          if (createdAt.isEmpty) {
            createdAt = '';
          }
          n['created_at'] = createdAt;
        }
      }

      Map<String, dynamic>? _asMap(dynamic raw) {
        if (raw is Map) return Map<String, dynamic>.from(raw);
        if (raw is String && raw.trim().isNotEmpty) {
          try {
            final parsed = jsonDecode(raw);
            if (parsed is Map) return Map<String, dynamic>.from(parsed);
          } catch (_) {}
        }
        return null;
      }

      String _setoranDikirimKey(Map<String, dynamic> n) {
        final titleLower = (n['title'] ?? '').toString().toLowerCase();
        final msg = (n['message'] ?? '').toString().trim();
        final dataMap = _asMap(n['data']);
        String id = '';
        String jenis = '';
        String noTransaksi = '';
        String amount = '';
        if (dataMap != null) {
          id =
              (dataMap['id_transaksi'] ??
                      dataMap['mulai_id'] ??
                      dataMap['id_mulai_nabung'])
                  ?.toString()
                  .trim() ??
              '';
          jenis = (dataMap['jenis_tabungan'] ?? '').toString().trim();
          noTransaksi = (dataMap['no_transaksi'] ?? '').toString().trim();
          amount = (dataMap['amount'] ?? dataMap['nominal'] ?? '')
              .toString()
              .trim();
        }
        final ref = id.isNotEmpty
            ? id
            : (noTransaksi.isNotEmpty ? noTransaksi : '$jenis|$amount|$msg');
        final normalizedTitleLower = titleLower
            .replaceAll('pengajuan setoran dikirim', 'pengajuan setoran tabungan');
        return '$normalizedTitleLower|$ref';
      }

      final Map<String, Map<String, dynamic>> dikirimByKey = {};
      for (final n in filteredLocal) {
        final title = (n['title'] ?? '').toString().toLowerCase();
        if (title.contains('pengajuan setoran dikirim') || title.contains('pengajuan setoran tabungan')) {
          final key = _setoranDikirimKey(n);
          final existing = dikirimByKey[key];
          if (existing == null) {
            dikirimByKey[key] = n;
          } else {
            final t1 = _parseNotifDate(n['created_at']);
            final t2 = _parseNotifDate(existing['created_at']);
            if (t1 != null && t2 != null) {
              if (t1.isAfter(t2)) dikirimByKey[key] = n;
            } else {
              final id1 = int.tryParse((n['id'] ?? '').toString()) ?? 0;
              final id2 = int.tryParse((existing['id'] ?? '').toString()) ?? 0;
              if (id1 > id2) dikirimByKey[key] = n;
            }
          }
          continue;
        }
      }

      final filteredFinal = filteredLocal.where((n) {
        final title = (n['title'] ?? '').toString().toLowerCase();
        if (title.contains('pengajuan setoran dikirim') || title.contains('pengajuan setoran tabungan')) {
          final key = _setoranDikirimKey(n);
          return dikirimByKey[key] == n;
        }
        return true;
      }).toList();

      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] 🔎 before sort: count=${filteredFinal.length}',
        );
        for (var n in filteredFinal) {
          debugPrint(
            '[NotifikasiPage] before sort id=${n['id']} created_at=${n['created_at']} title=${n['title']}',
          );
        }
      }

      final sortedLocal = NotifikasiHelper.sortNotificationsNewestFirst(
        filteredFinal.cast<Map<String, dynamic>>(),
      );

      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] 🔎 after sort: count=${sortedLocal.length}',
        );
        for (var n in sortedLocal) {
          debugPrint(
            '[NotifikasiPage] after sort id=${n['id']} created_at=${n['created_at']} title=${n['title']}',
          );
        }
      }

      setState(() {
        _notifications = sortedLocal;
        _isLoading = false;
        _errorMessage = null;
      });
    } catch (e) {
      setState(() {
        _isLoading = false;
        _errorMessage = 'Gagal memuat notifikasi: $e';
      });
      if (kDebugMode) debugPrint('[NotifikasiPage] Error: $e');
    }
  }

  Future<void> _markAsRead(int index) async {
    try {
      if ((_notifications[index]['read'] ?? false) == true) return;
      _notifications[index]['read'] = true;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('notifications', jsonEncode(_notifications));
      setState(() {});

      try {
        final notif = _notifications[index];
        final nid = notif['id'] ?? 0;
        if (nid != null &&
            int.tryParse(nid.toString() ?? '') != null &&
            int.parse(nid.toString()) > 0) {
          final user = await EventPref.getUser();
          final uid = user?.id ?? '';
          if (uid != null && uid.toString().isNotEmpty) {
            try {
              final resp = await http
                  .post(
                    Uri.parse(Api.updateNotifikasiRead),
                    body: {
                      'id_notifikasi': nid.toString(),
                      'id_pengguna': uid.toString(),
                    },
                  )
                  .timeout(const Duration(seconds: 8));
              if (resp.statusCode == 200) {
                try {
                  final json = jsonDecode(resp.body);
                  if (json['success'] != true) {
                    if (kDebugMode)
                      debugPrint(
                        '[Notifikasi] update read failed: ' +
                            (json['message'] ?? ''),
                      );
                  }
                } catch (e) {}
              }
            } catch (e) {
              if (kDebugMode)
                debugPrint('[Notifikasi] update read request error: $e');
            }
          }
        }
      } catch (_) {}
    } catch (e) {
      NotificationHelper.showError('Gagal mengubah status');
    }
  }

  Future<void> _onNotificationTap(
    int index,
    List<Map<String, dynamic>> list,
  ) async {
    final notifType = (list[index]['type'] ?? '').toString();
    if (notifType == 'info' ||
        notifType == 'maintenance' ||
        notifType == 'bug' ||
        notifType == 'update') {
      if (index < _notifications.length &&
          !(_notifications[index]['read'] ?? false)) {
        await _markAsRead(index);
      }
      return;
    }

    final notif = list[index];
    try {
      if (kDebugMode) {
        debugPrint('=== [NotifikasiPage] NOTIFICATION TAP DEBUG ===');
        debugPrint('[NotifikasiPage] Full notification object: $notif');
      }

      if (index < _notifications.length &&
          !(_notifications[index]['read'] ?? false)) {
        await _markAsRead(index);
      }

      if (_isInfoOnlyCicilanDiajukanNotif(notif)) {
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] Info-only cicilan notification tapped - NOT navigating',
          );
        }
        return;
      }

      final statusFromNotif = _getStatusFromNotif(notif);
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] Status detected: $statusFromNotif');
      }

      if (statusFromNotif == 'menunggu') {
        if (kDebugMode)
          debugPrint(
            '[NotifikasiPage] Status is pending (menunggu) - NOT navigating',
          );
        return;
      }

      final data = notif['data'];
      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] Raw data field: $data (type: ${data.runtimeType})',
        );
      }

      Map<String, dynamic>? notifParsed;
      if (data is String) {
        try {
          notifParsed = jsonDecode(data) as Map<String, dynamic>;
          if (kDebugMode)
            debugPrint(
              '[NotifikasiPage] Parsed data from JSON string: $notifParsed',
            );
        } catch (e) {
          if (kDebugMode)
            debugPrint('[NotifikasiPage] Failed to parse data JSON: $e');
          notifParsed = null;
        }
      } else if (data is Map) {
        notifParsed = Map<String, dynamic>.from(data);
        if (kDebugMode)
          debugPrint('[NotifikasiPage] Data is already a Map: $notifParsed');
      }

      dynamic mulaiId;
      dynamic tabKeluarId;
      String? noTransaksi;
      dynamic idTransaksi;

      if (notifParsed != null && notifParsed.isNotEmpty) {
        noTransaksi = notifParsed['no_transaksi']?.toString();

        idTransaksi = notifParsed['id_transaksi'];
        if (idTransaksi is List && idTransaksi.isNotEmpty) {
          idTransaksi = idTransaksi.last;
        }

        mulaiId =
            idTransaksi ??
            notifParsed['mulai_id'] ??
            notifParsed['id_mulai_nabung'];
        tabKeluarId = notifParsed['tabungan_keluar_id'];

        // Fix for simpanan_pokok: use simpanan_pokok_request_id as fallback reference
        if (mulaiId == null && noTransaksi == null) {
          final requestId = notifParsed['simpanan_pokok_request_id'];
          if (requestId != null) {
            mulaiId = requestId;
          }
        }

        // Clean up empty no_transaksi
        if (noTransaksi != null && noTransaksi!.trim().isEmpty) {
          noTransaksi = null;
        }

        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] Extracted no_transaksi=$noTransaksi, id_transaksi=$idTransaksi, id_mulai_nabung=${notifParsed['id_mulai_nabung']}, tabungan_keluar_id=$tabKeluarId',
          );
        }
      }

      noTransaksi ??= notif['no_transaksi']?.toString();

      if (mulaiId == null) {
        mulaiId =
            notif['id_transaksi'] ??
            notif['mulai_id'] ??
            notif['id_mulai_nabung'];
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] Extracted ID from top-level notif: $mulaiId',
          );
        }
      }

      if (idTransaksi == null) {
        idTransaksi = notif['id_transaksi'];
      }
      if (tabKeluarId == null) {
        tabKeluarId = notif['tabungan_keluar_id'];
      }

      final notifTitleLower = (notif['title'] ?? '').toString().toLowerCase();
      final notifMessageLower = (notif['message'] ?? '')
          .toString()
          .toLowerCase();
      final notifTypeLower = (notif['type'] ?? '').toString().toLowerCase();
      final isCicilanPaymentNotif =
          notifTypeLower == 'cicilan_paid' ||
          notifTypeLower == 'cicilan_rejected' ||
          notifTypeLower == 'cicilan_pending' ||
          notifTitleLower.contains('pembayaran cicilan') ||
          notifMessageLower.contains('pembayaran cicilan');
      final isPinjamanNotif =
          notifTitleLower.contains('pinjaman') ||
          notifMessageLower.contains('pinjaman') ||
          isCicilanPaymentNotif;
      final isPembayaranPinjamanNotif =
          (isCicilanPaymentNotif ||
              ((notifTitleLower.contains('pembayaran') ||
                      notifMessageLower.contains('pembayaran')) &&
                  (notifTitleLower.contains('pinjaman') ||
                      notifMessageLower.contains('pinjaman')))) &&
          (statusFromNotif == 'berhasil' || statusFromNotif == 'ditolak');
      final isTransferNotif =
          notifTitleLower.contains('kirim uang') ||
          (notifTitleLower.contains('transfer') &&
              !notifTitleLower.contains('terima'));
      final isReceiveTransferNotif =
          notifTitleLower.contains('terima uang') ||
          (notifTitleLower.contains('terima') &&
              notifTitleLower.contains('transfer'));
      dynamic pinjamanId;
      if (isPinjamanNotif && notifParsed != null) {
        if (isPembayaranPinjamanNotif) {
          dynamic rawIdTx = notifParsed['id_transaksi'];
          if (rawIdTx is List && rawIdTx.isNotEmpty) {
            rawIdTx = rawIdTx.last;
          }
          pinjamanId =
              rawIdTx ??
              notifParsed['pinjaman_biasa_id'] ??
              notifParsed['pinjaman_kredit_id'];
        } else {
          pinjamanId = notifParsed['id'] ?? notifParsed['application_id'];
        }
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] Pinjaman notification detected, pinjamanId=$pinjamanId isPembayaran=$isPembayaranPinjamanNotif',
          );
        }
      }

      final cicilanIdsFromNotif = _extractCicilanIdsFromNotif(notifParsed);
      final noTransaksiStr = (noTransaksi ?? '').toString().trim();
      final hasNoTransaksi = noTransaksiStr.isNotEmpty && noTransaksiStr != '0';
      final pinjamanIdStr = (pinjamanId ?? '').toString().trim();
      final hasPinjamanId = pinjamanIdStr.isNotEmpty && pinjamanIdStr != '0';

      if (isPembayaranPinjamanNotif &&
          cicilanIdsFromNotif.isNotEmpty &&
          !hasNoTransaksi &&
          !hasPinjamanId) {
        final txRef = await _resolveTxRefFromCicilanIds(
          cicilanIdsFromNotif,
          expectedStatusFromNotif: statusFromNotif,
        );
        if (txRef != null) {
          final resolvedNo = (txRef['no_transaksi'] ?? '').toString().trim();
          final resolvedId =
              txRef['id_transaksi'] ?? txRef['id'] ?? txRef['id_transaksi'];

          if (resolvedNo.isNotEmpty && resolvedNo != '0') {
            noTransaksi = resolvedNo;
          }

          final resolvedIdStr = (resolvedId ?? '').toString().trim();
          if (resolvedId != null &&
              resolvedIdStr.isNotEmpty &&
              resolvedIdStr != '0') {
            pinjamanId = resolvedId;
            mulaiId = resolvedId;
          }

          notifParsed ??= <String, dynamic>{};
          final existingIdTx = notifParsed['id_transaksi'];
          final existingIdTxNorm = existingIdTx is List
              ? (existingIdTx.isNotEmpty ? existingIdTx.last : null)
              : existingIdTx;
          if (resolvedId != null &&
              ((existingIdTxNorm ?? '').toString().trim().isEmpty ||
                  existingIdTxNorm.toString() == '0')) {
            notifParsed['id_transaksi'] = resolvedId;
          }
          if (resolvedNo.isNotEmpty &&
              ((notifParsed['no_transaksi'] ?? '').toString().trim().isEmpty ||
                  notifParsed['no_transaksi'].toString() == '0')) {
            notifParsed['no_transaksi'] = resolvedNo;
          }
          if (notifParsed['amount'] == null && txRef['jumlah'] != null) {
            notifParsed['amount'] = txRef['jumlah'];
          }

          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] Resolved transaction ref from cicilan_ids: id=$resolvedId no_transaksi=$resolvedNo',
            );
          }
        }
      }

      final expectedPinjamanType = isPinjamanNotif
          ? _extractExpectedPinjamanType(notif, notifParsed)
          : null;
      if (kDebugMode && expectedPinjamanType != null) {
        debugPrint(
          '[NotifikasiPage] Expected pinjaman type from notification: $expectedPinjamanType',
        );
      }

      final jenisFromNotif = _extractJenisTabunganFromNotif(notif, notifParsed);
      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] Extracted jenis from notif: $jenisFromNotif',
        );
      }

      dynamic transferAmount;
      if (isTransferNotif || isReceiveTransferNotif) {
        transferAmount = notifParsed?['amount'] ?? notifParsed?['nominal'];
        if (transferAmount == null || transferAmount == 0) {
          final notifMsg = (notif['message'] ?? '').toString();
          final amtMatch = RegExp(r'Rp\s*[\d.,]+').firstMatch(notifMsg);
          if (amtMatch != null) {
            transferAmount =
                int.tryParse(
                  amtMatch.group(0)!.replaceAll(RegExp(r'[^0-9]'), ''),
                ) ??
                0;
          }
        }
      }

      if (noTransaksi != null ||
          mulaiId != null ||
          tabKeluarId != null ||
          isPinjamanNotif ||
          isTransferNotif ||
          isReceiveTransferNotif) {
        final associationId =
            noTransaksi ?? idTransaksi ?? mulaiId ?? pinjamanId ?? tabKeluarId;
        final notifMessage = (notif['message'] ?? '').toString().trim();
        if (kDebugMode)
          debugPrint(
            '[NotifikasiPage] ✓ Have transaction reference: $associationId (isPinjaman=$isPinjamanNotif, isTransfer=$isTransferNotif, isReceiveTransfer=$isReceiveTransferNotif) - fetching complete transaction data...',
          );

        final txData = await _fetchCompleteTransactionData(
          associationId,
          noTransaksi: noTransaksi,
          mulaiId: mulaiId,
          tabKeluarId: tabKeluarId,
          notifMessage: notifMessage,
          isPinjaman: isPinjamanNotif,
          expectedPinjamanType: expectedPinjamanType,
          directTransactionId:
              idTransaksi ?? mulaiId ?? pinjamanId ?? noTransaksi,
          pinjamanAmount: notifParsed?['amount'] ?? notifParsed?['total'],
          isTransfer: isTransferNotif,
          transferAmount: transferAmount,
          isReceiveTransfer: isReceiveTransferNotif,
          receiveTransferAmount: isReceiveTransferNotif ? transferAmount : null,
          statusFromNotif: statusFromNotif,
          jenisTabunganFromNotif: jenisFromNotif,
        );

        if (txData != null) {
          final existingJenis = (txData['jenis_tabungan'] ?? '').toString().trim();
          if (existingJenis.isEmpty && jenisFromNotif != null && jenisFromNotif.trim().isNotEmpty) {
            txData['jenis_tabungan'] = jenisFromNotif.trim();
          }
          txData['title'] = (notif['title'] ?? '').toString();
          txData['_fromNotification'] = true;

          final notifDetailMessage =
              (notifParsed?['detail_keterangan'] ??
                      notifParsed?['keterangan'] ??
                      notif['detail_keterangan'] ??
                      notif['keterangan'] ??
                      notifMessage)
                  .toString()
                  .trim();
          final notifMessageLowerCheck = notifMessage.toLowerCase();
          final isTransferNotifMessage =
              notifMessageLowerCheck.startsWith('kirim uang ') ||
              notifMessageLowerCheck.startsWith('terima uang ');

          if (isPembayaranPinjamanNotif) {
            final noCicilanFromData = _extractTrailingNumericId(
              notifParsed?['no_cicilan'],
            );
            final tenorFromData = _extractTrailingNumericId(
              notifParsed?['tenor'],
            );
            final noCicilanFromMessage = _extractNoCicilanFromMessage(
              notifMessage,
            );
            final tenorFromMessage = _extractTenorFromMessage(notifMessage);

            txData['keterangan'] = notifDetailMessage;
            txData['jenis_transaksi'] =
                (txData['jenis_transaksi'] ?? 'pembayaran_pinjaman').toString();
            if (statusFromNotif == 'berhasil') {
              txData['status'] = 'approved';
            } else if (statusFromNotif == 'ditolak') {
              txData['status'] = 'rejected';
            }
            txData['no_cicilan'] =
                noCicilanFromData ??
                noCicilanFromMessage ??
                txData['no_cicilan'] ??
                0;
            txData['tenor'] =
                tenorFromData ?? tenorFromMessage ?? txData['tenor'] ?? 0;
            if ((txData['id_transaksi'] ?? '').toString().trim().isEmpty ||
                txData['id_transaksi'].toString() == '0') {
              dynamic notifIdTx = notifParsed?['id_transaksi'];
              if (notifIdTx is List && notifIdTx.isNotEmpty) {
                notifIdTx = notifIdTx.last;
              }
              txData['id_transaksi'] =
                  notifIdTx ??
                  notifParsed?['id'] ??
                  notifParsed?['application_id'] ??
                  pinjamanId ??
                  mulaiId ??
                  0;
            }
          }

          if (notifMessage.isNotEmpty &&
              _looksLikeTabunganMessage(notifMessage)) {
            txData['keterangan'] = notifDetailMessage;
            txData['detail_keterangan'] = notifDetailMessage;
          }
          if (isTransferNotifMessage) {
            txData['keterangan'] = notifMessage;
            txData['detail_keterangan'] = notifMessage;
          }

          // Normalization to match riwayat.dart consistency
          if (noTransaksi != null &&
              noTransaksi.toString().trim().isNotEmpty &&
              noTransaksi.toString() != '0') {
            txData['no_transaksi'] = noTransaksi.toString().trim();
          }
          final existingJenis2 = (txData['jenis_tabungan'] ?? '').toString().trim();
          if (existingJenis2.isEmpty && jenisFromNotif != null && jenisFromNotif.trim().isNotEmpty) {
            txData['jenis_tabungan'] = jenisFromNotif.trim();
          }
          if ((txData['created_at'] ?? '').toString().trim().isEmpty) {
            txData['created_at'] = notif['created_at'] ?? '';
          }
          if ((txData['keterangan'] ?? '').toString().trim().isEmpty) {
            txData['keterangan'] = notifDetailMessage;
          }

          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] ✓✓✓ Got complete transaction! Navigating to detail page...',
            );
            debugPrint('[NotifikasiPage] Transaction data: $txData');
          }
          Get.to(
            () => TransactionDetailPage(transaction: txData),
            transition: Transition.rightToLeft,
            duration: const Duration(milliseconds: 300),
          );
          return;
        } else {
          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] ✗ Failed to fetch complete transaction data for reference: $associationId',
            );
          }
          if (isPinjamanNotif) {
            if (kDebugMode) {
              debugPrint(
                '[NotifikasiPage] Pinjaman transaction not yet available on server — will open synthetic detail',
              );
            }
          }
        }
      }

      {
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] Building synthetic transaction from notification data...',
          );
        }
        final notifTitle = (notif['title'] ?? '').toString();
        final notifMessage = (notif['message'] ?? '').toString();
        final notifDetailMessage =
            (notifParsed?['detail_keterangan'] ??
                    notifParsed?['keterangan'] ??
                    notif['detail_keterangan'] ??
                    notif['keterangan'] ??
                    notifMessage)
                .toString();
        final notifTime = (notif['created_at'] ?? '').toString();

        final titleLower = notifTitle.toLowerCase();
        final messageLower = notifMessage.toLowerCase();
        String jenisTransaksi = 'penarikan';
        String status = 'pending';

        if (notifTypeLower == 'simpanan_pokok' ||
            titleLower.contains('simpanan pokok') ||
            messageLower.contains('simpanan pokok')) {
          jenisTransaksi = 'simpanan_pokok';
          status = statusFromNotif == 'ditolak'
              ? 'rejected'
              : statusFromNotif == 'menunggu'
              ? 'pending'
              : 'approved';
        } else if (notifTypeLower == 'simpanan_wajib' ||
            titleLower.contains('simpanan wajib') ||
            messageLower.contains('simpanan wajib')) {
          jenisTransaksi = 'simpanan_wajib';
          status = statusFromNotif == 'ditolak'
              ? 'rejected'
              : statusFromNotif == 'menunggu'
              ? 'pending'
              : 'approved';
        } else if (isPembayaranPinjamanNotif && statusFromNotif == 'berhasil') {
          jenisTransaksi = 'pembayaran_pinjaman';
          status = 'approved';
        } else if (isPembayaranPinjamanNotif && statusFromNotif == 'ditolak') {
          jenisTransaksi = 'pembayaran_pinjaman';
          status = 'rejected';
        } else if (titleLower.contains('pinjaman') &&
            titleLower.contains('disetujui')) {
          jenisTransaksi = 'pinjaman';
          status = 'approved';
        } else if (titleLower.contains('pinjaman') &&
            titleLower.contains('ditolak')) {
          jenisTransaksi = 'pinjaman';
          status = 'rejected';
        } else if (titleLower.contains('pinjaman') &&
            (titleLower.contains('diajukan') ||
                titleLower.contains('verifikasi') ||
                titleLower.contains('menunggu'))) {
          jenisTransaksi = 'pinjaman';
          status = 'pending';
        } else if (titleLower.contains('pencairan disetujui') ||
            titleLower.contains('pencairan berhasil')) {
          status = 'approved';
        } else if (titleLower.contains('pencairan ditolak')) {
          status = 'rejected';
        } else if (titleLower.contains('setoran') &&
            titleLower.contains('disetujui')) {
          jenisTransaksi = 'setoran';
          status = 'approved';
        } else if (titleLower.contains('setoran') &&
            titleLower.contains('ditolak')) {
          jenisTransaksi = 'setoran';
          status = 'rejected';
        } else if (titleLower.contains('pengajuan pencairan')) {
          status = 'pending';
        } else if (titleLower.contains('pengajuan setoran')) {
          jenisTransaksi = 'setoran';
          status = 'pending';
        } else if (titleLower.contains('kirim uang') ||
            (titleLower.contains('transfer') &&
                titleLower.contains('berhasil') &&
                !titleLower.contains('terima'))) {
          jenisTransaksi = 'transfer_keluar';
          status = 'approved';
        } else if (titleLower.contains('terima uang') ||
            (titleLower.contains('terima') &&
                titleLower.contains('transfer'))) {
          jenisTransaksi = 'transfer_masuk';
          status = 'approved';
        }

        dynamic amount = notifParsed?['amount'] ?? 0;
        if (amount == 0 || amount == null) {
          final amtMatch = RegExp(r'Rp\s*[\d.,]+').firstMatch(notifMessage);
          if (amtMatch != null) {
            amount =
                int.tryParse(
                  amtMatch.group(0)!.replaceAll(RegExp(r'[^0-9]'), ''),
                ) ??
                0;
          }
        }

        dynamic tenor = notifParsed?['tenor'] ?? 0;
        if ((tenor == 0 || tenor == null) &&
            (jenisTransaksi == 'pinjaman' ||
                jenisTransaksi == 'pembayaran_pinjaman')) {
          final tenorMatch = RegExp(
            r'tenor\s*(\d+)\s*bulan',
            caseSensitive: false,
          ).firstMatch(notifMessage);
          if (tenorMatch != null) {
            tenor = int.tryParse(tenorMatch.group(1) ?? '') ?? 0;
          }
        }
        if (tenor == 0 || tenor == null) {
          tenor = _extractTenorFromMessage(notifMessage) ?? 0;
        }

        final noCicilan =
            _extractTrailingNumericId(notifParsed?['no_cicilan']) ??
            _extractNoCicilanFromMessage(notifMessage) ??
            0;

        String? syntheticNoTransaksi =
            (noTransaksi ?? notifParsed?['no_transaksi'])?.toString();
        if (syntheticNoTransaksi != null &&
            syntheticNoTransaksi.trim().isEmpty) {
          syntheticNoTransaksi = null;
        }
        final syntheticTxId =
            notifParsed?['id_transaksi'] ??
            notifParsed?['id'] ??
            notifParsed?['application_id'] ??
            mulaiId ??
            pinjamanId ??
            0;

        if ((syntheticNoTransaksi == null || syntheticNoTransaksi.isEmpty) &&
            jenisTransaksi == 'pembayaran_pinjaman') {
          final idTransaksi = syntheticTxId;
          final now = DateTime.now();
          final dateStr =
              '${now.year.toString().padLeft(4, '0')}${now.month.toString().padLeft(2, '0')}${now.day.toString().padLeft(2, '0')}';
          final numericId = _extractTrailingNumericId(idTransaksi);
          if (numericId != null && numericId > 0) {
            final idStr = numericId.toString().padLeft(6, '0');
            syntheticNoTransaksi = 'LON-$dateStr-$idStr';
          }
        }

        if ((syntheticNoTransaksi == null || syntheticNoTransaksi.isEmpty) &&
            (jenisTransaksi == 'setoran' ||
                jenisTransaksi == 'setoran tabungan')) {
          final idTransaksi = syntheticTxId;
          final now = DateTime.now();
          final dateStr =
              '${now.year.toString().padLeft(4, '0')}${now.month.toString().padLeft(2, '0')}${now.day.toString().padLeft(2, '0')}';
          final numericId = _extractTrailingNumericId(idTransaksi);
          if (numericId != null && numericId > 0) {
            final idStr = numericId.toString().padLeft(6, '0');
            syntheticNoTransaksi = 'SAV-$dateStr-$idStr';
          }
        }

        final syntheticTx = <String, dynamic>{
          'id_transaksi': syntheticTxId,
          'no_transaksi': noTransaksi?.toString().trim().isNotEmpty == true
              ? noTransaksi
              : syntheticNoTransaksi ?? '',
          'title': notifTitle,
          'jenis_transaksi': jenisTransaksi,
          'jumlah': amount,
          'status': status,
          'jenis_tabungan': jenisFromNotif ?? '',
          'keterangan': notifDetailMessage,
          'detail_keterangan': notifDetailMessage,
          'created_at': notifTime,
          '_fromNotification': true,
          if (noCicilan > 0) 'no_cicilan': noCicilan,
          if (tenor != null && tenor != 0) 'tenor': tenor,
          '_isSynthetic': true,
          if (tabKeluarId != null) '_tabKeluarId': tabKeluarId,
        };
        if (kDebugMode) {
          debugPrint('[NotifikasiPage] Synthetic transaction: $syntheticTx');
        }
        Get.to(
          () => TransactionDetailPage(transaction: syntheticTx),
          transition: Transition.rightToLeft,
          duration: const Duration(milliseconds: 300),
        );
        return;
      }
    } catch (e) {
      if (kDebugMode) {
        debugPrint('[NotifikasiPage] ERROR in _onNotificationTap: $e');
      }
    }
  }

  String? _extractJenisTabunganFromNotif(
    Map<String, dynamic> notif,
    Map<String, dynamic>? notifParsed,
  ) {
    final title = (notif['title'] ?? '').toString();
    final msg = (notif['message'] ?? '').toString();
    final combined = '${title.isNotEmpty ? '$title ' : ''}$msg'.trim();

    if (combined.isNotEmpty) {
      final match = RegExp(
        r'(?:Simpanan|Tabungan)\s+([A-Za-z]+(?:\s+[A-Za-z]+)*?)(?:\s+(?:Anda|anda|sebesar|ditolak|disetujui|menunggu|sedang|berhasil|telah|dikirim)|,|\.)',
        caseSensitive: false,
      ).firstMatch(combined);
      if (match != null && match.groupCount >= 1) {
        final extracted = match.group(1)?.trim();
        if (extracted != null && extracted.isNotEmpty) {
          final lowerExtracted = extracted.toLowerCase();
          if (lowerExtracted.contains('pokok')) return 'Simpanan Pokok';
          if (lowerExtracted.contains('wajib')) return 'Simpanan Wajib';
          if (lowerExtracted.contains('sukarela') ||
              lowerExtracted.contains('reguler')) {
            return 'Tabungan Sukarela';
          }
          return extracted;
        }
      }
    }

    String? pickFromMap(Map<String, dynamic>? m) {
      if (m == null) return null;
      const keys = [
        'jenis_name',
        'jenis_tabungan',
        'jenis',
        'nama_tabungan',
        'tabungan',
        'purpose',
      ];
      for (final k in keys) {
        final v = m[k];
        if (v != null && v.toString().trim().isNotEmpty) {
          return v.toString().trim();
        }
      }
      return null;
    }

    final fromParsed = pickFromMap(notifParsed);
    if (fromParsed != null) return fromParsed;

    return null;
  }

  bool _looksLikeTabunganMessage(String message) {
    final lower = message.toLowerCase();
    if (!lower.contains('tabungan')) return false;
    return lower.contains('ditolak') ||
        lower.contains('disetujui') ||
        lower.contains('menunggu') ||
        lower.contains('sedang') ||
        lower.contains('berhasil') ||
        lower.contains('sukses');
  }

  String? _extractExpectedPinjamanType(
    Map<String, dynamic> notif,
    Map<String, dynamic>? notifParsed,
  ) {
    final noTransaksi =
        (notifParsed?['no_transaksi'] ?? notif['no_transaksi'] ?? '')
            .toString()
            .trim()
            .toUpperCase();
    if (noTransaksi.startsWith('CRD-')) return 'kredit';
    if (noTransaksi.startsWith('LON-')) return 'biasa';

    final jenisPinjaman =
        (notifParsed?['jenis_pinjaman'] ?? notif['jenis_pinjaman'] ?? '')
            .toString()
            .toLowerCase()
            .trim();
    if (jenisPinjaman.contains('kredit')) return 'kredit';
    if (jenisPinjaman.contains('biasa')) return 'biasa';

    final haystack = '${notif['title'] ?? ''} ${notif['message'] ?? ''}'
        .toLowerCase();
    if (haystack.contains('pinjaman kredit') || haystack.contains(' kredit ')) {
      return 'kredit';
    }
    if (haystack.contains('pinjaman biasa') || haystack.contains(' biasa ')) {
      return 'biasa';
    }

    return null;
  }

  bool _transactionMatchesExpectedPinjamanType(
    Map<String, dynamic> tx,
    String? expectedPinjamanType,
  ) {
    if (expectedPinjamanType == null || expectedPinjamanType.trim().isEmpty) {
      return true;
    }

    final expected = expectedPinjamanType.toLowerCase().trim();
    final jenisPinjaman = (tx['jenis_pinjaman'] ?? '')
        .toString()
        .toLowerCase()
        .trim();
    final jenisTransaksi = (tx['jenis_transaksi'] ?? '')
        .toString()
        .toLowerCase()
        .trim();
    final noTransaksi = (tx['no_transaksi'] ?? '')
        .toString()
        .toUpperCase()
        .trim();
    final keterangan = (tx['keterangan'] ?? '').toString().toLowerCase();

    final isKredit =
        jenisPinjaman == 'kredit' ||
        jenisTransaksi.contains('kredit') ||
        noTransaksi.startsWith('CRD-') ||
        keterangan.contains('pinjaman kredit');

    final isBiasa =
        jenisPinjaman == 'biasa' ||
        jenisTransaksi.contains('pinjaman_biasa') ||
        noTransaksi.startsWith('LON-') ||
        keterangan.contains('pinjaman biasa');

    if (expected == 'kredit') return isKredit;
    if (expected == 'biasa') return isBiasa;

    return true;
  }

  Future<Map<String, dynamic>?> _fetchCompleteTransactionData(
    dynamic referenceId, {
    String? noTransaksi,
    dynamic mulaiId,
    dynamic tabKeluarId,
    String? notifMessage,
    bool isPinjaman = false,
    String? expectedPinjamanType,
    dynamic directTransactionId,
    dynamic pinjamanAmount,
    bool isTransfer = false,
    dynamic transferAmount,
    bool isReceiveTransfer = false,
    dynamic receiveTransferAmount,
    String? statusFromNotif,
    String? jenisTabunganFromNotif,
  }) async {
    try {
      if (referenceId == null &&
          noTransaksi == null &&
          mulaiId == null &&
          tabKeluarId == null &&
          !isPinjaman &&
          !isTransfer &&
          !isReceiveTransfer) {
        return null;
      }

      final user = await EventPref.getUser();
      if (user == null || (user.id ?? '').isEmpty) {
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] ✗ Cannot fetch transaction: user not found or has no ID',
          );
        }
        return null;
      }

      final userId = user.id ?? '';

      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] Fetching complete transaction: userId=$userId, referenceId=$referenceId, noTransaksi=$noTransaksi',
        );
      }

      final response = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_riwayat_transaksi.php'),
            body: {'id_pengguna': userId},
          )
          .timeout(const Duration(seconds: 15));

      if (kDebugMode) {
        debugPrint('[NotifikasiPage] Response status: ${response.statusCode}');
      }

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body) as Map<String, dynamic>;
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] API Response: success=${body['success']}, data count=${body['data'] is List ? (body['data'] as List).length : 0}',
          );
        }

        if ((body['success'] == true || body['status'] == 'SUCCESS') &&
            body['data'] is List) {
          final transactions = (body['data'] as List)
              .cast<Map<String, dynamic>>();

          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] Searching through ${transactions.length} transactions for match...',
            );
          }

          for (final tx in transactions) {
            final txMulaiId = tx['id_mulai_nabung'];
            final txTransaksiId = tx['id_transaksi'];
            final txKeterangan = (tx['keterangan'] ?? '').toString();

            if (isPinjaman &&
                !_transactionMatchesExpectedPinjamanType(
                  tx,
                  expectedPinjamanType,
                )) {
              continue;
            }

            if (kDebugMode) {
              debugPrint(
                '[NotifikasiPage]   Checking: id_mulai_nabung=$txMulaiId, id_transaksi=$txTransaksiId, no_transaksi=${tx['no_transaksi']} vs ref=$referenceId noTransaksi=$noTransaksi, tabKeluarId=$tabKeluarId',
              );
            }

            if (noTransaksi != null &&
                noTransaksi.toString().trim().isNotEmpty) {
              final txNo = (tx['no_transaksi'] ?? '').toString().trim();
              if (txNo.isNotEmpty && txNo == noTransaksi.toString().trim()) {
                if (kDebugMode) {
                  debugPrint(
                    '[NotifikasiPage] ✓✓✓ MATCHED by no_transaksi! Transaction: ${tx['jenis_transaksi']} - Rp ${tx['jumlah']} - NoTransaksi: $txNo',
                  );
                }
                return tx;
              }
            }

            if (mulaiId != null) {
              final txKeteranganLower = txKeterangan.toLowerCase();
              final rawMulaiId = mulaiId.toString();
              if (rawMulaiId.isNotEmpty) {
                if (txKeteranganLower.contains('mulai_nabung ' + rawMulaiId) ||
                    txKeteranganLower.contains('mulai_nabung:' + rawMulaiId)) {
                  if (kDebugMode) {
                    debugPrint(
                      '[NotifikasiPage] ✓✓✓ MATCHED by mulaiId in keterangan! Transaction: ${tx['jenis_transaksi']} - Rp ${tx['jumlah']} - keterangan: ${tx['keterangan']}',
                    );
                  }
                  return tx;
                }
              }
            }

            if (referenceId != null) {
              final searchNumericId = _extractTrailingNumericId(referenceId);
              final txMulaiNumericId = _extractTrailingNumericId(txMulaiId);
              final txTransaksiNumericId = _extractTrailingNumericId(
                txTransaksiId,
              );

              if ((txTransaksiId != null && txTransaksiId == referenceId) ||
                  (txTransaksiId != null &&
                      txTransaksiId.toString() == referenceId.toString()) ||
                  (txTransaksiNumericId != null &&
                      txTransaksiNumericId == searchNumericId) ||
                  (txMulaiId != null && txMulaiId == referenceId) ||
                  (txMulaiId != null &&
                      txMulaiId.toString() == referenceId.toString()) ||
                  (txMulaiNumericId != null &&
                      txMulaiNumericId == searchNumericId)) {
                final notifMessageLower =
                    (notifMessage ?? '').toString().toLowerCase();
                final txJenisTransLower =
                    (tx['jenis_transaksi'] ?? '').toString().toLowerCase();

                if ((jenisTabunganFromNotif == null ||
                        jenisTabunganFromNotif.isEmpty) &&
                    notifMessageLower.contains('setoran') &&
                    (txJenisTransLower.contains('pencairan') ||
                        txJenisTransLower.contains('keluar'))) {
                  if (kDebugMode) {
                    debugPrint(
                      '[NotifikasiPage] SKIPPING pencairan/keluar match for setoran notification: ${tx['jenis_transaksi']} - ${tx['id_transaksi']}',
                    );
                  }
                } else {
                  bool statusMatches = true;
                  bool jenisMatches = true;

                  if (statusFromNotif != null && statusFromNotif.isNotEmpty) {
                    final txStatus = (tx['status'] ?? '')
                        .toString()
                        .toLowerCase();
                    final notifStatusLower = statusFromNotif.toLowerCase();
                    statusMatches =
                        (notifStatusLower == 'berhasil' &&
                            (txStatus == 'approved' ||
                                txStatus == 'berhasil')) ||
                        (notifStatusLower == 'ditolak' &&
                            (txStatus == 'rejected' ||
                                txStatus == 'ditolak')) ||
                        (notifStatusLower == 'menunggu' &&
                            (txStatus == 'pending' || txStatus == 'menunggu'));
                  }

                  if (jenisTabunganFromNotif != null &&
                      jenisTabunganFromNotif.isNotEmpty) {
                    final txJenis = (tx['jenis_tabungan'] ?? '')
                        .toString()
                        .toLowerCase();
                    final notifJenisLower =
                        jenisTabunganFromNotif.toLowerCase();
                    jenisMatches =
                        txJenis.contains(notifJenisLower) ||
                        notifJenisLower.contains(txJenis);
                  }

                  if (statusMatches && jenisMatches) {
                    if (kDebugMode) {
                      debugPrint(
                        '[NotifikasiPage] ✓✓✓ MATCHED by ID with status & jenis validation! Transaction: ${tx['jenis_transaksi']} - Rp ${tx['jumlah']} - Status: ${tx['status']} - Jenis: ${tx['jenis_tabungan']}',
                      );
                    }
                    return tx;
                  }
                }
              }
            }

            if (tabKeluarId != null &&
                txKeterangan.contains('[tabungan_keluar_id=$tabKeluarId]')) {
              if (kDebugMode) {
                debugPrint(
                  '[NotifikasiPage] ✓✓✓ MATCHED by keterangan tabungan_keluar_id! Transaction: ${tx['jenis_transaksi']} - Rp ${tx['jumlah']}',
                );
              }
              return tx;
            }
          }

          if (notifMessage != null && notifMessage.trim().isNotEmpty) {
            final notifMsgNorm = notifMessage.trim().toLowerCase();
            for (final tx in transactions) {
              final txKeterangan = (tx['keterangan'] ?? '')
                  .toString()
                  .trim()
                  .toLowerCase();
              if (txKeterangan.isEmpty) continue;

              if (txKeterangan == notifMsgNorm ||
                  txKeterangan.contains(notifMsgNorm) ||
                  notifMsgNorm.contains(txKeterangan)) {
                final txStatus = (tx['status'] ?? '').toString().toLowerCase();
                final statusCandidate = statusFromNotif?.toLowerCase().trim();
                final statusMatches =
                    statusCandidate == null ||
                    statusCandidate.isEmpty ||
                    (statusCandidate == 'berhasil' &&
                        (txStatus == 'approved' || txStatus == 'berhasil')) ||
                    (statusCandidate == 'ditolak' &&
                        (txStatus == 'rejected' || txStatus == 'ditolak')) ||
                    (statusCandidate == 'menunggu' &&
                        (txStatus == 'pending' || txStatus == 'menunggu'));

                if (statusMatches) {
                  if (kDebugMode) {
                    debugPrint(
                      '[NotifikasiPage] ✓✓✓ MATCHED by notif message keterangan! Transaction: ${tx['jenis_transaksi']} - Rp ${tx['jumlah']} - Status: ${tx['status']} - Keterangan: ${tx['keterangan']}',
                    );
                  }
                  return tx;
                }
              }
            }
          }

          if (isTransfer && transferAmount != null) {
            if (kDebugMode) {
              debugPrint(
                '[NotifikasiPage] Trying transfer amount-based matching (amount=$transferAmount)...',
              );
            }
            Map<String, dynamic>? bestTransferMatch;
            for (final tx in transactions) {
              final txJenis = (tx['jenis_transaksi'] ?? '')
                  .toString()
                  .toLowerCase();
              if (txJenis != 'transfer_keluar') continue;
              final txAmount = tx['jumlah'];
              if (txAmount != null &&
                  txAmount.toString() == transferAmount.toString()) {
                if (bestTransferMatch == null) {
                  bestTransferMatch = tx;
                } else {
                  final currentId =
                      int.tryParse(
                        (bestTransferMatch['id_transaksi'] ?? 0).toString(),
                      ) ??
                      0;
                  final newId =
                      int.tryParse((tx['id_transaksi'] ?? 0).toString()) ?? 0;
                  if (newId > currentId) {
                    bestTransferMatch = tx;
                  }
                }
              }
            }
            if (bestTransferMatch != null) {
              if (kDebugMode) {
                debugPrint(
                  '[NotifikasiPage] ✓✓✓ MATCHED transfer by amount! Transaction: ${bestTransferMatch['jenis_transaksi']} - id=${bestTransferMatch['id_transaksi']}',
                );
              }
              return bestTransferMatch;
            }
          }

          if (isReceiveTransfer && receiveTransferAmount != null) {
            if (kDebugMode) {
              debugPrint(
                '[NotifikasiPage] Trying receive transfer (transfer_masuk) amount-based matching (amount=$receiveTransferAmount)...',
              );
            }
            Map<String, dynamic>? bestReceiveMatch;
            for (final tx in transactions) {
              final txJenis = (tx['jenis_transaksi'] ?? '')
                  .toString()
                  .toLowerCase();
              if (txJenis != 'transfer_masuk') continue;
              final txAmount = tx['jumlah'];
              if (txAmount != null &&
                  txAmount.toString() == receiveTransferAmount.toString()) {
                if (bestReceiveMatch == null) {
                  bestReceiveMatch = tx;
                } else {
                  final currentId =
                      int.tryParse(
                        (bestReceiveMatch['id_transaksi'] ?? 0).toString(),
                      ) ??
                      0;
                  final newId =
                      int.tryParse((tx['id_transaksi'] ?? 0).toString()) ?? 0;
                  if (newId > currentId) {
                    bestReceiveMatch = tx;
                  }
                }
              }
            }
            if (bestReceiveMatch != null) {
              if (kDebugMode) {
                debugPrint(
                  '[NotifikasiPage] ✓✓✓ MATCHED receive transfer by amount! Transaction: ${bestReceiveMatch['jenis_transaksi']} - id=${bestReceiveMatch['id_transaksi']}',
                );
              }
              return bestReceiveMatch;
            }
          }

          if (isPinjaman && notifMessage != null && notifMessage.isNotEmpty) {
            if (kDebugMode) {
              debugPrint(
                '[NotifikasiPage] Trying pinjaman keterangan-based matching...',
              );
            }
            final notifMsgNorm = notifMessage.trim().toLowerCase();
            Map<String, dynamic>? bestMatch;
            for (final tx in transactions) {
              final txJenis = (tx['jenis_transaksi'] ?? '')
                  .toString()
                  .toLowerCase();
              if (!txJenis.contains('pinjaman')) continue;
              if (!_transactionMatchesExpectedPinjamanType(
                tx,
                expectedPinjamanType,
              )) {
                continue;
              }
              final txKeterangan = (tx['keterangan'] ?? '')
                  .toString()
                  .trim()
                  .toLowerCase();
              if (txKeterangan == notifMsgNorm) {
                bestMatch = tx;
                break;
              }
              if (txKeterangan.isNotEmpty &&
                  (txKeterangan.contains(notifMsgNorm) ||
                      notifMsgNorm.contains(txKeterangan))) {
                bestMatch = tx;
                break;
              }
              if (pinjamanAmount != null && bestMatch == null) {
                final txAmount = tx['jumlah'];
                if (txAmount != null &&
                    txAmount.toString() == pinjamanAmount.toString()) {
                  bestMatch = tx;
                }
              }
            }
            if (bestMatch != null) {
              if (kDebugMode) {
                debugPrint(
                  '[NotifikasiPage] ✓✓✓ MATCHED pinjaman by keterangan! Transaction: ${bestMatch['jenis_transaksi']} - id=${bestMatch['id_transaksi']}',
                );
              }
              return bestMatch;
            }
          }

          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] ✗ No matching transaction found in API response for referenceId=$referenceId',
            );
          }

          if (jenisTabunganFromNotif != null &&
              jenisTabunganFromNotif.isNotEmpty &&
              !isPinjaman &&
              !isTransfer &&
              !isReceiveTransfer) {
            if (kDebugMode) {
              debugPrint(
                '[NotifikasiPage] Attempting fallback matching by jenis_tabungan=$jenisTabunganFromNotif and status=$statusFromNotif',
              );
            }
            final notifJenisLower = jenisTabunganFromNotif.toLowerCase();
            for (final tx in transactions) {
              final txJenis = (tx['jenis_tabungan'] ?? '').toString().toLowerCase();
              final txJenisTrans = (tx['jenis_transaksi'] ?? '').toString().toLowerCase();

              final jenisMatch = txJenis.contains(notifJenisLower) ||
                  notifJenisLower.contains(txJenis) ||
                  (txJenisTrans == 'simpanan_pokok' &&
                      notifJenisLower.contains('pokok')) ||
                  (txJenisTrans == 'simpanan_wajib' &&
                      notifJenisLower.contains('wajib'));

              if (!jenisMatch) {
                continue;
              }

              bool statusMatches = true;
              if (statusFromNotif != null && statusFromNotif.isNotEmpty) {
                final txStatus = (tx['status'] ?? '').toString().toLowerCase();
                final notifStatusLower = statusFromNotif.toLowerCase();
                statusMatches =
                    (notifStatusLower == 'berhasil' &&
                        (txStatus == 'approved' || txStatus == 'berhasil')) ||
                    (notifStatusLower == 'ditolak' &&
                        (txStatus == 'rejected' || txStatus == 'ditolak')) ||
                    (notifStatusLower == 'menunggu' &&
                        (txStatus == 'pending' || txStatus == 'menunggu'));
              }

              if (statusMatches) {
                if (kDebugMode) {
                  debugPrint(
                    '[NotifikasiPage] ✓✓✓ MATCHED by fallback jenis_tabungan! Transaction: ${tx['jenis_transaksi']} - Rp ${tx['jumlah']} - Jenis: ${tx['jenis_tabungan']} - Status: ${tx['status']}',
                  );
                }
                return tx;
              }
            }
          }

          if (directTransactionId != null) {
            final directData = await _fetchTransactionDetailById(
              directTransactionId,
            );
            if (directData != null) {
              if (!isPinjaman ||
                  _transactionMatchesExpectedPinjamanType(
                    directData,
                    expectedPinjamanType,
                  )) {
                if (kDebugMode) {
                  debugPrint(
                    '[NotifikasiPage] ✓✓✓ MATCHED by direct detail fetch id=$directTransactionId',
                  );
                }
                return directData;
              }
            }
          }
        } else {
          if (kDebugMode) {
            debugPrint(
              '[NotifikasiPage] ✗ API response missing data or success is not true. Body: $body',
            );
          }
        }
      } else {
        if (kDebugMode) {
          debugPrint(
            '[NotifikasiPage] ✗ API request failed with status: ${response.statusCode}',
          );
          debugPrint('[NotifikasiPage] Response body: ${response.body}');
        }
      }

      return null;
    } catch (e) {
      if (kDebugMode) {
        debugPrint(
          '[NotifikasiPage] ✗✗✗ ERROR fetching transaction from API: $e',
        );
      }
      return null;
    }
  }

  int? _extractTrailingNumericId(dynamic value) {
    if (value == null) return null;
    final raw = value.toString().trim();
    if (raw.isEmpty) return null;

    final direct = int.tryParse(raw);
    if (direct != null) return direct;

    final match = RegExp(r'(\d+)$').firstMatch(raw);
    if (match == null) return null;
    return int.tryParse(match.group(1)!);
  }

  int? _extractNoCicilanFromMessage(String message) {
    final raw = message.trim();
    if (raw.isEmpty) return null;

    final match = RegExp(
      r'cicilan\s+(?:pinjaman\s+)?ke-?\s*(\d+)',
      caseSensitive: false,
    ).firstMatch(raw);
    if (match == null) return null;
    return int.tryParse(match.group(1) ?? '');
  }

  List<int> _extractCicilanIdsFromNotif(Map<String, dynamic>? notifParsed) {
    if (notifParsed == null || notifParsed.isEmpty) return const <int>[];

    final ids = <int>{};

    final single = _extractTrailingNumericId(notifParsed['cicilan_id']);
    if (single != null && single > 0) {
      ids.add(single);
    }

    final rawList = notifParsed['cicilan_ids'];
    if (rawList is List) {
      for (final item in rawList) {
        final parsed = _extractTrailingNumericId(item);
        if (parsed != null && parsed > 0) {
          ids.add(parsed);
        }
      }
    } else if (rawList is String && rawList.trim().isNotEmpty) {
      final matches = RegExp(r'(\d+)').allMatches(rawList);
      for (final m in matches) {
        final parsed = int.tryParse(m.group(1) ?? '');
        if (parsed != null && parsed > 0) {
          ids.add(parsed);
        }
      }
    }

    return ids.toList();
  }

  bool _statusMatchesNotifExpectation(
    dynamic txStatus,
    String? expectedStatusFromNotif,
  ) {
    final expected = (expectedStatusFromNotif ?? '').toString().toLowerCase();
    if (expected.isEmpty || expected == 'menunggu') return true;

    final tx = (txStatus ?? '').toString().toLowerCase().trim();

    if (expected == 'berhasil') {
      return tx == 'approved' ||
          tx == 'success' ||
          tx == 'berhasil' ||
          tx == 'paid' ||
          tx == 'lunas' ||
          tx == 'disetujui';
    }

    if (expected == 'ditolak') {
      return tx == 'rejected' ||
          tx == 'ditolak' ||
          tx == 'failed' ||
          tx == 'error';
    }

    return true;
  }

  Future<Map<String, dynamic>?> _resolveTxRefFromCicilanIds(
    List<int> cicilanIds, {
    String? expectedStatusFromNotif,
  }) async {
    try {
      if (cicilanIds.isEmpty) return null;

      final user = await EventPref.getUser();
      if (user == null || (user.id ?? '').isEmpty) return null;

      final response = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_riwayat_transaksi.php'),
            body: {'id_pengguna': user.id ?? ''},
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode != 200) return null;

      final body = jsonDecode(response.body);
      if (body is! Map || body['data'] is! List) return null;

      final transactions = (body['data'] as List)
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();

      Map<String, dynamic>? best;
      int bestId = 0;

      for (final tx in transactions) {
        final jenis = (tx['jenis_transaksi'] ?? '').toString().toLowerCase();
        if (!jenis.contains('pembayaran_pinjaman')) continue;

        if (!_statusMatchesNotifExpectation(
          tx['status'],
          expectedStatusFromNotif,
        )) {
          continue;
        }

        final keterangan = (tx['keterangan'] ?? '').toString().toLowerCase();
        final hasMarker = cicilanIds.any(
          (id) =>
              keterangan.contains('[cicilan_id:$id]') ||
              keterangan.contains('[cash_requested cicilan $id]'),
        );
        if (!hasMarker) continue;

        final txId =
            _extractTrailingNumericId(tx['id_transaksi'] ?? tx['id']) ?? 0;
        final txNo = (tx['no_transaksi'] ?? '').toString().trim();
        final bestNo = (best?['no_transaksi'] ?? '').toString().trim();

        if (best == null) {
          best = tx;
          bestId = txId;
          continue;
        }

        final hasNoNow = txNo.isNotEmpty && txNo != '0';
        final hasNoBest = bestNo.isNotEmpty && bestNo != '0';

        if (hasNoNow && !hasNoBest) {
          best = tx;
          bestId = txId;
          continue;
        }

        if (hasNoNow == hasNoBest && txId > bestId) {
          best = tx;
          bestId = txId;
        }
      }

      return best;
    } catch (_) {
      return null;
    }
  }

  int? _extractTenorFromMessage(String message) {
    final raw = message.trim();
    if (raw.isEmpty) return null;

    final match = RegExp(
      r'cicilan\s+(?:pinjaman\s+)?ke-?\s*\d+\s+dari\s+(\d+)',
      caseSensitive: false,
    ).firstMatch(raw);
    if (match == null) return null;
    return int.tryParse(match.group(1) ?? '');
  }

  Future<Map<String, dynamic>?> _fetchTransactionDetailById(dynamic id) async {
    try {
      final parsedId = _extractTrailingNumericId(id);
      if (parsedId == null || parsedId <= 0) return null;

      final response = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_detail_transaksi.php'),
            body: {'id_transaksi': parsedId.toString()},
          )
          .timeout(const Duration(seconds: 10));

      if (response.statusCode != 200) return null;

      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (body['success'] == true && body['data'] is Map) {
        return Map<String, dynamic>.from(body['data'] as Map);
      }

      return null;
    } catch (_) {
      return null;
    }
  }

  DateTime? _parseNotifDate(dynamic v) {
    if (v == null) return null;
    try {
      if (v is DateTime) return v;
      if (v is int) {
        if (v.abs() > 1000000000000) {
          return DateTime.fromMillisecondsSinceEpoch(v).toLocal();
        }
        return DateTime.fromMillisecondsSinceEpoch(v * 1000).toLocal();
      }
      final raw = v.toString().trim();
      if (raw.isEmpty) return null;

      try {
        final dt = DateTime.parse(raw);
        final hasTimezone = raw.contains('Z') ||
            raw.contains('+') ||
            (raw.length > 19 && raw.substring(10).contains('-') && raw.substring(10).indexOf('-') > 2);
        return hasTimezone ? dt.toLocal() : dt;
      } catch (_) {}

      try {
        final dt = DateFormat('yyyy-MM-dd HH:mm:ss').parseLoose(raw);
        final hasTimezone = raw.contains('Z') ||
            raw.contains('+') ||
            (raw.length > 19 && raw.substring(10).contains('-') && raw.substring(10).indexOf('-') > 2);
        return hasTimezone ? dt.toLocal() : dt;
      } catch (_) {}
    } catch (_) {}
    return null;
  }

  String _formatTime(String dateStr) {
    try {
      final date = _parseNotifDate(dateStr);
      if (date == null) return 'Notifikasi';
      final now = DateTime.now();
      final diff = now.difference(date);

      if (diff.isNegative || diff.inSeconds < 60) return 'Baru saja';
      if (diff.inMinutes < 60) return '${diff.inMinutes} menit lalu';
      if (diff.inHours < 24) return '${diff.inHours} jam lalu';
      if (diff.inDays < 7) return '${diff.inDays} hari lalu';

      return DateFormat('dd MMM yyyy').format(date);
    } catch (_) {
      return 'Notifikasi';
    }
  }

  IconData _getIconForType(String type) {
    switch (type) {
      case 'transaksi':
        return Icons.payment;
      case 'promo':
        return Icons.local_offer;
      case 'pinjaman':
        return Icons.attach_money;
      case 'cicilan_pending':
        return Icons.hourglass_bottom;
      case 'sistem':
        return Icons.info_outline;
      case 'peringatan':
        return Icons.warning_amber;
      case 'simpanan_pokok':
        return Icons.account_balance_wallet;
      default:
        return Icons.notifications;
    }
  }

  Color _getColorForType(String type) {
    switch (type) {
      case 'transaksi':
        return const Color(0xFF4CAF50);
      case 'promo':
        return const Color(0xFFFF9800);
      case 'pinjaman':
        return const Color(0xFF2196F3);
      case 'cicilan_pending':
        return const Color(0xFFFF9800);
      case 'sistem':
        return const Color(0xFF9C27B0);
      case 'peringatan':
        return const Color(0xFFF44336);
      case 'simpanan_pokok':
        return const Color(0xFF4CAF50);
      default:
        return const Color(0xFFFF4D00);
    }
  }

  String? _getStatusFromNotif(Map<String, dynamic> n) {
    return NotifikasiHelper.statusFromNotif(n);
  }

  bool _isInfoOnlyCicilanDiajukanNotif(Map<String, dynamic> notif) {
    return NotifikasiHelper.isInfoOnlyCicilanDiajukanNotif(notif);
  }

  Color _getColorForStatus(String status) {
    switch (status) {
      case 'menunggu':
        return const Color(0xFFFF9800);
      case 'berhasil':
        return const Color(0xFF4CAF50);
      case 'ditolak':
        return const Color(0xFFF44336);
      default:
        return const Color(0xFFFF4D00);
    }
  }

  IconData _getIconForStatus(String status) {
    switch (status) {
      case 'menunggu':
        return Icons.hourglass_bottom;
      case 'berhasil':
        return Icons.check_circle;
      case 'ditolak':
        return Icons.cancel;
      default:
        return Icons.notifications;
    }
  }

  String _normalizeNotificationMessage(String message) {
    if (message.isEmpty) return message;
    final normalizedPinjaman = message.replaceFirst(
      'Pengajuan Pinjaman Anda sebesar ',
      'Pengajuan Pinjaman sebesar ',
    );

    final normalizedSaldo = normalizedPinjaman
        .replaceFirst(
          RegExp(
            r'\.?\s*Saldo\s+bebas\s+saat\s+ini\s+Rp\s*[0-9\.,]+\s*$',
            caseSensitive: false,
          ),
          '',
        )
        .trim();

    final legacyRejected = RegExp(
      r'^(Pencairan sebesar Rp\s*[0-9\.,]+ dari Tabungan\s+.+?)\s+ditolak,\s*Silahkan\s+hubungi\s+admin\s+untuk\s+informasi\s+lebih\s+lanjut\.\s*Alasan:\s*(.+)$',
      caseSensitive: false,
    ).firstMatch(normalizedSaldo);

    if (legacyRejected != null) {
      final base = (legacyRejected.group(1) ?? '').trim();
      final reason = (legacyRejected.group(2) ?? '').trim();
      if (base.isNotEmpty && reason.isNotEmpty) {
        return '$base ditolak dengan alasan: $reason. Silahkan hubungi admin untuk informasi lebih lanjut.';
      }
    }

    return normalizedSaldo;
  }

  Widget _buildNotificationCard(
    Map<String, dynamic> notif,
    int index,
    List<Map<String, dynamic>> list,
  ) {
    final isRead = notif['read'] ?? false;
    final type = notif['type'] ?? 'sistem';
    final title = notif['title'] ?? 'Notifikasi';
    final message = _normalizeNotificationMessage(
      (notif['message'] ?? '').toString(),
    );
    final time = notif['created_at'] ?? '';
    final status = _getStatusFromNotif(notif);
    final iconData = status != null
        ? _getIconForStatus(status)
        : _getIconForType(type);
    final color = status != null
        ? _getColorForStatus(status)
        : _getColorForType(type);

    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
        vertical: ResponsiveHelper.hp(context, 1.0),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(12),
        child: Material(
          color: Theme.of(context).cardColor,
          child: InkWell(
            onTap: () => _onNotificationTap(index, list),
            child: Container(
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
              decoration: BoxDecoration(
                color: (isRead
                    ? Theme.of(context).cardColor
                    : color.withOpacity(0.06)),
                border: Border(left: BorderSide(color: color, width: 4)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        width: ResponsiveHelper.wp(context, 10.7),
                        height: ResponsiveHelper.hp(context, 5.0),
                        decoration: BoxDecoration(
                          color: color.withOpacity(0.1),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Center(
                          child: Icon(iconData,
                              color: color, size: ResponsiveHelper.sp(context, 22)),
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Expanded(
                                  child: Text(
                                    title,
                                    style: GoogleFonts.roboto(
                                      fontSize: ResponsiveHelper.sp(context, 14),
                                      fontWeight: isRead
                                          ? FontWeight.w400
                                          : FontWeight.w700,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                const SizedBox.shrink(),
                              ],
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                            Text(
                              _formatTime(time),
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: Theme.of(
                                  context,
                                ).textTheme.bodySmall?.color,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  Text(
                    message,
                    style: GoogleFonts.roboto(
                      fontSize: ResponsiveHelper.sp(context, 13),
                      color: Theme.of(context).textTheme.bodyMedium?.color,
                      height: 1.5,
                    ),
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    final theme = Theme.of(context);
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
            Icon(Icons.notifications_none,
              size: ResponsiveHelper.sp(context, 80), color: theme.dividerColor),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
          Text(
            'Tidak ada notifikasi',
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 16),
              fontWeight: FontWeight.w600,
              color: theme.textTheme.bodyLarge?.color,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          Text(
            'Notifikasi baru akan muncul di sini',
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 13),
              color: theme.textTheme.bodySmall?.color,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildErrorState() {
    final theme = Theme.of(context);
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
            Icon(Icons.error_outline,
              size: ResponsiveHelper.sp(context, 80), color: Colors.red[300]),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
          Text(
            'Gagal memuat notifikasi',
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 16),
              fontWeight: FontWeight.w600,
              color: theme.textTheme.bodyLarge?.color,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
          Text(
            _errorMessage ?? 'Terjadi kesalahan saat memuat data',
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 12),
              color: theme.textTheme.bodySmall?.color,
            ),
            textAlign: TextAlign.center,
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
          ElevatedButton(
            onPressed: _loadNotifications,
            child: Text('Coba Lagi', style: GoogleFonts.roboto()),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      body: SafeArea(
        top: false,
        child: Column(
          children: [
            Container(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 3.2),
                MediaQuery.of(context).padding.top + ResponsiveHelper.hp(context, 2.0),
                ResponsiveHelper.wp(context, 3.2),
                ResponsiveHelper.hp(context, 2.0),
              ),
              width: double.infinity,
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Color(0xFFFF4C00), Color(0xFFFF6B2C)],
                ),
              ),
              child: Stack(
                alignment: Alignment.center,
                children: [
                  Align(
                    alignment: Alignment.centerLeft,
                    child: GestureDetector(
                      onTap: () => Navigator.of(context).maybePop(),
                      child: Icon(
                        Icons.arrow_back,
                        color: Colors.white,
                        size: ResponsiveHelper.sp(context, 26),
                      ),
                    ),
                  ),
                  Center(
                    child: Text(
                      'Notifikasi',
                      textAlign: TextAlign.center,
                      style: GoogleFonts.roboto(
                        color: Colors.white,
                        fontWeight: FontWeight.w700,
                        fontSize: ResponsiveHelper.sp(context, 18),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Expanded(
              child: _isLoading
                  ? Center(
                      child: CircularProgressIndicator(
                        valueColor: AlwaysStoppedAnimation<Color>(
                          const Color(0xFFFF4D00),
                        ),
                      ),
                    )
                  : (_errorMessage != null
                        ? _buildErrorState()
                        : (_notifications.isEmpty
                              ? _buildEmptyState()
                              : RefreshIndicator(
                                  onRefresh: _loadNotifications,
                                  color: const Color(0xFFFF4D00),
                                  child: ListView.builder(
                                    padding: EdgeInsets.fromLTRB(
                                      0,
                                      ResponsiveHelper.hp(context, 1.0),
                                      0,
                                      ResponsiveHelper.hp(context, 1.0) +
                                          ResponsiveHelper.navigationBarHeight(context),
                                    ),
                                    itemCount: _notifications.length,
                                    itemBuilder: (context, index) {
                                      return _buildNotificationCard(
                                        _notifications[index],
                                        index,
                                        _notifications,
                                      );
                                    },
                                  ),
                                ))),
            ),
          ],
        ),
      ),
    );
  }
}