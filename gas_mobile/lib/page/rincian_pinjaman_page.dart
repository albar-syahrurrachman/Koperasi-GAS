import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:http/http.dart' as http;
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/page/sk_gaspinjam.dart';

class RincianPinjamanPage extends StatefulWidget {
  final int idPinjaman;
  final String jenis;

  const RincianPinjamanPage({
    Key? key,
    required this.idPinjaman,
    this.jenis = 'biasa',
  }) : super(key: key);

  @override
  State<RincianPinjamanPage> createState() => _RincianPinjamanPageState();
}

class _RincianPinjamanPageState extends State<RincianPinjamanPage> {
  List<Map<String, dynamic>> _cicilan = <Map<String, dynamic>>[];
  Map<String, dynamic> _detail = <String, dynamic>{};
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _fetchRincianPinjaman();
  }

  String get _jenisPinjaman {
    final jenis = widget.jenis.trim().toLowerCase();
    return jenis == 'kredit' ? 'kredit' : 'biasa';
  }

  int get _pinjamanIdForPayment {
    final candidates = [
      widget.idPinjaman,
      _detail['pinjaman_kredit_id'],
      _detail['id_pinjaman_kredit'],
      _detail['pinjaman_biasa_id'],
      _detail['id_pinjaman_biasa'],
      _detail['id'],
    ];

    for (final candidate in candidates) {
      final id = _toInt(candidate);
      if (id > 0) return id;
    }
    return 0;
  }

  Future<void> _fetchRincianPinjaman() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final token = await EventPref.getToken();
      final headers = token != null
          ? {'Authorization': 'Bearer $token'}
          : <String, String>{};

      final detailUrl = _jenisPinjaman == 'kredit'
          ? Uri.parse(
              'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/get_detail_transaksi.php?pinjaman_kredit_id=${widget.idPinjaman}',
            )
          : Uri.parse(
              'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/get_detail_transaksi.php?pinjaman_biasa_id=${widget.idPinjaman}',
            );

      final cicilanUrl = _jenisPinjaman == 'kredit'
          ? Uri.parse(
              'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/get_cicilan_pinjaman.php?pinjaman_kredit_id=${widget.idPinjaman}',
            )
          : Uri.parse(
              'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/get_cicilan_pinjaman.php?pinjaman_biasa_id=${widget.idPinjaman}',
            );

      final responses = await Future.wait([
        http.get(detailUrl, headers: headers),
        http.get(cicilanUrl, headers: headers),
      ]);

      final detailResp = responses[0];
      final cicilanResp = responses[1];
      String? localError;

      if (detailResp.statusCode == 200) {
        final data = json.decode(detailResp.body);
        if (data['success'] == true && data['data'] is Map) {
          _detail = Map<String, dynamic>.from(data['data']);
        } else {
          localError =
              data['message']?.toString() ?? 'Gagal mengambil rincian pinjaman';
        }
      } else {
        localError = 'Gagal koneksi ke server (detail pinjaman)';
      }

      if (cicilanResp.statusCode == 200) {
        final data = json.decode(cicilanResp.body);
        if (data['success'] == true && data['data'] is List) {
          _cicilan = (data['data'] as List)
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
        } else {
          localError ??=
              data['message']?.toString() ?? 'Gagal mengambil data cicilan';
        }
      } else {
        localError ??= 'Gagal koneksi ke server (data cicilan)';
      }

      if (_detail.isEmpty && _cicilan.isEmpty) {
        _error = localError ?? 'Data pinjaman tidak ditemukan';
      } else {
        _error = null;
      }
    } catch (e) {
      _error = 'Error: $e';
    }

    if (!mounted) return;
    setState(() {
      _loading = false;
    });
  }

  List<Map<String, dynamic>> get _cicilanSorted {
    final sorted = List<Map<String, dynamic>>.from(_cicilan);
    sorted.sort((a, b) {
      final noA = _toInt(a['no_cicilan']);
      final noB = _toInt(b['no_cicilan']);
      if (noA > 0 && noB > 0) {
        return noA.compareTo(noB);
      }

      final tA = DateTime.tryParse(
        (a['jatuh_tempo'] ?? a['tanggal_jatuh_tempo'] ?? '').toString(),
      );
      final tB = DateTime.tryParse(
        (b['jatuh_tempo'] ?? b['tanggal_jatuh_tempo'] ?? '').toString(),
      );
      if (tA != null && tB != null) {
        return tA.compareTo(tB);
      }

      return 0;
    });
    return sorted;
  }

  int get _tenor {
    final tenorFromDetail = _toInt(_detail['tenor']);
    if (tenorFromDetail > 0) return tenorFromDetail;
    return _cicilan.length;
  }

  int get _totalPinjaman {
    final jumlah = _toInt(_detail['jumlah']);
    if (jumlah > 0) return jumlah;
    return _cicilan.fold<int>(0, (sum, item) => sum + _toInt(item['jumlah']));
  }

  int get _biayaCicilan {
    final dariDetail = _toInt(_detail['cicilan_per_bulan']);
    if (dariDetail > 0) return dariDetail;
    if (_cicilan.isNotEmpty) {
      return _toInt(_cicilan.first['jumlah']);
    }
    return 0;
  }

  int get _jumlahSudahDibayar {
    return _cicilan.fold<int>(
      0,
      (sum, item) => _isPaid(item) ? sum + _toInt(item['jumlah']) : sum,
    );
  }

  String get _noPinjaman {
    final candidates = [
      _detail['no_transaksi'],
      _detail['id_transaksi'],
      widget.idPinjaman,
    ];

    for (final item in candidates) {
      final text = (item ?? '').toString().trim();
      if (text.isNotEmpty && text != '0') {
        return text;
      }
    }
    return '-';
  }

  bool _isPaid(Map<String, dynamic> cicilan) {
    // A cicilan is considered "Lunas" when the payment has been recorded
    // and/or approved.  Historically the backend used status='lunas' and
    // also appended markers like [CASH_CONFIRMED] in the description.  Newer
    // flows (including manual admin marking) set status='paid', so treat that
    // as paid as well.  We still check the description in case future
    // variations look for specific markers.
    final status = (cicilan['status'] ?? '').toString().trim().toLowerCase();
    if (status == 'lunas' || status == 'paid' || status == 'approved') {
      return true;
    }

    final keterangan = (cicilan['keterangan'] ?? '').toString().toUpperCase();
    if (keterangan.contains('[CASH_CONFIRMED]') ||
        keterangan.contains('[CASH_CONFIRMED AT') ||
        keterangan.contains('[MANUAL_PAID]') ||
        keterangan.contains('[CASH_PAID]')) {
      return true;
    }

    return false;
  }

  // Check if cicilan was rejected by admin
  bool _isRejected(Map<String, dynamic> cicilan) {
    final status = (cicilan['status'] ?? '').toString().trim().toLowerCase();
    if (status == 'rejected' || status == 'ditolak' || status == 'reject') {
      return true;
    }

    final keterangan = (cicilan['keterangan'] ?? '').toString().toUpperCase();
    if (keterangan.contains('[CASH_REJECTED]') ||
        keterangan.contains('[CASH_REJECTED ')) {
      return true;
    }
    return false;
  }

  // Get rejection reason from cicilan
  String _getRejectionReason(Map<String, dynamic> cicilan) {
    // First check for dedicated rejection_reason field
    final reason = (cicilan['rejection_reason'] ?? '').toString().trim();
    if (reason.isNotEmpty) return reason;

    // Fall back to parsing keterangan
    final keterangan = (cicilan['keterangan'] ?? '').toString();
    final match = RegExp(
      r'\[CASH_REJECTED[^\]]*\]\s*Alasan:\s*([^\[]+)',
    ).firstMatch(keterangan);
    if (match != null && match.group(1) != null) {
      return match.group(1)!.trim();
    }
    return '';
  }

  // Check if cicilan has pending cash payment request
  bool _isPendingCashPayment(Map<String, dynamic> cicilan) {
    final status = (cicilan['status'] ?? '').toString().trim().toLowerCase();
    if (status == 'pending') {
      final keterangan = (cicilan['keterangan'] ?? '').toString().toUpperCase();
      if (keterangan.contains('[CASH_REQUESTED]') ||
          keterangan.contains('[CASH_REQUESTED ')) {
        return true;
      }
    }
    return false;
  }

  String _statusLabel(Map<String, dynamic> cicilan) {
    if (_isPaid(cicilan)) return 'Lunas';
    if (_isRejected(cicilan)) return 'Ditolak';
    if (_isPendingCashPayment(cicilan)) return 'Menunggu';
    return 'Belum Dibayar';
  }

  Color _statusColor(Map<String, dynamic> cicilan) {
    if (_isPaid(cicilan)) return Colors.green;
    if (_isRejected(cicilan)) return Colors.red;
    if (_isPendingCashPayment(cicilan)) return Colors.orange;
    return const Color(0xFFDB3259);
  }

  String _labelCicilan(Map<String, dynamic> cicilan, int index) {
    final total = _tenor > 0 ? _tenor : _cicilanSorted.length;
    int no = _toInt(cicilan['no_cicilan']);
    if (no <= 0 && total > 0) {
      no = index + 1;
    }

    final jumlah = _toInt(cicilan['jumlah']);
    if (no > 0 && total > 0) {
      return '$no/$total, Rp${_formatRupiah(jumlah)}';
    }
    return 'Rp${_formatRupiah(jumlah)}';
  }

  int _toInt(dynamic value) {
    if (value == null) return 0;
    if (value is int) return value;
    if (value is double) return value.round();

    final clean = value.toString().replaceAll(RegExp(r'[^0-9-]'), '');
    return int.tryParse(clean) ?? 0;
  }

  String _formatRupiah(dynamic n) {
    final val = _toInt(n);
    return val.toString().replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (m) => '.',
    );
  }

  String _formatTanggal(dynamic tgl) {
    if (tgl == null) return '-';
    try {
      final dt = DateTime.parse(tgl.toString()).toLocal();
      const bln = [
        '',
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des',
      ];
      return '${dt.day.toString().padLeft(2, '0')} ${bln[dt.month]} ${dt.year}';
    } catch (_) {
      return tgl.toString();
    }
  }

  String _formatTanggalJam(dynamic tgl) {
    if (tgl == null) return '-';
    try {
      final dt = DateTime.parse(tgl.toString());
      const bln = [
        '',
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des',
      ];
      final jam =
          '${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}';
      return '${dt.day.toString().padLeft(2, '0')} ${bln[dt.month]} ${dt.year} $jam';
    } catch (_) {
      return tgl.toString();
    }
  }

  Widget _buildInfoRow(BuildContext context, String label, String value) {
    return Padding(
      padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.25)),
      child: Row(
        children: [
          Expanded(
            child: Text(
              label,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 20),
                color: const Color(0xFF6E6E6E),
              ),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
          Text(
            value,
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 20),
              color: const Color(0xFF6E6E6E),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final waktuPengajuan = _formatTanggalJam(
      _detail['detail_created_at'] ?? _detail['tanggal'],
    );

    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: AppBar(
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Get.back(),
        ),
        title: Text(
          'Rincian Pinjaman',
          style: GoogleFonts.roboto(
            fontWeight: FontWeight.w700,
            fontSize: ResponsiveHelper.sp(context, 24),
            color: Colors.white,
          ),
        ),
        backgroundColor: const Color(0xFFFF4D00),
        elevation: 0,
      ),
      bottomNavigationBar: (_loading || _error != null)
          ? null
          : SafeArea(
              top: false,
              child: Container(
                width: double.infinity,
                color: const Color(0xFFF2F2F2),
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 6.4),
                  ResponsiveHelper.hp(context, 1.75),
                  ResponsiveHelper.wp(context, 6.4),
                  ResponsiveHelper.hp(context, 2.25),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    GestureDetector(
                      onTap: () => Get.to(() => const SkGaspinjamPage()),
                      child: RichText(
                        text: TextSpan(
                          children: [
                            TextSpan(
                              text: 'Lihat ',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 17),
                                color: Colors.black,
                              ),
                            ),
                            TextSpan(
                              text: 'S&K Pinjaman',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 17),
                                color: const Color(0xFF1A73B8),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: (_pinjamanIdForPayment > 0)
                            ? () async {
                                await Get.toNamed(
                                  '/pembayaran',
                                  arguments: {
                                    'pinjamanKreditId': _pinjamanIdForPayment,
                                    'idPinjaman': _pinjamanIdForPayment,
                                    'jenis': _jenisPinjaman,
                                  },
                                );
                                if (!mounted) return;
                                await _fetchRincianPinjaman();
                              }
                            : null,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFFF4C00),
                          foregroundColor: Colors.white,
                          disabledBackgroundColor: const Color(0xFFFF4D00),
                          disabledForegroundColor: Colors.white,
                          padding: EdgeInsets.symmetric(
                            vertical: ResponsiveHelper.hp(context, 1.75),
                          ),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                          elevation: 0,
                        ),
                        child: Text(
                          'Bayar',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 17.6),
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Center(
              child: Text(
                _error!,
                style: GoogleFonts.roboto(color: Colors.red),
              ),
            )
          : SingleChildScrollView(
              child: Column(
                children: [
                  Container(
                    width: double.infinity,
                    color: Colors.white,
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 3.0),
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 3.25),
                    ),
                    child: Column(
                      children: [
                        Text(
                          'Rp${_formatRupiah(_totalPinjaman)}',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 51),
                            fontWeight: FontWeight.w500,
                            color: const Color(0xFF191A20),
                            height: 1.05,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                        Text(
                          'Total pinjaman',
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 20),
                            color: const Color(0xFF6E6E6E),
                          ),
                        ),
                      ],
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  Container(
                    width: double.infinity,
                    color: Colors.white,
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 2.25),
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 2.25),
                    ),
                    child: Column(
                      children: [
                        _buildInfoRow(context, 'Waktu Pengajuan', waktuPengajuan),
                        _buildInfoRow(context, 'Durasi Pinjaman', '$_tenor bulan'),
                        _buildInfoRow(
                          context,
                          'Jumlah Pembayaran',
                          'Rp${_formatRupiah(_jumlahSudahDibayar)}',
                        ),
                        _buildInfoRow(
                          context,
                          'Biaya Cicilan Per Bulan',
                          'Rp${_formatRupiah(_biayaCicilan)}',
                        ),
                        _buildInfoRow(context, 'No. Pinjaman', _noPinjaman),
                      ],
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                  Container(
                    width: double.infinity,
                    color: const Color(0xFFE9E9E9),
                    padding: EdgeInsets.fromLTRB(
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 2.0),
                      ResponsiveHelper.wp(context, 6.4),
                      ResponsiveHelper.hp(context, 2.0),
                    ),
                    child: Text(
                      'Rincian Pembayaran Bulanan',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 20),
                        color: const Color(0xFF5F5F5F),
                      ),
                    ),
                  ),
                  Container(
                    width: double.infinity,
                    color: Colors.white,
                    child: _cicilanSorted.isEmpty
                        ? Padding(
                            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 6.4)),
                            child: Text(
                              'Belum ada data cicilan',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 18),
                                color: const Color(0xFF7A7A7A),
                              ),
                            ),
                          )
                        : Column(
                            children: _cicilanSorted.asMap().entries.map((
                              entry,
                            ) {
                              final index = entry.key;
                              final cicilan = entry.value;
                              final isLast = index == _cicilanSorted.length - 1;

                              return Container(
                                padding: EdgeInsets.fromLTRB(
                                  ResponsiveHelper.wp(context, 6.4),
                                  ResponsiveHelper.hp(context, 2.25),
                                  ResponsiveHelper.wp(context, 6.4),
                                  ResponsiveHelper.hp(context, 2.0),
                                ),
                                decoration: BoxDecoration(
                                  border: isLast
                                      ? null
                                      : const Border(
                                          bottom: BorderSide(
                                            color: Color(0xFFEDEDED),
                                            width: 1,
                                          ),
                                        ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            _labelCicilan(cicilan, index),
                                            style: GoogleFonts.roboto(
                                              fontSize: ResponsiveHelper.sp(context, 22),
                                              color: const Color(0xFF232429),
                                            ),
                                          ),
                                          SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                                          Text(
                                            'Jatuh Tempo:${_formatTanggal(cicilan['jatuh_tempo'] ?? cicilan['tanggal_jatuh_tempo'])}',
                                            style: GoogleFonts.roboto(
                                              fontSize: ResponsiveHelper.sp(context, 18),
                                              color: const Color(0xFF666666),
                                            ),
                                          ),
                                          // Show rejection reason if rejected
                                          if (_isRejected(cicilan) &&
                                              _getRejectionReason(
                                                cicilan,
                                              ).isNotEmpty) ...[
                                            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                                            Text(
                                              'Alasan: ${_getRejectionReason(cicilan)}',
                                              style: GoogleFonts.roboto(
                                                fontSize: ResponsiveHelper.sp(context, 14),
                                                color: Colors.red,
                                                fontStyle: FontStyle.italic,
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ),
                                    SizedBox(width: ResponsiveHelper.wp(context, 4.3)),
                                    Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.end,
                                      children: [
                                        Text(
                                          _statusLabel(cicilan),
                                          textAlign: TextAlign.right,
                                          style: GoogleFonts.roboto(
                                            fontSize: ResponsiveHelper.sp(context, 20),
                                            fontWeight: FontWeight.w700,
                                            color: _statusColor(cicilan),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              );
                            }).toList(),
                          ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                ],
              ),
            ),
    );
  }
}
