// ignore_for_file: library_private_types_in_public_api

import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/page/pengaturanakun.dart';
import 'package:tabungan/page/bantuan.dart';
import 'package:tabungan/login.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/utils/url_launcher_util.dart';
import 'package:intl/intl.dart';
import 'package:tabungan/helper/responsive_helper.dart';

// ─── Palet Warna ──────────────────────────────────────────────────────────────
const _orange    = Color(0xFFFF5C00);
const _orangeBg  = Color(0xFFFFF4EE);
const _textPri   = Color(0xFF1A1A1A);
const _textSec   = Color(0xFF6B7280);
const _textMuted = Color(0xFFADB5BD);
const _border    = Color(0xFFF0F0F0);
const _cardBg    = Color(0xFFFFFFFF);
const _pageBg    = Color(0xFFF6F7F9);
const _red       = Color(0xFFE53935);
const _redBg     = Color(0xFFFFF0F0);

TextStyle _ts(BuildContext context, double size, FontWeight w, Color c, {double? height, double? ls}) =>
    GoogleFonts.dmSans(
  fontSize: ResponsiveHelper.sp(context, size),
      fontWeight: w,
      color: c,
      height: height,
      letterSpacing: ls,
    );

// ─── Halaman Profil ────────────────────────────────────────────────────────────
class Profil extends StatefulWidget {
  const Profil({super.key});
  @override
  _ProfilState createState() => _ProfilState();
}

class _ProfilState extends State<Profil> with WidgetsBindingObserver {
  final CUser _cUser = Get.find<CUser>();
  bool _isRefreshingPhoto = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadUser();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _loadUser();
  }

  Future<void> _loadUser() async {
    final local = await EventPref.getUser();
    if (local == null || local.id == null) return;
    try {
      final db = await EventDB.getProfilLengkap(local.id!);
      if (db != null) {
        _cUser.setUser(db);
        try { await EventPref.saveUser(db); } catch (_) {}
      } else {
        _cUser.setUser(local);
      }
    } catch (_) {
      _cUser.setUser(local);
    }
  }

  // ── Helpers ──────────────────────────────────────────────────────────────────

  String _fmt(String? raw) {
    if (raw == null || raw.trim().isEmpty) return '—';
    try {
      return DateFormat('d MMMM yyyy', 'id').format(DateTime.parse(raw));
    } catch (_) {
      return raw;
    }
  }

  String _initials(String? nama) {
    if (nama == null || nama.trim().isEmpty) return '?';
    final p = nama.trim().split(RegExp(r'\s+'));
    return p.length >= 2
        ? '${p[0][0]}${p[1][0]}'.toUpperCase()
        : p[0][0].toUpperCase();
  }

  String? _alamat(String? v) =>
      (v == null || v.trim().isEmpty) ? null : v.trim();

  // ── Build ─────────────────────────────────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _pageBg,
      appBar: OrangeHeader(
        title: 'Profil',
        onBackPressed: () => Navigator.of(context).maybePop(),
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.5),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 4.5) + ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            _buildHeroCard(),
            SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
            _buildDataDiri(),
            SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
            _buildPengaturan(),
            SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
            _buildPromo(),
            SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
            _buildLogoutButton(),
          ],
        ),
      ),
    );
  }

  // ── Hero Card ─────────────────────────────────────────────────────────────────

  Widget _buildHeroCard() {
    return GetBuilder<CUser>(
      builder: (cUser) => _surface(
        child: Row(
          children: [
            _buildAvatar(cUser),
            SizedBox(width: ResponsiveHelper.wp(context, 3.7)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    cUser.user.nama ?? '—',
                    style: _ts(context, 16, FontWeight.w700, _textPri),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.375)),
                  Text(
                    cUser.user.no_hp ?? '—',
                    style: _ts(context, 13, FontWeight.w400, _textSec),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                  // Badge bergabung
                  Container(
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 2.1),
                      vertical: ResponsiveHelper.hp(context, 0.5),
                    ),
                    decoration: BoxDecoration(
                      color: _orangeBg,
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.calendar_today_rounded, size: ResponsiveHelper.sp(context, 11), color: _orange),
                        SizedBox(width: ResponsiveHelper.wp(context, 1.3)),
                        Flexible(
                          child: Text(
                            'Bergabung ${_fmt(cUser.user.created_at)}',
                            style: _ts(context, 11, FontWeight.w600, _orange),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildAvatar(CUser cUser) {
    final foto = cUser.user.foto;
    final hasPhoto = foto != null && foto.isNotEmpty;

    Widget photoWidget;
    if (hasPhoto) {
      final ts = cUser.user.fotoUpdatedAt ??
          (DateTime.now().millisecondsSinceEpoch ~/ 1000);
      final url = foto.contains('?') ? '$foto&t=$ts' : '$foto?t=$ts';
      photoWidget = Image.network(
        url,
        key: ValueKey(url),
        fit: BoxFit.cover,
        width: ResponsiveHelper.wp(context, 14.9),
        height: ResponsiveHelper.hp(context, 7.0),
        gaplessPlayback: true,
        headers: const {'Accept': 'image/*'},
        errorBuilder: (_, __, ___) {
          if (!_isRefreshingPhoto) {
            _isRefreshingPhoto = true;
            WidgetsBinding.instance.addPostFrameCallback((_) {
              _loadUser();
              Future.delayed(const Duration(seconds: 5), () {
                _isRefreshingPhoto = false;
              });
            });
          }
          return _initialsBox(cUser.user.nama);
        },
      );
    } else {
      photoWidget = _initialsBox(cUser.user.nama);
    }

    return SizedBox(
      width: ResponsiveHelper.wp(context, 14.9),
      height: ResponsiveHelper.hp(context, 7.0),
      child: Container(
        width: ResponsiveHelper.wp(context, 14.9),
        height: ResponsiveHelper.hp(context, 7.0),
        decoration: const BoxDecoration(
          shape: BoxShape.circle,
          color: _orangeBg,
        ),
        clipBehavior: Clip.antiAlias,
        child: photoWidget,
      ),
    );
  }

  Widget _initialsBox(String? nama) {
    return SizedBox(
      width: ResponsiveHelper.wp(context, 14.9),
      height: ResponsiveHelper.hp(context, 7.0),
      child: ColoredBox(
        color: _orangeBg,
        child: Center(
          child: SizedBox(
            width: ResponsiveHelper.wp(context, 14.9),
            child: Text(
              _initials(nama),
              textAlign: TextAlign.center,
              style: GoogleFonts.dmSans(
                fontSize: ResponsiveHelper.sp(context, 22),
                fontWeight: FontWeight.w800,
                color: _orange,
                height: 1,
                letterSpacing: 0,
              ),
            ),
          ),
        ),
      ),
    );
  }

  // ── Data Diri ─────────────────────────────────────────────────────────────────

  Widget _buildDataDiri() {
    return GetBuilder<CUser>(
      builder: (cUser) => _labeledSection(
        label: 'Data Diri',
        child: Column(
          children: [
            _infoRow('Tanggal Lahir', _fmt(cUser.user.tanggal_lahir)),
            _rowDivider(),
            _infoRow('Alamat', _alamat(cUser.user.alamat)),
            _rowDivider(),
            _infoRow('No. Ponsel', cUser.user.no_hp),
          ],
        ),
      ),
    );
  }

  // ── Pengaturan ────────────────────────────────────────────────────────────────

  Widget _buildPengaturan() {
    return _labeledSection(
      label: 'Pengaturan',
      child: Column(
        children: [
          _menuRow(
            icon: Icons.manage_accounts_outlined,
            iconColor: _orange,
            iconBg: _orangeBg,
            title: 'Pengaturan Akun',
            subtitle: 'Ubah data & keamanan akun',
            onTap: () => Get.to(() => const PengaturanProfil()),
          ),
          _rowDivider(),
          _menuRow(
            icon: Icons.help_outline_rounded,
            iconColor: const Color(0xFF3B82F6),
            iconBg: const Color(0xFFEFF6FF),
            title: 'Bantuan',
            subtitle: 'FAQ & hubungi tim kami',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => const BantuanPage()),
            ),
          ),
        ],
      ),
    );
  }

  // ── Promo ─────────────────────────────────────────────────────────────────────

  Widget _buildPromo() {
    return _surface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header logo + label
          Row(
            children: [
              Container(
                width: ResponsiveHelper.wp(context, 9.6),
                height: ResponsiveHelper.hp(context, 4.5),
                decoration: BoxDecoration(
                  color: _orangeBg,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFFFD5BB), width: 1),
                ),
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 1.3)),
                child: Image.asset(
                  'assets/logo.png',
                  fit: BoxFit.contain,
                  errorBuilder: (_, __, ___) => Center(
                    child: Text(
                      'G',
                      style: TextStyle(
                        fontSize: ResponsiveHelper.sp(context, 16),
                        fontWeight: FontWeight.w800,
                        color: _orange,
                      ),
                    ),
                  ),
                ),
              ),
              SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Pesan dari', style: _ts(context, 11, FontWeight.w400, _textMuted)),
                  Text('Koperasi GAS', style: _ts(context, 12, FontWeight.w700, _orange)),
                ],
              ),
            ],
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

          // Teks promo
          RichText(
            text: TextSpan(
              style: _ts(context, 13, FontWeight.w400, _textSec, height: 1.65),
              children: [
                const TextSpan(text: 'Apa pun impianmu, '),
                TextSpan(text: 'Koperasi GAS', style: _ts(context, 13, FontWeight.w700, _textPri)),
                const TextSpan(
                  text: ' siap membantu kamu mengelola keuangan dan tabungan'
                      ' dengan lebih cerdas. Yuk, ',
                ),
                TextSpan(
                    text: '#NabungBersamaKoperasiGAS',
                    style: _ts(context, 13, FontWeight.w700, _orange)),
                const TextSpan(text: '!'),
              ],
            ),
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 1.75)),

          // Tombol penilaian
          SizedBox(
            height: ResponsiveHelper.hp(context, 4.75),
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: _orange,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10)),
                padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3.7)),
              ),
              onPressed: () => URLLauncherUtil.openPlayStore(
                  context, 'com.pastelindo.kopgas'),
              icon: Icon(Icons.star_rounded, size: ResponsiveHelper.sp(context, 15)),
              label: Text('Beri Penilaian',
                  style: _ts(context, 13, FontWeight.w600, Colors.white)),
            ),
          ),

          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
          const Divider(height: 1, color: _border),
          SizedBox(height: ResponsiveHelper.hp(context, 1.5)),

          // Sosial
          Row(
            children: [
              Text('Ikuti kami:', style: _ts(context, 12, FontWeight.w500, _textMuted)),
              SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
              _socialBtn('assets/icons/facebook.png',
                  'https://www.facebook.com/share/1BctZBEpgc/'),
              SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
              _socialBtn(
                  'assets/icons/instagram.png',
                  'https://www.instagram.com/simtekofficial'
                      '?igsh=MTgxNHhzbjR0Z2ptcA=='),
              SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
              _socialBtn('assets/icons/linkedin.png',
                  'https://www.linkedin.com/company/simtekin/'),
            ],
          ),
        ],
      ),
    );
  }

  // ── Tombol Keluar ─────────────────────────────────────────────────────────────

  Widget _buildLogoutButton() {
    return OutlinedButton.icon(
      style: OutlinedButton.styleFrom(
        foregroundColor: _red,
        backgroundColor: _redBg,
        side: const BorderSide(color: Color(0xFFFFCDD2), width: 1.5),
        minimumSize: const Size.fromHeight(52),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
      onPressed: _showLogoutDialog,
      icon: Icon(Icons.logout_rounded, size: ResponsiveHelper.sp(context, 18)),
      label: Text('Keluar', style: _ts(context, 15, FontWeight.w700, _red)),
    );
  }

  // ── Dialog Logout ─────────────────────────────────────────────────────────────

  void _showLogoutDialog() {
    showDialog(
      context: context,
      barrierDismissible: true,
      builder: (_) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        child: Padding(
          padding: EdgeInsets.all(ResponsiveHelper.wp(context, 6.4)),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: ResponsiveHelper.wp(context, 13.9),
                height: ResponsiveHelper.hp(context, 6.5),
                decoration: BoxDecoration(
                  color: _redBg,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Icon(Icons.logout_rounded, color: _red, size: ResponsiveHelper.sp(context, 24)),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
              Text('Keluar dari Aplikasi?', style: _ts(context, 16, FontWeight.w700, _textPri)),
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
              Text(
                'Tindakan ini akan mengakhiri sesi kamu. Untuk mengakses kembali, kamu perlu masuk ulang.',
                textAlign: TextAlign.center,
                style: _ts(context, 13, FontWeight.w400, _textSec, height: 1.5),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.75)),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => Navigator.pop(context),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: _textSec,
                        side: const BorderSide(color: Color(0xFFE0E0E0)),
                        padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.375)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10)),
                      ),
                      child: Text('Batal', style: _ts(context, 14, FontWeight.w600, _textSec)),
                    ),
                  ),
                  SizedBox(width: ResponsiveHelper.wp(context, 2.7)),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: () {
                        EventPref.clear();
                        Get.offAll(() => LoginPage());
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: _red,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 1.375)),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10)),
                      ),
                      child: Text('Keluar',
                          style: _ts(context, 14, FontWeight.w600, Colors.white)),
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

  // ── Helper Widgets ────────────────────────────────────────────────────────────

  /// Card putih dengan shadow sangat halus
  Widget _surface({required Widget child, EdgeInsets? padding}) {
    return Container(
      width: double.infinity,
      padding: padding ?? EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: _cardBg,
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [
          BoxShadow(
            color: Color(0x09000000),
            blurRadius: 8,
            spreadRadius: 0,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: child,
    );
  }

  /// Section dengan label kecil di atas
  Widget _labeledSection({required String label, required Widget child}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: EdgeInsets.only(
            left: ResponsiveHelper.wp(context, 1.1),
            bottom: ResponsiveHelper.hp(context, 1.0),
          ),
          child: Text(
            label.toUpperCase(),
            style: _ts(context, 10, FontWeight.w700, _textMuted, ls: 0.8),
          ),
        ),
        _surface(padding: EdgeInsets.zero, child: child),
      ],
    );
  }

  Widget _rowDivider() => const Divider(
        height: 1,
        thickness: 1,
        color: _border,
        indent: 16,
        endIndent: 16,
      );

  Widget _infoRow(String label, String? value) {
    final empty = value == null || value.trim().isEmpty || value == '—';
    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: ResponsiveHelper.wp(context, 4.3),
        vertical: ResponsiveHelper.hp(context, 1.625),
      ),
      child: Row(
        children: [
          Expanded(
            flex: 4,
            child: Text(label, style: _ts(context, 13, FontWeight.w500, _textSec)),
          ),
          Expanded(
            flex: 6,
            child: Text(
              empty ? 'Belum diisi' : value!,
              textAlign: TextAlign.right,
              style: empty
                  ? _ts(context, 13, FontWeight.w400, _textMuted)
                      .copyWith(fontStyle: FontStyle.italic)
                  : _ts(context, 13, FontWeight.w600, _textPri),
            ),
          ),
        ],
      ),
    );
  }

  Widget _menuRow({
    required IconData icon,
    required Color iconColor,
    required Color iconBg,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Padding(
        padding: EdgeInsets.symmetric(
          horizontal: ResponsiveHelper.wp(context, 4.3),
          vertical: ResponsiveHelper.hp(context, 1.5),
        ),
        child: Row(
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 9.6),
              height: ResponsiveHelper.hp(context, 4.5),
              decoration: BoxDecoration(
                  color: iconBg, borderRadius: BorderRadius.circular(10)),
              child: Icon(icon, color: iconColor, size: ResponsiveHelper.sp(context, 19)),
            ),
            SizedBox(width: ResponsiveHelper.wp(context, 3.2)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: _ts(context, 14, FontWeight.w600, _textPri)),
                  SizedBox(height: ResponsiveHelper.hp(context, 0.125)),
                  Text(subtitle, style: _ts(context, 11.5, FontWeight.w400, _textMuted)),
                ],
              ),
            ),
            Icon(Icons.chevron_right_rounded, color: _textMuted, size: ResponsiveHelper.sp(context, 20)),
          ],
        ),
      ),
    );
  }

  Widget _socialBtn(String asset, String url) {
    return GestureDetector(
      onTap: () => URLLauncherUtil.openURL(context, url),
      child: Container(
        width: ResponsiveHelper.wp(context, 9.1),
        height: ResponsiveHelper.hp(context, 4.25),
        decoration: BoxDecoration(
          color: _pageBg,
          borderRadius: BorderRadius.circular(9),
          border: Border.all(color: _border, width: 1),
        ),
        child: Center(
          child: Image.asset(
            asset,
            width: ResponsiveHelper.wp(context, 5.1),
            height: ResponsiveHelper.hp(context, 2.375),
            fit: BoxFit.contain,
            errorBuilder: (_, __, ___) => const SizedBox.shrink(),
          ),
        ),
      ),
    );
  }
}