import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/rendering.dart';
import 'dart:ui' show ImageByteFormat;
import 'dart:io';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'package:share_plus/share_plus.dart';
import 'package:path_provider/path_provider.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/utils/custom_toast.dart';
import 'package:tabungan/helper/responsive_helper.dart';

// ─────────────────────────────────────────────────────────────────────────────
// Separator painter untuk garis datar
// ─────────────────────────────────────────────────────────────────────────────
class _TearLinePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final shadowPaint = Paint()
      ..color = Colors.black.withOpacity(0.06)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.0
      ..strokeCap = StrokeCap.square;

    final linePaint = Paint()
      ..color = Colors.grey.shade300
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0
      ..strokeCap = StrokeCap.square;

    final y = size.height * 0.55;
    canvas.drawLine(Offset(0, y + 1), Offset(size.width, y + 1), shadowPaint);
    canvas.drawLine(Offset(0, y), Offset(size.width, y), linePaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

// ─────────────────────────────────────────────────────────────────────────────
// Main Page
// ─────────────────────────────────────────────────────────────────────────────
class TransactionDetailPage extends StatefulWidget {
  final Map<String, dynamic> transaction;

  const TransactionDetailPage({Key? key, required this.transaction})
    : super(key: key);

  @override
  State<TransactionDetailPage> createState() => _TransactionDetailPageState();
}

class _TransactionDetailPageState extends State<TransactionDetailPage> {
  late Map<String, dynamic> data;
  bool _isRefreshing = false;
  bool _initialLoadComplete = false;
  final GlobalKey _detailKey = GlobalKey();

  // ───────────────────────── Data Normalization ─────────────────────────────

  Map<String, dynamic> _normalizeIncomingTransaction(
    Map<String, dynamic> source,
  ) {
    final normalized = Map<String, dynamic>.from(source);
    final nested = source['data'];
    if (nested is! Map) return normalized;

    final nestedMap = Map<String, dynamic>.from(nested);
    const keysToInherit = [
      'id_transaksi',
      'id',
      'no_transaksi',
      'jenis_transaksi',
      'jenis_pinjaman',
      'tenor',
      'jumlah',
      'created_at',
      'tanggal',
      'status',
      'keterangan',
    ];

    for (final key in keysToInherit) {
      final current = normalized[key];
      final currentStr = current?.toString().trim() ?? '';
      if (current != null && currentStr.isNotEmpty && currentStr != '0')
        continue;
      final nestedValue = nestedMap[key];
      final nestedStr = nestedValue?.toString().trim() ?? '';
      if (nestedValue != null && nestedStr.isNotEmpty && nestedStr != '0') {
        normalized[key] = nestedValue;
      }
    }

    return normalized;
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

  int? _extractMarkerId(String markerName) {
    final keterangan = (data['keterangan'] ?? '').toString();
    final markerRegex = RegExp('\[$markerName:(\\d+)\]', caseSensitive: false);
    final markerMatch = markerRegex.firstMatch(keterangan);
    if (markerMatch != null) return int.tryParse(markerMatch.group(1)!);
    final nested = data['data'];
    if (nested is Map) {
      final nestedMap = Map<String, dynamic>.from(nested);
      final markerKey = markerName == 'PINJAMAN_KREDIT_ID'
          ? 'pinjaman_kredit_id'
          : 'pinjaman_biasa_id';
      for (final candidate in [
        nestedMap[markerKey],
        nestedMap['application_id'],
      ]) {
        final parsed = _extractTrailingNumericId(candidate);
        if (parsed != null && parsed > 0) return parsed;
      }
    }
    return null;
  }

  Map<String, String>? _buildDetailRequestBody() {
    final idCandidates = <dynamic>[
      data['id_transaksi'],
      data['id'],
      data['no_transaksi'],
    ];
    final nested = data['data'];
    if (nested is Map) {
      final nm = Map<String, dynamic>.from(nested);
      idCandidates.addAll([nm['id_transaksi'], nm['id'], nm['no_transaksi']]);
    }

    for (final candidate in idCandidates) {
      if (candidate == null) continue;
      final raw = candidate.toString().trim();
      if (raw.isEmpty || raw == '0') continue;
      final lower = raw.toLowerCase();
      if (lower.startsWith('pinjaman_biasa_')) {
        final id = _extractTrailingNumericId(raw);
        if (id != null && id > 0) return {'pinjaman_biasa_id': id.toString()};
        continue;
      }
      if (lower.startsWith('pinjaman_kredit_')) {
        final id = _extractTrailingNumericId(raw);
        if (id != null && id > 0) return {'pinjaman_kredit_id': id.toString()};
        continue;
      }
      final isNoPattern = RegExp(
        r'^[A-Z]{3}-\d{8}-\d+$',
        caseSensitive: false,
      ).hasMatch(raw);
      final numeric = int.tryParse(raw);
      if (numeric != null && numeric > 0)
        return {'id_transaksi': numeric.toString()};
      if (isNoPattern) {
        final parsed = _extractTrailingNumericId(raw);
        if (parsed != null && parsed > 0)
          return {'id_transaksi': parsed.toString()};
      }
    }

    final pbId = _extractMarkerId('PINJAMAN_BIASA_ID');
    if (pbId != null && pbId > 0) return {'pinjaman_biasa_id': pbId.toString()};
    final pkId = _extractMarkerId('PINJAMAN_KREDIT_ID');
    if (pkId != null && pkId > 0)
      return {'pinjaman_kredit_id': pkId.toString()};
    return null;
  }

  String? _detectPinjamanType(Map<String, dynamic> tx) {
    final jp = (tx['jenis_pinjaman'] ?? '').toString().toLowerCase().trim();
    if (jp == 'kredit') return 'kredit';
    if (jp == 'biasa') return 'biasa';
    final jt = (tx['jenis_transaksi'] ?? '').toString().toLowerCase().trim();
    if (jt.contains('pinjaman_kredit') || jt.contains('kredit'))
      return 'kredit';
    if (jt.contains('pinjaman_biasa')) return 'biasa';
    final no = (tx['no_transaksi'] ?? '').toString().toUpperCase().trim();
    if (no.startsWith('CRD-')) return 'kredit';
    if (no.startsWith('LON-')) return 'biasa';
    final ket = (tx['keterangan'] ?? '').toString().toLowerCase();
    if (ket.contains('pinjaman kredit')) return 'kredit';
    if (ket.contains('pinjaman biasa')) return 'biasa';
    return null;
  }

  bool _isFreshDataConsistent(Map<String, dynamic> freshData) {
    final cn = (data['no_transaksi'] ?? '').toString().trim();
    final fn = (freshData['no_transaksi'] ?? '').toString().trim();
    if (cn.isNotEmpty && fn.isNotEmpty && cn != fn) return false;
    final cp = _detectPinjamanType(data);
    final fp = _detectPinjamanType(freshData);
    if (cp != null && fp != null && cp != fp) return false;
    return true;
  }

  bool _isLoanPaymentPayload(Map<String, dynamic> tx) {
    final jt = (tx['jenis_transaksi'] ?? '').toString().toLowerCase().trim();
    if (jt.startsWith('pembayaran_pinjaman')) return true;
    final title = (tx['title'] ?? '').toString().toLowerCase().trim();
    if (title.contains('pembayaran pinjaman')) return true;
    final ket = (tx['keterangan'] ?? '').toString().toLowerCase();
    return ket.contains('[pembayaran_pinjaman]') ||
        ket.contains('pembayaran cicilan pinjaman') ||
        ket.contains('pembayaran pinjaman');
  }

  bool _hasDetailedLoanPaymentKeterangan(Map<String, dynamic> tx) {
    if (!_isLoanPaymentPayload(tx)) return false;
    final ket = (tx['keterangan'] ?? '').toString().trim();
    if (ket.isEmpty) return false;
    if (ket.toLowerCase().contains('[cicilan_id:')) return true;
    if (RegExp(
      r'cicilan\s+pinjaman\s+ke-?\s*\d+',
      caseSensitive: false,
    ).hasMatch(ket))
      return true;
    if (RegExp(
      r'cicilan\s+ke-?\s*\d+\s+dari\s+\d+',
      caseSensitive: false,
    ).hasMatch(ket))
      return true;
    return false;
  }

  bool _isSpecificLoanPaymentSuccessNotification() {
    if (data['_fromNotification'] != true) return false;
    if (!_isLoanPaymentPayload(data)) return false;
    return (data['title'] ?? '').toString().toLowerCase().trim().contains(
      'pembayaran cicilan pinjaman berhasil',
    );
  }

  bool _shouldKeepIncomingLoanPaymentKeterangan() {
    if (!_isLoanPaymentPayload(data)) return false;
    if (data['keep_keterangan_verbatim'] != true &&
        data['is_aggregated_bulk_cash'] != true)
      return false;
    return (data['keterangan'] ?? '').toString().trim().isNotEmpty;
  }

  bool _shouldKeepNotificationLoanPaymentKeterangan() {
    if (_shouldKeepIncomingLoanPaymentKeterangan()) return true;
    if (data['_fromNotification'] != true) return false;
    if (!_isLoanPaymentPayload(data)) return false;
    final title = (data['title'] ?? '').toString().toLowerCase().trim();
    final hasCicilan =
        title.contains('pembayaran cicilan') ||
        title.contains('pembayaran pinjaman');
    final hasFinal =
        title.contains('disetujui') ||
        title.contains('ditolak') ||
        title.contains('berhasil');
    if (!hasCicilan || !hasFinal) return false;
    return (data['keterangan'] ?? '').toString().trim().isNotEmpty;
  }

  bool _looksLikeDetailedTransferKeterangan(String text) {
    final lower = text.trim().toLowerCase();
    if (lower.isEmpty) return false;
    if (!lower.startsWith('kirim uang ') && !lower.startsWith('terima uang '))
      return false;
    return lower.contains(' berhasil') || lower.contains(', catatan:');
  }

  String _getPreferredKeteranganFromMap(Map<String, dynamic> source) {
    final detail = (source['detail_keterangan'] ?? '').toString().trim();
    if (detail.isNotEmpty) return detail;
    return (source['keterangan'] ?? '').toString().trim();
  }

  String _getPreferredKeterangan() => _getPreferredKeteranganFromMap(data);

  // ───────────────────────── Lifecycle ─────────────────────────────────────

  @override
  void initState() {
    super.initState();
    data = _normalizeIncomingTransaction(widget.transaction);
    _isRefreshing = true;
    _fetchFreshDataFromApi();
  }

  Future<void> _fetchFreshDataFromApi() async {
    try {
      if (_shouldKeepIncomingLoanPaymentKeterangan()) {
        if (mounted)
          setState(() {
            _isRefreshing = false;
            _initialLoadComplete = true;
          });
        return;
      }
      final requestBody = _buildDetailRequestBody();
      if (requestBody == null || requestBody.isEmpty) {
        if (mounted)
          setState(() {
            _isRefreshing = false;
            _initialLoadComplete = true;
          });
        return;
      }
      if (!_isRefreshing && mounted) setState(() => _isRefreshing = true);

      final response = await http
          .post(
            Uri.parse('${Api.baseUrl}/get_detail_transaksi.php'),
            body: requestBody,
          )
          .timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body) as Map<String, dynamic>;
        if (body['success'] == true && body['data'] is Map) {
          final freshData = Map<String, dynamic>.from(body['data'] as Map);
          final freshDK = (freshData['detail_keterangan'] ?? '')
              .toString()
              .trim();
          if (_looksLikeDetailedTransferKeterangan(freshDK))
            freshData['keterangan'] = freshDK;

          if (!_isFreshDataConsistent(freshData)) {
            if (mounted)
              setState(() {
                _isRefreshing = false;
                _initialLoadComplete = true;
              });
            return;
          }

          final keysToPreserve = ['type', 'title', 'processing'];
          final merged = Map<String, dynamic>.from(data);
          final preserveNotif = _shouldKeepNotificationLoanPaymentKeterangan();
          final allowOverwrite =
              _isLoanPaymentPayload(data) || _isLoanPaymentPayload(freshData);
          final currentKet = _getPreferredKeteranganFromMap(data);

          for (final entry in freshData.entries) {
            if (entry.value != null &&
                entry.value.toString().trim().isNotEmpty) {
              if (entry.key == 'keterangan' &&
                  _looksLikeDetailedTransferKeterangan(currentKet) &&
                  !_looksLikeDetailedTransferKeterangan(entry.value.toString()))
                continue;
              if (entry.key == 'keterangan' &&
                  data['keterangan'] != null &&
                  data['keterangan'].toString().trim().isNotEmpty &&
                  (!allowOverwrite || preserveNotif))
                continue;
              merged[entry.key] = entry.value;
            }
          }
          for (final key in keysToPreserve) {
            if (data.containsKey(key) &&
                (!merged.containsKey(key) || merged[key] == null)) {
              merged[key] = data[key];
            }
          }
          if (mounted)
            setState(() {
              data = merged;
              _isRefreshing = false;
              _initialLoadComplete = true;
            });
          return;
        }
      }
    } catch (e) {
      if (kDebugMode) debugPrint('[TransactionDetail] Error: $e');
    }
    if (mounted)
      setState(() {
        _isRefreshing = false;
        _initialLoadComplete = true;
      });
  }

  // ───────────────────────── Formatters ────────────────────────────────────

  String _formatCurrency(dynamic value) {
    try {
      final numVal = value is num ? value : num.tryParse(value.toString()) ?? 0;
      return NumberFormat.currency(
        locale: 'id_ID',
        symbol: 'Rp ',
        decimalDigits: 0,
      ).format(numVal);
    } catch (_) {
      return value?.toString() ?? '-';
    }
  }

  String _formatDateTime(dynamic v) {
    try {
      final str = v
          .toString()
          .replaceAll('T', ' ')
          .split('.')
          .first
          .split('+')
          .first
          .trim();
      final parts = str.split(' ');
      if (parts.length < 2) return str;
      final dp = parts[0].split('-');
      final tp = parts[1].split(':');
      return DateFormat('dd MMM yyyy, HH:mm').format(
        DateTime(
          int.parse(dp[0]),
          int.parse(dp[1]),
          int.parse(dp[2]),
          int.parse(tp[0]),
          int.parse(tp[1]),
        ),
      );
    } catch (_) {
      return v?.toString() ?? '-';
    }
  }

  String _formatDateOnly(dynamic v) {
    try {
      final str = v
          .toString()
          .replaceAll('T', ' ')
          .split('.')
          .first
          .split('+')
          .first
          .trim();
      final dp = str.split(' ')[0].split('-');
      return DateFormat(
        'dd MMM yyyy',
      ).format(DateTime(int.parse(dp[0]), int.parse(dp[1]), int.parse(dp[2])));
    } catch (_) {
      return v?.toString() ?? '-';
    }
  }

  String _formatTimeOnly(dynamic v) {
    try {
      final str = v
          .toString()
          .replaceAll('T', ' ')
          .split('.')
          .first
          .split('+')
          .first
          .trim();
      final parts = str.split(' ');
      if (parts.length < 2) return '-';
      final tp = parts[1].split(':');
      return '${tp[0].padLeft(2, '0')}:${tp[1].padLeft(2, '0')}';
    } catch (_) {
      return v?.toString() ?? '-';
    }
  }

  String _formatTransactionId(dynamic value) {
    if (value == null) return '-';
    final raw = value.toString().trim();
    if (raw.isEmpty || raw == '0') return '-';
    if (RegExp(r'^[A-Z]{3}-\d{8}-\d+$').hasMatch(raw)) {
      final jenisTabungan = (data['jenis_tabungan'] ?? '').toString().toLowerCase();
      if (raw.startsWith('SAV-') && (jenisTabungan.contains('pokok') || jenisTabungan.contains('wajib'))) {
        return raw.replaceFirst('SAV-', 'SPK-');
      }
      return raw;
    }
    return RegExp(r'(\d+)$').firstMatch(raw)?.group(1) ?? raw;
  }

  // ───────────────────────── Transaction Helpers ───────────────────────────

  bool _isPinjamanTransaction() {
    final jt = (data['jenis_transaksi'] ?? '').toString().toLowerCase().trim();
    final jp = (data['jenis_pinjaman'] ?? '').toString().toLowerCase().trim();
    return jt.contains('pinjaman') || jp == 'biasa' || jp == 'kredit';
  }

  String _getPinjamanPrefix() {
    final jp = (data['jenis_pinjaman'] ?? '').toString().toLowerCase().trim();
    final jt = (data['jenis_transaksi'] ?? '').toString().toLowerCase().trim();
    return (jp == 'kredit' || jt.contains('kredit')) ? 'CRD' : 'LON';
  }

  String _getBestDateYmd() {
    try {
      final str = _getBestDateTime()
          .replaceAll('T', ' ')
          .split('.')
          .first
          .split('+')
          .first
          .trim();
      final dp = str.split(' ')[0].split('-');
      return DateFormat(
        'yyyyMMdd',
      ).format(DateTime(int.parse(dp[0]), int.parse(dp[1]), int.parse(dp[2])));
    } catch (_) {
      return DateFormat('yyyyMMdd').format(DateTime.now());
    }
  }

  String? _buildSyntheticPinjamanNo() {
    if (!_isPinjamanTransaction()) return null;
    String? digits;
    for (final c in [data['id_transaksi'], data['id']]) {
      if (c == null) continue;
      final raw = c.toString().trim();
      if (raw.isEmpty || raw == '0') continue;
      final m = RegExp(r'(\d+)$').firstMatch(raw);
      if (m != null) {
        digits = m.group(1);
        break;
      }
    }
    if (digits == null || digits.isEmpty) return null;
    final padded = digits.length >= 6 ? digits : digits.padLeft(6, '0');
    return '${_getPinjamanPrefix()}-${_getBestDateYmd()}-$padded';
  }

  dynamic _getBestTransactionNo() {
    final no = (data['no_transaksi'] ?? '').toString().trim();
    if (no.isNotEmpty && no != '0') return no;
    final nested = data['data'];
    if (nested is Map) {
      final nn = (nested['no_transaksi'] ?? '').toString().trim();
      if (nn.isNotEmpty && nn != '0') return nn;
    }
    final syn = _buildSyntheticPinjamanNo();
    if (syn != null && syn.isNotEmpty) return syn;
    final idt = data['id_transaksi'];
    if (idt != null &&
        idt.toString().trim().isNotEmpty &&
        idt.toString().trim() != '0')
      return idt;
    final id = data['id'];
    if (id != null &&
        id.toString().trim().isNotEmpty &&
        id.toString().trim() != '0')
      return id;
    return null;
  }

  String _formatJenisTabungan(String jenis) {
    final t = jenis.trim();
    if (t.isEmpty) return t;
    final lower = t.toLowerCase();
    if (lower.contains('simpanan pokok')) return 'Simpanan Pokok';
    if (lower.contains('simpanan wajib')) return 'Simpanan Wajib';
    if (lower.contains('simpanan sukarela') ||
        lower.contains('tabungan sukarela') ||
        lower.contains('tabungan reguler') ||
        lower.contains('sukarela')) {
      return 'Tabungan Sukarela';
    }
    return t;
  }

  bool _isSimpananJenis(String jenis) {
    final lower = jenis.toLowerCase();
    return lower.contains('simpanan pokok') || lower.contains('simpanan wajib');
  }

  String? _extractSimpananJenisFromKeterangan() {
    final ket = (data['keterangan'] ?? '').toString().trim().toLowerCase();
    if (ket.isEmpty) return null;
    if (ket.contains('simpanan pokok')) return 'Simpanan Pokok';
    if (ket.contains('simpanan wajib')) return 'Simpanan Wajib';
    return null;
  }

  String _getJenisTabunganDisplay() {
    final jenis = (data['jenis_tabungan'] ?? '').toString().trim();
    if (jenis.isEmpty) return 'Tabungan Sukarela';
    
    // Cek jika ada di keterangan, gunakan dari keterangan
    final fromKeterangan = _extractSimpananJenisFromKeterangan();
    if (fromKeterangan != null) return fromKeterangan;
    
    return _formatJenisTabungan(jenis);
  }

  String _formatMetodePencairan(dynamic rawMetode) {
    final m = (rawMetode ?? '').toString().trim().toLowerCase();
    if (m.isEmpty) return '';
    if (m == 'tunai_kantor' || m == 'tunai kantor') return 'Pencairan Tunai';
    if (m == 'saldo_bebas' || m == 'saldo bebas') return 'Saldo Bebas';
    return (rawMetode ?? '').toString();
  }

  String _getJenisPinjamanLabel() {
    final jp = (data['jenis_pinjaman'] ?? '').toString().toLowerCase().trim();
    final jt = (data['jenis_transaksi'] ?? '').toString().toLowerCase().trim();
    return (jp == 'kredit' || jt.contains('kredit'))
        ? 'Pinjaman Kredit'
        : 'Pinjaman Biasa';
  }

  String _getBestDateTime() {
    for (final c in [
      data['detail_created_at'],
      data['created_at'],
      data['tanggal'],
      data['updated_at'],
    ]) {
      if (c != null && c.toString().trim().isNotEmpty) {
        final s = c.toString().trim();
        if (s.contains('-') || s.contains('/')) return s;
      }
    }
    return DateTime.now().toIso8601String();
  }

  String _normalizeJenis(String jenis) => jenis
      .toLowerCase()
      .replaceAll(RegExp(r'\btabungan\b', caseSensitive: false), '')
      .trim();

  String _sanitizeKeteranganForDisplay(String value) {
    return value
        .replaceAll(
          RegExp(
            r'\s*\[(PINJAMAN_BIASA_ID|PINJAMAN_KREDIT_ID):\d+\]\s*',
            caseSensitive: false,
          ),
          ' ',
        )
        .replaceAll(
          RegExp(
            r'\s*\[(PEMBAYARAN_PINJAMAN|CICILAN_ID:\d+|CASH_[^\]]+|MANUAL_PAID[^\]]*)\]\s*',
            caseSensitive: false,
          ),
          ' ',
        )
        .replaceAll(
          RegExp(r'\s*\[METODE:[^\]]*\]\s*', caseSensitive: false),
          ' ',
        )
        .replaceAll(
          RegExp(r'\s*\[SALDO_PAID[^\]]*\]\s*', caseSensitive: false),
          ' ',
        )
        .replaceAll(RegExp(r'\s+'), ' ')
        .trim();
  }

  int _calculateLoanPaymentNominal(dynamic nominaValue) {
    final base = _toIntValue(nominaValue);
    if (!_isLoanPaymentPayload(data)) return base;
    final ket = (data['keterangan'] ?? '').toString().trim();
    if (ket.isEmpty) return base;
    final cm = RegExp(
      r'(\d+)\s+cicilan\s+pinjaman',
      caseSensitive: false,
    ).firstMatch(ket);
    return base * (int.tryParse(cm?.group(1) ?? '') ?? 1);
  }

  int _toIntValue(dynamic value) {
    if (value == null) return 0;
    if (value is int) return value;
    if (value is double) return value.round();
    return int.tryParse(value.toString().replaceAll(RegExp(r'[^0-9-]'), '')) ??
        0;
  }

  String _buildLoanPaymentNotificationStyleKeterangan({
    required String sourceText,
    required String formattedAmount,
    required String statusLabel,
  }) {
    final src = sourceText.trim();
    final rejectionReason = RegExp(
      r'alasan\s*:\s*(.+)$',
      caseSensitive: false,
    ).firstMatch(src)?.group(1)?.trim();
    final cicilanCount =
        int.tryParse(
          RegExp(
                r'(\d+)\s+cicilan\s+pinjaman',
                caseSensitive: false,
              ).firstMatch(src)?.group(1) ??
              '',
        ) ??
        1;

    final base =
        'Pembayaran $cicilanCount Cicilan Pinjaman sebesar $formattedAmount';
    final pendingBase =
        'Pengajuan $cicilanCount Cicilan Pinjaman sebesar $formattedAmount';

    if (statusLabel == 'Disetujui' || statusLabel == 'Berhasil') {
      if (src.toLowerCase().contains('dengan metode pembayaran')) {
        final mm = RegExp(
          r'dengan metode pembayaran\s+(.+?)(?:\s+(?:berhasil|disetujui|oleh)|\.|$)',
          caseSensitive: false,
        ).firstMatch(src);
        var metode = mm?.group(1)?.trim() ?? '';
        if (metode.toLowerCase() == 'saldo bebas') metode = 'Saldo Koperasi';
        if (metode.isNotEmpty) {
          final byAdmin = src.toLowerCase().contains('oleh admin');
          return '$base dengan metode pembayaran $metode${byAdmin ? ' oleh admin' : ''} berhasil.';
        }
        return src;
      }
      if (src.toLowerCase().contains('oleh admin berhasil'))
        return '$base oleh admin berhasil.';
      return '$base disetujui oleh admin.';
    }
    if (statusLabel == 'Ditolak') {
      if (src.toLowerCase().contains('dengan metode pembayaran')) return src;
      if (rejectionReason != null && rejectionReason.isNotEmpty)
        return '$base ditolak oleh admin. Alasan: $rejectionReason';
      return '$base ditolak oleh admin.';
    }
    if (statusLabel == 'Menunggu')
      return '$pendingBase sedang menunggu verifikasi admin.';
    if (src.isNotEmpty) return src;
    return base;
  }

  String _formatKeterangan(String? keterangan) {
    if (keterangan == null || keterangan.isEmpty) return '-';
    if (_shouldKeepIncomingLoanPaymentKeterangan())
      return _sanitizeKeteranganForDisplay(keterangan);
    if (_shouldKeepNotificationLoanPaymentKeterangan())
      return keterangan.trim();

    final cleaned = _sanitizeKeteranganForDisplay(keterangan);
    final lower = cleaned.toLowerCase();
    final normalizedJenis = _normalizeJenis(
      (data['jenis_tabungan'] ?? '').toString().trim(),
    );

    if (lower.startsWith('pengajuan ') ||
        lower.startsWith('pencairan ') ||
        lower.startsWith('setoran ') ||
        lower.startsWith('admin telah') ||
        lower.startsWith('anda menerima') ||
        lower.startsWith('kirim uang') ||
        lower.startsWith('terima uang')) {
      if (normalizedJenis.isNotEmpty &&
          lower.contains('tabungan') &&
          !lower.contains(normalizedJenis)) {
      } else
        return cleaned;
    }

    final statusLabel = _getStatusLabel();
    final transactionType = _getTransactionType();
    var nominal =
        data['jumlah'] ??
        data['price'] ??
        data['nominal'] ??
        data['amount'] ??
        0;
    nominal = _calculateLoanPaymentNominal(nominal);
    final fa = _formatCurrency(nominal);

    var jt = (data['jenis_tabungan'] ?? '').toString().trim();
    if (jt.isEmpty) jt = 'Tabungan Sukarela';
    jt = _formatJenisTabungan(jt);

    if (lower.contains('setoran manual oleh admin'))
      return 'Admin telah menambahkan saldo $jt Anda sebesar $fa';

    if (transactionType == 'Pembayaran Simpanan') {
      if (statusLabel == 'Ditolak') {
        final ket = (data['keterangan'] ?? '').toString().trim();
        if (ket.isNotEmpty) return ket;
        return 'Pembayaran Simpanan Pokok Anda sebesar $fa ditolak. Silahkan hubungi Admin untuk informasi lebih lanjut.';
      }
      if (statusLabel == 'Disetujui')
        return 'Pembayaran Simpanan Pokok Anda sebesar $fa telah disetujui.';
      if (statusLabel == 'Menunggu')
        return 'Bukti transfer Simpanan Pokok Anda sebesar $fa berhasil dikirim dan sedang menunggu persetujuan admin.';
    }
    if (transactionType == 'Setoran Tabungan') {
      if (statusLabel == 'Ditolak')
        return 'Pengajuan Setoran $jt Anda sebesar $fa ditolak. Silahkan hubungi Admin untuk Informasi lebih lanjut';
      if (statusLabel == 'Disetujui')
        return 'Pengajuan Setoran $jt Anda sebesar $fa disetujui, silahkan cek saldo di halaman Tabungan';
      if (statusLabel == 'Menunggu')
        return 'Pengajuan Setoran $jt Anda sebesar $fa berhasil dikirim dan sedang menunggu persetujuan dari admin.';
    }
    if (transactionType == 'Pencairan Tabungan') {
      if (statusLabel == 'Ditolak')
        return 'Pengajuan Pencairan $jt Anda sebesar $fa ditolak, silahkan hubungi admin untuk informasi lebih lanjut.';
      if (statusLabel == 'Disetujui')
        return 'Pengajuan Pencairan $jt Anda sebesar $fa disetujui, silahkan cek saldo di halaman Tabungan';
      if (statusLabel == 'Menunggu')
        return 'Pengajuan Pencairan $jt Anda sebesar $fa sedang menunggu persetujuan dari admin.';
    }
    if (transactionType == 'Pinjaman') {
      final tenor = data['tenor'] ?? 0;
      final tenorStr = (tenor != null && tenor != 0)
          ? ' untuk tenor $tenor bulan'
          : '';
      if (statusLabel == 'Ditolak')
        return 'Pengajuan Pinjaman Anda sebesar $fa$tenorStr ditolak oleh admin, silahkan hubungi admin untuk informasi lebih lanjut.';
      if (statusLabel == 'Disetujui')
        return 'Pengajuan Pinjaman sebesar $fa$tenorStr disetujui, silahkan cek saldo anda di halaman dashboard.';
      if (statusLabel == 'Menunggu')
        return 'Pengajuan Pinjaman sebesar $fa$tenorStr sedang menunggu persetujuan admin.';
    }
    if (transactionType == 'Pembayaran Pinjaman' ||
        transactionType == 'Pembayaran Pinjaman Kredit') {
      return _buildLoanPaymentNotificationStyleKeterangan(
        sourceText: cleaned,
        formattedAmount: fa,
        statusLabel: statusLabel,
      );
    }
    if (transactionType == 'Transfer' ||
        transactionType == 'Transfer Keluar' ||
        transactionType == 'Kirim Uang') {
      if (transactionType == 'Kirim Uang') {
        final nama =
            (data['nama_penerima'] ?? data['recipient_name'] ?? 'Penerima')
                .toString()
                .trim();
        final hp =
            (data['counterparty_phone'] ??
                    data['no_hp'] ??
                    data['phone'] ??
                    data['id_penerima'] ??
                    '')
                .toString()
                .trim();
        final catatan =
            (data['keterangan'] ?? data['catatan'] ?? data['note'] ?? '')
                .toString()
                .trim();
        final recipientLabel = nama.isNotEmpty
            ? '$nama${hp.isNotEmpty ? ' - $hp' : ''}'
            : hp;
        return 'Kirim Uang $fa ke $recipientLabel Berhasil${catatan.isNotEmpty && catatan.toLowerCase() != 'transfer' ? ', Catatan: $catatan' : ''}';
      }
      if (lower.startsWith('kirim uang') || lower.startsWith('terima uang'))
        return cleaned;
      if (statusLabel == 'Ditolak')
        return 'Transfer Anda sebesar $fa ditolak, silahkan hubungi admin untuk informasi lebih lanjut.';
      if (statusLabel == 'Disetujui' || statusLabel == 'Berhasil')
        return 'Transfer Anda sebesar $fa berhasil.';
      if (statusLabel == 'Menunggu')
        return 'Transfer Anda sebesar $fa sedang diproses.';
    }
    if (transactionType == 'Terima Uang')
      return 'Anda menerima transfer sebesar $fa.';
    return cleaned;
  }

  String _getTransactionType() {
    final jt = (data['jenis_transaksi'] ?? '').toString().toLowerCase();
    if (jt.isNotEmpty) {
      if (jt == 'setoran') {
        final jenisSimpanan = (data['jenis_tabungan'] ?? '').toString().toLowerCase();
        if (jenisSimpanan.contains('pokok') || jenisSimpanan.contains('wajib')) {
          return 'Pembayaran Simpanan';
        }
        return 'Setoran Tabungan';
      }
      if (jt == 'penarikan') return 'Pencairan Tabungan';
      if (jt == 'simpanan_wajib') return 'Pembayaran Simpanan';
      if (jt == 'simpanan_pokok') return 'Pembayaran Simpanan';
      if (jt.startsWith('pembayaran_pinjaman')) {
        if (jt.contains('biasa')) return 'Pembayaran Pinjaman';
        if (jt.contains('kredit')) return 'Pembayaran Pinjaman Kredit';
        return 'Pembayaran Pinjaman';
      }
      if (jt == 'pinjaman' || jt == 'pinjaman_biasa' || jt == 'pinjaman_kredit')
        return 'Pinjaman';
      if (jt == 'transfer_masuk') return 'Terima Uang';
      if (jt == 'transfer_keluar') return 'Kirim Uang';
    }
    final type = (data['type'] ?? '').toString().toLowerCase();
    final title = (data['title'] ?? '').toString().trim().toLowerCase();
    if (title.isNotEmpty) {
      if (title.contains('pembayaran pinjaman')) return 'Pembayaran Pinjaman';
      if (title.contains('transfer')) return 'Transfer';
      if (title.contains('top-up') || title.contains('topup'))
        return 'Setoran Tabungan';
      if (title.contains('listrik')) return 'Bayar Listrik';
      if (title.contains('pulsa')) return 'Beli Pulsa';
      if (title.contains('kuota')) return 'Beli Kuota';
    }
    return type == 'listrik'
        ? 'Bayar Listrik'
        : type == 'pulsa'
        ? 'Beli Pulsa'
        : type == 'kuota'
        ? 'Beli Kuota'
        : type == 'topup'
        ? 'Setoran Tabungan'
        : type == 'transfer'
        ? 'Transfer'
        : type == 'pinjaman'
        ? 'Pinjaman'
        : type == 'pembayaran_pinjaman'
        ? 'Pembayaran Pinjaman'
        : 'Transaksi';
  }

  String _getStatusLabel() {
    String normalizeWM(dynamic raw) {
      final text = (raw ?? '')
          .toString()
          .trim()
          .toLowerCase()
          .replaceAll('_', ' ')
          .replaceAll('-', ' ')
          .replaceAll(RegExp(r'\s+'), ' ')
          .trim();
      if (text.isEmpty) return '';
      if (text.contains('saldo bebas')) return 'saldo_bebas';
      if (text.contains('tunai di kantor') || text.contains('tunai kantor'))
        return 'tunai_kantor';
      return '';
    }

    String resolveWM() {
      final cands = <dynamic>[
        data['metode'],
        data['method'],
        data['payment_method'],
      ];
      final nested = data['data'];
      if (nested is Map) {
        final nm = Map<String, dynamic>.from(nested);
        cands.addAll([nm['metode'], nm['method'], nm['payment_method']]);
      }
      final ms = [
        _getPreferredKeterangan(),
        (data['keterangan'] ?? '').toString(),
        (data['detail_keterangan'] ?? '').toString(),
      ];
      for (final s in ms) {
        if (s.trim().isEmpty) continue;
        final mm = RegExp(
          r'\[METODE:\s*([^\]]+)\]',
          caseSensitive: false,
        ).firstMatch(s);
        if (mm != null) {
          final n = normalizeWM(mm.group(1));
          if (n.isNotEmpty) return n;
        }
      }
      for (final c in [...cands, ...ms]) {
        final n = normalizeWM(c);
        if (n.isNotEmpty) return n;
      }
      return '';
    }

    bool isWithdrawal() =>
        (data['jenis_transaksi'] ?? '').toString().toLowerCase().trim() ==
        'penarikan';

    String? approvedLabel() {
      if (!isWithdrawal()) return null;
      final m = resolveWM();
      if (m == 'saldo_bebas') return 'Berhasil';
      if (m == 'tunai_kantor') return 'Disetujui';
      return null;
    }

    final apiSL = (data['status_label'] ?? '').toString().toLowerCase();
    if (apiSL.isNotEmpty && (apiSL == 'berhasil' || apiSL == 'disetujui')) {
      final wo = approvedLabel();
      if (wo != null) return wo;
      return apiSL == 'berhasil' ? 'Berhasil' : 'Disetujui';
    }

    final status = (data['status'] ?? '').toString().toLowerCase();
    final ket = _getPreferredKeterangan().toLowerCase();
    final jt = (data['jenis_transaksi'] ?? '').toString().toLowerCase();
    final isTransfer = jt == 'transfer_keluar' || jt == 'transfer_masuk';
    final forceBerhasil = _isSpecificLoanPaymentSuccessNotification();

    if (status == 'rejected' || status == 'ditolak') return 'Ditolak';
    if (status == 'approved' ||
        status == 'disetujui' ||
        status == 'success' ||
        status == 'selesai' ||
        status == 'berhasil') {
      final wo = approvedLabel();
      if (wo != null) return wo;
      if (jt == 'setoran')
        return (ket.contains('tabungan_masuk') || ket.contains('admin telah'))
            ? 'Berhasil'
            : 'Disetujui';
      if (jt == 'simpanan_wajib' || jt == 'simpanan_pokok') return 'Berhasil';
      return (isTransfer || forceBerhasil) ? 'Berhasil' : 'Disetujui';
    }
    if (status == 'pending' || status == 'menunggu') return 'Menunggu';
    if (ket.contains('ditolak') ||
        ket.contains('gagal') ||
        status == 'failed' ||
        status == 'error')
      return 'Ditolak';
    if (ket.contains('disetujui') ||
        ket.contains('berhasil') ||
        ket.contains('sukses'))
      return (jt == 'simpanan_wajib' || jt == 'simpanan_pokok')
          ? 'Berhasil'
          : (isTransfer || forceBerhasil)
          ? 'Berhasil'
          : 'Disetujui';
    if (data['processing'] == true) return 'Menunggu';
    return 'Unknown';
  }

  Color _getStatusColor() {
    switch (_getStatusLabel()) {
      case 'Disetujui':
      case 'Berhasil':
        return Colors.green;
      case 'Ditolak':
        return Colors.red;
      case 'Menunggu':
        return Colors.orange;
      default:
        return Colors.grey;
    }
  }

  IconData _getStatusIcon() {
    switch (_getStatusLabel()) {
      case 'Disetujui':
      case 'Berhasil':
        return Icons.check_circle;
      case 'Ditolak':
        return Icons.cancel;
      case 'Menunggu':
        return Icons.schedule;
      default:
        return Icons.info;
    }
  }

  // ───────────────────────── Receipt Widget ────────────────────────────────

  Widget _buildReceiptWidget() {
    var nominal =
        data['jumlah'] ??
        data['price'] ??
        data['nominal'] ??
        data['amount'] ??
        0;
    nominal = _calculateLoanPaymentNominal(nominal);
    final transactionType = _getTransactionType();
    final statusLabel = _getStatusLabel();
    final statusColor = _getStatusColor();
    final statusIcon = _getStatusIcon();
    final bestNo = _getBestTransactionNo();
    final keterangan = _getPreferredKeterangan();

    return Container(
      width: 380,
      decoration: const BoxDecoration(color: Colors.white),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          // ── Header Branding ──────────────────────────────────────────────
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 24),
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [Color(0xFFFF5F0A), Color(0xFFFF8C42)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
            ),
            child: Row(
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  padding: const EdgeInsets.all(5),
                  child: Image.asset(
                    'assets/logo.png',
                    width: 38,
                    height: 38,
                    fit: BoxFit.contain,
                    errorBuilder: (context, error, stackTrace) {
                      return const Center(
                        child: Icon(
                          Icons.image_not_supported,
                          size: 24,
                          color: Colors.grey,
                        ),
                      );
                    },
                  ),
                ),
                const SizedBox(width: 12),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Koperasi GAS',
                      style: GoogleFonts.poppins(
                        fontSize: 17,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                      ),
                    ),
                    Text(
                      'Rincian Transaksi',
                      style: GoogleFonts.roboto(
                        fontSize: 11,
                        color: Colors.white.withOpacity(0.85),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // ── Nominal & Jenis ──────────────────────────────────────────────
          Container(
            width: double.infinity,
            color: Colors.grey.shade50,
            padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 24),
            child: Column(
              children: [
                Text(
                  _formatCurrency(nominal),
                  style: GoogleFonts.poppins(
                    fontSize: 32,
                    fontWeight: FontWeight.w800,
                    color: const Color(0xFFFF5F0A),
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  transactionType,
                  style: GoogleFonts.roboto(
                    fontSize: 14,
                    color: Colors.grey.shade600,
                  ),
                ),
              ],
            ),
          ),

          // ── Status Banner ────────────────────────────────────────────────
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 24),
            color: statusColor.withOpacity(0.08),
            child: Row(
              children: [
                Icon(statusIcon, color: statusColor, size: 20),
                const SizedBox(width: 10),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Status',
                      style: GoogleFonts.roboto(
                        fontSize: 11,
                        color: Colors.grey,
                      ),
                    ),
                    Text(
                      statusLabel,
                      style: GoogleFonts.roboto(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: statusColor,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // ── Flat Separator ───────────────────────────────────────────────
          SizedBox(
            height: 12,
            width: double.infinity,
            child: CustomPaint(painter: _TearLinePainter()),
          ),

          // ── Detail Rows ──────────────────────────────────────────────────
          Padding(
            padding: const EdgeInsets.fromLTRB(24, 16, 24, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _receiptSection('Informasi Transaksi'),
                const SizedBox(height: 10),
                _receiptRow('No. Transaksi', _formatTransactionId(bestNo)),
                _receiptRow('Jenis Transaksi', transactionType),
                if (transactionType == 'Pinjaman')
                  _receiptRow('Jenis Pinjaman', _getJenisPinjamanLabel()),
                if ((data['jenis_tabungan'] ?? '')
                        .toString()
                        .trim()
                        .isNotEmpty &&
                    transactionType != 'Kirim Uang' &&
                    transactionType != 'Terima Uang' &&
                    !transactionType.toLowerCase().startsWith(
                      'pembayaran pinjaman',
                    ))
                  _receiptRow(
                    _isSimpananJenis(_getJenisTabunganDisplay())
                        ? 'Jenis Simpanan'
                        : 'Jenis Tabungan',
                    _getJenisTabunganDisplay(),
                  ),
                if ((data['metode'] ?? '').toString().trim().isNotEmpty)
                  _receiptRow(
                    'Metode Pencairan',
                    _formatMetodePencairan(data['metode']),
                  ),
                const SizedBox(height: 14),
                _receiptSection('Detail'),
                const SizedBox(height: 10),
                _receiptRow('Nominal', _formatCurrency(nominal)),
                if (keterangan.isNotEmpty)
                  _receiptRowLong('Keterangan', _formatKeterangan(keterangan)),
                const SizedBox(height: 14),
                _receiptSection('Waktu'),
                const SizedBox(height: 10),
                _receiptRow('Tanggal', _formatDateOnly(_getBestDateTime())),
                _receiptRow('Waktu', _formatTimeOnly(_getBestDateTime())),
                const SizedBox(height: 8),
              ],
            ),
          ),

          // ── Footer ───────────────────────────────────────────────────────
          Container(
            width: double.infinity,
            color: Colors.grey.shade50,
            padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 24),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.lock_outline, size: 12, color: Colors.grey.shade400),
                const SizedBox(width: 4),
                Text(
                  'Diamankan oleh Koperasi GAS Protection',
                  style: GoogleFonts.roboto(
                    fontSize: 11,
                    color: Colors.grey.shade400,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ── Receipt helper widgets ────────────────────────────────────────────────

  Widget _receiptSection(String title) => Text(
    title,
    style: GoogleFonts.roboto(
      fontSize: 12,
      fontWeight: FontWeight.w700,
      color: const Color(0xFFFF5F0A),
      letterSpacing: 0.3,
    ),
  );

  Widget _receiptRow(String label, String value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 5),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 130,
          child: Text(
            label,
            style: GoogleFonts.roboto(
              fontSize: 12,
              color: Colors.grey.shade500,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: GoogleFonts.roboto(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
            textAlign: TextAlign.right,
          ),
        ),
      ],
    ),
  );

  Widget _receiptRowLong(String label, String value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 5),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.roboto(fontSize: 12, color: Colors.grey.shade500),
        ),
        const SizedBox(height: 4),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.grey.shade100,
            borderRadius: BorderRadius.circular(6),
          ),
          child: Text(
            value,
            style: GoogleFonts.roboto(
              fontSize: 13,
              fontWeight: FontWeight.w500,
              color: Colors.black87,
            ),
          ),
        ),
      ],
    ),
  );

  // ───────────────────────── Capture Off-Screen ────────────────────────────

  Future<Uint8List?> _captureDetailPage() async {
    try {
      final receiptKey = GlobalKey();
      final completer = Completer<Uint8List?>();

      late OverlayEntry entry;
      entry = OverlayEntry(
        builder: (ctx) => Positioned(
          left: -5000,
          top: 0,
          child: Material(
            color: Colors.transparent,
            child: RepaintBoundary(
              key: receiptKey,
              child: _buildReceiptWidget(),
            ),
          ),
        ),
      );

      Overlay.of(context).insert(entry);

      WidgetsBinding.instance.addPostFrameCallback((_) async {
        try {
          await precacheImage(const AssetImage('assets/logo.png'), context);
          final boundary =
              receiptKey.currentContext?.findRenderObject()
                  as RenderRepaintBoundary?;
          if (boundary == null) {
            entry.remove();
            completer.complete(null);
            return;
          }
          final image = await boundary.toImage(pixelRatio: 3.0);
          final byteData = await image.toByteData(format: ImageByteFormat.png);
          entry.remove();
          completer.complete(byteData?.buffer.asUint8List());
        } catch (e) {
          entry.remove();
          if (kDebugMode) debugPrint('Capture error: $e');
          completer.complete(null);
        }
      });

      return completer.future;
    } catch (e) {
      if (kDebugMode) debugPrint('Error: $e');
      if (mounted) CustomToast.error(context, 'Gagal membuat gambar');
      return null;
    }
  }

  // ───────────────────────── Share ─────────────────────────────────────────

  void _showLoadingOverlay() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => const Center(
        child: CircularProgressIndicator(
          color: Color(0xFFFF6A00),
          strokeWidth: 3,
        ),
      ),
    );
  }

  Future<void> _shareToWhatsApp() async {
    try {
      _showLoadingOverlay();
      final imageBytes = await _captureDetailPage();
      if (mounted) Navigator.pop(context);
      if (imageBytes == null) return;
      final tempDir = await getTemporaryDirectory();
      final file = File(
        '${tempDir.path}/rincian_${DateTime.now().millisecondsSinceEpoch}.png',
      );
      await file.writeAsBytes(imageBytes);
      await Share.shareXFiles([XFile(file.path)]);
    } catch (e) {
      if (mounted) Navigator.pop(context);
      CustomToast.error(context, 'Gagal membagikan: $e');
    }
  }

  Future<void> _shareToApps() async {
    try {
      _showLoadingOverlay();
      final imageBytes = await _captureDetailPage();
      if (mounted) Navigator.pop(context);
      if (imageBytes == null) return;
      final tempDir = await getTemporaryDirectory();
      final file = File(
        '${tempDir.path}/rincian_${DateTime.now().millisecondsSinceEpoch}.png',
      );
      await file.writeAsBytes(imageBytes);
      await Share.shareXFiles([XFile(file.path)], subject: 'Rincian Transaksi');
    } catch (e) {
      if (mounted) Navigator.pop(context);
      CustomToast.error(context, 'Gagal membagikan: $e');
    }
  }

  void _showShareOptions() {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => Container(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0) + ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey.shade300,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            const SizedBox(height: 20),
            Text(
              'Bagikan Transaksi',
              style: GoogleFonts.roboto(
                fontSize: 16,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 20),
            ListTile(
              leading: Icon(Icons.chat, color: Colors.green.shade600),
              title: Text('WhatsApp', style: GoogleFonts.roboto(fontSize: 14)),
              onTap: () {
                Navigator.pop(ctx);
                _shareToWhatsApp();
              },
            ),
            ListTile(
              leading: Icon(Icons.share, color: Colors.blue.shade600),
              title: Text(
                'Bagikan ke Aplikasi Lain',
                style: GoogleFonts.roboto(fontSize: 14),
              ),
              onTap: () {
                Navigator.pop(ctx);
                _shareToApps();
              },
            ),
          ],
        ),
      ),
    );
  }

  // ───────────────────────── Build ─────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    if (!_initialLoadComplete) {
      return Scaffold(
        appBar: OrangeHeader(
          title: 'Rincian Transaksi',
          onBackPressed: () => Navigator.of(context).pop(),
        ),
        body: const Center(
          child: CircularProgressIndicator(
            color: Color(0xFFFF6A00),
            strokeWidth: 3,
          ),
        ),
      );
    }

    var nominal =
        data['jumlah'] ??
        data['price'] ??
        data['nominal'] ??
        data['amount'] ??
        0;
    nominal = _calculateLoanPaymentNominal(nominal);
    final transactionType = _getTransactionType();
    final isLoanPaymentType = transactionType.toLowerCase().startsWith(
      'pembayaran pinjaman',
    );
    final hideKeteranganWhileRefreshing =
        isLoanPaymentType &&
        _isRefreshing &&
        !_hasDetailedLoanPaymentKeterangan(data);
    final statusLabel = _getStatusLabel();
    final statusColor = _getStatusColor();
    final statusIcon = _getStatusIcon();

    return Scaffold(
      appBar: OrangeHeader(
        title: 'Rincian Transaksi',
        onBackPressed: () => Navigator.of(context).pop(),
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.only(bottom: ResponsiveHelper.navigationBarHeight(context)),
        child: Column(
          children: [
            Container(
              color: Colors.white,
              child: Column(
                children: [
                  Container(
                    width: double.infinity,
                    decoration: BoxDecoration(
                      color: Colors.grey.shade50,
                      border: Border(
                        bottom: BorderSide(color: Colors.grey.shade200),
                      ),
                    ),
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 3.5),
                      horizontal: ResponsiveHelper.wp(context, 4.3),
                    ),
                    child: Column(
                      children: [
                        Text(
                          _formatCurrency(nominal),
                          style: GoogleFonts.poppins(
                            fontSize: ResponsiveHelper.sp(context, 36),
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFFFF5F0A),
                          ),
                          textAlign: TextAlign.center,
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        Text(
                          transactionType,
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 16),
                            fontWeight: FontWeight.w500,
                            color: Colors.grey,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    width: double.infinity,
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 2.0),
                      horizontal: ResponsiveHelper.wp(context, 4.3),
                    ),
                    decoration: BoxDecoration(
                      color: statusColor.withOpacity(0.1),
                      border: Border(
                        bottom: BorderSide(color: statusColor.withOpacity(0.3)),
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(statusIcon, color: statusColor, size: ResponsiveHelper.sp(context, 24)),
                        SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Status',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: Colors.grey,
                              ),
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                            Text(
                              statusLabel,
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 16),
                                fontWeight: FontWeight.w600,
                                color: statusColor,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Informasi Transaksi',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFFFF5F0A),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        _buildDetailRowLight(
                          'No. Transaksi',
                          _formatTransactionId(_getBestTransactionNo()),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        _buildDetailRowLight(
                          'Jenis Transaksi',
                          transactionType,
                        ),
                        if (transactionType == 'Pinjaman') ...[
                          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                          _buildDetailRowLight(
                            'Jenis Pinjaman',
                            _getJenisPinjamanLabel(),
                          ),
                        ] else if (transactionType != 'Kirim Uang' &&
                            transactionType != 'Terima Uang' &&
                            !transactionType.toLowerCase().startsWith(
                              'pembayaran pinjaman',
                            ) &&
                            (data['jenis_tabungan'] ?? '')
                                .toString()
                                .trim()
                                .isNotEmpty) ...[
                          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                          _buildDetailRowLight(
                            _isSimpananJenis(_getJenisTabunganDisplay())
                                ? 'Jenis Simpanan'
                                : 'Jenis Tabungan',
                            _getJenisTabunganDisplay(),
                          ),
                        ],
                        if ((data['metode'] ?? '')
                            .toString()
                            .trim()
                            .isNotEmpty) ...[
                          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                          _buildDetailRowLight(
                            'Metode Pencairan',
                            _formatMetodePencairan(data['metode']),
                          ),
                        ],
                        SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                        Text(
                          'Detail',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFFFF5F0A),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        _buildDetailRowLight(
                          'Nominal',
                          _formatCurrency(nominal),
                        ),
                        if (_getPreferredKeterangan()
                                .toString()
                                .trim()
                                .isNotEmpty &&
                            !hideKeteranganWhileRefreshing) ...[
                          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                          _buildDetailRowLight(
                            'Keterangan',
                            _formatKeterangan(_getPreferredKeterangan()),
                            isLongText: true,
                          ),
                        ],
                        SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                        Text(
                          'Waktu',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFFFF5F0A),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        _buildDetailRowLight(
                          'Tanggal',
                          _formatDateOnly(_getBestDateTime()),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                        _buildDetailRowLight(
                          'Waktu',
                          _formatTimeOnly(_getBestDateTime()),
                        ),
                        if ((data['updated_at'] ?? '').toString().isNotEmpty &&
                            data['updated_at'] != data['created_at']) ...[
                          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                          _buildDetailRowLight(
                            'Waktu Pembaruan',
                            _formatDateTime(data['updated_at']),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: EdgeInsets.fromLTRB(
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.hp(context, 2.0),
                ResponsiveHelper.wp(context, 4.3),
                ResponsiveHelper.hp(context, 2.0) + MediaQuery.of(context).viewPadding.bottom,
              ),
              child: SizedBox(
                width: double.infinity,
                height: ResponsiveHelper.hp(context, 6.5),
                child: ElevatedButton(
                  onPressed: _showShareOptions,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFFF5F0A),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(Icons.share, color: Colors.white, size: ResponsiveHelper.sp(context, 20)),
                      SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                      Text(
                        'BAGIKAN',
                        style: GoogleFonts.roboto(
                          fontSize: ResponsiveHelper.sp(context, 14),
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ───────────────────────── Detail Row Widgets ────────────────────────────

  Widget _buildDetailRowLight(
    String label,
    String value, {
    bool isLongText = false,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 12),
            color: Colors.grey,
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
        isLongText
            ? Container(
                width: double.infinity,
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.7)),
                decoration: BoxDecoration(
                  color: Colors.grey.shade100,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  value,
                  style: GoogleFonts.roboto(
                    fontSize: ResponsiveHelper.sp(context, 14),
                    fontWeight: FontWeight.w500,
                  ),
                ),
              )
            : Text(
                value,
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 14),
                  fontWeight: FontWeight.w500,
                ),
              ),
      ],
    );
  }

  Widget _buildDetailRow(
    BuildContext context,
    String label,
    String value, {
    bool isLongText = false,
  }) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 12),
            color: isDark ? Colors.grey.shade500 : Colors.grey,
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
        isLongText
            ? Container(
                width: double.infinity,
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.7)),
                decoration: BoxDecoration(
                  color: isDark ? Colors.grey.shade800 : Colors.grey.shade100,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  value,
                  style: GoogleFonts.roboto(
                    fontSize: ResponsiveHelper.sp(context, 14),
                    fontWeight: FontWeight.w500,
                  ),
                ),
              )
            : Text(
                value,
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 14),
                  fontWeight: FontWeight.w500,
                ),
              ),
      ],
    );
  }
}
