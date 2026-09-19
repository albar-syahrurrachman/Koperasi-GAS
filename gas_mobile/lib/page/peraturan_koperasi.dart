// lib/page/peraturan_koperasi.dart
// ignore_for_file: library_private_types_in_public_api

import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/orange_header.dart';

class PeraturanKoperasiPage extends StatelessWidget {
  const PeraturanKoperasiPage({super.key});

  static const Color primaryOrange = Color(0xFFFF4D00);
  static const Color lightOrange = Color(0xFFFFF3EE);
  static const Color darkText = Color(0xFF1A1A2E);
  static const Color greyText = Color(0xFF6B7280);
  static const Color dividerColor = Color(0xFFEEEEEE);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF7F7F7),
      appBar: OrangeHeader(
        title: "Peraturan & Kebijakan",
        onBackPressed: () => Navigator.of(context).maybePop(),
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 2.5),
            ResponsiveHelper.wp(context, 4.3),
            ResponsiveHelper.hp(context, 5.0) +
                ResponsiveHelper.navigationBarHeight(context),
          ),
          child: Column(
            children: [
              _MinimalCard(
                icon: Icons.checklist_outlined,
                title: 'Syarat Menabung',
                items: const [
                  'Anggota wajib memiliki akun yang telah terverifikasi dan berstatus aktif.',
                  'Setoran diajukan melalui menu Mulai Menabung dengan memilih jenis tabungan dan nominal setoran.',
                  'Saldo tabungan akan diperbarui setelah pengajuan setoran disetujui admin.',
                ],
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              _MinimalCard(
                icon: Icons.account_balance_wallet_outlined,
                title: 'Aturan Penarikan',
                items: const [
                  'Penarikan dilakukan melalui menu Cairkan pada halaman Tabungan.',
                  'Setiap transaksi penarikan wajib melalui verifikasi PIN transaksi 6 digit.',
                  'Metode Penarikan Ke Saldo Bebas diproses instan, sedangkan Penarikan Tunai diproses setelah persetujuan admin.',
                ],
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),
              Container(
                width: double.infinity,
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.8)),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withOpacity(0.04),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          width: ResponsiveHelper.wp(context, 9.6),
                          height: ResponsiveHelper.hp(context, 4.5),
                          decoration: BoxDecoration(
                            color: lightOrange,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(
                            Icons.shield_outlined,
                            color: primaryOrange,
                            size: ResponsiveHelper.sp(context, 20),
                          ),
                        ),
                        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                        Text(
                          'Kebijakan Privasi',
                          style: GoogleFonts.poppins(
                            fontSize: ResponsiveHelper.sp(context, 15),
                            fontWeight: FontWeight.w600,
                            color: darkText,
                          ),
                        ),
                      ],
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
                    const Divider(color: dividerColor, height: 1),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
                    Text(
                      'Data anggota disimpan secara aman dan digunakan hanya untuk kebutuhan operasional koperasi. Data tidak dibagikan kepada pihak ketiga tanpa persetujuan anggota.',
                      style: GoogleFonts.inter(
                        fontSize: ResponsiveHelper.sp(context, 13),
                        height: 1.6,
                        color: greyText,
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(
                    Icons.info_outline,
                    size: ResponsiveHelper.sp(context, 13),
                    color: greyText,
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 1.3)),
                  Text(
                    'Ketentuan dapat berubah sesuai kebijakan koperasi.',
                    style: GoogleFonts.inter(
                      fontSize: ResponsiveHelper.sp(context, 12),
                      color: greyText,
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
}

class _MinimalCard extends StatelessWidget {
  final IconData icon;
  final String title;
  final List<String> items;

  const _MinimalCard({
    required this.icon,
    required this.title,
    required this.items,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.8)),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: ResponsiveHelper.wp(context, 9.6),
                height: ResponsiveHelper.hp(context, 4.5),
                decoration: BoxDecoration(
                  color: PeraturanKoperasiPage.lightOrange,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  icon,
                  color: PeraturanKoperasiPage.primaryOrange,
                  size: ResponsiveHelper.sp(context, 20),
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Expanded(
                child: Text(
                  title,
                  style: GoogleFonts.poppins(
                    fontSize: ResponsiveHelper.sp(context, 15),
                    fontWeight: FontWeight.w600,
                    color: PeraturanKoperasiPage.darkText,
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
          const Divider(color: PeraturanKoperasiPage.dividerColor, height: 1),
          SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
          ...items.asMap().entries.map((entry) {
            final index = entry.key + 1;
            final isLast = index == items.length;
            return Padding(
              padding: EdgeInsets.only(
                bottom: isLast ? 0 : ResponsiveHelper.hp(context, 1.5),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: ResponsiveHelper.wp(context, 5.9),
                    height: ResponsiveHelper.wp(context, 5.9),
                    decoration: const BoxDecoration(
                      color: PeraturanKoperasiPage.lightOrange,
                      shape: BoxShape.circle,
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      '$index',
                      style: GoogleFonts.poppins(
                        fontSize: ResponsiveHelper.sp(context, 11),
                        fontWeight: FontWeight.w600,
                        color: PeraturanKoperasiPage.primaryOrange,
                      ),
                    ),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Expanded(
                    child: Padding(
                      padding: EdgeInsets.only(
                        top: ResponsiveHelper.hp(context, 0.375),
                      ),
                      child: Text(
                        entry.value,
                        style: GoogleFonts.inter(
                          fontSize: ResponsiveHelper.sp(context, 13),
                          height: 1.5,
                          color: PeraturanKoperasiPage.greyText,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }
}