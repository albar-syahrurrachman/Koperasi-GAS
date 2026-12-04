// lib/page/tentang_koperasi.dart
// ignore_for_file: library_private_types_in_public_api

import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/page/orange_header.dart';

class TentangKoperasiPage extends StatelessWidget {
  const TentangKoperasiPage({super.key});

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
        title: "Tentang Aplikasi",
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
              // ── Tentang ──────────────────────────────────────────
              _SimpleCard(
                icon: Icons.account_balance_outlined,
                title: 'Koperasi Gusti Artha Sejahtera (GAS)',
                child: Text(
                  'Koperasi yang berfokus mendukung anggota dalam menabung dan mengelola keuangan secara teratur. Layanan kami meliputi tabungan, informasi saldo, serta penarikan dana sesuai ketentuan koperasi.',
                  style: GoogleFonts.inter(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    height: 1.6,
                    color: greyText,
                  ),
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // ── Visi ─────────────────────────────────────────────
              _SimpleCard(
                icon: Icons.visibility_outlined,
                title: 'Visi',
                child: Text(
                  'Menjadi koperasi yang tepercaya dalam mendukung kesejahteraan anggota melalui layanan keuangan yang aman, transparan, dan mudah digunakan.',
                  style: GoogleFonts.inter(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    height: 1.6,
                    color: greyText,
                  ),
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // ── Misi ─────────────────────────────────────────────
              _SimpleCard(
                icon: Icons.flag_outlined,
                title: 'Misi',
                child: Column(
                  children: [
                    _NumberedItem(
                      number: 1,
                      text: 'Memberikan layanan tabungan yang transparan dan mudah diakses oleh seluruh anggota.',
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
                    _NumberedItem(
                      number: 2,
                      text: 'Meningkatkan pemahaman literasi keuangan anggota secara berkelanjutan.',
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
                    _NumberedItem(
                      number: 3,
                      text: 'Mendukung program kesejahteraan anggota melalui pengelolaan dana yang sehat.',
                    ),
                  ],
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

              // ── Layanan ──────────────────────────────────────────
              _SimpleCard(
                icon: Icons.list_alt_outlined,
                title: 'Layanan Koperasi',
                child: Wrap(
                  spacing: ResponsiveHelper.wp(context, 2.1),
                  runSpacing: ResponsiveHelper.hp(context, 1.0),
                  children: const [
                    _LayananChip(label: 'Tabungan Aqiqah'),
                    _LayananChip(label: 'Tabungan Daerah'),
                    _LayananChip(label: 'Tabungan Investasi'),
                    _LayananChip(label: 'Tabungan Lebaran'),
                    _LayananChip(label: 'Tabungan Pelajar'),
                    _LayananChip(label: 'Tabungan Qurban'),
                    _LayananChip(label: 'Tabungan Sukarela'),
                    _LayananChip(label: 'Tabungan Umrah'),
                    _LayananChip(label: 'Dividen'),
                    _LayananChip(label: 'SHU'),
                  ],
                ),
              ),

              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

              // ── Footer ───────────────────────────────────────────
              Text(
                '© 2026 Koperasi Gusti Artha Sejahtera. All Rights Reserved.',
                style: GoogleFonts.inter(
                  fontSize: ResponsiveHelper.sp(context, 12),
                  color: greyText,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ── Simple Card ──────────────────────────────────────────────────────────────
class _SimpleCard extends StatelessWidget {
  final IconData icon;
  final String title;
  final Widget child;

  const _SimpleCard({
    required this.icon,
    required this.title,
    required this.child,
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
                  color: TentangKoperasiPage.lightOrange,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  icon,
                  color: TentangKoperasiPage.primaryOrange,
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
                    color: TentangKoperasiPage.darkText,
                  ),
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
          const Divider(
            color: TentangKoperasiPage.dividerColor,
            height: 1,
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
          child,
        ],
      ),
    );
  }
}

// ── Numbered Item ────────────────────────────────────────────────────────────
class _NumberedItem extends StatelessWidget {
  final int number;
  final String text;

  const _NumberedItem({required this.number, required this.text});

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: ResponsiveHelper.wp(context, 5.9),
          height: ResponsiveHelper.wp(context, 5.9),
          decoration: const BoxDecoration(
            color: TentangKoperasiPage.lightOrange,
            shape: BoxShape.circle,
          ),
          alignment: Alignment.center,
          child: Text(
            '$number',
            style: GoogleFonts.poppins(
              fontSize: ResponsiveHelper.sp(context, 11),
              fontWeight: FontWeight.w600,
              color: TentangKoperasiPage.primaryOrange,
            ),
          ),
        ),
        SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
        Expanded(
          child: Padding(
            padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 0.375)),
            child: Text(
              text,
              style: GoogleFonts.inter(
                fontSize: ResponsiveHelper.sp(context, 13),
                height: 1.5,
                color: TentangKoperasiPage.greyText,
              ),
            ),
          ),
        ),
      ],
    );
  }
}

// ── Layanan Chip ─────────────────────────────────────────────────────────────
class _LayananChip extends StatelessWidget {
  final String label;

  const _LayananChip({required this.label});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 3.2),
        vertical: ResponsiveHelper.hp(context, 0.75),
      ),
      decoration: BoxDecoration(
        color: TentangKoperasiPage.lightOrange,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: TentangKoperasiPage.primaryOrange.withOpacity(0.25),
        ),
      ),
      child: Text(
        label,
        style: GoogleFonts.inter(
          fontSize: ResponsiveHelper.sp(context, 12),
          fontWeight: FontWeight.w500,
          color: TentangKoperasiPage.primaryOrange,
        ),
      ),
    );
  }
}