import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/transfer_confirm.dart';
import 'package:tabungan/utils/profile_avatar.dart';

class TransferToFriendPage extends StatefulWidget {
  final String userId;
  final String? phone;
  final String? recipientName;
  final String? recipientId;
  final String? recipientFotoUrl;
  final bool isFirstTransfer;
  const TransferToFriendPage({
    Key? key,
    required this.userId,
    this.phone,
    this.recipientName,
    this.recipientId,
    this.recipientFotoUrl,
    this.isFirstTransfer = false,
  }) : super(key: key);

  @override
  State<TransferToFriendPage> createState() => _TransferToFriendPageState();
}

class _TransferToFriendPageState extends State<TransferToFriendPage> {
  int jumlahNotif = 0;
  late final TextEditingController _amountController;
  late final TextEditingController _noteController;

  @override
  void initState() {
    super.initState();
    _amountController = TextEditingController();
    _noteController = TextEditingController();
    _amountController.addListener(() {
      setState(() {});
    });
  }

  @override
  void dispose() {
    _amountController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  int _amountValue() {
    final cleaned = _amountController.text.replaceAll(RegExp(r'[^0-9]'), '');
    return int.tryParse(cleaned) ?? 0;
  }

  String _formatNumber(String value) {
    final cleaned = value.replaceAll(RegExp(r'[^0-9]'), '');
    if (cleaned.isEmpty) return 'Rp ';
    
    final number = int.tryParse(cleaned) ?? 0;
    final formattedString = number.toString().replaceAllMapped(
      RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    );
    return 'Rp $formattedString';
  }

  Widget _buildAvatarWidget({
    required String nama,
    required Color backgroundColor,
    String? fotoUrl,
    Color textColor = Colors.white,
    double radius = 20,
    double? fontSize,
  }) {
    if (kDebugMode) {
      debugPrint('TransferToFriend avatar fotoUrl: $fotoUrl | nama: $nama');
    }

    return ProfileAvatar(
      imageUrl: fotoUrl,
      initialName: nama,
      radius: radius,
      backgroundColor: backgroundColor,
      textColor: textColor,
    );
  }

  @override
  Widget build(BuildContext context) {
    final amountVal = _amountValue();
    return Scaffold(
      appBar: AppBar(
        title: const Text('Kirim ke Teman'),
        centerTitle: true,
        elevation: 0,
        backgroundColor: Theme.of(context).appBarTheme.backgroundColor,
        // Tidak ada actions (icon notifikasi dihilangkan)
      ),
      body: SingleChildScrollView(
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 2.0),
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 2.0) +
                ResponsiveHelper.navigationBarHeight(context),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Recipient info
              Container(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 4.3),
                  vertical: ResponsiveHelper.hp(context, 1.5),
                ),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withOpacity(0.07),
                      blurRadius: 12,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    _buildAvatarWidget(
                      nama: (widget.recipientName ?? widget.phone ?? '').toString(),
                      fotoUrl: widget.recipientFotoUrl,
                      backgroundColor: const Color(0xFFFFE4D6),
                      textColor: const Color(0xFFFF6B2C),
                      radius: ResponsiveHelper.wp(context, 5.9),
                      fontSize: ResponsiveHelper.sp(context, 16),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            widget.recipientName ?? '-',
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 15),
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF333333),
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 0.25)),
                          Text(
                            widget.phone ?? '',
                            style: TextStyle(
                              fontSize: ResponsiveHelper.sp(context, 13),
                              color: Colors.grey,
                              fontWeight: FontWeight.w400,
                            ),
                          ),
                        ],
                      ),
                    ),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Container(
                      padding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 2.1),
                        vertical: ResponsiveHelper.hp(context, 0.25),
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFE4D6),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'BARU',
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 11),
                          color: Color(0xFFFF6A00),
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
              Text(
                'JUMLAH KIRIM',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  fontWeight: FontWeight.w700,
                  color: Colors.black87,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              TextField(
                controller: _amountController,
                keyboardType: TextInputType.number,
                inputFormatters: [
                  FilteringTextInputFormatter.digitsOnly,
                ],
                decoration: InputDecoration(
                  hintText: 'Rp ',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: BorderSide(color: Color(0xFFFF6A00), width: 1.5),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                    borderSide: const BorderSide(color: Color(0xFFFF6A00), width: 1.5),
                  ),
                  contentPadding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 4.3),
                    vertical: ResponsiveHelper.hp(context, 1.5),
                  ),
                  suffixIcon: _amountController.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear),
                          onPressed: () => _amountController.clear(),
                        )
                      : null,
                ),
                onChanged: (value) {
                  final formatted = _formatNumber(value);
                  if (_amountController.text != formatted) {
                    _amountController.value = _amountController.value.copyWith(
                      text: formatted,
                      selection: TextSelection.collapsed(offset: formatted.length),
                    );
                  }
                  setState(() {});
                },
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 18),
                  fontWeight: FontWeight.w600,
                  color: Colors.black87,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  _quickAmountButton(context, _amountController, 10000),
                  _quickAmountButton(context, _amountController, 50000),
                  _quickAmountButton(context, _amountController, 100000),
                  _quickAmountButton(context, _amountController, 500000),
                ],
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
              TextField(
                controller: _noteController,
                decoration: InputDecoration(
                  hintText: 'Tulis catatan "Makasih ya 🙏"',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                  prefixIcon: const Icon(Icons.folder_open),
                  contentPadding: EdgeInsets.symmetric(
                    horizontal: ResponsiveHelper.wp(context, 4.3),
                    vertical: ResponsiveHelper.hp(context, 1.5),
                  ),
                ),
                style: TextStyle(fontSize: ResponsiveHelper.sp(context, 15)),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.25)),
              Text(
                'Cek lagi nama penerima dan nominal kirim sudah benar.',
                style: TextStyle(
                  fontSize: ResponsiveHelper.sp(context, 13),
                  color: Colors.black54,
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
              SizedBox(
                width: double.infinity,
                height: ResponsiveHelper.hp(context, 5.25),
                child: ElevatedButton(
                  onPressed: amountVal > 0
                      ? () {
                          // Navigasi ke halaman konfirmasi
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => TransferConfirmPage(
                                phone: widget.phone ?? '',
                                recipientName: widget.recipientName,
                                recipientFotoUrl: widget.recipientFotoUrl,
                                amount: amountVal,
                                note: _noteController.text,
                                isFirstTransfer: widget.isFirstTransfer,
                              ),
                            ),
                          );
                        }
                      : null,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFFF6A00),
                    elevation: 2,
                    shadowColor: const Color(0xFFFF6A00).withOpacity(0.2),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Text(
                    'LANJUT',
                    style: TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
                      fontSize: ResponsiveHelper.sp(context, 14),
                      letterSpacing: 0.2,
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

  Widget _quickAmountButton(
    BuildContext context,
    TextEditingController controller,
    int amount,
  ) {
    final formatted = 'Rp ${amount.toString().replaceAllMapped(
      RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    )}';
    return Expanded(
      child: Padding(
        padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 0.5)),
        child: OutlinedButton(
          onPressed: () {
            controller.text = formatted;
          },
          style: OutlinedButton.styleFrom(
            side: const BorderSide(color: Color(0xFFFF6A00), width: 1.5),
            backgroundColor: Colors.white,
            padding: EdgeInsets.symmetric(
              horizontal: ResponsiveHelper.wp(context, 1.1),
              vertical: ResponsiveHelper.hp(context, 1.0),
            ),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
          child: Text(
            formatted,
            style: TextStyle(
              fontWeight: FontWeight.w600,
              color: Color(0xFFFF6A00),
              fontSize: ResponsiveHelper.sp(context, 12),
            ),
          ),
        ),
      ),
    );
  }
}