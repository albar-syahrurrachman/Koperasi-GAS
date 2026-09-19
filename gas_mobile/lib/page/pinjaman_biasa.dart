import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/page/simulasi_pinjaman.dart';
import 'package:tabungan/page/pinjaman_belum_lunas_page.dart';
import 'package:tabungan/page/sk_gaspinjam.dart';
import 'package:tabungan/page/HalamanPenjelasanPromo.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class PinjamanBiasaPage extends StatefulWidget {
  const PinjamanBiasaPage({Key? key, this.onBlockedContinue}) : super(key: key);

  final VoidCallback? onBlockedContinue;

  @override
  State<PinjamanBiasaPage> createState() => _PinjamanBiasaPageState();
}

class _PinjamanBiasaPageState extends State<PinjamanBiasaPage> {
  bool acceptedTerms = false;
  bool _loadingLoanStatus = true;
  int _activeLoanCount = 0;
  bool _showActiveLoanWarning = false;
  int _warningStateVersion = 0;

  bool get _hasActiveLoan => _activeLoanCount > 0;

  @override
  void initState() {
    super.initState();
    _loadLoanStatus();
  }

  Future<void> _loadLoanStatus() async {
    setState(() {
      _loadingLoanStatus = true;
    });
    try {
      final userId = Get.find<CUser>().user.id;
      final token = await EventPref.getToken();
      final apiBase = Api.baseUrl.replaceAll('/flutter_api', '');
      final url = Uri.parse(
        '$apiBase/api/pinjaman/eligibility.php?id_pengguna=$userId&jenis=biasa',
      );
      final resp = await http
          .get(
            url,
            headers: token != null ? {'Authorization': 'Bearer $token'} : {},
          )
          .timeout(const Duration(seconds: 15));

      if (resp.statusCode == 200) {
        final body = json.decode(resp.body);
        final data = body['data'];
        if (data is Map) {
          final activeBiasa = _toInt(data['active_biasa']);
          setState(() {
            _activeLoanCount = activeBiasa;
          });
        } else {
          setState(() {
            _activeLoanCount = 0;
          });
        }
      } else {
        setState(() {
          _activeLoanCount = 0;
        });
      }
    } catch (_) {
      setState(() {
        _activeLoanCount = 0;
      });
    }

    if (mounted) {
      setState(() {
        _loadingLoanStatus = false;
      });
    }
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
    final bottomInset = ResponsiveHelper.navigationBarHeight(context);

    return Scaffold(
      backgroundColor: const Color(0xFFF6F6F6),
      body: LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(
              ResponsiveHelper.wp(context, 4.3),
              ResponsiveHelper.hp(context, 2.0),
              ResponsiveHelper.wp(context, 4.3),
              ResponsiveHelper.hp(context, 2.0) + bottomInset,
            ),
            child: ConstrainedBox(
              constraints: BoxConstraints(
                minHeight: constraints.maxHeight -
                    (ResponsiveHelper.hp(context, 4.0) + bottomInset),
              ),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Column(
                    children: [
                      _buildTopCard(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildStatusCard(),
                      SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      _buildWhyChooseCard(),
                    ],
                  ),
                  Column(
                    children: [
                      SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                      if (_showActiveLoanWarning) ...[
                        _buildActiveLoanWarningCard(),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
                      ],
                      _buildAgreementCheck(),
                      SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
                      _buildContinueButton(),
                    ],
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildTopCard() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Container(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.8)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Cairkan dana tunai hingga',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 14),
                color: Colors.black54,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              'Rp50.000.000',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 28),
                color: const Color(0xFF0B6E4F),
                fontWeight: FontWeight.w900,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            GestureDetector(
              onTap: () {
                showDialog(
                  context: context,
                  builder: (context) => const SimulasiPinjamanDialog(),
                );
              },
              child: Row(
                children: [
                  Icon(
                    Icons.calculate_outlined,
                    size: ResponsiveHelper.sp(context, 18),
                    color: Colors.grey,
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                  Text(
                    'Cek Simulasinya di sini',
                    style: GoogleFonts.roboto(color: Colors.grey[700]),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 1.6)),
                  Text(
                    '>',
                    style: GoogleFonts.roboto(
                      color: Colors.grey[700],
                      fontSize: ResponsiveHelper.sp(context, 18),
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Container(
              margin: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.5)),
              padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.7)),
              decoration: BoxDecoration(
                color: Colors.grey.shade50,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.warning_amber_outlined,
                    color: Colors.orange,
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                  Expanded(
                    child: Text(
                      'Terus transaksi pakai GAS buat tingkatkan limitmu s.d 100 juta!',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 11),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStatusCard() {
    if (_loadingLoanStatus) {
      return Card(
        elevation: 2,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: Padding(
          padding: EdgeInsets.symmetric(
            vertical: ResponsiveHelper.hp(context, 2.25),
            horizontal: ResponsiveHelper.wp(context, 4.3),
          ),
          child: SizedBox(
            height: ResponsiveHelper.hp(context, 3.0),
            child: Align(
              alignment: Alignment.centerLeft,
              child: SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ),
          ),
        ),
      );
    }
    if (_hasActiveLoan) {
      return Card(
        elevation: 2,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () async {
            await Get.toNamed('/pinjaman_belum_lunas');
            if (!mounted) return;
            _loadLoanStatus();
          },
          child: Padding(
            padding: EdgeInsets.symmetric(
              vertical: ResponsiveHelper.hp(context, 2.25),
              horizontal: ResponsiveHelper.wp(context, 4.3),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    'Pinjaman Biasa Belum Lunas',
                    style: GoogleFonts.roboto(
                      fontWeight: FontWeight.w700,
                      fontSize: ResponsiveHelper.sp(context, 16),
                    ),
                  ),
                ),
                Container(
                  padding: EdgeInsets.symmetric(
                    vertical: ResponsiveHelper.hp(context, 0.5),
                    horizontal: ResponsiveHelper.wp(context, 2.7),
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFF4D00),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '$_activeLoanCount Berjalan',
                    style: GoogleFonts.roboto(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                Icon(
                  Icons.arrow_forward_ios,
                  size: ResponsiveHelper.sp(context, 18),
                  color: Colors.grey,
                ),
              ],
            ),
          ),
        ),
      );
    } else {
      return Card(
        elevation: 2,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: Padding(
          padding: EdgeInsets.symmetric(
            vertical: ResponsiveHelper.hp(context, 2.0),
            horizontal: ResponsiveHelper.wp(context, 4.3),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Tagihan Saat Ini',
                style: GoogleFonts.roboto(
                  fontWeight: FontWeight.w700,
                  fontSize: ResponsiveHelper.sp(context, 16),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
              Row(
                children: [
                  const Icon(Icons.receipt_long, color: Colors.grey),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Expanded(
                    child: Text(
                      'Kamu tidak memiliki tagihan untuk saat ini.',
                      style: GoogleFonts.roboto(
                        color: Colors.grey[700],
                        fontSize: ResponsiveHelper.sp(context, 13),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      );
    }
  }

  void _showPromoExplanation(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => const HalamanPenjelasanPromo(),
    );
  }

  Widget _buildWhyChooseCard() {
    return Card(
      clipBehavior: Clip.hardEdge,
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
        child: Column(
          children: [
            Align(
              alignment: Alignment.centerLeft,
              child: Text(
                'Kenapa pilih GAS Pinjam?',
                style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _whyRow(Icons.money_off, 'Pembayaran minim', 'Rp50.000'),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _whyRow(
              Icons.privacy_tip,
              'Privasi kamu, prioritas kami',
              'Kerahasiaan data itu penting',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _whyRow(
              Icons.flash_on,
              'Aktivasi cepat, cuma pake e-KTP',
              'Selesai 5 menit',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _whyRow(
              Icons.help,
              'Gak ada biaya tersembunyi',
              'Semua biaya transparan',
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildActiveLoanWarningCard() {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.amber.shade50,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.amber.shade300, width: 1),
      ),
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 3.2),
        vertical: ResponsiveHelper.hp(context, 1.25),
      ),
      child: Text(
        'Anda masih memiliki pinjaman biasa yang aktif. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman baru.',
        style: GoogleFonts.roboto(
          fontSize: ResponsiveHelper.sp(context, 12),
          color: Colors.orange.shade800,
          fontWeight: FontWeight.w500,
        ),
      ),
    );
  }

  Widget _whyRow(IconData icon, String title, String subtitle) {
    return Row(
      children: [
        Container(
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
          decoration: BoxDecoration(
            color: Colors.orange.withOpacity(0.12),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(
            icon,
            color: Colors.orange,
            size: ResponsiveHelper.sp(context, 20),
          ),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: GoogleFonts.roboto(fontWeight: FontWeight.w600),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.25)),
              Text(
                subtitle,
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.black54,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildAgreementCheck() {
    return Row(
      children: [
        Checkbox(
          value: acceptedTerms,
          onChanged: (v) {
            setState(() {
              acceptedTerms = v ?? false;
            });
          },
        ),
        Expanded(
          child: Wrap(
            children: [
              Text(
                'Saya telah membaca dan menyetujui ',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                ),
              ),
              GestureDetector(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const SkGaspinjamPage(),
                    ),
                  );
                },
                child: Text(
                  'Syarat & Ketentuan GAS Pinjam',
                  style: GoogleFonts.roboto(
                    fontSize: ResponsiveHelper.sp(context, 12),
                    color: Colors.orange,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildContinueButton() {
    return SizedBox(
      width: double.infinity,
      child: ElevatedButton(
        onPressed: acceptedTerms
            ? () async {
                if (_loadingLoanStatus) {
                  Get.snackbar(
                    'Mohon tunggu',
                    'Sedang memeriksa status pinjaman Anda.',
                    snackPosition: SnackPosition.BOTTOM,
                  );
                  return;
                }

                await _loadLoanStatus();

                if (_hasActiveLoan) {
                  _showActiveLoanWarningTemporarily();
                  return;
                }

                if (_showActiveLoanWarning) {
                  setState(() {
                    _showActiveLoanWarning = false;
                  });
                }

                Get.toNamed('/ajukan_pinjaman');
              }
            : null,
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFFFF4C00),
          foregroundColor: Colors.white,
          padding: EdgeInsets.symmetric(
            vertical: ResponsiveHelper.hp(context, 1.75),
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
        ),
        child: Text(
          'Lanjut',
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 16),
            fontWeight: FontWeight.w700,
            color: Colors.white,
          ),
        ),
      ),
    );
  }

  void _showActiveLoanWarningTemporarily() {
    final int version = ++_warningStateVersion;
    if (mounted) {
      setState(() {
        _showActiveLoanWarning = true;
      });
    }

    Future.delayed(const Duration(seconds: 4), () {
      if (!mounted) return;
      if (version != _warningStateVersion) return;
      setState(() {
        _showActiveLoanWarning = false;
      });
    });
  }
}
