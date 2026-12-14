import 'dart:convert';
import 'package:tabungan/page/pinjaman_belum_lunas_page.dart';
import 'package:tabungan/page/rincian_pinjaman_page.dart';
import 'package:tabungan/page/pilih_metode_pembayaran_page.dart';
import 'package:tabungan/page/pembayaran_page.dart';
import 'package:tabungan/page/simpanan_pokok_page.dart';
import 'package:flutter/material.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:get/get.dart';
import 'dart:io';
import 'package:flutter_dotenv/flutter_dotenv.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/launcer.dart';
import 'package:tabungan/login.dart';
import 'package:tabungan/page/daftar/register1.dart';
import 'package:tabungan/page/daftar/register2.dart';
import 'package:tabungan/page/aktivasi/setpin.dart';
import 'package:provider/provider.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/page/dashboard.dart';
import 'package:tabungan/page/profil.dart';
import 'package:tabungan/page/tabungan.dart';
import 'package:tabungan/page/lainnya.dart';
import 'package:tabungan/page/riwayat.dart';
import 'package:tabungan/page/pinjaman.dart';
import 'package:tabungan/page/ajukan_pinjaman.dart';
import 'package:tabungan/page/bayar_listrik.dart';
import 'package:tabungan/page/isi_pulsa.dart';
import 'package:tabungan/page/isi_kuota.dart';
import 'package:tabungan/page/mulai_menabung.dart';
import 'package:tabungan/page/minta_page.dart';
import 'package:tabungan/page/tentukan_jumlah_page.dart';
import 'package:tabungan/page/notifikasi.dart';
import 'package:tabungan/page/transaction_detail_page.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/page/pindai.dart';
import 'package:tabungan/controller/theme_controller.dart';
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'package:tabungan/page/test_toast.dart';
import 'package:intl/intl.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:tabungan/services/network_test_service.dart';
import 'package:tabungan/utils/app_messenger.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class MyHttpOverrides extends HttpOverrides {
  @override
  HttpClient createHttpClient(SecurityContext? context) {
    return super.createHttpClient(context)
      ..badCertificateCallback =
          (X509Certificate cert, String host, int port) => true;
  }
}

final FlutterLocalNotificationsPlugin _localNotificationsPlugin =
    FlutterLocalNotificationsPlugin();

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
  debugPrint('Handling a background message: ${message.messageId}');
  await _saveNotificationToLocal(message); // save to local
  // Avoid duplicate notification in background/terminated state.
  // If FCM already provides `notification` payload, Android system shows it.
  if (_shouldShowLocalNotification(message, isBackground: true)) {
    await _showLocalNotificationStatic(message);
  }
}

bool _shouldShowLocalNotification(
  RemoteMessage message, {
  required bool isBackground,
}) {
  if (!isBackground) return true;

  // In background, only show local notification for data-only payload.
  final bool hasSystemNotificationPayload = message.notification != null;
  if (hasSystemNotificationPayload) return false;

  final data = message.data;
  final title = (data['title'] ?? '').toString().trim();
  final body = (data['body'] ?? '').toString().trim();
  return title.isNotEmpty || body.isNotEmpty;
}

String _resolveNotificationTitle(RemoteMessage message) {
  final data = message.data;
  return (data['title'] ??
          data['notification_title'] ??
          message.notification?.title ??
          'Notifikasi')
      .toString();
}

String _resolveNotificationBody(RemoteMessage message) {
  final data = message.data;
  return (data['body'] ??
          data['message'] ??
          data['notification_body'] ??
          message.notification?.body ??
          'Anda menerima notifikasi baru')
      .toString();
}

Future<void> _showLocalNotificationStatic(RemoteMessage message) async {
  final FlutterLocalNotificationsPlugin plugin =
      FlutterLocalNotificationsPlugin();
  const AndroidInitializationSettings androidSettings =
      AndroidInitializationSettings('@mipmap/ic_launcher');
  await plugin.initialize(
    settings: const InitializationSettings(android: androidSettings),
  );
  final data = message.data;
  final title = _resolveNotificationTitle(message);
  final body = _resolveNotificationBody(message);
  await plugin.show(
    id: message.hashCode,
    title: title,
    body: body,
    notificationDetails: NotificationDetails(
      android: AndroidNotificationDetails(
        'high_importance_channel',
        'Notifikasi Penting',
        channelDescription: 'Channel notifikasi utama',
        color: Color(0xFFFF6B35),
        styleInformation: BigTextStyleInformation(body.toString()),
        importance: Importance.max,
        priority: Priority.high,
        sound: RawResourceAndroidNotificationSound(
          'notif_transaksi_user',
        ), // ✅ custom sound
        playSound: true,
        enableVibration: true,
      ),
    ),
    payload: jsonEncode(data),
  );
}

Future<void> _saveNotificationToLocal(RemoteMessage message) async {
  try {
    final data = message.data;
    final notification = message.notification;

    final String type = (data['type'] ?? 'transaksi').toString();
    final String title = (data['title'] ?? notification?.title ?? 'Notifikasi')
        .toString();
    final String body =
        (data['message'] ?? data['body'] ?? notification?.body ?? '')
            .toString();

    final prefs = await SharedPreferences.getInstance();
    final ownerId = prefs.getString('notifications_owner_id') ?? '';

    await NotifikasiHelper.addLocalNotification(
      type: type,
      title: title,
      message: body,
      data: data.isNotEmpty ? data : null,
      ownerId: ownerId,
      persistToServer: false,
    );

    debugPrint('[FCM] ✅ Saved notification to local: title=$title type=$type');
  } catch (e) {
    debugPrint('[FCM] ⚠️ Failed to save notification locally: $e');
  }
}

Future<void> _initializeLocalNotifications() async {
  const AndroidInitializationSettings initializationSettingsAndroid =
      AndroidInitializationSettings('@mipmap/ic_launcher');
  const InitializationSettings initializationSettings = InitializationSettings(
    android: initializationSettingsAndroid,
  );

  await _localNotificationsPlugin.initialize(
    settings: initializationSettings,
    onDidReceiveNotificationResponse: (NotificationResponse response) {
      debugPrint('Notification tapped: ${response.payload}');
      _handleNotificationTap(response.payload);
    },
  );

  await _localNotificationsPlugin
      .resolvePlatformSpecificImplementation<
        AndroidFlutterLocalNotificationsPlugin
      >()
      ?.createNotificationChannel(
        const AndroidNotificationChannel(
          'high_importance_channel',
          'Notifikasi Penting',
          description: 'Channel notifikasi utama',
          importance: Importance.max,
          sound: RawResourceAndroidNotificationSound(
            'notif_transaksi_user',
          ), // ✅ custom sound
          playSound: true,
          enableVibration: true,
        ),
      );
}

Future<void> _setupFirebaseMessaging() async {
  final messaging = FirebaseMessaging.instance;

  await messaging.requestPermission(
    alert: true,
    announcement: true,
    badge: true,
    carPlay: false,
    criticalAlert: false,
    provisional: false,
    sound: true,
  );

  await messaging.setForegroundNotificationPresentationOptions(
    alert: true,
    badge: true,
    sound: true,
  );

  final String? token = await messaging.getToken();
  debugPrint('FCM Token: $token');
  if (token != null) {
    await _registerFcmToken(token);
  }

  messaging.onTokenRefresh.listen((newToken) async {
    debugPrint('FCM Token refreshed: $newToken');
    await _registerFcmToken(newToken);
  });

  FirebaseMessaging.onMessage.listen((RemoteMessage message) async {
    debugPrint('Foreground message: ${message.data}');

    // Save the incoming FCM notification locally before any display logic.
    await _saveNotificationToLocal(message);

    // On iOS, system can already show foreground notification when
    // foreground presentation options are enabled.
    if (Platform.isIOS && message.notification != null) {
      return;
    }

    await _showLocalNotification(message);
  });

  FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
    debugPrint('=== FCM onMessageOpenedApp TRIGGERED ===');
    debugPrint('FCM notification.title: ${message.notification?.title}');
    debugPrint('FCM notification.body: ${message.notification?.body}');
    debugPrint('FCM data keys: ${message.data.keys.toList()}');
    for (var k in message.data.keys) {
      debugPrint('  FCM data[$k]=${message.data[k]}');
    }
    _handleNotificationTap(jsonEncode(message.data));
  });

  final RemoteMessage? initialMessage = await messaging.getInitialMessage();
  if (initialMessage != null) {
    Future.delayed(const Duration(seconds: 1), () {
      _handleNotificationTap(jsonEncode(initialMessage.data));
    });
  }
}

Future<void> _registerFcmToken(String token) async {
  try {
    final prefs = await SharedPreferences.getInstance();
    final authToken =
        (prefs.getString('auth_token') ?? prefs.getString('api_token') ?? '')
            .trim();

    if (authToken.isEmpty) {
      await prefs.setString('pending_fcm_token', token);
      debugPrint('FCM: Auth token belum ada, token disimpan sebagai pending');
      return;
    }

    final baseUrl =
        dotenv.env['BASE_URL'] ??
        'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api';

    final response = await http
        .post(
          Uri.parse('$baseUrl/device/register_token.php'),
          headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer $authToken',
          },
          body: jsonEncode({
            'fcm_token': token,
            'device_type': Platform.isIOS ? 'ios' : 'android',
            'device_id': await _getDeviceId(),
          }),
        )
        .timeout(const Duration(seconds: 10));

    if (response.statusCode == 200) {
      await prefs.remove('pending_fcm_token');
      debugPrint('FCM: Token berhasil didaftarkan ke backend');
    } else {
      debugPrint('FCM: Gagal daftarkan token: ${response.statusCode}');
    }
  } catch (e) {
    debugPrint('FCM: Error register token: $e');
  }
}

Future<String> _getDeviceId() async {
  final prefs = await SharedPreferences.getInstance();
  String? deviceId = prefs.getString('device_id');
  if (deviceId == null) {
    deviceId = DateTime.now().millisecondsSinceEpoch.toString();
    await prefs.setString('device_id', deviceId);
  }
  return deviceId;
}

Future<void> sendPendingFcmToken() async {
  final prefs = await SharedPreferences.getInstance();
  final pendingToken = prefs.getString('pending_fcm_token');
  if (pendingToken != null && pendingToken.isNotEmpty) {
    await _registerFcmToken(pendingToken);
  }
}

Future<void> _showLocalNotification(RemoteMessage message) async {
  final data = message.data;
  final title = _resolveNotificationTitle(message);
  final body = _resolveNotificationBody(message);
  await _localNotificationsPlugin.show(
    id: message.hashCode,
    title: title,
    body: body,
    notificationDetails: NotificationDetails(
      android: AndroidNotificationDetails(
        'high_importance_channel',
        'Notifikasi Penting',
        channelDescription: 'Channel notifikasi utama',
        color: Color(0xFFFF6B35),
        styleInformation: BigTextStyleInformation(body.toString()),
        importance: Importance.max,
        priority: Priority.high,
        sound: RawResourceAndroidNotificationSound(
          'notif_transaksi_user',
        ), // ✅ custom sound
        playSound: true,
        enableVibration: true,
      ),
    ),
    payload: jsonEncode(data),
  );
}

void _handleNotificationTap(String? payload) {
  if (payload == null) return;
  try {
    final Map<String, dynamic> data =
        jsonDecode(payload) as Map<String, dynamic>;
    final String type = data['type']?.toString() ?? '';
    final String id = data['id']?.toString() ?? '';
    debugPrint('FCM Navigate: type=$type, id=$id');
    if (_isTransactionNotificationType(type)) {
      if (_shouldRouteToTabunganPage(data)) {
        Get.toNamed('/tabungan');
        return;
      }
      // Unify entry-point: all transaction notifications use NotifikasiPage flow
      // so the transaction detail rendering path is identical to tapping from inbox.
      Get.toNamed(
        '/notifikasi',
        arguments: {'open_from_push': true, 'push_data': data},
      );
      return;
    }
    switch (type) {
      case 'akun_ditolak':
        _navigateToResubmit(data);
        break;
      case 'payment_reminder':
        Get.toNamed('/pinjaman');
        break;
      case 'pinjaman':
        if (id.isNotEmpty) {
          Get.toNamed(
            '/rincian_pinjaman',
            arguments: {'idPinjaman': int.tryParse(id) ?? 0, 'jenis': 'biasa'},
          );
        } else {
          Get.toNamed('/pinjaman');
        }
        break;
      case 'system':
      case 'notifikasi':
        Get.toNamed('/notifikasi');
        break;
      default:
        Get.toNamed('/notifikasi');
    }
  } catch (e) {
    debugPrint('FCM: Error handling notification tap: $e');
  }
}

bool _isTransactionNotificationType(String rawType) {
  final type = rawType.toLowerCase().trim();
  const transactionTypes = <String>{
    'transaction',
    'transaksi',
    'cairkan_tabungan',
    'kirim_uang',
    'terima_uang',
    'transfer_keluar',
    'transfer_masuk',
    'transfer',
    'topup',
    'tabungan',
    'mulai_nabung',
    'approved',
    'rejected',
    'withdrawal_pending',
    'withdrawal_approved',
    'withdrawal_rejected',
    'cicilan_paid',
    'cicilan_rejected',
    'cicilan_pending',
  };
  return transactionTypes.contains(type);
}

bool _shouldOpenNotificationInbox(Map<String, dynamic> data) {
  final type = (data['type'] ?? '').toString().toLowerCase().trim();
  final status = (data['status'] ?? '').toString().toLowerCase().trim();
  final title = (data['title'] ?? '').toString().toLowerCase().trim();

  // Pending submission should stay in notification inbox, not transaction detail page.
  if (type == 'withdrawal_pending' ||
      status == 'pending' ||
      status == 'menunggu') {
    return true;
  }

  if (title.contains('pengajuan pencairan')) {
    return true;
  }

  return false;
}

bool _shouldRouteToTabunganPage(Map<String, dynamic> data) {
  final type = (data['type'] ?? '').toString().toLowerCase().trim();
  final status = (data['status'] ?? '').toString().toLowerCase().trim();
  final metode = (data['metode'] ?? '').toString().toLowerCase().trim();

  // After admin marks cash withdrawal as completed, direct user to Tabungan page.
  return type == 'cairkan_tabungan' &&
      metode == 'tunai_kantor' &&
      (status == 'completed' || status == 'selesai');
}

int? _extractTrailingNumericId(dynamic value) {
  if (value == null) return null;
  final raw = value.toString().trim();
  if (raw.isEmpty) return null;

  final direct = int.tryParse(raw);
  if (direct != null) return direct;

  final match = RegExp(r'(\d+)$').firstMatch(raw);
  if (match == null) return null;
  return int.tryParse(match.group(1) ?? '');
}

int _extractPushAmount(Map<String, dynamic> data) {
  for (final key in ['amount', 'jumlah', 'nominal']) {
    final v = data[key];
    if (v == null) continue;
    if (v is num && v > 0) {
      debugPrint('FCM: Extracted amount=$v from key "$key" (direct)');
      return v.toInt();
    }
    final parsed = int.tryParse(v.toString().replaceAll(RegExp(r'[^0-9]'), ''));
    if (parsed != null && parsed > 0) {
      debugPrint('FCM: Extracted amount=$parsed from key "$key" (parsed)');
      return parsed;
    }
  }
  final body = (data['body'] ?? data['message'] ?? '').toString();
  final m = RegExp(r'Rp\s*([\d.]+)', caseSensitive: false).firstMatch(body);
  if (m != null) {
    final parsed = int.tryParse((m.group(1) ?? '').replaceAll('.', ''));
    if (parsed != null && parsed > 0) {
      debugPrint('FCM: Extracted amount=$parsed from body regex');
      return parsed;
    }
  }
  debugPrint('FCM: No amount found in push data');
  return 0;
}

String _inferJenisTransaksiFromPush(Map<String, dynamic> data) {
  final explicitJenis = (data['jenis_transaksi'] ?? '')
      .toString()
      .toLowerCase()
      .trim();
  if (explicitJenis.isNotEmpty) {
    debugPrint(
      'FCM: Infer jenis from explicit jenis_transaksi: $explicitJenis',
    );
    return explicitJenis;
  }

  final type = (data['type'] ?? '').toString().toLowerCase().trim();
  if (type == 'tabungan' || type == 'mulai_nabung' || type == 'topup') {
    debugPrint('FCM: Infer jenis=setoran from type: $type');
    return 'setoran';
  }
  if (data['id_mulai_nabung'] != null || data['mulai_id'] != null) {
    debugPrint(
      'FCM: Infer jenis=setoran from id_mulai_nabung/mulai_id presence',
    );
    return 'setoran';
  }
  if (data['tabungan_keluar_id'] != null || type == 'cairkan_tabungan') {
    debugPrint('FCM: Infer jenis=penarikan from tabungan_keluar_id or type');
    return 'penarikan';
  }

  final title = (data['title'] ?? '').toString().toLowerCase();
  final body = (data['body'] ?? data['message'] ?? '').toString().toLowerCase();
  final text = '$title $body';

  if (text.contains('setoran')) {
    debugPrint('FCM: Infer jenis=setoran from text contains "setoran"');
    return 'setoran';
  }
  if (text.contains('pencairan') || type == 'cairkan_tabungan') {
    debugPrint('FCM: Infer jenis=penarikan from text');
    return 'penarikan';
  }
  if (type == 'transfer_keluar' ||
      type == 'kirim_uang' ||
      text.contains('kirim uang')) {
    debugPrint('FCM: Infer jenis=transfer_keluar');
    return 'transfer_keluar';
  }
  if (type == 'transfer_masuk' ||
      type == 'terima_uang' ||
      text.contains('terima uang')) {
    debugPrint('FCM: Infer jenis=transfer_masuk');
    return 'transfer_masuk';
  }
  debugPrint('FCM: Infer jenis=penarikan (fallback)');
  return 'penarikan';
}

String _normalizeStatusFromPush(Map<String, dynamic> data) {
  final raw = (data['status'] ?? '').toString().toLowerCase().trim();
  debugPrint('FCM: Normalizing status from raw value: "$raw"');

  if (raw == 'ditolak' ||
      raw == 'rejected' ||
      raw == 'tolak' ||
      raw == 'failed') {
    debugPrint('FCM: Normalized status -> rejected');
    return 'rejected';
  }
  if (raw == 'berhasil' ||
      raw == 'approved' ||
      raw == 'success' ||
      raw == 'done' ||
      raw == 'sukses') {
    debugPrint('FCM: Normalized status -> approved');
    return 'approved';
  }
  if (raw == 'pending' || raw == 'menunggu') {
    debugPrint('FCM: Normalized status -> pending');
    return 'pending';
  }
  final result = raw.isEmpty ? 'approved' : raw;
  debugPrint('FCM: Normalized status -> $result');
  return result;
}

bool _isLikelySetoranPush(Map<String, dynamic> data) {
  final text =
      '${(data['title'] ?? '').toString().toLowerCase()} ${(data['body'] ?? data['message'] ?? '').toString().toLowerCase()}';
  return text.contains('setoran');
}

bool _detailMatchesPushContext(
  Map<String, dynamic> txDetail,
  Map<String, dynamic> pushData,
) {
  final expectedJenis = _inferJenisTransaksiFromPush(pushData);
  final actualJenis = (txDetail['jenis_transaksi'] ?? '')
      .toString()
      .toLowerCase()
      .trim();
  debugPrint(
    'FCM: Validation jenis: expected=$expectedJenis, actual=$actualJenis',
  );
  if (expectedJenis == 'setoran' && actualJenis != 'setoran') {
    debugPrint(
      'FCM: REJECT - jenis mismatch (expected setoran, got $actualJenis)',
    );
    return false;
  }
  if (expectedJenis == 'penarikan' && actualJenis != 'penarikan') {
    debugPrint(
      'FCM: REJECT - jenis mismatch (expected penarikan, got $actualJenis)',
    );
    return false;
  }

  final expectedStatus = _normalizeStatusFromPush(pushData);
  final actualStatus = (txDetail['status'] ?? '')
      .toString()
      .toLowerCase()
      .trim();
  debugPrint(
    'FCM: Validation status: expected=$expectedStatus, actual=$actualStatus',
  );
  if (expectedStatus == 'rejected' &&
      !(actualStatus == 'rejected' || actualStatus == 'ditolak')) {
    debugPrint(
      'FCM: REJECT - status mismatch (expected rejected, got $actualStatus)',
    );
    return false;
  }

  final expectedAmount = _extractPushAmount(pushData);
  final actualAmount =
      int.tryParse(
        (txDetail['jumlah'] ?? '0').toString().replaceAll(
          RegExp(r'[^0-9]'),
          '',
        ),
      ) ??
      0;
  debugPrint(
    'FCM: Validation amount: expected=$expectedAmount, actual=$actualAmount',
  );
  if (expectedAmount > 0 &&
      actualAmount > 0 &&
      expectedAmount != actualAmount) {
    debugPrint(
      'FCM: REJECT - amount mismatch (expected $expectedAmount, got $actualAmount)',
    );
    return false;
  }

  debugPrint('FCM: Detail validation PASSED - using API response');
  return true;
}

int? _resolvePushTransactionId(Map<String, dynamic> data) {
  final candidates = [data['id_transaksi'], data['no_transaksi']];
  for (final c in candidates) {
    final parsed = _extractTrailingNumericId(c);
    if (parsed != null && parsed > 0) return parsed;
  }
  return null;
}

int? _resolvePushMulaiNabungId(Map<String, dynamic> data) {
  final candidates = [data['id_mulai_nabung'], data['mulai_id']];
  for (final c in candidates) {
    final parsed = _extractTrailingNumericId(c);
    if (parsed != null && parsed > 0) return parsed;
  }
  return null;
}

Future<Map<String, dynamic>?> _fetchTransactionDetailById(dynamic id) async {
  try {
    final parsedId = _extractTrailingNumericId(id);
    if (parsedId == null || parsedId <= 0) {
      debugPrint('FCM: fetch FAILED - invalid parsedId=$parsedId from id=$id');
      return null;
    }

    debugPrint('FCM: Fetching detail from API with id_transaksi=$parsedId');
    final response = await http
        .post(
          Uri.parse('${Api.baseUrl}/get_detail_transaksi.php'),
          body: {'id_transaksi': parsedId.toString()},
        )
        .timeout(const Duration(seconds: 10));

    if (response.statusCode != 200) {
      debugPrint('FCM: fetch FAILED - HTTP status ${response.statusCode}');
      return null;
    }

    final body = jsonDecode(response.body) as Map<String, dynamic>;
    if (body['success'] == true && body['data'] is Map) {
      debugPrint('FCM: fetch SUCCESS - got data from API');
      return Map<String, dynamic>.from(body['data'] as Map);
    }

    debugPrint(
      'FCM: fetch FAILED - success=${body['success']}, data is ${body['data'].runtimeType}',
    );
    return null;
  } catch (e) {
    debugPrint('FCM: fetch EXCEPTION - $e');
    return null;
  }
}

Future<Map<String, dynamic>?> _fetchTransactionDetailByMulaiNabungId(
  dynamic mulaiId,
) async {
  try {
    final parsedMulaiId = _extractTrailingNumericId(mulaiId);
    if (parsedMulaiId == null || parsedMulaiId <= 0) {
      debugPrint('FCM: mulai_nabung lookup skipped - invalid id=$mulaiId');
      return null;
    }

    debugPrint('FCM: Fetching detail by id_mulai_nabung=$parsedMulaiId');
    final response = await http
        .post(
          Uri.parse('${Api.baseUrl}/get_detail_transaksi.php'),
          body: {'id_mulai_nabung': parsedMulaiId.toString()},
        )
        .timeout(const Duration(seconds: 10));

    if (response.statusCode != 200) {
      debugPrint(
        'FCM: mulai_nabung fetch FAILED - HTTP status ${response.statusCode}',
      );
      return null;
    }

    final body = jsonDecode(response.body) as Map<String, dynamic>;
    if (body['success'] == true && body['data'] is Map) {
      debugPrint('FCM: mulai_nabung fetch SUCCESS - got data from API');
      return Map<String, dynamic>.from(body['data'] as Map);
    }

    debugPrint('FCM: mulai_nabung fetch FAILED - success=${body['success']}');
    return null;
  } catch (e) {
    debugPrint('FCM: mulai_nabung fetch EXCEPTION - $e');
    return null;
  }
}

Future<void> _openTransactionFromPush(Map<String, dynamic> data) async {
  try {
    debugPrint('FCM: _openTransactionFromPush called with data: $data');
    final txId = _resolvePushTransactionId(data);
    final mulaiNabungId = _resolvePushMulaiNabungId(data);
    debugPrint('FCM: Resolved txId=$txId from push data');
    debugPrint('FCM: Resolved mulaiNabungId=$mulaiNabungId from push data');

    Map<String, dynamic>? txDetail = await _fetchTransactionDetailById(txId);
    txDetail ??= await _fetchTransactionDetailByMulaiNabungId(mulaiNabungId);
    debugPrint(
      'FCM: API fetch result: ${txDetail != null ? "SUCCESS id_transaksi=${txDetail['id_transaksi']}" : "FAILED"}',
    );

    if (txDetail != null) {
      debugPrint('FCM: txDetail keys: ${txDetail.keys.toList()}');
      debugPrint(
        'FCM: txDetail jenis_transaksi=${txDetail['jenis_transaksi']}, status=${txDetail['status']}, jumlah=${txDetail['jumlah']}',
      );
    }

    if (txDetail != null && _detailMatchesPushContext(txDetail, data)) {
      final pushNote =
          (data['keterangan'] ?? data['message'] ?? data['body'] ?? '')
              .toString()
              .trim();
      final pushCreatedAt = (data['created_at'] ?? data['timestamp'] ?? '')
          .toString()
          .trim();
      final enriched = Map<String, dynamic>.from(txDetail);
      if (pushNote.isNotEmpty) {
        final existingKet = (enriched['keterangan'] ?? '').toString().trim();
        final existingDetailKet = (enriched['detail_keterangan'] ?? '')
            .toString()
            .trim();
        if (existingKet.isEmpty) {
          enriched['keterangan'] = pushNote;
        }
        if (existingDetailKet.isEmpty) {
          enriched['detail_keterangan'] = pushNote;
        }
      }
      if (pushCreatedAt.isNotEmpty) {
        final existingCreatedAt = (enriched['created_at'] ?? '')
            .toString()
            .trim();
        if (existingCreatedAt.isEmpty) {
          enriched['created_at'] = pushCreatedAt;
        }
      }
      enriched['_fromNotification'] = true;
      debugPrint(
        'FCM: Navigating to TransactionDetailPage with API detail id=$txId',
      );
      Get.to(
        () => TransactionDetailPage(transaction: enriched),
        transition: Transition.rightToLeft,
        duration: const Duration(milliseconds: 300),
      );
      return;
    }

    debugPrint(
      'FCM: Using synthetic fallback (API detail null or validation failed)',
    );
    final amount = _extractPushAmount(data);
    final jenisTx = _inferJenisTransaksiFromPush(data);
    final status = _normalizeStatusFromPush(data);
    final fallbackTxId = txId ?? 0;
    final fallbackNoTransaksi = (data['no_transaksi'] ?? '').toString().trim();
    final syntheticNo = fallbackNoTransaksi.isNotEmpty
        ? fallbackNoTransaksi
        : (_isLikelySetoranPush(data) && fallbackTxId > 0
              ? 'SAV-${DateFormat('yyyyMMdd').format(DateTime.now())}-${fallbackTxId.toString().padLeft(6, '0')}'
              : '');
    final syntheticTx = <String, dynamic>{
      'id_transaksi': fallbackTxId,
      'no_transaksi': syntheticNo,
      'jenis_transaksi': jenisTx,
      'jumlah': amount,
      'status': status,
      'jenis_tabungan': data['jenis_tabungan'] ?? '',
      'metode': data['metode'] ?? '',
      'keterangan':
          (data['keterangan'] ?? data['message'] ?? data['body'] ?? '')
              .toString(),
      'detail_keterangan':
          (data['keterangan'] ?? data['message'] ?? data['body'] ?? '')
              .toString(),
      '_fromNotification': true,
      '_isSynthetic': true,
      if (data['created_at'] != null) 'created_at': data['created_at'],
      if (data['created_at'] == null && data['timestamp'] != null)
        'created_at': data['timestamp'],
      if (data['tabungan_keluar_id'] != null)
        '_tabKeluarId': data['tabungan_keluar_id'],
    };

    debugPrint(
      'FCM: Detail API not found, using synthetic transaction: $syntheticTx',
    );
    Get.to(
      () => TransactionDetailPage(transaction: syntheticTx),
      transition: Transition.rightToLeft,
      duration: const Duration(milliseconds: 300),
    );
  } catch (e) {
    debugPrint('FCM: Error opening transaction from push: $e');
    Get.toNamed('/notifikasi');
  }
}

Future<void> _navigateToResubmit(Map<String, dynamic> data) async {
  try {
    final noHp = data['no_hp']?.toString() ?? '';
    if (noHp.isEmpty) {
      Get.to(() => const Register1Page());
      return;
    }

    final baseUrl =
        dotenv.env['BASE_URL'] ??
        'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api';

    final response = await http
        .get(Uri.parse('$baseUrl/get_profil.php?no_hp=$noHp'))
        .timeout(const Duration(seconds: 10));

    if (response.statusCode == 200) {
      final json = jsonDecode(response.body);
      if (json['success'] == true && json['data'] != null) {
        final userData = json['data'] as Map<String, dynamic>;
        Get.to(() => Register1Page(prefillData: userData, isResubmit: true));
        return;
      }
    }
  } catch (e) {
    debugPrint('FCM: Error fetch user data for resubmit: $e');
  }
  Get.to(() => const Register1Page());
}

void main() async {
  HttpOverrides.global = MyHttpOverrides();
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp();
  FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);
  await _initializeLocalNotifications();
  await _setupFirebaseMessaging();
  await dotenv.load(fileName: ".env");
  await Api.init();
  await initializeDateFormatting('id');
  Intl.defaultLocale = 'id';
  Get.put(CUser());
  Get.put(ThemeController());
  final savedUser = await EventPref.getAuthenticatedUser();
  if (savedUser != null) {
    Get.find<CUser>().setUser(savedUser);
  }
  await NetworkTestService.testBackendConnectivity();
  runApp(
    ChangeNotifierProvider<NotificationService>(
      create: (_) {
        final user = Get.find<CUser>().user;
        final userId = int.tryParse(user.id?.toString() ?? '') ?? 0;
        return NotificationService(
          baseUrl:
              'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api',
          userId: userId,
        )..start();
      },
      child: const MyApp(),
    ),
  );
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    final themeController = Get.find<ThemeController>();
    return GetMaterialApp(
      title: 'KOPGAS Mobile',
      debugShowCheckedModeBanner: false,
      builder: (context, child) {
        final mediaQuery = MediaQuery.of(context);
        return MediaQuery(
          data: mediaQuery.copyWith(
            textScaler: mediaQuery.textScaler.clamp(
              minScaleFactor: 0.85,
              maxScaleFactor: 1.25,
            ),
          ),
          child: child ?? const SizedBox.shrink(),
        );
      },
      theme: ThemeController.lightTheme,
      darkTheme: ThemeController.darkTheme,
      themeMode: themeController.isDarkMode.value
          ? ThemeMode.dark
          : ThemeMode.light,
      scaffoldMessengerKey: appMessengerKey,
      home: const LauncherPage(),
      getPages: [
        GetPage(name: '/login', page: () => const LoginPage()),
        GetPage(name: '/register1', page: () => const Register1Page()),
        GetPage(name: '/register2', page: () => const Register2Page()),
        GetPage(name: '/aktivasi', page: () => const SetPinPage()),
        GetPage(name: '/setpin', page: () => const SetPinPage()),
        GetPage(name: '/dashboard', page: () => Dashboard()),
        GetPage(name: '/profil', page: () => const Profil()),
        GetPage(name: '/tabungan', page: () => const TabunganPage()),
        GetPage(name: '/simpanan_pokok', page: () => const SimpananPokokPage()),
        GetPage(name: '/lainnya', page: () => const LainnyaPage()),
        GetPage(name: '/riwayat', page: () => const RiwayatTransaksiPage()),
        GetPage(
          name: '/riwayat_transaksi',
          page: () => const RiwayatTransaksiPage(),
        ),
        GetPage(name: '/pinjaman', page: () => const PinjamanPage()),
        GetPage(
          name: '/ajukan_pinjaman',
          page: () => const AjukanPinjamanPage(),
        ),
        GetPage(name: '/bayar_listrik', page: () => const BayarListrikPage()),
        GetPage(name: '/isi_pulsa', page: () => const IsiPulsaPage()),
        GetPage(name: '/isi_kuota', page: () => const IsiKuotaPage()),
        GetPage(name: '/mulai_menabung', page: () => const MulaiMenabungPage()),
        GetPage(name: '/minta', page: () => const MintaPage()),
        GetPage(
          name: '/tentukan-jumlah',
          page: () => const TentukanjumlahPage(),
        ),
        GetPage(name: '/notifikasi', page: () => const NotifikasiPage()),
        GetPage(name: '/pindai', page: () => const PindaiPage()),
        GetPage(name: '/test-toast', page: () => const TestToastPage()),
        GetPage(
          name: '/pinjaman_belum_lunas',
          page: () => const PinjamanBelumLunasPage(),
        ),
        GetPage(
          name: '/rincian_pinjaman',
          page: () {
            final args = Get.arguments as Map<String, dynamic>?;
            final idPinjaman = args?['idPinjaman'] ?? 0;
            final jenis = (args?['jenis'] ?? 'biasa').toString();
            return RincianPinjamanPage(idPinjaman: idPinjaman, jenis: jenis);
          },
        ),
        GetPage(
          name: '/pilih_metode_pembayaran',
          page: () => const PilihMetodePembayaranPage(),
        ),
        GetPage(
          name: '/pembayaran',
          page: () {
            final args = Get.arguments as Map<String, dynamic>?;
            final pinjamanId =
                int.tryParse(
                  (args?['idPinjaman'] ?? args?['pinjamanKreditId'] ?? '0')
                      .toString(),
                ) ??
                0;
            final jenis = (args?['jenis'] ?? 'kredit').toString();
            return PembayaranPage(pinjamanId: pinjamanId, jenis: jenis);
          },
        ),
      ],
    );
  }
}
