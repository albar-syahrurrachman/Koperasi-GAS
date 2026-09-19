import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class SkGaspinjamPage extends StatelessWidget {
  const SkGaspinjamPage({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: const Color(0xFFFF4C00),
        elevation: 0,
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Colors.white),
          onPressed: () => Get.back(),
        ),
        title: Text(
          'Syarat & Ketentuan GAS Pinjam',
          style: GoogleFonts.roboto(
            fontWeight: FontWeight.w700,
            color: Colors.white,
            fontSize: ResponsiveHelper.sp(context, 16),
          ),
        ),
      ),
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
            _buildSection(
              context,
              '1. Ketentuan Umum',
              'GAS Pinjam adalah fitur layanan pinjaman yang disediakan oleh Koperasi Gusti Artha Sejahtera (Koperasi GAS) khusus untuk anggota terdaftar. Dengan menggunakan layanan ini, Anda menyatakan telah membaca, memahami, dan menyetujui seluruh syarat dan ketentuan yang berlaku.',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '2. Persyaratan Peminjam',
              '• Merupakan anggota aktif Koperasi GAS\n'
                  '• Berusia minimal 21 tahun atau telah menikah\n'
                  '• Memiliki KTP yang masih berlaku\n'
                  '• Memiliki nomor WhatsApp yang aktif\n'
                  '• Akun telah diverifikasi dan disetujui oleh admin koperasi\n'
                  '• Bersedia memberikan data pribadi yang benar dan akurat',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '3. Proses Pengajuan Pinjaman',
              '• Pengajuan pinjaman dilakukan melalui fitur GAS Pinjam di aplikasi Koperasi GAS\n'
                  '• Lengkapi formulir pengajuan dengan data yang benar\n'
                  '• Pengajuan akan diverifikasi dan diproses oleh admin koperasi\n'
                  '• Persetujuan pinjaman ditentukan berdasarkan kelayakan anggota\n'
                  '• Anggota akan mendapatkan notifikasi hasil pengajuan melalui aplikasi',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '4. Informasi Pembiayaan',
              '• Koperasi GAS tidak mengenakan bunga maupun biaya administrasi pada layanan GAS Pinjam\n'
                  '• Seluruh rincian pinjaman akan ditampilkan secara transparan sebelum Anda mengkonfirmasi pengajuan\n'
                  '• Pastikan Anda membaca dan memahami rincian pinjaman sebelum menyetujui',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '5. Tenor Pinjaman',
              '• Tenor pinjaman tersedia mulai dari 2 hingga 12 bulan\n'
                  '• Tenor dapat dipilih sesuai dengan kemampuan dan kebutuhan Anda\n'
                  '• Cicilan dibayarkan setiap bulan dengan jumlah yang telah disepakati',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '6. Pembayaran Cicilan',
              '• Pembayaran cicilan dilakukan melalui fitur setoran di aplikasi Koperasi GAS\n'
                  '• Pembayaran wajib dilakukan tepat waktu sesuai jadwal yang telah ditentukan\n'
                  '• Keterlambatan pembayaran dapat mempengaruhi status keanggotaan Anda\n'
                  '• Pelunasan lebih awal diperbolehkan tanpa dikenakan penalti tambahan',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '7. Keamanan Data',
              '• Data pribadi Anda dijaga dengan sistem keamanan yang terenkripsi\n'
                  '• Koperasi GAS tidak akan membagikan data Anda kepada pihak ketiga tanpa persetujuan Anda\n'
                  '• Anda bertanggung jawab atas kerahasiaan akun dan PIN aplikasi Anda\n'
                  '• Segera hubungi admin apabila Anda menduga ada aktivitas mencurigakan pada akun Anda',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '8. Hak dan Kewajiban Peminjam',
              'Hak Peminjam:\n'
                  '• Mendapatkan informasi lengkap dan transparan mengenai pinjaman\n'
                  '• Mengajukan pertanyaan atau keluhan kepada admin koperasi\n'
                  '• Melakukan pelunasan pinjaman lebih awal\n\n'
                  'Kewajiban Peminjam:\n'
                  '• Membayar cicilan tepat waktu sesuai jadwal\n'
                  '• Memberikan informasi yang benar dan jujur\n'
                  '• Menjaga keamanan akun dan data pribadi\n'
                  '• Mematuhi seluruh peraturan Koperasi GAS yang berlaku',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '9. Pembatalan Pinjaman',
              '• Pengajuan pinjaman dapat dibatalkan sebelum disetujui oleh admin koperasi\n'
                  '• Setelah pinjaman disetujui dan dicairkan, pembatalan tidak dapat dilakukan\n'
                  '• Untuk pembatalan, silakan hubungi admin koperasi melalui WhatsApp',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '10. Kebijakan Privasi',
              'Koperasi GAS berkomitmen untuk melindungi privasi seluruh anggota. Data yang Anda berikan hanya digunakan untuk keperluan layanan koperasi dan tidak akan disalahgunakan. Apabila Anda memiliki pertanyaan terkait privasi data, silakan hubungi admin koperasi.',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '11. Penghentian Layanan',
              'Koperasi GAS berhak menangguhkan atau menghentikan akses layanan GAS Pinjam apabila:\n'
                  '• Anggota melanggar syarat dan ketentuan yang berlaku\n'
                  '• Terdapat indikasi penipuan atau aktivitas yang merugikan koperasi\n'
                  '• Anggota memiliki tunggakan cicilan yang belum diselesaikan',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '12. Perubahan Syarat dan Ketentuan',
              'Koperasi GAS berhak mengubah syarat dan ketentuan layanan GAS Pinjam sewaktu-waktu. Setiap perubahan akan diberitahukan kepada anggota melalui notifikasi aplikasi. Penggunaan layanan setelah perubahan dianggap sebagai persetujuan terhadap ketentuan yang baru.',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '13. Penyelesaian Perselisihan',
              'Apabila terdapat perselisihan antara anggota dan Koperasi GAS, kedua belah pihak sepakat untuk menyelesaikannya secara musyawarah mufakat. Jika tidak tercapai kesepakatan, penyelesaian akan dilakukan sesuai dengan peraturan dan hukum yang berlaku di Indonesia.',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
            _buildSection(
              context,
              '14. Hubungi Kami',
              'Apabila Anda memiliki pertanyaan, kendala, atau keluhan mengenai layanan GAS Pinjam, silakan hubungi kami:\n\n'
                  'Email: gustiarthasejahtera@gmail.com\n'
                  'WhatsApp: +62 811-1056-9900\n'
                  'Jam Operasional: Setiap hari, 08.00 - 16.00 WIB',
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
            Center(
              child: Text(
                '© 2026 Koperasi Gusti Artha Sejahtera. Seluruh hak dilindungi.',
                style: GoogleFonts.roboto(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: Colors.grey,
                  fontStyle: FontStyle.italic,
                ),
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
          ],
        ),
      ),
    );
  }

  Widget _buildSection(BuildContext context, String title, String content) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 14),
            fontWeight: FontWeight.w700,
            color: const Color(0xFFFF4C00),
          ),
        ),
        SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
        Text(
          content,
          style: GoogleFonts.roboto(
            fontSize: ResponsiveHelper.sp(context, 13),
            color: Colors.black87,
            height: 1.6,
          ),
          textAlign: TextAlign.justify,
        ),
      ],
    );
  }
}
