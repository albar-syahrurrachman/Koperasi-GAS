// ignore_for_file: library_private_types_in_public_api, unused_import

import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/login.dart';
import 'package:tabungan/page/bantuan.dart';
import 'package:tabungan/page/ubahpin.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:tabungan/page/updateprofile.dart';
import 'package:tabungan/page/gantipw.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/controller/theme_controller.dart';
import 'package:tabungan/utils/url_launcher_util.dart';

import 'package:tabungan/utils/custom_toast.dart';
import 'package:tabungan/helper/responsive_helper.dart';

class Profil extends StatefulWidget {
  const Profil({super.key});

  @override
  _ProfilState createState() => _ProfilState();
}

class _ProfilState extends State<Profil> {
  final CUser _cUser = Get.find<CUser>();
  bool _isLogoutPressed = false;

  @override
  void initState() {
    super.initState();
    getUser();
  }

  Future refreshData() async {
    await Future.delayed(const Duration(seconds: 2));
    getUser();
  }

  void getUser() async {
    User? user = await EventPref.getUser();
    if (user != null) {
      _cUser.setUser(user);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      body: SafeArea(
        child: Column(
          children: [
            Container(
              height: ResponsiveHelper.hp(context, 13.75),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [Color(0xFFFF4C00), Color(0xFFFF6B2C)],
                ),
              ),
              child: Stack(
                alignment: Alignment.center,
                children: [
                  Positioned(
                    left: ResponsiveHelper.wp(context, 2.1),
                    top: ResponsiveHelper.hp(context, 1.0),
                    child: IconButton(
                      icon: const Icon(Icons.arrow_back, color: Colors.white),
                      onPressed: () => Navigator.of(context).maybePop(),
                    ),
                  ),
                  Positioned(
                    top: ResponsiveHelper.hp(context, 2.0),
                    child: Text(
                      'Profil Pengguna',
                      style: GoogleFonts.roboto(
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                        fontSize: ResponsiveHelper.sp(context, 18),
                      ),
                    ),
                  ),
                ],
              ),
            ),

            Expanded(
              child: SingleChildScrollView(
                child: Column(
                  children: [
                    Padding(
                      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                      child: Container(
                        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                        decoration: BoxDecoration(
                          color: theme.cardColor,
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withOpacity(
                                isDark ? 0.45 : 0.1,
                              ),
                              blurRadius: 10,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            Builder(
                              builder: (context) {
                                final foto = _cUser.user.foto;
                                ImageProvider<Object> imageProvider;
                                if (foto != null && foto.isNotEmpty) {
                                  String url;
                                  if (foto.startsWith('http')) {
                                    url = foto;
                                  } else {
                                    url = 'https://koperasi.coglinetech.com/gas_storage/foto_profil/${_cUser.user.id}/$foto';
                                  }
                                  final ts = _cUser.user.fotoUpdatedAt ?? (DateTime.now().millisecondsSinceEpoch ~/ 1000);
                                  url = (url.contains('?') ? '$url&t=$ts' : '$url?t=$ts');
                                  imageProvider = NetworkImage(url);
                                } else {
                                  imageProvider = const AssetImage('assets/images/default_avatar.png');
                                }
                                return CircleAvatar(
                                  radius: ResponsiveHelper.wp(context, 10.7),
                                  backgroundImage: imageProvider,
                                  onBackgroundImageError: (_, __) {},
                                  child: (foto == null || foto.isEmpty)
                                      ? Icon(Icons.person, size: ResponsiveHelper.sp(context, 40), color: Colors.grey)
                                      : null,
                                );
                              },
                            ),
                            SizedBox(width: ResponsiveHelper.wp(context, 4.3)),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _cUser.user.nama ?? 'Azmi',
                                  style: GoogleFonts.roboto(
                                    fontSize: ResponsiveHelper.sp(context, 18),
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                SizedBox(height: ResponsiveHelper.hp(context, 0.5)),
                                Text(
                                  _cUser.user.no_hp ?? '089654334345',
                                  style: GoogleFonts.roboto(
                                    fontSize: ResponsiveHelper.sp(context, 14),
                                    color: theme.textTheme.bodyMedium?.color
                                            ?.withOpacity(0.85) ??
                                        Colors.grey[600],
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),

                    Padding(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                      child: Container(
                        padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
                        decoration: BoxDecoration(
                          color: theme.cardColor,
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withOpacity(
                                isDark ? 0.45 : 0.1,
                              ),
                              blurRadius: 10,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Column(
                          children: [
                            _infoRow(context, 'ID Pengguna', _cUser.user.id ?? '-----'),
                            _infoRow(context, 'Nomor HP', _cUser.user.no_hp ?? '-----'),
                            _infoRow(context, 'Alamat', _cUser.user.alamat ?? '-'),
                            _infoRow(context, 'No Ponsel', _cUser.user.no_hp ?? '089654334345'),
                          ],
                        ),
                      ),
                    ),

                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                    Padding(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                      child: Column(
                        children: [
                          _actionTile(Icons.settings, 'Pengaturan Akun', () {
                            Get.to(() => const PengaturanProfil());
                          }),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          _actionTile(Icons.dark_mode_outlined, 'Dark Mode', () {
                            Get.find<ThemeController>().toggleTheme();
                          }),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          _actionTile(Icons.help_outline, 'Bantuan', () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(builder: (_) => const BantuanPage()),
                            );
                          }),
                        ],
                      ),
                    ),

                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                    Padding(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          RichText(
                            text: TextSpan(
                              style: GoogleFonts.roboto(
                                fontSize: ResponsiveHelper.sp(context, 16),
                                fontWeight: FontWeight.bold,
                                color: theme.textTheme.bodyLarge?.color ?? Colors.black87,
                              ),
                              children: [
                                const TextSpan(text: 'Pesan kami dari '),
                                WidgetSpan(
                                  alignment: PlaceholderAlignment.middle,
                                  child: Padding(
                                    padding: EdgeInsets.only(left: ResponsiveHelper.wp(context, 1.1)),
                                    child: Image.asset('assets/logo.png', height: ResponsiveHelper.hp(context, 11.25), fit: BoxFit.contain),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          Text(
                            'Apa pun impianmu, kami siap membantu kamu menjadi ahli dalam mengelola keuangan dan tabungan. Yuk, #Nabung bersama GAS GAS GAS!',
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 14),
                              color: theme.textTheme.bodyMedium?.color?.withOpacity(0.85) ?? Colors.grey[700],
                            ),
                            textAlign: TextAlign.left,
                            softWrap: true,
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
                          ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFFFF5C00),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            onPressed: () async {
                              await URLLauncherUtil.openPlayStore(context, 'com.pastelindo.kopgas');
                            },
                            child: const Text('Beri kami nilai', style: TextStyle(color: Colors.white)),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 2.0)),
                          Text(
                            'Ikuti kami di:',
                            style: GoogleFonts.roboto(
                              fontSize: ResponsiveHelper.sp(context, 13),
                              color: theme.textTheme.bodySmall?.color?.withOpacity(0.85) ?? Colors.grey[700],
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.25)),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                            children: [
                              _socialIcon('assets/icons/facebook.png', 'https://www.facebook.com/gustiglobalgroup'),
                              _socialIcon('assets/icons/instagram.png', 'https://www.instagram.com/gustiglobalgroup'),
                              _socialIcon('assets/icons/twitter.png', 'https://x.com/gustiglobalgroup'),
                            ],
                          ),
                        ],
                      ),
                    ),

                    SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                    Padding(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 4.3)),
                      child: GestureDetector(
                        onTapDown: (_) => setState(() => _isLogoutPressed = true),
                        onTapCancel: () => setState(() => _isLogoutPressed = false),
                        onTapUp: (_) => setState(() => _isLogoutPressed = false),
                        onTap: () {
                          showDialog(
                            context: context,
                            builder: (BuildContext context) {
                              return AlertDialog(
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                                content: Text(
                                  "Apakah yakin ingin keluar?",
                                  style: TextStyle(
                                    fontSize: ResponsiveHelper.sp(context, 15),
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                actionsPadding: EdgeInsets.only(
                                  bottom: ResponsiveHelper.hp(context, 1.0),
                                  right: ResponsiveHelper.wp(context, 2.1),
                                ),
                                actions: [
                                  TextButton(
                                    onPressed: () => Navigator.of(context).pop(),
                                    child: const Text("Tidak", style: TextStyle(color: Colors.grey, fontWeight: FontWeight.w600)),
                                  ),
                                  ElevatedButton(
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: const Color(0xFFFF5C00),
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                    ),
                                    onPressed: () {
                                      Navigator.of(context).pop();
                                      EventPref.clear();
                                      Get.offAll(const LoginPage());
                                    },
                                    child: const Text("Ya", style: TextStyle(color: Colors.white, fontWeight: FontWeight.w600)),
                                  ),
                                ],
                              );
                            },
                          );
                        },
                        child: AnimatedScale(
                          duration: const Duration(milliseconds: 120),
                          curve: Curves.easeOut,
                          scale: _isLogoutPressed ? 0.95 : 1.0,
                          child: Container(
                            decoration: BoxDecoration(
                              color: const Color(0xFFFF5C00),
                              borderRadius: BorderRadius.circular(28),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withOpacity(0.25),
                                  blurRadius: 12,
                                  offset: const Offset(0, 6),
                                ),
                              ],
                            ),
                            child: Padding(
                              padding: EdgeInsets.symmetric(
                                vertical: ResponsiveHelper.hp(context, 1.75),
                              ),
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Text(
                                    'Keluar',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontWeight: FontWeight.w700,
                                      fontSize: ResponsiveHelper.sp(context, 16),
                                    ),
                                  ),
                                  SizedBox(width: ResponsiveHelper.wp(context, 2.1)),
                                  Icon(Icons.arrow_forward_rounded, color: Colors.white),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),

                    SizedBox(height: ResponsiveHelper.hp(context, 3.0)),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _infoRow(BuildContext context, String label, String value) {
    return Padding(
      padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 0.75)),
      child: Row(
        children: [
          Expanded(
            flex: 3,
            child: Text(
              label,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 12),
                color: Theme.of(context).textTheme.bodySmall?.color?.withOpacity(0.75) ?? Colors.grey[700],
              ),
            ),
          ),
          Expanded(
            flex: 5,
            child: Text(
              value,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 13),
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _actionTile(IconData icon, String title, VoidCallback onTap) {
    return Ink(
      child: Container(
        decoration: BoxDecoration(
          color: Theme.of(context).cardColor,
          borderRadius: BorderRadius.circular(12),
        ),
        child: ListTile(
          leading: Icon(icon, color: Theme.of(context).iconTheme.color),
          title: Text(
            title,
            style: GoogleFonts.roboto(
              fontSize: ResponsiveHelper.sp(context, 15),
              fontWeight: FontWeight.w600,
              color: Theme.of(context).textTheme.bodyLarge?.color,
            ),
          ),
          trailing: const Icon(Icons.navigate_next),
          onTap: onTap,
        ),
      ),
    );
  }

  Widget _socialIcon(String assetPath, String url) {
    return GestureDetector(
      onTap: () async {
        await URLLauncherUtil.openURL(context, url);
      },
      child: Container(
        width: ResponsiveHelper.wp(context, 14.9),
        height: ResponsiveHelper.hp(context, 7.0),
        decoration: BoxDecoration(
          color: Theme.of(context).cardColor,
          borderRadius: BorderRadius.circular(12),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(Theme.of(context).brightness == Brightness.dark ? 0.25 : 0.04),
              blurRadius: 6,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Center(
          child: Image.asset(
            assetPath,
            width: ResponsiveHelper.wp(context, 7.5),
            height: ResponsiveHelper.hp(context, 3.5),
            fit: BoxFit.contain,
            errorBuilder: (c, e, s) => const SizedBox.shrink(),
          ),
        ),
      ),
    );
  }
}

class PengaturanProfil extends StatelessWidget {
  const PengaturanProfil({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Theme.of(context).scaffoldBackgroundColor,
      appBar: OrangeHeader(title: "Pengaturan Akun"),
      body: Padding(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 2.0) +
              ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          children: [
            ListTile(
              leading: const Icon(Icons.lock_outline),
              title: const Text('Ubah PIN Transaksi'),
              onTap: () => Get.to(() => const UbahPinPage()),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            ListTile(
              leading: const Icon(Icons.password),
              title: const Text('Ganti Kata Sandi'),  // ✅ Password → Kata Sandi
              onTap: () => Get.to(() => GantiPwPage()),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            ListTile(
              leading: const Icon(Icons.edit),
              title: const Text('Edit Profil'),
              onTap: () async {
                await Get.to(() => EditProfilePage());
                try {
                  final user = await EventPref.getUser();
                  if (user != null && user.id != null) {
                    final fresh = await EventDB.getProfilLengkap(user.id!);
                    if (fresh != null) {
                      await EventPref.saveUser(fresh);
                      try { Get.find<CUser>().setUser(fresh); } catch (_) {}
                    }
                  }
                } catch (_) {}
              },
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            ListTile(
              leading: const Icon(Icons.delete_forever, color: Colors.red),
              title: const Text('Hapus Akun'),
              onTap: () {
                showDialog(
                  context: context,
                  builder: (BuildContext context) {
                    return AlertDialog(
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                      title: Text(
                        "Konfirmasi",
                        style: TextStyle(
                          fontWeight: FontWeight.bold,
                          fontSize: ResponsiveHelper.sp(context, 18),
                        ),
                      ),
                      content: Text(
                        "Apakah kamu yakin ingin menghapus akun ini?",
                        style: TextStyle(
                          fontSize: ResponsiveHelper.sp(context, 14),
                        ),
                      ),
                      actions: [
                        TextButton(
                          onPressed: () => Navigator.of(context).pop(),
                          child: const Text("Batal", style: TextStyle(color: Colors.grey)),
                        ),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFFFF5F0A),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                          onPressed: () async {
                            Navigator.of(context).pop();
                            final user = await EventPref.getUser();
                            if (user == null || user.id == null) {
                              CustomToast.error(context, 'User tidak ditemukan');
                              return;
                            }
                            Get.dialog(const Center(child: CircularProgressIndicator()), barrierDismissible: false);
                            final ok = await EventDB.deleteUser(user.id!);
                            if (Get.isDialogOpen ?? false) Get.back();
                            if (ok) {
                              await EventPref.clear();
                              Get.offAll(() => const LoginPage());
                            }
                          },
                          child: const Text("Hapus", style: TextStyle(color: Colors.white)),
                        ),
                      ],
                    );
                  },
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}