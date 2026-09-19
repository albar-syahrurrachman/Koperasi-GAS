import 'package:flutter/material.dart';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:get/get.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class PinjamanBelumLunasPage extends StatefulWidget {
  const PinjamanBelumLunasPage({Key? key}) : super(key: key);

  @override
  State<PinjamanBelumLunasPage> createState() => _PinjamanBelumLunasPageState();
}

class _PinjamanBelumLunasPageState extends State<PinjamanBelumLunasPage> {
  List<Map<String, dynamic>> _loans = [];
  bool _loading = true;
  String? _error;
  late final String _jenisPinjaman;

  @override
  void initState() {
    super.initState();
    final args = Get.arguments;
    String jenis = 'biasa';
    if (args is Map && args['jenis'] != null) {
      final rawJenis = args['jenis'].toString().trim().toLowerCase();
      if (rawJenis == 'kredit' || rawJenis == 'biasa') {
        jenis = rawJenis;
      }
    }
    _jenisPinjaman = jenis;
    _fetchLoans();
  }

  Future<void> _fetchLoans() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final userId = Get.find<CUser>().user.id;
      final token = await EventPref.getToken();

      final Uri url = _jenisPinjaman == 'kredit'
          ? Uri.parse(
              '${Api.baseUrl.replaceAll('/flutter_api', '')}/api/pinjaman_kredit/status.php?id_pengguna=$userId',
            )
          : Uri.parse(
              '${Api.baseUrl.replaceAll('/flutter_api', '')}/api/pinjaman/list.php?id_pengguna=$userId',
            );

      final resp = await http.get(
        url,
        headers: token != null ? {'Authorization': 'Bearer $token'} : {},
      );
      if (resp.statusCode == 200) {
        final data = json.decode(resp.body);
        final List rawLoans = data['data'] is List
            ? (data['data'] as List)
            : (data['applications'] is List
                  ? (data['applications'] as List)
                  : []);

        if (data['status'] == true && rawLoans.isNotEmpty) {
          final mapped = rawLoans
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          await Future.wait(
            mapped.map((loan) async {
              final int pinjamanId = _toInt(
                loan['id'] ??
                    loan['id_pinjaman_kredit'] ??
                    loan['id_pinjaman_biasa'],
              );

              int totalCicilan = 0;
              int cicilanDibayar = 0;

              if (pinjamanId > 0) {
                final progress = await _fetchCicilanProgress(
                  token: token,
                  jenis: _jenisPinjaman,
                  pinjamanId: pinjamanId,
                );
                if (progress != null) {
                  totalCicilan = progress['cicilan_total'] ?? 0;
                  cicilanDibayar = progress['cicilan_dibayar'] ?? 0;
                }
              }

              final tenor = _toInt(loan['tenor']);
              if (totalCicilan <= 0 && tenor > 0) {
                totalCicilan = tenor;
              }
              if (totalCicilan > 0 && cicilanDibayar > totalCicilan) {
                cicilanDibayar = totalCicilan;
              }

              final status = (loan['status'] ?? '').toString().toLowerCase();
              final isLunasByStatus = status == 'lunas';
              final isLunasByProgress =
                  totalCicilan > 0 && cicilanDibayar >= totalCicilan;

              loan['cicilan_total'] = totalCicilan;
              loan['cicilan_dibayar'] = cicilanDibayar;
              loan['is_lunas'] = isLunasByStatus || isLunasByProgress;
            }),
          );

          _loans = mapped.where((loan) {
            final status = (loan['status'] ?? '').toString().toLowerCase();
            // Show approved/berjalan (active) AND pending/menunggu (awaiting approval)
            // to match what eligibility.php blocks on, so the user can see WHY they're blocked.
            final isActiveStatus =
                status == 'approved' ||
                status == 'berjalan' ||
                status == 'lunas' ||
                status == 'pending' ||
                status == 'menunggu' ||
                status == 'diproses';
            final isLunas = loan['is_lunas'] == true;
            return isActiveStatus && !isLunas;
          }).toList();
        } else {
          _error = data['message'] ?? 'Gagal mengambil data pinjaman';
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

  Future<Map<String, int>?> _fetchCicilanProgress({
    String? token,
    required String jenis,
    required int pinjamanId,
  }) async {
    try {
      final isKredit = jenis == 'kredit';
      final idParam = isKredit ? 'pinjaman_kredit_id' : 'pinjaman_biasa_id';
      final cicilanUrl = Uri.parse(
        '${Api.baseUrl}/get_cicilan_pinjaman.php?$idParam=$pinjamanId',
      );
      final resp = await http.get(
        cicilanUrl,
        headers: token != null ? {'Authorization': 'Bearer $token'} : {},
      );
      if (resp.statusCode != 200) return null;

      final body = json.decode(resp.body);
      if (body['success'] != true || body['data'] is! List) return null;

      final rows = (body['data'] as List)
          .map((e) => Map<String, dynamic>.from(e))
          .toList();

      final total = rows.length;
      final dibayar = rows.where(_isPaidCicilanRow).length;

      return {'cicilan_total': total, 'cicilan_dibayar': dibayar};
    } catch (_) {
      return null;
    }
  }

  bool _isPaidCicilanRow(Map<String, dynamic> row) {
    final status = (row['status'] ?? '').toString().trim().toLowerCase();
    if (status == 'paid' ||
        status == 'lunas' ||
        status == 'approved' ||
        status == 'dibayar' ||
        status == 'success' ||
        status == 'berhasil') {
      return true;
    }

    final paidAt = row['tanggal_pembayaran'] ?? row['paid_at'];
    if (paidAt != null && paidAt.toString().trim().isNotEmpty) {
      return true;
    }

    final keterangan = (row['keterangan'] ?? '').toString().toUpperCase();
    if (keterangan.contains('[CASH_CONFIRMED]') ||
        keterangan.contains('[CASH_CONFIRMED AT') ||
        keterangan.contains('[MANUAL_PAID]') ||
        keterangan.contains('[CASH_PAID]')) {
      return true;
    }

    return false;
  }

  int _toInt(dynamic value) {
    if (value == null) return 0;
    if (value is int) return value;
    if (value is double) return value.round();
    final clean = value.toString().replaceAll(RegExp(r'[^0-9-]'), '');
    return int.tryParse(clean) ?? 0;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, size: 24, color: Colors.white),
          onPressed: () => Get.back(),
        ),
        title: Text(
          'Pinjaman Belum Lunas',
          style: GoogleFonts.roboto(
            fontWeight: FontWeight.w700,
            fontSize: 22,
            color: Colors.white,
          ),
        ),
        backgroundColor: const Color(0xFFFF4D00),
        elevation: 0,
      ),
      backgroundColor: const Color(0xFFF2F2F2),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Center(
              child: Text(_error!, style: const TextStyle(color: Colors.red)),
            )
          : _loans.isEmpty
          ? const Center(child: Text('Tidak ada pinjaman berjalan'))
          : ListView.builder(
              padding: EdgeInsets.fromLTRB(
                0,
                10,
                0,
                ResponsiveHelper.navigationBarHeight(context),
              ),
              itemCount: _loans.length,
              itemBuilder: (context, i) {
                final loan = _loans[i];
                // Format nominal pinjaman
                String nominal = '-';
                final nominalSource =
                    loan['jumlah_pinjaman'] ?? loan['pokok'] ?? loan['harga'];
                if (nominalSource != null) {
                  try {
                    final n = double.tryParse(nominalSource.toString()) ?? 0;
                    nominal = n
                        .toStringAsFixed(0)
                        .replaceAllMapped(
                          RegExp(r'\B(?=(\d{3})+(?!\d))'),
                          (m) => '.',
                        );
                  } catch (_) {}
                }
                // Format cicilan per bulan
                String cicilan = '-';
                if (loan['cicilan_per_bulan'] != null) {
                  try {
                    final n =
                        double.tryParse(loan['cicilan_per_bulan'].toString()) ??
                        0;
                    cicilan = n
                        .toStringAsFixed(0)
                        .replaceAllMapped(
                          RegExp(r'\B(?=(\d{3})+(?!\d))'),
                          (m) => '.',
                        );
                  } catch (_) {}
                }
                // Tanggal pencairan (approved_at)
                String tglPencairan = '-';
                final approvedAtValue =
                    loan['approved_at'] ?? loan['created_at'];
                if (approvedAtValue != null) {
                  try {
                    final dt = DateTime.parse(approvedAtValue.toString()).toLocal();
                    tglPencairan =
                        '${dt.day.toString().padLeft(2, '0')} ${_bulanIndo(dt.month)} ${dt.year}';
                  } catch (_) {}
                }
                // Tanggal jatuh tempo (tanggal pengajuan - 1 hari)
                String jatuhTempo = '-';
                if (approvedAtValue != null) {
                  try {
                    final dt = DateTime.parse(approvedAtValue.toString());
                    final tgl = dt.day - 1;
                    jatuhTempo = tgl > 0 ? tgl.toString() : '1';
                  } catch (_) {}
                }
                // Progress cicilan real-time
                int tenor = int.tryParse(loan['tenor']?.toString() ?? '') ?? 0;
                int totalCicilan =
                    int.tryParse(loan['cicilan_total']?.toString() ?? '') ?? 0;
                int sudahBayar =
                    int.tryParse(loan['cicilan_dibayar']?.toString() ?? '') ??
                    0;
                if (totalCicilan <= 0 && tenor > 0) {
                  totalCicilan = tenor;
                }
                if (sudahBayar > totalCicilan) {
                  sudahBayar = totalCicilan;
                }
                final bool isLunas =
                    (loan['is_lunas'] == true) ||
                    (totalCicilan > 0 && sudahBayar >= totalCicilan);

                String statusBayar = isLunas ? 'Lunas' : 'Belum Dibayar';
                Color statusColor = const Color(0xFF6E6E6E);
                if (isLunas) {
                  statusColor = Colors.green;
                }
                return Material(
                  color: Colors.white,
                  child: InkWell(
                    onTap: () async {
                      final idPinjaman =
                          loan['id'] ??
                          loan['id_pinjaman'] ??
                          loan['id_pinjaman_kredit'] ??
                          loan['id_pinjaman_biasa'];
                      await Get.toNamed(
                        '/rincian_pinjaman',
                        arguments: {
                          'idPinjaman': idPinjaman,
                          'jenis': _jenisPinjaman,
                        },
                      );
                      if (!mounted) return;
                      _fetchLoans();
                    },
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Padding(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 10),
                          child: Text(
                            'Tanggal Pencairan: $tglPencairan',
                            style: GoogleFonts.roboto(
                              fontSize: 16,
                              color: const Color(0xFF858585),
                            ),
                          ),
                        ),
                        const Divider(
                          height: 1,
                          thickness: 1,
                          color: Color(0xFFE9E9E9),
                        ),
                        Padding(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      'Rp$nominal',
                                      style: GoogleFonts.roboto(
                                        fontWeight: FontWeight.w700,
                                        fontSize: 38,
                                        color: const Color(0xFF2E2E2E),
                                        height: 1,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      'Rp$cicilan jatuh tempo tanggal $jatuhTempo setiap bulan',
                                      style: GoogleFonts.roboto(
                                        fontSize: 13,
                                        color: const Color(0xFF6F6F6F),
                                        height: 1.15,
                                      ),
                                      maxLines: 2,
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 10),
                              Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  SizedBox(
                                    width: 82,
                                    child: Text(
                                      '$sudahBayar/$totalCicilan $statusBayar',
                                      textAlign: TextAlign.right,
                                      style: GoogleFonts.roboto(
                                        fontWeight: FontWeight.w500,
                                        color: statusColor,
                                        fontSize: 16,
                                        height: 1.2,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  const Padding(
                                    padding: EdgeInsets.only(top: 2),
                                    child: Icon(
                                      Icons.arrow_forward_ios,
                                      size: 16,
                                      color: Color(0xFFA8A8A8),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
    );
  }

  String _bulanIndo(int bulan) {
    const namaBulan = [
      '',
      'Januari',
      'Februari',
      'Maret',
      'April',
      'Mei',
      'Juni',
      'Juli',
      'Agustus',
      'September',
      'Oktober',
      'November',
      'Desember',
    ];
    return (bulan >= 1 && bulan <= 12) ? namaBulan[bulan] : '-';
  }
}
