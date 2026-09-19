import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/config/api.dart';
import 'package:flutter/foundation.dart';
import 'package:intl/intl.dart';
import 'package:http/http.dart' as http;

class NotifikasiHelper {
  static Future<void> triggerBadgeUpdate() async {
    try {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] 🔔 triggerBadgeUpdate() called');
      final unreadCount = await getUnreadCount();
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] 📊 Current unread count: $unreadCount');
      onNotificationsChanged.value++;
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ✅ Badge update triggered!');
    } catch (e) {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ❌ ERROR in triggerBadgeUpdate: $e');
    }
  }

  static Future<void> markAllAsReadOnServer() async {
    try {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] 🌐 markAllAsReadOnServer() START');
      final user = await EventPref.getUser();
      if (user == null || (user.id ?? '').isEmpty) return;
      final userId = user.id.toString();
      final prefs = await SharedPreferences.getInstance();
      final existing = prefs.getString('notifications') ?? '[]';
      final List<dynamic> list = jsonDecode(existing);
      List<String> unreadIds = [];
      for (var n in list) {
        if (n is Map<String, dynamic>) {
          if ((n['read'] ?? false) == false) {
            final nid = n['id'];
            if (nid != null) unreadIds.add(nid.toString());
          }
        }
      }
      for (final nid in unreadIds) {
        try {
          final response = await http
              .post(
                Uri.parse('${Api.baseUrl}/update_notifikasi_read.php'),
                body: {'id_notifikasi': nid, 'id_pengguna': userId},
              )
              .timeout(const Duration(seconds: 5));
          if (response.statusCode == 200) {
            try {
              final json = jsonDecode(response.body);
              if (kDebugMode) {
                if (json['success'] == true) {
                  debugPrint(
                    '[NotifikasiHelper] ✅ Server mark: nid=$nid SUCCESS',
                  );
                } else {
                  debugPrint(
                    '[NotifikasiHelper] ⚠️ Server mark failed: ${json['message']}',
                  );
                }
              }
            } catch (e) {
              if (kDebugMode)
                debugPrint('[NotifikasiHelper] ⚠️ Response parse error: $e');
            }
          }
        } catch (e) {
          if (kDebugMode)
            debugPrint('[NotifikasiHelper] ⚠️ Error marking nid=$nid: $e');
        }
      }
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ✅ markAllAsReadOnServer() SUCCESS');
    } catch (e) {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ❌ ERROR in markAllAsReadOnServer: $e');
    }
  }

  static Future<void> markAllAsRead() async {
    try {
      if (kDebugMode) debugPrint('[NotifikasiHelper] 🔵 markAllAsRead() START');
      final prefs = await SharedPreferences.getInstance();
      final user = await EventPref.getUser();
      final ownerId = _ownerIdFromUser(user);
      final storedOwnerId = prefs.getString('notifications_owner_id') ?? '';
      final existing = prefs.getString('notifications') ?? '[]';
      final List<dynamic> list = jsonDecode(existing);
      bool changed = false;
      for (var n in list) {
        if (n is Map<String, dynamic>) {
          final isForThisUser = isForOwner(
            n,
            ownerId,
            fallbackOwnerId: storedOwnerId,
          );
          if (isForThisUser && ((n['read'] ?? false) == false)) {
            n['read'] = true;
            changed = true;
          }
        }
      }
      if (changed) {
        await prefs.setString('notifications', jsonEncode(list));
      }
      await triggerBadgeUpdate();
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ✅ markAllAsRead() SUCCESS');
    } catch (e) {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ❌ ERROR in markAllAsRead: $e');
    }
  }

  static final ValueNotifier<int> onNotificationsChanged = ValueNotifier<int>(
    0,
  );

  static String _ownerIdFromUser(dynamic user) {
    try {
      final idVal = user?.id?.toString() ?? '';
      if (idVal.isNotEmpty) return idVal;
      final hpVal = user?.no_hp?.toString() ?? '';
      if (hpVal.isNotEmpty) return hpVal;
    } catch (_) {}
    return '';
  }

  static bool isForOwner(
    Map<String, dynamic> n,
    String ownerId, {
    String? fallbackOwnerId,
  }) {
    if (ownerId.isEmpty) return true;
    final owner = (n['owner_id'] ?? '').toString();
    if (owner.isNotEmpty) return owner == ownerId;
    if (fallbackOwnerId != null && fallbackOwnerId.isNotEmpty) {
      return fallbackOwnerId == ownerId;
    }
    return true;
  }

  static String? statusFromNotif(Map<String, dynamic> n) {
    try {
      dynamic d = n['data'];
      if (d != null && d is String) {
        try {
          d = jsonDecode(d);
        } catch (_) {}
      }
      if (d != null && d is Map) {
        final s = (d['status'] ?? '').toString().toLowerCase();
        if (s.isNotEmpty) {
          if (s.contains('berhasil') ||
              s.contains('sukses') ||
              s.contains('success') ||
              s.contains('done'))
            return 'berhasil';
          if (s.contains('ditolak') ||
              s.contains('tolak') ||
              s.contains('rejected'))
            return 'ditolak';
          if (s.contains('menunggu') || s.contains('pending'))
            return 'menunggu';
        }
      }
    } catch (_) {}
    final title = (n['title'] ?? '').toString().toLowerCase();
    final message = (n['message'] ?? '').toString().toLowerCase();
    if (title.contains('disetujui') ||
        title.contains('berhasil') ||
        message.contains('berhasil') ||
        message.contains('sudah berhasil') ||
        message.contains('sukses') ||
        message.contains('telah berhasil')) {
      return 'berhasil';
    }
    if (title.contains('ditolak') || message.contains('ditolak'))
      return 'ditolak';
    if (title.contains('terima uang') ||
        title.contains('kirim uang') ||
        message.contains('terima uang') ||
        message.contains('kirim uang')) {
      return 'berhasil';
    }
    if (title.contains('pengajuan') ||
        title.contains('menunggu') ||
        title.contains('verifikasi') ||
        title.contains('diajukan') ||
        message.contains('pengajuan') ||
        message.contains('menunggu') ||
        message.contains('verifikasi') ||
        message.contains('diajukan')) {
      return 'menunggu';
    }
    return null;
  }

  static bool isInfoOnlyCicilanDiajukanNotif(Map<String, dynamic> notif) {
    final normalizedTitle = (notif['title'] ?? '')
        .toString()
        .toLowerCase()
        .trim()
        .replaceAll(RegExp(r'\s+'), ' ');
    return normalizedTitle == 'pembayaran cicilan diajukan' ||
        normalizedTitle == 'pembayaran cicilan pinjaman diajukan';
  }

  static List<Map<String, dynamic>> filterForOwner(
    List<dynamic> list,
    String ownerId, {
    String? fallbackOwnerId,
  }) {
    final safeCasted = <Map<String, dynamic>>[];
    for (final item in list) {
      try {
        if (item is Map) safeCasted.add(Map<String, dynamic>.from(item));
      } catch (_) {}
    }
    if (ownerId.isEmpty) return safeCasted;
    return safeCasted
        .where((n) => isForOwner(n, ownerId, fallbackOwnerId: fallbackOwnerId))
        .toList();
  }

  static Future<DateTime?> getLastSyncTime() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final lastSync = prefs.getString('notifications_last_sync');
      if (lastSync != null && lastSync.isNotEmpty) {
        return DateTime.parse(lastSync).toLocal();
      }
    } catch (_) {}
    return null;
  }

  static Future<void> setLastSyncTime(DateTime time) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('notifications_last_sync', time.toIso8601String());
    } catch (e) {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ⚠️ Failed to set last sync time: $e');
    }
  }

  static Future<void> clearAllNotifications() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove('notifications');
      await prefs.remove('notifications_owner_id');
      await prefs.remove('notifications_last_sync');
      await prefs.remove('last_local_notif');
      onNotificationsChanged.value++;
    } catch (e) {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ⚠️ Failed to clear notifications: $e');
    }
  }

  static bool _isExcludedNotification(Map<String, dynamic> n) {
    final title = (n['title'] ?? '').toString().toLowerCase();
    final msg = (n['message'] ?? '').toString().toLowerCase();
    final titleOrig = (n['title'] ?? '').toString();
    final type = (n['type'] ?? '').toString();

    if (title.contains('cashback') || msg.contains('cashback')) return true;

    if (type == 'cicilan_paid' ||
        type == 'cicilan_rejected' ||
        type == 'cicilan_pending')
      return false;
    if ((title.contains('pembayaran pinjaman') ||
            title.contains('pembayaran cicilan') ||
            msg.contains('pembayaran pinjaman') ||
            msg.contains('pembayaran cicilan')) &&
        (title.contains('ditolak') ||
            title.contains('disetujui') ||
            msg.contains('ditolak') ||
            msg.contains('disetujui'))) {
      return false;
    }

    final titleLowerForDecision = titleOrig.toLowerCase();
    if ((titleLowerForDecision.contains('pencairan disetujui') ||
            titleLowerForDecision.contains('pencairan berhasil') ||
            titleLowerForDecision.contains('pencairan ditolak')) ||
        (titleLowerForDecision.contains('withdrawal') &&
            (titleLowerForDecision.contains('approved') ||
                titleLowerForDecision.contains('rejected') ||
                titleLowerForDecision.contains('disetujui') ||
                titleLowerForDecision.contains('ditolak')))) {
      return false;
    }

    final titleLower = titleOrig.toLowerCase();
    if (titleLower.contains('setoran') &&
        (titleLower.contains('berhasil') ||
            titleLower.contains('ditolak') ||
            titleLower.contains('disetujui')))
      return false;

    if (titleLower.contains('pengajuan setoran') ||
        titleLower.contains('pencairan') ||
        titleLower.contains('withdrawal'))
      return false;

    final isProcessingText =
        msg.contains('sedang diproses') ||
        title.contains('sedang diproses') ||
        msg.contains('diproses') ||
        title.contains('diproses') ||
        msg.contains('menunggu') ||
        title.contains('menunggu') ||
        msg.contains('verifikasi') ||
        title.contains('verifikasi');

    if (type != 'pinjaman' &&
        type != 'pinjaman_kredit' &&
        type != 'simpanan_pokok' &&
        type != 'simpanan_wajib' &&
        isProcessingText)
      return true;

    return false;
  }

  static bool isExcludedNotification(Map<String, dynamic> n) =>
      _isExcludedNotification(n);

  static List<Map<String, dynamic>> mergeServerWithExisting(
    List<Map<String, dynamic>> serverFiltered,
    List<dynamic> existingList, {
    Set<String>? blacklist,
  }) {
    String contentKeyFor(Map<String, dynamic> n) {
      final t = (n['title'] ?? '').toString();
      final m = (n['message'] ?? '').toString();
      return '${t}|${m}';
    }

    final Map<String, Map<String, dynamic>> byId = {};
    final Map<String, Map<String, dynamic>> byContentKey = {};

    for (var e in existingList) {
      try {
        if (e is! Map) continue;
        final eMap = Map<String, dynamic>.from(e);
        if (_isExcludedNotification(eMap)) continue;
        if (blacklist?.contains(contentKeyFor(eMap)) ?? false) continue;
        final id = (eMap['id'] ?? '').toString();
        if (id.isNotEmpty && id != '0') {
          byId[id] = eMap;
        } else {
          final ck = '${contentKeyFor(eMap)}|${eMap['created_at'] ?? ''}';
          byContentKey[ck] = eMap;
        }
      } catch (_) {}
    }

    for (var n in serverFiltered) {
      try {
        if (blacklist?.contains(contentKeyFor(n)) ?? false) continue;
        final id = (n['id'] ?? '').toString();
        if (id.isNotEmpty && id != '0') {
          byId[id] = n;
        } else {
          final ck = '${contentKeyFor(n)}|${n['created_at'] ?? ''}';
          byContentKey[ck] = n;
        }
      } catch (_) {}
    }

    final all = <Map<String, dynamic>>[];
    for (var n in [...byId.values, ...byContentKey.values]) {
      final n2 = Map<String, dynamic>.from(n);
      String createdAt = (n2['created_at'] ?? n2['tanggal'] ?? '')
          .toString()
          .trim();
      if (createdAt.isEmpty) {
        createdAt = DateTime.now().toUtc().toIso8601String();
      }
      n2['created_at'] = createdAt;
      all.add(n2);
    }

    final Map<String, Map<String, dynamic>> uniqueSetoran = {};
    final List<Map<String, dynamic>> finalMerged = [];

    Map<String, dynamic>? asMap(dynamic raw) {
      if (raw is Map) return Map<String, dynamic>.from(raw);
      if (raw is String && raw.trim().isNotEmpty) {
        try {
          final parsed = jsonDecode(raw);
          if (parsed is Map) return Map<String, dynamic>.from(parsed);
        } catch (_) {}
      }
      return null;
    }

    for (var notif in all) {
      final title = (notif['title'] ?? '').toString().toLowerCase();
      if (title.contains('pengajuan setoran dikirim') || title.contains('pengajuan setoran tabungan')) {
        String id = '';
        String jenis = '';
        String noTransaksi = '';
        String amount = '';
        final data = asMap(notif['data']);
        if (data != null) {
          id =
              (data['mulai_id'] ??
                      data['id_mulai_nabung'] ??
                      data['id_transaksi'])
                  ?.toString() ??
              '';
          jenis = (data['jenis_tabungan'] ?? '').toString().trim();
          noTransaksi = (data['no_transaksi'] ?? '').toString().trim();
          amount = (data['amount'] ?? data['nominal'] ?? '').toString().trim();
        }

        final msg = (notif['message'] ?? '').toString().trim();
        final ref = id.isNotEmpty
            ? id
            : (noTransaksi.isNotEmpty ? noTransaksi : '$jenis|$amount|$msg');

        if (ref.isNotEmpty) {
          final normalizedTitle = (notif['title'] ?? '').toString()
              .replaceAll('Pengajuan Setoran Dikirim', 'Pengajuan Setoran Tabungan');
          final compositeKey = '$normalizedTitle|$ref';
          final existingNotif = uniqueSetoran[compositeKey];
          if (existingNotif == null) {
            uniqueSetoran[compositeKey] = notif;
          } else {
            try {
              final t1 = _parseToDate(notif['created_at']);
              final t2 = _parseToDate(existingNotif['created_at']);
              if (t1 != null && t2 != null && t1.isAfter(t2)) {
                uniqueSetoran[compositeKey] = notif;
              }
            } catch (_) {}
          }
          continue;
        }
      }
      finalMerged.add(notif);
    }
    finalMerged.addAll(uniqueSetoran.values);

    for (var notif in finalMerged) {
      String createdAt = (notif['created_at'] ?? notif['tanggal'] ?? '')
          .toString()
          .trim();
      if (createdAt.isEmpty) {
        createdAt = DateTime.now().toUtc().toIso8601String();
      }
      notif['created_at'] = createdAt;
    }

    final sorted = _sortNotificationsNewestFirst(finalMerged);
    return sorted;
  }

  // ✅ FIX: Konsisten tidak double-convert timezone
  // Server MySQL sudah SET SESSION time_zone = '+07:00'
  // Jadi string "2026-04-22 16:17:00" sudah WIB, TIDAK perlu toLocal() lagi
  static DateTime? _parseToDate(dynamic v) {
    if (v == null) return null;
    try {
      if (v is DateTime) return v;
      if (v is int) {
        if (v.abs() > 1000000000000)
          return DateTime.fromMillisecondsSinceEpoch(v).toLocal();
        return DateTime.fromMillisecondsSinceEpoch(v * 1000).toLocal();
      }
      if (v is double) {
        final intVal = v.toInt();
        if (intVal.abs() > 1000000000000)
          return DateTime.fromMillisecondsSinceEpoch(intVal).toLocal();
        return DateTime.fromMillisecondsSinceEpoch(intVal * 1000).toLocal();
      }
      final s = v.toString().trim();
      if (s.isEmpty) return null;

      // ISO 8601 dengan timezone info (ada Z atau +/-) → konversi ke local
      // ISO 8601 tanpa timezone info → anggap sudah WIB, jangan toLocal()
      try {
        final dt = DateTime.parse(s);
        final hasTimezone =
            s.contains('Z') ||
            s.contains('+') ||
            (s.length > 19 &&
                s.substring(10).contains('-') &&
                s.substring(10).indexOf('-') > 2);
        return hasTimezone ? dt.toLocal() : dt;
      } catch (_) {}

      // Format MySQL "yyyy-MM-dd HH:mm:ss" → sudah WIB dari server, jangan toLocal()
      try {
        return DateFormat('yyyy-MM-dd HH:mm:ss').parseLoose(s);
      } catch (_) {}

      // Fallback: regex timestamp angka
      final m = RegExp(r'\d{10,}').firstMatch(s);
      if (m != null) {
        final digits = m.group(0)!;
        final numVal = int.parse(digits);
        if (digits.length > 10)
          return DateTime.fromMillisecondsSinceEpoch(numVal).toLocal();
        return DateTime.fromMillisecondsSinceEpoch(numVal * 1000).toLocal();
      }
    } catch (_) {}
    return null;
  }

  static int? _extractNumericId(Map<String, dynamic> m) {
    try {
      final candidates = ['id_transaksi', 'id_mulai_nabung', 'id'];
      for (final k in candidates) {
        if (m.containsKey(k) && m[k] != null) {
          final n = int.tryParse(m[k].toString());
          if (n != null) return n;
        }
      }
    } catch (_) {}
    return null;
  }

  static List<Map<String, dynamic>> _sortNotificationsNewestFirst(
    List<Map<String, dynamic>> list,
  ) {
    if (list.isEmpty) return list;
    final sorted = List<Map<String, dynamic>>.from(list);

    for (var item in sorted) {
      String createdAtStr = (item['created_at'] ?? '').toString().trim();
      if (createdAtStr.isEmpty) {
        createdAtStr = (item['tanggal'] ?? '').toString().trim();
      }
      if (createdAtStr.isEmpty) {
        createdAtStr = DateTime.now().toUtc().toIso8601String();
      }
      item['created_at'] = createdAtStr;
    }

    if (kDebugMode) {
      debugPrint('[_sortNotificationsNewestFirst] INPUT (before sort):');
      for (int i = 0; i < sorted.length; i++) {
        final item = sorted[i];
        final parsed = _parseToDate(item['created_at']);
        debugPrint(
          '  [$i] raw="${item['created_at']}" parsed=$parsed title=${item['title']}',
        );
      }
    }

    sorted.sort((a, b) {
      final da = _parseToDate(a['created_at']);
      final db = _parseToDate(b['created_at']);
      if (da != null && db != null) {
        final cmp = db.compareTo(da);
        if (cmp != 0) return cmp;
      }
      if (da == null && db != null) return 1;
      if (da != null && db == null) return -1;
      final idA = int.tryParse((a['id'] ?? '').toString()) ?? 0;
      final idB = int.tryParse((b['id'] ?? '').toString()) ?? 0;
      return idB.compareTo(idA);
    });

    if (kDebugMode) {
      debugPrint('[_sortNotificationsNewestFirst] OUTPUT (after sort):');
      for (int i = 0; i < sorted.length; i++) {
        final item = sorted[i];
        final parsed = _parseToDate(item['created_at']);
        debugPrint(
          '  [$i] raw="${item['created_at']}" parsed=$parsed title=${item['title']}',
        );
      }
    }

    return sorted;
  }

  static List<Map<String, dynamic>> sortNotificationsNewestFirst(
    List<Map<String, dynamic>> list,
  ) {
    return _sortNotificationsNewestFirst(list);
  }

  static Future<void> initializeNotifications() async {
    final prefs = await SharedPreferences.getInstance();
    final user = await EventPref.getUser();
    final ownerId = _ownerIdFromUser(user);

    try {
      final existingRaw = prefs.getString('notifications') ?? '[]';
      final List<dynamic> existingList = jsonDecode(existingRaw);
      final filteredExisting = existingList
          .cast<Map<String, dynamic>>()
          .where((e) => !_isExcludedNotification(e))
          .toList();
      if (filteredExisting.length != existingList.length) {
        await prefs.setString('notifications', jsonEncode(filteredExisting));
        try {
          onNotificationsChanged.value++;
        } catch (_) {}
      }
    } catch (_) {}

    try {
      if (user != null && (user.id ?? '').isNotEmpty) {
        final serverList = await EventDB.getNotifications(user.id ?? '');
        if (kDebugMode)
          debugPrint(
            '[NotifikasiHelper] ✅ serverList received count=${serverList.length}',
          );

        if (serverList.isNotEmpty) {
          final filtered = serverList
              .where((n) {
                final t = (n['type'] ?? '').toString();
                final title = n['title'] ?? '';
                if (!(t == 'transaksi' ||
                    t == 'topup' ||
                    t == 'tabungan' ||
                    t == 'mulai_nabung' ||
                    t == 'pinjaman' ||
                    t == 'pinjaman_kredit' ||
                    t == 'cicilan_paid' ||
                    t == 'cicilan_rejected' ||
                    t == 'cicilan_pending' ||
                    t == 'withdrawal_pending' ||
                    t == 'withdrawal_approved' ||
                    t == 'withdrawal_rejected' ||
                    t == 'withdrawal_completed' ||
                    t == 'cairkan_tabungan' ||
                    t == 'approved' ||
                    t == 'rejected' ||
                    t == 'simpanan_pokok' ||
                    t == 'info' ||
                    t == 'maintenance' ||
                    t == 'bug' ||
                    t == 'update')) {
                  if (kDebugMode)
                    debugPrint(
                      '[NotifikasiHelper] ⚠️ FILTERED unknown type=$t title=$title',
                    );
                  return false;
                }
                if (_isExcludedNotification(n)) {
                  if (kDebugMode)
                    debugPrint(
                      '[NotifikasiHelper] ⚠️ FILTERED excluded title=$title',
                    );
                  return false;
                }
                return true;
              })
              .map((n) {
                return {
                  if (n['id'] != null) 'id': n['id'],
                  'type': n['type'] ?? 'transaksi',
                  'title': n['title'] ?? 'Notifikasi',
                  'message': n['message'] ?? '',
                  'created_at': n['created_at'] ?? n['tanggal'] ?? '',
                  'read': n['read'] ?? false,
                  'data': n['data'] ?? null,
                  if (ownerId.isNotEmpty) 'owner_id': ownerId,
                };
              })
              .toList();

          if (kDebugMode)
            debugPrint(
              '[NotifikasiHelper] 🔍 After filtering: accepted=${filtered.length}',
            );

          try {
            final existingRaw = prefs.getString('notifications') ?? '[]';
            final List<dynamic> existingList = jsonDecode(existingRaw);
            final safeExisting = filterForOwner(existingList, '');
            final merged = mergeServerWithExisting(
              List<Map<String, dynamic>>.from(filtered),
              safeExisting,
            );
            await prefs.setString('notifications', jsonEncode(merged));
            if (ownerId.isNotEmpty) {
              await prefs.setString('notifications_owner_id', ownerId);
            }
            try {
              onNotificationsChanged.value++;
            } catch (_) {}
            if (kDebugMode)
              debugPrint(
                '[NotifikasiHelper] ✅ initializeNotifications MERGED count=${merged.length}',
              );
          } catch (e) {
            if (kDebugMode)
              debugPrint('[NotifikasiHelper] ⚠️ MERGE FAILED: $e');
          }

          try {
            final hasTopup = filtered.any((n) {
              final t = (n['type'] ?? '').toString();
              final title = (n['title'] ?? '').toString().toLowerCase();
              final msg = (n['message'] ?? '').toString().toLowerCase();
              return t == 'topup' ||
                  title.contains('topup') ||
                  msg.contains('topup');
            });
            if (hasTopup) await EventDB.refreshSaldoForCurrentUser();
          } catch (e) {
            if (kDebugMode)
              debugPrint('initializeNotifications refreshSaldo error: $e');
          }
          return;
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('❌ initializeNotifications error: $e');
    }
  }

  static Future<void> addLocalNotification({
    required String type,
    required String title,
    required String message,
    Map<String, dynamic>? data,
    String? ownerId,
    bool persistToServer = true,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    final user = await EventPref.getUser();
    final resolvedOwnerId = (ownerId != null && ownerId.isNotEmpty)
        ? ownerId
        : _ownerIdFromUser(user);
    final existing = prefs.getString('notifications') ?? '[]';
    final List<dynamic> notifications = jsonDecode(existing);

    final candidate = {'type': type, 'title': title, 'message': message};
    if (_isExcludedNotification(candidate)) return;

    final now = DateTime.now().toUtc().add(const Duration(hours: 7));
    final duplicate = notifications.cast<Map<String, dynamic>>().any((n) {
      final t = (n['type'] ?? '').toString();
      final ti = (n['title'] ?? '').toString();
      final m = (n['message'] ?? '').toString();
      final nd = n['data'];
      final nOwner = (n['owner_id'] ?? '').toString();
      if (resolvedOwnerId.isNotEmpty && nOwner.isNotEmpty && nOwner != resolvedOwnerId)
        return false;
      if (t != type || ti != title || m != message) return false;
      final hasNewData = data != null && data.isNotEmpty;
      final ndMap = nd is Map ? nd : null;
      final hasExistingData = ndMap != null && ndMap.isNotEmpty;
      if (hasNewData && hasExistingData) {
        try {
          if (jsonEncode(nd) != jsonEncode(data)) return false;
        } catch (_) {
          return false;
        }
      } else if (hasNewData != hasExistingData) {
        return false;
      }
      try {
        final dt = _parseToDate(n['created_at'] ?? now.toIso8601String());
        if (dt != null && now.difference(dt).inMinutes <= 5) return true;
      } catch (_) {}
      return false;
    });

    if (duplicate) {
      if (kDebugMode)
        debugPrint(
          '[NotifikasiHelper] skipped duplicate local notification: $title',
        );
      return;
    }

    final nowStr =
        '${now.year.toString().padLeft(4, '0')}-'
        '${now.month.toString().padLeft(2, '0')}-'
        '${now.day.toString().padLeft(2, '0')} '
        '${now.hour.toString().padLeft(2, '0')}:'
        '${now.minute.toString().padLeft(2, '0')}:'
        '${now.second.toString().padLeft(2, '0')}';

    final newNotification = {
      'type': type,
      'title': title,
      'message': message,
      'created_at': nowStr,
      'read': false,
      'data': (data != null && data.isNotEmpty) ? data : null,
      if (resolvedOwnerId.isNotEmpty) 'owner_id': resolvedOwnerId,
    };

    notifications.insert(0, newNotification);
    final sortedNotifications = sortNotificationsNewestFirst(
      notifications.cast<Map<String, dynamic>>(),
    );
    await prefs.setString('notifications', jsonEncode(sortedNotifications));
    if (resolvedOwnerId.isNotEmpty) {
      await prefs.setString('notifications_owner_id', resolvedOwnerId);
    }
    await prefs.setString('last_local_notif', jsonEncode(newNotification));

    if (persistToServer) {
      try {
        final userId = (user?.id ?? '').toString().trim();
        if (userId.isNotEmpty) {
          final body = <String, String>{
            'id_pengguna': userId,
            'type': type,
            'title': title,
            'message': message,
            if (data != null && data.isNotEmpty) 'data': jsonEncode(data),
          };
          final response = await http
              .post(
                Uri.parse('${Api.baseUrl}/create_notification.php'),
                body: body,
              )
              .timeout(const Duration(seconds: 8));
          if (kDebugMode)
            debugPrint(
              '[NotifikasiHelper] server persist status=${response.statusCode} title=$title',
            );
        }
      } catch (e) {
        if (kDebugMode)
          debugPrint('[NotifikasiHelper] server persist failed: $e');
      }
    }

    try {
      onNotificationsChanged.value++;
    } catch (_) {}
    if (kDebugMode)
      debugPrint('[NotifikasiHelper] addLocalNotification stored: $title');
  }

  static Future<void> addNotification({
    required String type,
    required String title,
    required String message,
    Map<String, dynamic>? data,
  }) async {
    return addLocalNotification(
      type: type,
      title: title,
      message: message,
      data: data,
    );
  }

  static Future<int> getUnreadCount() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final user = await EventPref.getUser();
      final ownerId = _ownerIdFromUser(user);
      final storedOwnerId = prefs.getString('notifications_owner_id') ?? '';
      final existing = prefs.getString('notifications') ?? '[]';
      final List<dynamic> list = jsonDecode(existing);
      int unread = 0;
      for (var n in list) {
        if (n is Map<String, dynamic>) {
          final isForThisUser = isForOwner(
            n,
            ownerId,
            fallbackOwnerId: storedOwnerId,
          );
          if (isForThisUser && ((n['read'] ?? false) == false)) unread++;
        }
      }
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] getUnreadCount() = $unread');
      return unread;
    } catch (e) {
      if (kDebugMode)
        debugPrint('[NotifikasiHelper] ERROR in getUnreadCount: $e');
      return 0;
    }
  }
}
