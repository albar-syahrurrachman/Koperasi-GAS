import 'package:tabungan/src/file_io.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:image_picker/image_picker.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/utils/currency_format.dart';

class SimpananPokokPage extends StatefulWidget {
  const SimpananPokokPage({super.key});

  @override
  State<SimpananPokokPage> createState() => _SimpananPokokPageState();
}

class _SimpananPokokPageState extends State<SimpananPokokPage> {
  final ImagePicker _picker = ImagePicker();
  final TextEditingController _catatanCtrl = TextEditingController();

  bool _loading = true;
  bool _submitting = false;

  String _status = 'belum_bayar';
  String _bankNama = '-';
  String _noRekening = '-';
  String _atasNama = '-';
  int _nominal = 100000;
  String _alasanPenolakan = '';
  String _submittedAt = '';

  XFile? _pickedProof;
  Uint8List? _pickedProofBytes;

  int _idPengguna = 0;

  void _applyFallbackData() {
    _status = 'belum_bayar';
    _bankNama = 'BRI';
    _noRekening = '404201699000568';
    _atasNama = 'KOPERASI KONSUMEN GUSTI ARTHA SEJAHTERA';
    _nominal = 100000;
    _alasanPenolakan = '';
    _submittedAt = '';
  }

  @override
  void initState() {
    super.initState();
    _loadStatus();
  }

  @override
  void dispose() {
    _catatanCtrl.dispose();
    super.dispose();
  }

  String _formatDateTimeLabel(String raw) {
    if (raw.trim().isEmpty) return '-';
    final normalized = raw.replaceFirst(' ', 'T');
    final dt = DateTime.tryParse(normalized);
    if (dt == null) return raw;
    final hh = dt.hour.toString().padLeft(2, '0');
    final mm = dt.minute.toString().padLeft(2, '0');
    final ss = dt.second.toString().padLeft(2, '0');
    final dd = dt.day.toString().padLeft(2, '0');
    final mo = dt.month.toString().padLeft(2, '0');
    final yy = dt.year.toString();
    return '$hh:$mm:$ss | $dd-$mo-$yy';
  }

  Future<void> _loadStatus() async {
    setState(() => _loading = true);

    final user = await EventPref.getUser();
    final idPengguna = int.tryParse(user?.id ?? '') ?? 0;

    if (idPengguna <= 0) {
      if (!mounted) return;
      setState(() => _loading = false);
      NotificationHelper.showError('Sesi tidak valid. Silakan login ulang.');
      return;
    }

    _idPengguna = idPengguna;
    final resp = await EventDB.checkSimpananPokok(idPengguna);

    if (!mounted) return;

    if (resp == null || resp['success'] != true) {
      setState(() {
        _applyFallbackData();
        _loading = false;
      });
      return;
    }

    final rekening = (resp['rekening'] is Map)
        ? Map<String, dynamic>.from(resp['rekening'])
        : <String, dynamic>{};
    final request = (resp['request'] is Map)
        ? Map<String, dynamic>.from(resp['request'])
        : <String, dynamic>{};

    final sudahBayar = resp['sudah_bayar'] == true;
    final rawStatus = (resp['status'] ?? '').toString().toLowerCase();

    String resolvedStatus = 'belum_bayar';
    if (sudahBayar || rawStatus == 'approved') {
      resolvedStatus = 'approved';
    } else if (rawStatus == 'pending' || rawStatus == 'rejected') {
      resolvedStatus = rawStatus;
    }

    setState(() {
      _status = resolvedStatus;
      _bankNama = (rekening['bank_nama'] ?? '-').toString();
      _noRekening = (rekening['no_rekening'] ?? '-').toString();
      _atasNama = (rekening['atas_nama'] ?? '-').toString();
      _nominal =
          int.tryParse((resp['jumlah'] ?? '100000').toString()) ?? 100000;
      _alasanPenolakan = (request['alasan_penolakan'] ?? '').toString();
      _submittedAt = (request['submitted_at'] ?? '').toString();
      _loading = false;
    });
  }

  Future<void> _pickProof() async {
    final file = await _picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 85,
    );
    if (file == null) return;

    Uint8List? bytes;
    if (kIsWeb) {
      bytes = await file.readAsBytes();
    }

    if (!mounted) return;
    setState(() {
      _pickedProof = file;
      _pickedProofBytes = bytes;
    });
  }

  Future<void> _submitProof() async {
    if (_idPengguna <= 0) {
      NotificationHelper.showError('ID pengguna tidak valid.');
      return;
    }
    if (_pickedProof == null) {
      NotificationHelper.showWarning(
        'Silakan upload bukti transfer terlebih dahulu.',
      );
      return;
    }

    setState(() => _submitting = true);

    final res = await EventDB.submitSimpananPokokManual(
      idPengguna: _idPengguna,
      buktiTransfer: _pickedProof!,
      catatan: _catatanCtrl.text,
    );

    if (!mounted) return;

    setState(() => _submitting = false);

    if (res['success'] == true) {
      _pickedProof = null;
      _pickedProofBytes = null;
      _catatanCtrl.clear();
      await _loadStatus();
      return;
    }

    NotificationHelper.showError(
      (res['message'] ?? 'Gagal mengirim bukti transfer').toString(),
    );
  }

  void _onDashboardPressed() {
    if (_status == 'approved') {
      Get.offAllNamed('/dashboard');
      return;
    }

    if (_status == 'pending') {
      NotificationHelper.showWarning(
        'Pengajuan Anda masih menunggu persetujuan admin. Dashboard akan terbuka setelah pengajuan disetujui.',
      );
      return;
    }

    if (_status == 'rejected') {
      NotificationHelper.showWarning(
        'Pengajuan Anda ditolak. Silakan perbarui bukti transfer terlebih dahulu sebelum masuk ke Dashboard.',
      );
      return;
    }

    NotificationHelper.showWarning(
      'Silakan selesaikan proses Simpanan Pokok terlebih dahulu sebelum masuk ke Dashboard.',
    );
  }

  Widget _statusBanner() {
    if (_status == 'approved') {
      return _buildInfoCard(
        title: 'Status: Disetujui',
        message:
            'Pembayaran Simpanan Pokok Anda sudah disetujui. Anda sudah resmi memenuhi kewajiban Simpanan Pokok.',
        color: Colors.green,
      );
    }

    if (_status == 'pending') {
      final submittedText = _submittedAt.isNotEmpty
          ? '\nDikirim pada: ${_formatDateTimeLabel(_submittedAt)}'
          : '';
      return _buildInfoCard(
        title: 'Status: Menunggu Persetujuan Admin',
        message:
            'Bukti transfer sudah kami terima. Anda bisa keluar aplikasi dan menunggu notifikasi keputusan admin.$submittedText',
        color: Colors.orange,
      );
    }

    if (_status == 'rejected') {
      final reason = _alasanPenolakan.isNotEmpty
          ? _alasanPenolakan
          : 'Tidak ada alasan';
      return _buildInfoCard(
        title: 'Status: Ditolak',
        message:
            'Pengajuan Simpanan Pokok Anda ditolak admin.\nAlasan: $reason\nSilakan upload ulang bukti transfer yang valid.',
        color: Colors.red,
      );
    }

    return _buildInfoCard(
      title: 'Status: Belum Bayar',
      message:
          'Transfer sesuai nominal ke rekening koperasi berikut, lalu upload bukti transfer untuk diverifikasi admin.',
      color: const Color(0xFFFF4C00),
    );
  }

  Widget _buildInfoCard({
    required String title,
    required String message,
    required Color color,
  }) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.7)),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.55)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 14),
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
          Text(
            message,
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 13),
              height: 1.4,
            ),
          ),
        ],
      ),
    );
  }

  Widget _rekeningCard() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFFFF4C00), Color(0xFFFF6B2C)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Rekening Tujuan Simpanan Pokok',
            style: GoogleFonts.roboto(
              color: Colors.white,
              fontSize: ResponsiveHelper.sp(context, 16),
              fontWeight: FontWeight.w700,
            ),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
          _rekeningItem('Bank', _bankNama),
          _rekeningItem('No. Rekening', _noRekening),
          _rekeningItem('Atas Nama', _atasNama),
          SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
          Container(
            width: double.infinity,
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 3.2),
              vertical: ResponsiveHelper.hp(context, 1.25),
            ),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.18),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Nominal Wajib',
                  style: GoogleFonts.roboto(
                    color: Colors.white,
                    fontSize: ResponsiveHelper.sp(context, 13),
                  ),
                ),
                Text(
                  CurrencyFormat.toIdr(_nominal),
                  style: GoogleFonts.roboto(
                    color: Colors.white,
                    fontSize: ResponsiveHelper.sp(context, 18),
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _rekeningItem(String label, String value) {
    final isCopyable = label == 'No. Rekening';
    return Padding(
      padding: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.0)),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: GoogleFonts.roboto(
              color: Colors.white,
              fontSize: ResponsiveHelper.sp(context, 13),
              fontWeight: FontWeight.w500,
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
          Expanded(
            child: isCopyable
                ? InkWell(
                    onTap: () {
                      Clipboard.setData(ClipboardData(text: value));
                    },
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.end,
                      children: [
                        Expanded(
                          child: Text(
                            value,
                            textAlign: TextAlign.end,
                            style: GoogleFonts.roboto(
                              color: Colors.white,
                              fontSize: ResponsiveHelper.sp(context, 14),
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                        Icon(
                          Icons.copy,
                          color: Colors.white70,
                          size: ResponsiveHelper.sp(context, 16),
                        ),
                      ],
                    ),
                  )
                : Text(
                    value,
                    textAlign: TextAlign.end,
                    style: GoogleFonts.roboto(
                      color: Colors.white,
                      fontSize: ResponsiveHelper.sp(context, 14),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _proofSection() {
    final showForm = _status == 'belum_bayar' || _status == 'rejected';
    if (!showForm) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: _loadStatus,
                  child: const Text('Refresh Status'),
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Expanded(
                child: ElevatedButton(
                  onPressed: _onDashboardPressed,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFFF4C00),
                    foregroundColor: Colors.white,
                  ),
                  child: const Text('Dashboard'),
                ),
              ),
            ],
          ),
        ],
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Upload Bukti Transfer',
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 15),
            fontWeight: FontWeight.w700,
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
        Container(
          width: double.infinity,
          height: ResponsiveHelper.hp(context, 21.0),
          decoration: BoxDecoration(
            color: Colors.grey.shade100,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.grey.shade300),
          ),
          child: _pickedProof == null
              ? Center(
                  child: Text(
                    'Belum ada bukti dipilih',
                    style: GoogleFonts.roboto(color: Colors.grey.shade600),
                  ),
                )
              : ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: kIsWeb
                      ? (_pickedProofBytes != null
                            ? Image.memory(
                                _pickedProofBytes!,
                                fit: BoxFit.cover,
                              )
                            : const SizedBox.shrink())
                      : Image.file(File(_pickedProof!.path), fit: BoxFit.cover),
                ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
        OutlinedButton.icon(
          onPressed: _submitting ? null : _pickProof,
          icon: const Icon(Icons.upload_file),
          label: const Text('Pilih Bukti Transfer'),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
        TextField(
          controller: _catatanCtrl,
          maxLines: 2,
          decoration: InputDecoration(
            hintText: 'Catatan tambahan (opsional)',
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
        SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: _submitting ? null : _submitProof,
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFFF4C00),
              padding: EdgeInsets.symmetric(
                vertical: ResponsiveHelper.hp(context, 1.75),
              ),
            ),
            child: _submitting
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      color: Colors.white,
                      strokeWidth: 2,
                    ),
                  )
                : Text(
                    'Kirim Bukti Transfer',
                    style: GoogleFonts.roboto(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        automaticallyImplyLeading: false,
        title: Text(
          'Simpanan Pokok',
          style: GoogleFonts.roboto(
            color: Colors.white,
            fontWeight: FontWeight.w600,
          ),
        ),
        centerTitle: true,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _loadStatus,
              child: ListView(
                padding: EdgeInsets.fromLTRB(
                  ResponsiveHelper.wp(context, 5.3),
                  ResponsiveHelper.hp(context, 2.5),
                  ResponsiveHelper.wp(context, 5.3),
                  ResponsiveHelper.hp(context, 2.5) +
                      ResponsiveHelper.navigationBarHeight(context),
                ),
                children: [
                  _rekeningCard(),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                  _statusBanner(),
                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                  _proofSection(),
                  SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
                  Text(
                    'Simpanan Pokok dibayar satu kali saat pertama bergabung dan tidak dapat ditarik selama Anda masih menjadi anggota koperasi.',
                    style: GoogleFonts.roboto(
                      fontSize: ResponsiveHelper.sp(context, 12),
                      color: Colors.grey.shade600,
                      height: 1.4,
                    ),
                  ),
                ],
              ),
            ),
    );
  }
}
