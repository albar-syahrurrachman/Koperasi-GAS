import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/orange_header.dart';

class PrivacyPolicyPage extends StatelessWidget {
  const PrivacyPolicyPage({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: OrangeHeader(title: "Kebijakan Privasi"),
      body: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0) + ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Kebijakan Privasi',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 20),
                fontWeight: FontWeight.w600,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
            Text(
              'Kebijakan privasi ini menjelaskan bagaimana kami mengumpulkan, '
              'menggunakan, dan melindungi data pribadi pengguna aplikasi koperasi ini.',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 14),
                height: 1.6,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
            Text(
              '1. Pengumpulan Informasi',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w600,
              ),
            ),
            Text(
              'Kami mengumpulkan data yang diperlukan untuk keperluan identifikasi, keamanan, dan pelayanan, seperti nama, nomor telepon, nomor identitas (KTP), dan foto identitas.',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 14),
                height: 1.6,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            Text(
              '2. Penggunaan Data',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w600,
              ),
            ),
            Text(
              'Data Anda digunakan hanya untuk keperluan internal koperasi, termasuk verifikasi akun, pemrosesan transaksi, kepatuhan regulasi yang berlaku, dan peningkatan kualitas layanan kami.',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 14),
                height: 1.6,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            Text(
              '3. Keamanan Data',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w600,
              ),
            ),
            Text(
              'Kami menjaga keamanan data Anda menggunakan teknologi enkripsi '
              'dan kebijakan akses terbatas.',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 14),
                height: 1.6,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            Text(
              '4. Perubahan Kebijakan',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 16),
                fontWeight: FontWeight.w600,
              ),
            ),
            Text(
              'Kebijakan ini dapat diperbarui sewaktu-waktu sesuai dengan kebutuhan dan regulasi yang berlaku. Perubahan akan diumumkan melalui aplikasi ini. Kami merekomendasikan Anda untuk meninjau kebijakan ini secara berkala guna memahami perubahan terbaru.',
              style: GoogleFonts.poppins(
                fontSize: ResponsiveHelper.sp(context, 14),
                height: 1.6,
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 4.0)),
            Center(
              child: Text(
                '© 2026 Koperasi Gusti Artha Sejahtera. All Rights Reserved.',
                style: GoogleFonts.poppins(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey[600],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}