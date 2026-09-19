import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/config/http_client.dart';

import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class PembayaranPage extends StatefulWidget {
  final int pinjamanId;
  final String jenis;
  const PembayaranPage({
    Key? key,
    required this.pinjamanId,
    this.jenis = 'kredit',
  }) : super(key: key);

  @override
  State<PembayaranPage> createState() => _PembayaranPageState();
}

class _PembayaranPageState extends State<PembayaranPage> {
  List<Map<String, dynamic>> _cicilan = [];
  bool _loading = true;
  String? _error;
  String? _fotoBarangUrl;

  // controller for scrolling cicilan list
  late final ScrollController _scrollController;

  @override
  void initState() {
    super.initState();
    _scrollController = ScrollController();
    _fetchCicilan();
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  // returns true if the user has already made a payment for this row.
  // the server fills `status` with several variants once money has been
  // received, and there may also be a non-null `tanggal_pembayaran`/`paid_at`.
  // Anything that looks like a completed user transfer should be considered
  // "paid" even if an administrator hasn't yet flagged it as confirmed.
  bool _hasUserPaid(Map<String, dynamic> row) {
    final status = (row['status'] ?? '').toString().trim().toLowerCase();
    if (status == 'paid' ||
        status == 'lunas' ||
        status == 'dibayar' ||
        status == 'success' ||
        status == 'berhasil') {
      return true;
    }

    final paidAt = row['tanggal_pembayaran'] ?? row['paid_at'];
    if (paidAt != null && paidAt.toString().trim().isNotEmpty) {
      return true;
    }
    return false;
  }

  // returns true if a previous cash‑payment attempt was rejected by admin.
  bool _isRejected(Map<String, dynamic> row) {
    final status = (row['status'] ?? '').toString().trim().toLowerCase();
    if (status == 'rejected' || status == 'ditolak' || status == 'reject') {
      return true;
    }
    final keterangan = (row['keterangan'] ?? '').toString().toUpperCase();
    if (keterangan.contains('[CASH_REJECTED]') ||
        keterangan.contains('[CASH_REJECTED ')) {
      return true;
    }
    return false;
  }

  // optional reason text from keterangan, used when _isRejected returns true
  String _rejectReason(Map<String, dynamic> row) {
    // First check for dedicated rejection_reason field
    final reason = (row['rejection_reason'] ?? '').toString().trim();
    if (reason.isNotEmpty) return reason;

    // Fall back to parsing keterangan
    final k = (row['keterangan'] ?? '').toString();
    if (k.isEmpty) return '';

    // Try to extract reason from [CASH_REJECTED] marker
    final match = RegExp(
      r'\[CASH_REJECTED[^\]]*\]\s*Alasan:\s*([^\[]+)',
    ).firstMatch(k);
    if (match != null && match.group(1) != null) {
      return match.group(1)!.trim();
    }

    // strip out the marker so only the human message remains (if any)
    return k
        .replaceAll(RegExp(r"\[CASH_REJECTED.*?\]", caseSensitive: false), '')
        .trim();
  }

  Future<void> _fetchCicilan() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final jenis = widget.jenis.trim().toLowerCase();
      final isKredit = jenis == 'kredit';
      final idParam = isKredit ? 'pinjaman_kredit_id' : 'pinjaman_biasa_id';
      final detailUrl = Uri.parse(
        'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/get_detail_transaksi.php?$idParam=${widget.pinjamanId}',
      );
      final cicilanUrl = Uri.parse(
        'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/get_cicilan_pinjaman.php?$idParam=${widget.pinjamanId}',
      );
      final token = await EventPref.getToken();
      final responses = await Future.wait([
        HttpHelper.get(
          detailUrl,
          headers: token != null ? {'Authorization': 'Bearer $token'} : {},
        ),
        HttpHelper.get(
          cicilanUrl,
          headers: token != null ? {'Authorization': 'Bearer $token'} : {},
        ),
      ]);

      final detailResp = responses[0];
      final cicilanResp = responses[1];

      String noTransaksi = '';
      int tenor = 0;

      if (detailResp.statusCode == 200) {
        final detailBody = json.decode(detailResp.body);
        if (detailBody['success'] == true && detailBody['data'] != null) {
          final detail = detailBody['data'];
          tenor = _toInt(detail['tenor']);
          noTransaksi = (detail['no_transaksi'] ?? '').toString();
          final fotoBarangUrl = (detail['foto_barang_url'] ?? '').toString();
          final fotoBarang = (detail['foto_barang'] ?? '').toString();
          if (fotoBarangUrl.isNotEmpty) {
            _fotoBarangUrl = fotoBarangUrl;
          } else if (fotoBarang.isNotEmpty) {
            if (fotoBarang.startsWith('http://') ||
                fotoBarang.startsWith('https://')) {
              _fotoBarangUrl = fotoBarang;
            } else {
              _fotoBarangUrl =
                  'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/login/admin/pinjaman_kredit/foto_barang_image.php?id=${widget.pinjamanId}';
            }
          } else {
            _fotoBarangUrl = null;
          }
        }
      }

      if (cicilanResp.statusCode == 200) {
        final cicilanBody = json.decode(cicilanResp.body);
        if (cicilanBody['success'] == true && cicilanBody['data'] is List) {
          final rows = (cicilanBody['data'] as List)
              .map((e) => Map<String, dynamic>.from(e))
              .toList();

          // create list of cicilan that still require the user to make a
          // payment.  we deliberately exclude any row where the user has
          // already transferred money (status "paid" etc or non-empty
          // payment timestamp) so they cannot accidentally pay again. Admin
          // confirmation status is irrelevant here.
          final unpaidRows = rows.where((row) => !_hasUserPaid(row)).toList();

          final source = unpaidRows;
          final totalTenor = tenor > 0 ? tenor : source.length;

          _cicilan = source.asMap().entries.map((entry) {
            final i = entry.key;
            final row = entry.value;
            final noCicilan = _toInt(row['no_cicilan']);
            final urutan = noCicilan > 0 ? noCicilan : (i + 1);
            final amount = _toInt(row['jumlah'] ?? row['jumlah_cicilan']);
            final jatuhTempoRaw =
                row['jatuh_tempo'] ?? row['tanggal_jatuh_tempo'];
            final rejected = _isRejected(row);
            final rejectMsg = rejected ? _rejectReason(row) : '';

            return {
              'id': _toInt(row['id']),
              'label': 'Jatuh tempo: ${_formatTanggalRaw(jatuhTempoRaw)}',
              'desc': 'Pembayaran $urutan/$totalTenor',
              'amount': amount,
              'selected': true,
              'status': row['status'],
              'keterangan': row['keterangan'],
              'rejection_reason': row['rejection_reason'],
              'no_transaksi': noTransaksi,
              'rejected': rejected,
              'rejectMsg': rejectMsg,
            };
          }).toList();
        } else {
          _error = cicilanBody['message'] ?? 'Gagal mengambil data cicilan';
        }
      } else {
        _error = 'Gagal koneksi ke server';
      }
    } catch (e) {
      _error = 'Error: $e';
    }
    setState(() {
      _loading = false;
    });
  }

  String _formatTanggal(DateTime dt) {
    return '${dt.day.toString().padLeft(2, '0')} ${_bulan(dt.month)} ${dt.year}';
  }

  String _formatTanggalRaw(dynamic value) {
    if (value == null) return '-';
    final parsed = DateTime.tryParse(value.toString());
    if (parsed == null) return value.toString();
    return _formatTanggal(parsed);
  }

  int _toInt(dynamic value) {
    if (value == null) return 0;
    if (value is int) return value;
    if (value is double) return value.round();
    final clean = value.toString().replaceAll(RegExp(r'[^0-9-]'), '');
    return int.tryParse(clean) ?? 0;
  }

  String _formatRupiah(int n) {
    return n.toString().replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (m) => '.',
    );
  }

  String _bulan(int m) {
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
    return bln[m];
  }

  @override
  Widget build(BuildContext context) {
    int total = _cicilan
        .where((c) => c['selected'] == true)
        .fold(0, (sum, c) => sum + _toInt(c['amount']));
    const double summaryScale = 1.075;
    final double summaryBaseFontSize = ResponsiveHelper.sp(context, 14);
    return Scaffold(
      appBar: AppBar(
        title: Text(
          'Pembayaran',
          style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
        ),
        backgroundColor: const Color(0xFFFF4D00),
        centerTitle: true,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Center(
              child: Text(_error!, style: const TextStyle(color: Colors.red)),
            )
          : SafeArea(
              child: Padding(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (_fotoBarangUrl != null) ...[
                      ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: SizedBox(
                          height: ResponsiveHelper.hp(context, 22.5),
                          width: double.infinity,
                          child: Image.network(
                            _fotoBarangUrl!,
                            fit: BoxFit.cover,
                            errorBuilder: (_, __, ___) => Container(
                              color: Colors.grey.shade200,
                              alignment: Alignment.center,
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  const Icon(
                                    Icons.broken_image,
                                    color: Colors.grey,
                                  ),
                                  SizedBox(
                                    height: ResponsiveHelper.hp(context, 1.0),
                                  ),
                                  Text(
                                    'Foto barang gagal dimuat',
                                    style: GoogleFonts.roboto(
                                      color: Colors.grey[700],
                                      fontSize: ResponsiveHelper.sp(context, 12),
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                    ],
                    Text(
                      'Masukkan Jumlah Pinjaman',
                      style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                    Text(
                      'Rp${_formatRupiah(total)}',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 32),
                        fontWeight: FontWeight.w700,
                        color: const Color(0xFF2B2B2B),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

                    // make list scrollable so buttons remain visible
                    Expanded(
                      child: _cicilan.isEmpty
                          ? const Center(child: Text('Tidak ada cicilan'))
                          : Scrollbar(
                              controller: _scrollController,
                              thumbVisibility: _cicilan.length > 8,
                              child: ListView.builder(
                                controller: _scrollController,
                                itemCount: _cicilan.length,
                                itemBuilder: (context, i) {
                                  final c = _cicilan[i];
                                  return Card(
                                    child: CheckboxListTile(
                                      value: c['selected'],
                                      onChanged: (val) {
                                        setState(() {
                                          _cicilan[i]['selected'] =
                                              val ?? false;
                                        });
                                      },
                                      title: Text(
                                        c['label'],
                                        style: GoogleFonts.roboto(
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      subtitle: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(c['desc']),
                                          if (c['rejected'] == true) ...[
                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                0.5,
                                              ),
                                            ),
                                            Text(
                                              'Pengajuan pembayaran sebelumnya ditolak',
                                              style: GoogleFonts.roboto(
                                                fontSize: ResponsiveHelper.sp(
                                                  context,
                                                  12,
                                                ),
                                                color: Colors.red,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                            if ((c['rejectMsg'] as String)
                                                .isNotEmpty) ...[
                                              SizedBox(
                                                height: ResponsiveHelper.hp(
                                                  context,
                                                  0.25,
                                                ),
                                              ),
                                              Text(
                                                'Alasan: ${c['rejectMsg']}',
                                                style: GoogleFonts.roboto(
                                                  fontSize: ResponsiveHelper.sp(
                                                    context,
                                                    12,
                                                  ),
                                                  color: Colors.red.shade700,
                                                  fontStyle: FontStyle.italic,
                                                ),
                                              ),
                                            ],
                                          ],
                                        ],
                                      ),
                                      secondary: Text(
                                        'Rp${_formatRupiah(_toInt(c['amount']))}',
                                        style: GoogleFonts.roboto(
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      controlAffinity:
                                          ListTileControlAffinity.leading,
                                    ),
                                  );
                                },
                              ),
                            ),
                    ),

                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    Row(
                      children: [
                        Transform.scale(
                          scale: summaryScale,
                          child: Checkbox(
                            value:
                                _cicilan.isNotEmpty &&
                                _cicilan.every((c) => c['selected']),
                            onChanged: (val) {
                              setState(() {
                                for (var c in _cicilan) {
                                  c['selected'] = val ?? false;
                                }
                              });
                            },
                          ),
                        ),
                        Text(
                          'Semua',
                          style: GoogleFonts.roboto(
                            fontSize: summaryBaseFontSize * summaryScale,
                          ),
                        ),
                        const Spacer(),
                        Text(
                          'Total Pembayaran',
                          style: GoogleFonts.roboto(
                            fontWeight: FontWeight.w700,
                            fontSize: summaryBaseFontSize * summaryScale,
                          ),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                        Text(
                          'Rp${_formatRupiah(total)}',
                          style: GoogleFonts.roboto(
                            fontWeight: FontWeight.w900,
                            fontSize: summaryBaseFontSize * summaryScale,
                            color: const Color(0xFFFF4D00),
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: total > 0
                            ? () {
                                final cicilanDipilih = _cicilan
                                    .where((c) => c['selected'] == true)
                                    .toList();
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                    builder: (_) => KonfirmasiPembayaranPage(
                                      total: total,
                                      cicilanDipilih: cicilanDipilih,
                                    ),
                                  ),
                                );
                              }
                            : null,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFFF4D00),
                          foregroundColor: Colors.white,
                          padding: EdgeInsets.symmetric(
                            vertical: ResponsiveHelper.hp(context, 1.75),
                          ),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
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
    );
  }
}

class KonfirmasiPembayaranPage extends StatefulWidget {
  final int total;
  final List<Map<String, dynamic>> cicilanDipilih;
  const KonfirmasiPembayaranPage({
    Key? key,
    required this.total,
    required this.cicilanDipilih,
  }) : super(key: key);

  @override
  State<KonfirmasiPembayaranPage> createState() =>
      _KonfirmasiPembayaranPageState();
}

enum _MetodePembayaran { saldoBebas, cash }

class _KonfirmasiPembayaranPageState extends State<KonfirmasiPembayaranPage> {
  bool _loading = false;
  String? _error;
  String? _success;
  _MetodePembayaran _metodePembayaran = _MetodePembayaran.saldoBebas;

  Future<String?> _showPinDialog() async {
    final pinController = TextEditingController();
    String? localError;

    try {
      final pin = await showDialog<String>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) {
          return StatefulBuilder(
            builder: (context, setLocalState) {
              return AlertDialog(
                title: Text(
                  'Konfirmasi PIN Transaksi',
                  style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
                ),
                content: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Masukkan PIN transaksi 6 digit untuk melanjutkan pembayaran.',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 13),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                    TextField(
                      controller: pinController,
                      keyboardType: TextInputType.number,
                      obscureText: true,
                      maxLength: 6,
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                      decoration: InputDecoration(
                        hintText: 'PIN 6 digit',
                        counterText: '',
                        border: const OutlineInputBorder(),
                        errorText: localError,
                      ),
                    ),
                  ],
                ),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.of(dialogContext).pop(),
                    child: const Text('Batal'),
                  ),
                  ElevatedButton(
                    onPressed: () {
                      final pin = pinController.text.trim();
                      if (pin.length != 6 || !RegExp(r'^\d+$').hasMatch(pin)) {
                        setLocalState(() {
                          localError = 'PIN harus 6 digit angka';
                        });
                        return;
                      }
                      Navigator.of(dialogContext).pop(pin);
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFFFF4D00),
                      foregroundColor: Colors.white,
                    ),
                    child: Text(
                      'Lanjutkan',
                      style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
                    ),
                  ),
                ],
              );
            },
          );
        },
      );
      
      return pin;
    } finally {
      // Defer dispose hingga semua rebuild selesai
      Future.delayed(const Duration(milliseconds: 100), () {
        try {
          pinController.dispose();
        } catch (e) {
          debugPrint('Error disposing PIN controller: $e');
        }
      });
    }
  }

  String _formatRupiah(int n) {
    return n.toString().replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (m) => '.',
    );
  }

  int get _saldoBebasUser {
    final saldo = Get.find<CUser>().user.saldo ?? 0.0;
    return saldo.toInt();
  }

  int _toInt(dynamic value) {
    if (value == null) return 0;
    if (value is int) return value;
    if (value is double) return value.round();
    final clean = value.toString().replaceAll(RegExp(r'[^0-9-]'), '');
    return int.tryParse(clean) ?? 0;
  }

  Future<void> _bayar({String? pinTransaksi}) async {
    if (_metodePembayaran == _MetodePembayaran.cash) {
      final userId = Get.find<CUser>().user.id;
      final cicilanIds = widget.cicilanDipilih
          .map((c) => _toInt(c['id']))
          .where((id) => id > 0)
          .toList();

      if (cicilanIds.isEmpty) {
        setState(() {
          _error = 'Cicilan tidak valid untuk request pembayaran cash.';
          _success = null;
        });
        return;
      }

      setState(() {
        _loading = true;
        _error = null;
        _success = null;
      });

      try {
        final token = await EventPref.getToken();
        final resp = await HttpHelper.post(
          Uri.parse(
            'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/request_cash_payment.php',
          ),
          headers: {
            'Content-Type': 'application/json',
            if (token != null) 'Authorization': 'Bearer $token',
          },
          body: json.encode({
            'payer_user_id': userId,
            'cicilan_ids': cicilanIds,
          }),
        );

        final data = json.decode(resp.body);
        if (resp.statusCode != 200 || data['success'] != true) {
          if (mounted) {
            setState(() {
              _error = data['message'] ?? 'Gagal mengajukan pembayaran cash.';
              _loading = false;
            });
          }
          return;
        }

        if (mounted) {
          setState(() {
            _success =
                'Pengajuan pembayaran cash (Bayar di kantor) berhasil diajukan. Silakan datang ke kantor untuk menemui admin/petugas Koperasi GAS.';
            _loading = false;
          });
          
          // Navigate back to home after success message displayed
          Future.delayed(const Duration(seconds: 3), () {
            if (mounted) {
              // Close all dialogs/pages and go back to home
              try {
                while (Navigator.canPop(context)) {
                  Navigator.pop(context);
                }
              } catch (e) {
                debugPrint('Navigation error: $e');
              }
            }
          });
        }
      } catch (e) {
        if (mounted) {
          setState(() {
            _error = 'Error: $e';
            _loading = false;
          });
        }
      }
      return;
    }

    final saldoTersedia = _saldoBebasUser;
    if (saldoTersedia < widget.total) {
      setState(() {
        _error =
            'Saldo bebas tidak mencukupi. Saldo Anda Rp${_formatRupiah(saldoTersedia)}.';
        _success = null;
      });
      return;
    }

    final pin = (pinTransaksi ?? '').trim();
    if (pin.length != 6 || !RegExp(r'^\d+$').hasMatch(pin)) {
      setState(() {
        _error = 'PIN transaksi harus 6 digit angka.';
        _success = null;
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
      _success = null;
    });
    try {
      final token = await EventPref.getToken();
      final userId = Get.find<CUser>().user.id;
      // Saldo bebas membayar cicilan berdasarkan id cicilan, bukan no_transaksi.
      final List<int> cicilanIds = widget.cicilanDipilih
          .map((c) => _toInt(c['id']))
          .where((id) => id > 0)
          .toList();
      if (cicilanIds.isEmpty) {
        setState(() {
          _error = 'Tidak ada cicilan valid yang dipilih.';
          _loading = false;
        });
        return;
      }

      final resp = await HttpHelper.post(
        Uri.parse(
          'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/flutter_api/pay_cicilan_saldo.php',
        ),
        headers: {
          'Content-Type': 'application/json',
          if (token != null) 'Authorization': 'Bearer $token',
        },
        body: json.encode({
          'payer_user_id': userId,
          'cicilan_ids': cicilanIds,
          'pin': pin,
        }),
      );

      final data = json.decode(resp.body);
      if (resp.statusCode != 200 || data['success'] != true) {
        if (mounted) {
          setState(() {
            _error =
                data['message'] ?? 'Gagal membayar cicilan dengan saldo bebas.';
            _loading = false;
          });
        }
        return;
      }

      // Refresh saldo in background without blocking
      EventDB.refreshSaldoForCurrentUser(idPengguna: userId.toString()).ignore();
      
      if (mounted) {
        setState(() {
          _success = 'Pembayaran berhasil!';
          _loading = false;
        });
        
        // Navigate back to home after success message displayed
        Future.delayed(const Duration(seconds: 3), () {
          if (mounted) {
            // Close all dialogs/pages and go back to home
            try {
              while (Navigator.canPop(context)) {
                Navigator.pop(context);
              }
            } catch (e) {
              debugPrint('Navigation error: $e');
            }
          }
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Error: $e';
          _loading = false;
        });
      }
    }
  }

  Future<void> _onPayPressed() async {
    if (_metodePembayaran == _MetodePembayaran.saldoBebas) {
      final pin = await _showPinDialog();
      if (pin == null || pin.isEmpty) {
        return;
      }
      await _bayar(pinTransaksi: pin);
      return;
    }

    await _bayar();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          'Konfirmasi Pembayaran',
          style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
        ),
        backgroundColor: const Color(0xFFFF4D00),
        centerTitle: true,
      ),
      body: Padding(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0) +
              ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            SizedBox(height: ResponsiveHelper.hp(context, 5.0)),
            Text(
              'Jumlah Pembayaran',
              style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Text(
              'Rp${_formatRupiah(widget.total)}',
              style: GoogleFonts.roboto(
                fontWeight: FontWeight.w900,
                fontSize: ResponsiveHelper.sp(context, 32),
                color: const Color(0xFFFF4D00),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 3.5)),
            Align(
              alignment: Alignment.centerLeft,
              child: Text(
                'Pilih Metode Pembayaran',
                style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Card(
              child: RadioListTile<_MetodePembayaran>(
                value: _MetodePembayaran.saldoBebas,
                groupValue: _metodePembayaran,
                onChanged: (value) {
                  if (value == null) return;
                  setState(() {
                    _metodePembayaran = value;
                    _error = null;
                    _success = null;
                  });
                },
                title: Text(
                  'Saldo Bebas',
                  style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
                ),
                subtitle: Text(
                  'Saldo tersedia: Rp${_formatRupiah(_saldoBebasUser)}',
                ),
              ),
            ),
            Card(
              child: RadioListTile<_MetodePembayaran>(
                value: _MetodePembayaran.cash,
                groupValue: _metodePembayaran,
                onChanged: (value) {
                  if (value == null) return;
                  setState(() {
                    _metodePembayaran = value;
                    _error = null;
                    _success = null;
                  });
                },
                title: Text(
                  'Cash (Bayar di Kantor)',
                  style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
                ),
                subtitle: const Text(
                  'Datang ke admin/petugas koperasi untuk proses pembayaran.',
                ),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 5.0)),
            if (_loading) const CircularProgressIndicator(),
            if (_error != null)
              Text(_error!, style: const TextStyle(color: Colors.red)),
            if (_success != null)
              Text(_success!, style: const TextStyle(color: Colors.green)),
            if (!_loading && _success == null)
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _onPayPressed,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFFF4D00),
                    foregroundColor: Colors.white,
                    padding: EdgeInsets.symmetric(
                      vertical: ResponsiveHelper.hp(context, 1.75),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Text(
                    _metodePembayaran == _MetodePembayaran.saldoBebas
                        ? 'Bayar Sekarang'
                        : 'Konfirmasi Bayar Cash',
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
    );
  }
}
