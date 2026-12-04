import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/utils/custom_toast.dart';
import 'package:tabungan/utils/url_launcher_util.dart';
import 'package:tabungan/helper/responsive_helper.dart';

Future<void> bukaWhatsApp(String phoneNumber, String pesan) async {
  if (pesan.isEmpty) {
    final ctx = Get.context;
    if (ctx != null) {
      CustomToast.error(ctx, 'Pesan kosong');
    }
    return;
  }

  final ctx = Get.context;
  if (ctx != null) {
    await URLLauncherUtil.openWhatsApp(
      ctx,
      phoneNumber: phoneNumber,
      message: pesan,
    );
  }
}

class BantuanPage extends StatelessWidget {
  const BantuanPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: const Color(0xFFFF5F0A),
        elevation: 0,
        centerTitle: true,
        title: Text(
          'Bantuan',
          style: GoogleFonts.poppins(
            color: Colors.white,
            fontSize: ResponsiveHelper.sp(context, 18),
            fontWeight: FontWeight.w700,
          ),
        ),
        iconTheme: const IconThemeData(color: Colors.white),
        toolbarHeight: ResponsiveHelper.hp(context, 7.0),
      ),
      body: Padding(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0) +
              ResponsiveHelper.navigationBarHeight(context),
        ),
        child: ListView(
          children: [
            Text(
              'Silakan hubungi admin jika butuh bantuan.',
              style: TextStyle(fontSize: ResponsiveHelper.sp(context, 16)),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

            // FAQ Pengguna Aktif
            ExpansionTile(
              title: const Text('FAQ Pengguna Aktif'),
              children: const [
                ListTile(
                  title: Text('Bagaimana cara melihat saldo tabungan saya?'),
                  subtitle: Text(
                    'Anda dapat melihat saldo di halaman Tabungan.',
                  ),
                ),
                ListTile(
                  title: Text('Bagaimana cara mengubah PIN?'),
                  subtitle: Text(
                    'Pergi ke Pengaturan Akun dan pilih Ubah PIN.',
                  ),
                ),
                ListTile(
                  title: Text(
                    'Kenapa saldo saya belum bertambah setelah setor?',
                  ),
                  subtitle: Text(
                    'Pastikan Anda telah menyelesaikan proses setor.',
                  ),
                ),
                ListTile(
                  title: Text('Bagaimana cara menarik tabungan?'),
                  subtitle: Text(
                    'Gunakan fitur Cairkan di halaman Tabungan.',
                  ),
                ),
              ],
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

            // Hubungi Admin
            ListTile(
              leading: const Icon(Icons.message, color: Colors.green),
              title: const Text('Hubungi Admin'),
              onTap: () => bukaWhatsApp(
                '6281110569900',
                'Halo CS Koperasi GAS, saya ingin berkonsultasi mengenai layanan tabungan. Mohon bantuannya. Terima kasih.',
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

            // Laporkan Masalah
            ListTile(
              leading: const Icon(Icons.report_problem, color: Colors.red),
              title: const Text('Laporkan Masalah'),
              onTap: () => bukaWhatsApp(
                '6281990608817',
                'Halo Developer, saya menemukan masalah di aplikasi Koperasi GAS.',
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

            // Info Layanan Koperasi
            ExpansionTile(
              leading: const Icon(Icons.info_outline),
              title: const Text('Info Layanan Koperasi'),
              children: const [
                ListTile(
                  title: Text('Jam operasional: Senin–Jumat, 08.00–16.00'),
                ),
                ListTile(title: Text('Nomor Admin: 0811-1056-9900')),
                ListTile(title: Text('Email: gustiarthasejahtera@gmail.com')),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
