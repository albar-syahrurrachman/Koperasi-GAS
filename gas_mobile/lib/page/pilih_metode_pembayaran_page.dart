import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class PilihMetodePembayaranPage extends StatelessWidget {
  const PilihMetodePembayaranPage({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          'Pilih Metode Pembayaran',
          style: GoogleFonts.roboto(fontWeight: FontWeight.w700),
        ),
        backgroundColor: const Color(0xFFFF4D00),
        centerTitle: true,
      ),
      body: Padding(
        padding: EdgeInsets.fromLTRB(
          16,
          16,
          16,
          16 + ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          children: [
            ListTile(
              leading: const Icon(
                Icons.account_balance_wallet,
                color: Color(0xFFFF4D00),
              ),
              title: const Text('Saldo Bebas'),
              onTap: () {
                // Ganti dengan Get.toNamed agar parameter wajib diisi
                Get.toNamed('/pembayaran', arguments: {'pinjamanKreditId': 0});
              },
            ),
            ListTile(
              leading: const Icon(Icons.money, color: Color(0xFFFF4D00)),
              title: const Text('Uang Tunai'),
              onTap: () {
                Get.toNamed('/pembayaran', arguments: {'pinjamanKreditId': 0});
              },
            ),
          ],
        ),
      ),
    );
  }
}
