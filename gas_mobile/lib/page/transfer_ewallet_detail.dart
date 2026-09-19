import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/orange_header.dart';

class TransferEwalletDetailPage extends StatefulWidget {
  final String ewalletName;
  const TransferEwalletDetailPage({super.key, required this.ewalletName});

  @override
  State<TransferEwalletDetailPage> createState() =>
      _TransferEwalletDetailPageState();
}

class _TransferEwalletDetailPageState extends State<TransferEwalletDetailPage> {
  final TextEditingController _phoneController = TextEditingController();
  final TextEditingController _amountController = TextEditingController();
  final TextEditingController _noteController = TextEditingController();

  @override
  void initState() {
    super.initState();
    _amountController.addListener(_formatCurrency);
  }

  @override
  void dispose() {
    _phoneController.dispose();
    _amountController.removeListener(_formatCurrency);
    _amountController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  void _formatCurrency() {
    final raw = _amountController.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (raw.isEmpty) {
      if (_amountController.text.isNotEmpty) {
        _amountController.clear();
      }
      if (mounted) setState(() {});
      return;
    }
    final val = int.tryParse(raw) ?? 0;
    final formatted = NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp ',
      decimalDigits: 0,
    ).format(val);
    if (_amountController.text != formatted) {
      _amountController.value = _amountController.value.copyWith(
        text: formatted,
        selection: TextSelection.collapsed(offset: formatted.length),
      );
    }
    if (mounted) setState(() {});
  }

  int _amountValue() {
    final cleaned = _amountController.text.replaceAll(RegExp(r'[^0-9]'), '');
    return int.tryParse(cleaned) ?? 0;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final amountVal = _amountValue();

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      appBar: OrangeHeader(title: 'Transfer ke ${widget.ewalletName}'),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Card(
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                elevation: 0,
                child: Padding(
                  padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: ResponsiveHelper.wp(context, 7.5),
                        backgroundColor: const Color(0xFFFFF3E9),
                        child: Text(
                          widget.ewalletName.length <= 3
                              ? widget.ewalletName
                              : widget.ewalletName
                                    .substring(0, 3)
                                    .toUpperCase(),
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFFFF6A00),
                          ),
                        ),
                      ),
                      SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              widget.ewalletName,
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 16),
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                            Text(
                              'Kamu akan transfer ke ${widget.ewalletName}',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 12),
                                color: theme.textTheme.bodySmall?.color,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
              Text(
                'NO. TELEPON / EMAIL',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              TextFormField(
                controller: _phoneController,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  hintText: 'Masukkan nomor telepon atau email',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
              Text(
                'JUMLAH TRANSFER',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  fontWeight: FontWeight.w700,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              TextFormField(
                controller: _amountController,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  hintText: '0',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                  suffixIcon: _amountController.text.isNotEmpty
                      ? IconButton(
                          onPressed: () =>
                              setState(() => _amountController.clear()),
                          icon: const Icon(Icons.clear),
                        )
                      : null,
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [10000, 50000, 100000, 500000].map((val) {
                    final formatted = NumberFormat.currency(
                      locale: 'id_ID',
                      symbol: 'Rp ',
                      decimalDigits: 0,
                    ).format(val);
                    return Padding(
                      padding: EdgeInsets.only(
                        right: ResponsiveHelper.wp(context, 2.1),
                      ),
                      child: OutlinedButton(
                        onPressed: () =>
                            setState(() => _amountController.text = formatted),
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFFFFC9B8)),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(8),
                          ),
                        ),
                        child: Text(
                          formatted,
                          style: GoogleFonts.roboto(
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    );
                  }).toList(),
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              TextFormField(
                controller: _noteController,
                decoration: InputDecoration(
                  hintText: 'Tulis catatan (opsional)',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                  prefixIcon: const Icon(Icons.note_outlined),
                ),
                maxLines: 2,
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
              Text(
                'Cek lagi nomor/email penerima dan nominal transfer sudah benar.',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: theme.textTheme.bodySmall?.color,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 8.0)),
            ],
          ),
        ),
      ),
      resizeToAvoidBottomInset: false,
      bottomNavigationBar: SafeArea(
        minimum: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 1.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
        ),
        child: SizedBox(
          height: ResponsiveHelper.hp(context, 7.0),
          child: ElevatedButton(
            onPressed: amountVal > 0 && _phoneController.text.isNotEmpty
                ? () {
                    // E-wallet transfer flow is not yet supported in-app; show informative notice
                    NotificationHelper.showInfo('Metode transfer ini belum tersedia');
                  }
                : null,
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFFF4C00),
              padding: EdgeInsets.symmetric(
                vertical: ResponsiveHelper.hp(context, 1.75),
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            child: Text(
              'LANJUT',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
          ),
        ),
      ),
    );
  }
}
