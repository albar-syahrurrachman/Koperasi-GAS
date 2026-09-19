import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/page/sk_gaspinjam.dart';
import 'package:tabungan/page/ajukan_pk.dart';
import 'package:tabungan/page/review_pk.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:get/get.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class PinjamanKreditPage extends StatefulWidget {
  const PinjamanKreditPage({
    Key? key,
    this.externalWarningTrigger = 0,
    this.externalWarningMessage,
  }) : super(key: key);

  final int externalWarningTrigger;
  final String? externalWarningMessage;

  @override
  State<PinjamanKreditPage> createState() => _PinjamanKreditPageState();
}

class _PinjamanKreditPageState extends State<PinjamanKreditPage> {
  bool acceptedTerms = false;
  bool _loadingLoanStatus = true;
  bool _showActiveLoanWarning = false;
  int _warningStateVersion = 0;
  String? _activeLoanWarningOverride;
  int _activeLoanCount = 0;
  int _activeBiasaLoanCount = 0;
  int _activePinjamanKreditId = 0;

  // A credit application should only be blocked when the user already has an
  // active *credit* loan. Having only a "biasa" loan is permitted, because the
  // two loan types are tracked separately on the server.
  bool get _hasBlockingActiveLoan => _activeLoanCount > 0;

  // Controllers
  final TextEditingController _itemNameController = TextEditingController();
  final TextEditingController _priceController = TextEditingController();
  final TextEditingController _dpController = TextEditingController();
  // (interest/admin controllers removed)

  // Tenor options (1..12 months)
  final List<int> _tenors = List<int>.generate(12, (i) => i + 1);
  int _selectedTenor = 12;

  // (interest and admin removed)
  // (Admin and bunga removed)
  // Simulation results
  double _principal = 0.0;
  double _totalPayable = 0.0;
  double _monthlyInstallment = 0.0;

  @override
  void initState() {
    super.initState();
    // Listen to price/dp changes only to recalc simulation
    _priceController.addListener(_calculateSimulation);
    _dpController.addListener(_calculateSimulation);
    // Listen to form changes to trigger rebuild for button state
    _itemNameController.addListener(() => setState(() {}));
    _priceController.addListener(() => setState(() {}));
    _dpController.addListener(() => setState(() {}));
    _loadKreditLoanStatus();

    if (widget.externalWarningTrigger > 0 &&
        (widget.externalWarningMessage ?? '').trim().isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        _showActiveLoanWarningTemporarily(
          messageOverride: widget.externalWarningMessage,
        );
      });
    }
  }

  @override
  void didUpdateWidget(covariant PinjamanKreditPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.externalWarningTrigger != oldWidget.externalWarningTrigger &&
        (widget.externalWarningMessage ?? '').trim().isNotEmpty) {
      _showActiveLoanWarningTemporarily(
        messageOverride: widget.externalWarningMessage,
      );
    }
  }

  @override
  void dispose() {
    _itemNameController.dispose();
    _priceController.dispose();
    _dpController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF6F6F6),
      body: ListView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0) + ResponsiveHelper.navigationBarHeight(context),
        ),
        children: [
          _buildHeaderCard(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _buildStatusCardKredit(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _buildBenefitsCard(),
          SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
          // Store loan form (cicilan barang)
          _buildStoreLoanForm(),
          if (_showActiveLoanWarning) ...[
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _buildActiveLoanWarningCard(),
          ],
          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
          _buildAgreementCheck(),
          SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
          _buildApplyButton(),
          SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
        ],
      ),
    );
  }

  Future<void> _loadKreditLoanStatus() async {
    setState(() {
      _loadingLoanStatus = true;
    });
    try {
      final token = await EventPref.getToken();
      final userId = Get.find<CUser>().user.id;
      final counts = await Future.wait([
        _fetchActiveCicilanCount(jenis: 'kredit', token: token),
        _fetchActiveCicilanCount(jenis: 'biasa', token: token),
      ]);
      final kreditCount = counts[0];
      final biasaCount = counts[1];

      int latestId = 0;
      if (kreditCount > 0) {
        try {
          final statusUrl = Uri.parse(
            'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/api/pinjaman_kredit/status.php?id_pengguna=$userId',
          );
          final statusResp = await http.get(
            statusUrl,
            headers: token != null ? {'Authorization': 'Bearer $token'} : {},
          );
          if (statusResp.statusCode == 200) {
            final statusBody = json.decode(statusResp.body);
            if (statusBody['status'] == true &&
                statusBody['applications'] is List) {
              final apps = (statusBody['applications'] as List)
                  .map((e) => Map<String, dynamic>.from(e))
                  .where((e) {
                    final st = (e['status'] ?? '').toString().toLowerCase();
                    return st == 'approved' || st == 'berjalan';
                  })
                  .toList();
              if (apps.isNotEmpty) {
                latestId =
                    int.tryParse((apps.first['id'] ?? 0).toString()) ?? 0;
              }
            }
          }
        } catch (_) {}
      }

      if (mounted) {
        setState(() {
          _activeLoanCount = kreditCount;
          _activeBiasaLoanCount = biasaCount;
          _activePinjamanKreditId = latestId;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _activeLoanCount = 0;
          _activeBiasaLoanCount = 0;
          _activePinjamanKreditId = 0;
        });
      }
    }

    if (mounted) {
      setState(() {
        _loadingLoanStatus = false;
      });
    }
  }

  Future<int> _fetchActiveCicilanCount({
    required String jenis,
    String? token,
  }) async {
    try {
      final url = Uri.parse(
        'https://tetrapodic-riotous-rosario.ngrok-free.dev/gas/gas_web/api/pinjaman/cicilan_aggregate.php?jenis=$jenis',
      );
      final resp = await http.get(
        url,
        headers: token != null ? {'Authorization': 'Bearer $token'} : {},
      );

      if (resp.statusCode != 200) return 0;
      final body = json.decode(resp.body);
      if (body['status'] != true || body['data'] is! List) return 0;

      return (body['data'] as List).length;
    } catch (_) {
      return 0;
    }
  }

  Widget _buildStatusCardKredit() {
    if (_loadingLoanStatus) {
      return Card(
        elevation: 2,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: Padding(
          padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2.25), horizontal: ResponsiveHelper.wp(context, 4.3)),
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

    if (_activeLoanCount > 0) {
      return Card(
        elevation: 2,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () => Get.toNamed(
            '/pinjaman_belum_lunas',
            arguments: {'jenis': 'kredit'},
          ),
          child: Padding(
            padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2.25), horizontal: ResponsiveHelper.wp(context, 4.3)),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    'Pinjaman Kredit Belum Lunas',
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
    }

    // No active kredit loans: show empty state
    // (Do NOT show biasa status here; this is a kredit page)
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2.0), horizontal: ResponsiveHelper.wp(context, 4.3)),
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
                Icon(Icons.receipt_long, color: Colors.grey),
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

  Widget _buildActiveLoanWarningCard() {
    String warningMessage;
    if ((_activeLoanWarningOverride ?? '').trim().isNotEmpty) {
      warningMessage = _activeLoanWarningOverride!.trim();
    } else if (_activeLoanCount > 0 && _activeBiasaLoanCount > 0) {
      // both types are active (should rarely happen since server prevents it, but
      // handle just in case)
      warningMessage =
          'Anda masih memiliki pinjaman biasa dan pinjaman kredit yang aktif. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman baru.';
    } else if (_activeLoanCount > 0) {
      // only kredit is active
      warningMessage =
          'Anda masih memiliki pinjaman kredit yang belum lunas. Silakan lunasi terlebih dahulu sebelum mengajukan pinjaman kredit baru.';
    } else if (_activeBiasaLoanCount > 0) {
      // only biasa is active – this does not block submission, but we still show a
      // gentle reminder when the warning card is forced open (e.g. via override)
      warningMessage =
          'Anda memiliki pinjaman biasa yang belum lunas; pengajuan pinjaman kredit masih diperbolehkan.';
    } else {
      // default fallback (should not be shown)
      warningMessage = 'Anda dapat mengajukan pinjaman kredit.';
    }

    return Container(
      decoration: BoxDecoration(
        color: Colors.amber.shade50,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.amber.shade300, width: 1),
      ),
      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2), vertical: ResponsiveHelper.hp(context, 1.25)),
      child: Text(
        warningMessage,
        style: GoogleFonts.roboto(
          fontSize: ResponsiveHelper.sp(context, 12),
          color: Colors.orange.shade800,
          fontWeight: FontWeight.w500,
        ),
      ),
    );
  }

  // ---------- UI Building Blocks ----------

  Widget _buildHeaderCard() {
    return Card(
      elevation: 3,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Container(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: [
              const Color(0xFFFF4C00).withOpacity(0.9),
              const Color(0xFFFF6B35),
            ],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          borderRadius: BorderRadius.circular(16),
        ),
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 5.3)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'GAS Pembiayaan Barang',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 24),
                fontWeight: FontWeight.w900,
                color: Colors.white,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              'Proses: Anda pilih barang → perusahaan membeli → barang dikirim → Anda membayar cicilan sesuai jadwal.',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.white70,
                fontWeight: FontWeight.w500,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Container(
              padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.2), vertical: ResponsiveHelper.hp(context, 1.0)),
              decoration: BoxDecoration(
                color: Colors.white.withOpacity(0.2),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                '✓ Persetujuan Instan',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.white,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLoanAmountCard() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Container(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.8)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Maks Pembelian Barang',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        color: Colors.black54,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                    Text(
                      'Rp50.000.000',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 26),
                        color: const Color(0xFF0B6E4F),
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                  ],
                ),
                Container(
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0B6E4F).withOpacity(0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    Icons.shopping_bag,
                    color: const Color(0xFF0B6E4F),
                    size: ResponsiveHelper.sp(context, 28),
                  ),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: LinearProgressIndicator(
                value: 0.7,
                minHeight: 6,
                backgroundColor: Colors.grey.shade300,
                valueColor: AlwaysStoppedAnimation<Color>(Colors.blue.shade400),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              'Limit pembelian disesuaikan dengan histori dan verifikasi data Anda',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 11),
                color: Colors.black54,
                fontStyle: FontStyle.italic,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCreditSpecsCard() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Spesifikasi Kredit',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 15),
                fontWeight: FontWeight.w700,
                color: Colors.black,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
            _specRow('Jenis Pinjaman', 'Pembelian Barang'),
            Divider(height: ResponsiveHelper.hp(context, 1.5)),
            _specRow('Persyaratan Usia', '18 - 65 tahun'),
            Divider(height: ResponsiveHelper.hp(context, 1.5)),
            _specRow(
              'Dokumen Diperlukan',
              'e-KTP (dari profil) + Foto Barang (wajib)',
            ),
            Divider(height: ResponsiveHelper.hp(context, 1.5)),
            _specRow('Durasi Persetujuan', '5 - 30 menit'),
            Divider(height: ResponsiveHelper.hp(context, 1.5)),
            _specRow('Periode Cicilan', '2 - 24 bulan'),
          ],
        ),
      ),
    );
  }

  Widget _specRow(String label, String value) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 12),
            color: Colors.black54,
            fontWeight: FontWeight.w500,
          ),
        ),
        Text(
          value,
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 12),
            color: Colors.black,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }

  Widget _buildBenefitsCard() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Keuntungan Pembiayaan Barang',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 15),
                fontWeight: FontWeight.w700,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            _benefitRow(
              Icons.shopping_bag,
              'Barang Diberikan',
              'Perusahaan membeli dan menyerahkan barang',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            _benefitRow(
              Icons.payments,
              'Cicilan Terjadwal',
              'Bayar cicilan per bulan lewat aplikasi',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            _benefitRow(
              Icons.local_shipping,
              'Pengiriman Aman',
              'Dikirim aman ke alamat Anda',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            _benefitRow(
              Icons.lock,
              'Aman & Terpercaya',
              'Data terenkripsi dan dukungan setelah pembelian',
            ),
          ],
        ),
      ),
    );
  }

  Widget _benefitRow(IconData icon, String title, String subtitle) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
          decoration: BoxDecoration(
            color: Colors.orange.withOpacity(0.12),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: Colors.orange, size: ResponsiveHelper.sp(context, 20)),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  fontWeight: FontWeight.w700,
                  color: Colors.black,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.25)),
              Text(
                subtitle,
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 11),
                  color: Colors.black54,
                  fontWeight: FontWeight.w400,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildPromoCard() {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.amber.shade50, Colors.yellow.shade50],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.amber.shade200, width: 1),
      ),
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      child: Row(
        children: [
          Container(
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
            decoration: BoxDecoration(
              color: Colors.amber.withOpacity(0.2),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(Icons.local_offer, color: Colors.amber, size: ResponsiveHelper.sp(context, 20)),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Promo Spesial',
                  style: GoogleFonts.roboto(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    fontWeight: FontWeight.w700,
                    color: Colors.amber.shade900,
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                Text(
                  'Diskon 5% cicilan untuk pinjaman pertama',
                  style: GoogleFonts.roboto(
                    fontSize: ResponsiveHelper.sp(context, 11),
                    color: Colors.amber.shade800,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ---------- Store Loan Form (only inputs allowed by spec) ----------

  Widget _buildStoreLoanForm() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Padding(
        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Cicilan Barang',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w800,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            TextField(
              controller: _itemNameController,
              decoration: const InputDecoration(
                labelText: 'Nama Barang',
                border: OutlineInputBorder(),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            Row(
              children: [
                Expanded(
                  flex: 2,
                  child: TextField(
                    controller: _priceController,
                    keyboardType: TextInputType.number,
                    inputFormatters: [
                      FilteringTextInputFormatter.digitsOnly,
                      _ThousandsSeparatorFormatter(),
                    ],
                    decoration: const InputDecoration(
                      labelText: 'Harga',
                      prefixText: 'Rp ',
                      border: OutlineInputBorder(),
                    ),
                  ),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                Expanded(
                  child: TextField(
                    controller: _dpController,
                    keyboardType: TextInputType.number,
                    inputFormatters: [
                      FilteringTextInputFormatter.digitsOnly,
                      _ThousandsSeparatorFormatter(),
                    ],
                    decoration: const InputDecoration(
                      labelText: 'DP',
                      prefixText: 'Rp ',
                      border: OutlineInputBorder(),
                    ),
                  ),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<int>(
                    value: _selectedTenor,
                    decoration: const InputDecoration(
                      labelText: 'Tenor (bulan)',
                      border: OutlineInputBorder(),
                    ),
                    items: _tenors
                        .map(
                          (t) => DropdownMenuItem(
                            value: t,
                            child: Text('$t bulan'),
                          ),
                        )
                        .toList(),
                    onChanged: (v) {
                      setState(() {
                        _selectedTenor = v ?? _selectedTenor;
                      });
                      _calculateSimulation();
                    },
                  ),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
            // Biaya Admin removed
            SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
            const Divider(),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              'Simulasi Cicilan',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 14),
                fontWeight: FontWeight.w700,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            _buildSimulationRow(
              'Harga',
              _formatCurrency(_getParsed(_priceController.text)),
            ),
            _buildSimulationRow(
              'DP',
              _formatCurrency(_getParsed(_dpController.text)),
            ),
            _buildSimulationRow(
              'Pokok (Harga - DP)',
              _formatCurrency(_principal),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
            _buildSimulationRow(
              'Total Bayar',
              _formatCurrency(_totalPayable),
              bold: true,
            ),
            _buildSimulationRow(
              'Per Bulan',
              _formatCurrency(_monthlyInstallment),
              bold: true,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSimulationRow(String label, String value, {bool bold = false}) {
    return Padding(
      padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 0.5)),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.black54),
          ),
          Text(
            value,
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 13),
              fontWeight: bold ? FontWeight.w800 : FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  // ---------- Logic ----------

  double _getParsed(String s) {
    if (s.isEmpty) return 0.0;
    final cleaned = s
        .replaceAll('.', '')
        .replaceAll(',', '')
        .replaceAll('Rp', '')
        .trim();
    return double.tryParse(cleaned) ?? 0.0;
  }

  // Admin and bunga removed — Syariah flat: floor division, no remainder adjustment

  void _calculateSimulation() {
    final price = _getParsed(_priceController.text);
    final dp = _getParsed(_dpController.text);
    final tenor = _selectedTenor;

    final principal = (price - dp) > 0 ? (price - dp) : 0.0;
    // Syariah flat: cicilan_per_bulan = floor(pokok / tenor), remainder ignored
    final monthlyBase = tenor > 0 ? (principal.toInt() ~/ tenor) : 0;
    final monthly = monthlyBase.toDouble();
    final totalPayable = dp + (monthly * tenor);

    setState(() {
      _principal = principal;
      _totalPayable = totalPayable;
      _monthlyInstallment = monthly;
    });
  }

  // ---------- Submission & Agreement ----------

  bool _isFormValid() {
    final name = _itemNameController.text.trim();
    final price = _getParsed(_priceController.text);
    final dp = _getParsed(_dpController.text);
    return name.isNotEmpty && price > 0 && dp >= 0;
  }

  // Unused method - kept for future reference
  // ignore: unused_element
  void _submitApplication() {
    final name = _itemNameController.text.trim();
    final price = _getParsed(_priceController.text);
    final dp = _getParsed(_dpController.text);
    final tenor = _selectedTenor;

    if (name.isEmpty || price <= 0 || tenor <= 0) {
      NotificationHelper.showError('Lengkapi nama barang, harga, dan tenor');
      return;
    }

    _calculateSimulation();

    showDialog(
      context: context,
      builder: (context) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        child: Padding(
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Ringkasan Pengajuan',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 16),
                  fontWeight: FontWeight.w800,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Text(
                'Nama Barang: $name',
                style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13)),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
              Text(
                'Harga Barang: ${_formatCurrency(price)}',
                style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13)),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
              Text(
                'DP: ${_formatCurrency(dp)}',
                style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13)),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
              Text(
                'Periode: ${tenor} bulan',
                style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13)),
              ),
              // Bunga and Biaya Admin removed from summary
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
              Text(
                'Total Dibayar: ${_formatCurrency(_totalPayable)}',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
              Text(
                'Cicilan per bulan: ${_formatCurrency(_monthlyInstallment)}',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => Navigator.pop(context),
                      child: const Text('Kembali'),
                    ),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: () {
                        Navigator.pop(context);
                        NotificationHelper.showSuccess(
                          'Pengajuan untuk $name berhasil dikirim',
                        );
                        // reset fields
                        _itemNameController.clear();
                        _priceController.clear();
                        _dpController.clear();
                        _calculateSimulation();
                      },
                      child: const Text('Ajukan'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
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
                style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 12)),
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

  Widget _buildApplyButton() {
    final isFormValid = _isFormValid();
    final isEnabled = acceptedTerms && isFormValid;

    return SizedBox(
      width: double.infinity,
      child: ElevatedButton(
        onPressed: isEnabled
            ? () async {
                if (_loadingLoanStatus) {
                  NotificationHelper.showWarningYellow(
                    'Sedang memeriksa status pinjaman, coba lagi sebentar.',
                  );
                  return;
                }

                await _loadKreditLoanStatus();

                if (_hasBlockingActiveLoan) {
                  _showActiveLoanWarningTemporarily();
                  return;
                }

                if (_showActiveLoanWarning) {
                  setState(() {
                    _showActiveLoanWarning = false;
                  });
                }

                // Prepare values for review
                final name = _itemNameController.text.trim();
                final price = _getParsed(_priceController.text);
                final dp = _getParsed(_dpController.text);
                final tenor = _selectedTenor;
                if (dp > price) {
                  NotificationHelper.showWarningYellow(
                    'DP harus lebih kecil dari harga barang',
                  );
                  return;
                }
                // ensure simulation up to date
                _calculateSimulation();

                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => ReviewPkPage(
                      itemName: name,
                      price: price,
                      dp: dp,
                      tenor: tenor,
                      principal: _principal,
                      totalPayable: _totalPayable,
                      monthly: _monthlyInstallment,
                    ),
                  ),
                );
              }
            : null,
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFFFF4C00),
          disabledBackgroundColor: Colors.grey.shade300,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 2.0)),
          elevation: 2,
        ),
        child: Text(
          'Ajukan Pinjaman Barang',
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 16),
            fontWeight: FontWeight.w700,
            color: isEnabled ? Colors.white : Colors.grey.shade600,
          ),
        ),
      ),
    );
  }

  void _showActiveLoanWarningTemporarily({String? messageOverride}) {
    final int version = ++_warningStateVersion;
    if (mounted) {
      setState(() {
        _activeLoanWarningOverride = messageOverride;
        _showActiveLoanWarning = true;
      });
    }

    Future.delayed(const Duration(seconds: 4), () {
      if (!mounted) return;
      if (version != _warningStateVersion) return;
      setState(() {
        _showActiveLoanWarning = false;
        _activeLoanWarningOverride = null;
      });
    });
  }

  // ---------- Helpers ----------

  String _formatCurrency(double value) {
    final intVal = value.round();
    final s = intVal.toString().replaceAllMapped(
      RegExp(r"\B(?=(\d{3})+(?!\d))"),
      (m) => '.',
    );
    return 'Rp$s';
  }
}

// Custom formatter for thousands separator
class _ThousandsSeparatorFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    if (newValue.text.isEmpty) {
      return newValue;
    }

    // Remove all dots first
    String digitsOnly = newValue.text.replaceAll('.', '');

    // Add dots for thousands
    StringBuffer result = StringBuffer();
    for (int i = 0; i < digitsOnly.length; i++) {
      if (i > 0 && (digitsOnly.length - i) % 3 == 0) {
        result.write('.');
      }
      result.write(digitsOnly[i]);
    }

    return TextEditingValue(
      text: result.toString(),
      selection: TextSelection.collapsed(offset: result.toString().length),
    );
  }
}
