import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:convert';
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'package:tabungan/helper/responsive_helper.dart';

import 'package:tabungan/utils/custom_toast.dart';

class IsiPulsaPage extends StatefulWidget {
  const IsiPulsaPage({Key? key}) : super(key: key);

  @override
  State<IsiPulsaPage> createState() => _IsiPulsaPageState();
}

class _IsiPulsaPageState extends State<IsiPulsaPage> {
  final TextEditingController _phoneCtrl = TextEditingController();
  String operatorName = 'Pilih Operator';
  List<Map<String, dynamic>> pulsaPackages = [];
  int? selectedIndex;

  @override
  void initState() {
    super.initState();
    _initData();
  }

  @override
  void dispose() {
    _phoneCtrl.dispose();
    super.dispose();
  }

  void _initData() {
    pulsaPackages = [
      {
        'label': 'Rp 10.000',
        'price': 10000,
        'quota': '8 Rb',
        'validity': '7 hari',
      },
      {
        'label': 'Rp 20.000',
        'price': 20000,
        'quota': '17 Rb',
        'validity': '14 hari',
      },
      {
        'label': 'Rp 30.000',
        'price': 30000,
        'quota': '26 Rb',
        'validity': '20 hari',
      },
      {
        'label': 'Rp 50.000',
        'price': 50000,
        'quota': '50 Rb',
        'validity': '30 hari',
      },
      {
        'label': 'Rp 75.000',
        'price': 75000,
        'quota': '80 Rb',
        'validity': '30 hari',
      },
      {
        'label': 'Rp 100.000',
        'price': 100000,
        'quota': '120 Rb',
        'validity': '30 hari',
      },
    ];
  }

  void _pickOperator() async {
    final sel = await showModalBottomSheet<String>(
      context: context,
      builder: (c) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              title: const Text('Telkomsel'),
              onTap: () => Navigator.of(c).pop('Telkomsel'),
            ),
            ListTile(
              title: const Text('XL Axiata'),
              onTap: () => Navigator.of(c).pop('XL Axiata'),
            ),
            ListTile(
              title: const Text('Indosat'),
              onTap: () => Navigator.of(c).pop('Indosat'),
            ),
            ListTile(
              title: const Text('Smartfren'),
              onTap: () => Navigator.of(c).pop('Smartfren'),
            ),
          ],
        ),
      ),
    );
    if (sel != null) setState(() => operatorName = sel);
  }

  void _confirmBuy(Map<String, dynamic> pkg) {
    final phone = _phoneCtrl.text.trim();
    if (phone.isEmpty) {
      CustomToast.error(context, 'Silakan masukkan nomor HP terlebih dahulu');
      return;
    }
    if (phone.length < 10) {
      CustomToast.error(context, 'Nomor HP harus minimal 10 digit');
      return;
    }

    Get.dialog(
      AlertDialog(
        title: Text(
          'Konfirmasi Pembelian Pulsa',
          style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Operator: $operatorName',
              style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 12)),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text('Nomor HP: $phone', style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 12))),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Text(
              'Paket: ${pkg['label']}',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 12),
                fontWeight: FontWeight.w600,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
            Text(
              'Kuota: ${pkg['quota']} • Berlaku ${pkg['validity']}',
              style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 11), color: Colors.grey),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Text(
              'Harga: Rp ${pkg['price']}',
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 14),
                fontWeight: FontWeight.w700,
                color: const Color(0xFFFF4C00),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Get.back(), child: const Text('Batal')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFFF4C00),
            ),
            onPressed: () async {
              Get.back();

              final prefs = await SharedPreferences.getInstance();
              final txnList = prefs.getString('transactions') ?? '[]';
              final list = jsonDecode(txnList) as List;

              list.add({
                'id': DateTime.now().millisecondsSinceEpoch,
                'type': 'pulsa',
                'operator': operatorName,
                'phone': phone,
                'label': pkg['label'],
                'price': pkg['price'],
                'created_at': DateTime.now().toIso8601String(),
              });

              await prefs.setString('transactions', jsonEncode(list));

              await NotifikasiHelper.addNotification(
                type: 'transaksi',
                title: 'Pembelian Pulsa Berhasil',
                message:
                    'Pulsa $operatorName senilai Rp ${pkg['price']} ke $phone telah berhasil diproses',
              );

              CustomToast.success(context, 'Pulsa berhasil dibeli');
            },
            child: const Text('Beli', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF6F6F6),
      appBar: AppBar(
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Get.back(),
        ),
        title: Text(
          'Isi Pulsa',
          style: GoogleFonts.roboto(
            fontWeight: FontWeight.w700,
            color: Colors.white,
          ),
        ),
        actions: [
          Padding(
            padding: EdgeInsets.only(right: ResponsiveHelper.wp(context, 3.2)),
            child: Icon(Icons.call, color: Colors.white, size: ResponsiveHelper.sp(context, 28)),
          ),
        ],
      ),
      body: SafeArea(
        child: Column(
        children: [
          // Input section
          Container(
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
            color: Colors.white,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Operator picker
                Row(
                  children: [
                    Icon(Icons.sim_card, size: ResponsiveHelper.sp(context, 18), color: Colors.grey),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Text(
                      'Pilih Operator',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        color: Colors.grey,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                GestureDetector(
                  onTap: _pickOperator,
                  child: Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 3.2),
                      vertical: ResponsiveHelper.hp(context, 1.5),
                    ),
                    decoration: BoxDecoration(
                      border: Border.all(color: Colors.grey.shade300),
                      borderRadius: BorderRadius.circular(12),
                      color: Colors.grey.shade50,
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          operatorName,
                          style: GoogleFonts.roboto(
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                        const Icon(
                          Icons.keyboard_arrow_down,
                          color: Colors.grey,
                        ),
                      ],
                    ),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                // Phone number input
                Row(
                  children: [
                    Icon(Icons.phone, size: ResponsiveHelper.sp(context, 18), color: Colors.grey),
                    SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                    Text(
                      'Nomor HP',
                      style: GoogleFonts.roboto(
                        fontSize: ResponsiveHelper.sp(context, 12),
                        color: Colors.grey,
                      ),
                    ),
                  ],
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                TextField(
                  controller: _phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(
                    hintText: 'Masukkan nomor HP',
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    contentPadding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 3.2),
                      vertical: ResponsiveHelper.hp(context, 1.25),
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Paket list
          Expanded(
            child: ListView.builder(
              padding: EdgeInsets.fromLTRB(
                16,
                16,
                16,
                16 + ResponsiveHelper.navigationBarHeight(context),
              ),
              itemCount: pulsaPackages.length,
              itemBuilder: (context, index) {
                final paket = pulsaPackages[index];
                final isSelected = selectedIndex == index;
                return GestureDetector(
                  onTap: () => setState(() => selectedIndex = index),
                  child: Container(
                    margin: EdgeInsets.only(bottom: ResponsiveHelper.hp(context, 1.5)),
                    padding: EdgeInsets.all(ResponsiveHelper.wp(context, 3.2)),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: isSelected
                            ? const Color(0xFFFF4C00)
                            : Colors.grey.shade300,
                        width: isSelected ? 2 : 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        Radio(
                          value: index,
                          groupValue: selectedIndex,
                          onChanged: (val) =>
                              setState(() => selectedIndex = val),
                          activeColor: const Color(0xFFFF4C00),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                paket['label'],
                                style: GoogleFonts.roboto(
                                  fontSize: ResponsiveHelper.sp(context, 14),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                              Text(
                                'Pulsa: ${paket['quota']} • Berlaku ${paket['validity']}',
                                style: GoogleFonts.roboto(
                                  fontSize: ResponsiveHelper.sp(context, 11),
                                  color: Colors.grey,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text(
                              'Rp ${paket['price']}',
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 13),
                                fontWeight: FontWeight.w700,
                                color: const Color(0xFFFF4C00),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),

          // Buy button
          Container(
            padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
            color: Colors.white,
            child: SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFFFF4C00),
                  padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.75)),
                ),
                onPressed: selectedIndex != null
                    ? () => _confirmBuy(pulsaPackages[selectedIndex!])
                    : null,
                child: Text(
                  'Beli Pulsa',
                  style: GoogleFonts.roboto(
                    fontWeight: FontWeight.w700,
                    color: Colors.white,
                    fontSize: ResponsiveHelper.sp(context, 16),
                  ),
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
