// ignore_for_file: library_private_types_in_public_api

import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:cached_network_image/cached_network_image.dart';

import 'package:tabungan/config/api.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/page/daftar/register1.dart';
import 'package:tabungan/page/aktivasi/aktivasiakun.dart';
import 'package:tabungan/page/forgot_password_page.dart';
import 'package:tabungan/controller/forgot_password_controller.dart';
import 'package:tabungan/page/privacy_policy_page.dart';
import 'package:tabungan/page/dashboard.dart';
import 'package:tabungan/page/wajib_ganti_password.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/helper/app_version_helper.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  _LoginPageState createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage>
    with SingleTickerProviderStateMixin {
  final Color primaryOrange = const Color(0xFFFF4D00);
  final Color whiteColor = const Color(0xFFFFFFFF);

  final TextEditingController _controllerNohp = TextEditingController();
  final TextEditingController _controllerPass = TextEditingController();
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();

  bool _isHidePassword = true;
  final CUser _cUser = Get.put(CUser());
  bool _isLoading = false;

  late AnimationController _animController;
  late Animation<double> _fadeAnimation;

  @override
  void initState() {
    super.initState();
    getUser();

    _animController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 800),
    );
    _fadeAnimation = CurvedAnimation(
      parent: _animController,
      curve: Curves.easeIn,
    );
    _animController.forward();
  }

  @override
  void dispose() {
    _animController.dispose();
    super.dispose();
  }

  void getUser() async {
    User? user = await EventPref.getUser();
    if (user != null) {
      _cUser.setUser(user);
      _controllerNohp.text = user.no_hp ?? '';
    }
  }

  void _togglePasswordVisibility() {
    setState(() {
      _isHidePassword = !_isHidePassword;
    });
  }

  String _normalizeSuspendedMessage(String message, String? status) {
    final lowerMessage = message.toLowerCase();
    if (status == 'suspended' ||
        lowerMessage.contains('ditangguhkan') ||
        lowerMessage.contains('tertangguhkan') ||
        lowerMessage.contains('suspend')) {
      return 'Akun Anda sedang ditangguhkan, Untuk Informasi lebih lanjut, silahkan hubungi admin koperasi';
    }
    return message;
  }

  Future<void> _updateFCMTokenToBackend() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final messaging = FirebaseMessaging.instance;
      String? token = await messaging.getToken();
      token ??= prefs.getString('pending_fcm_token');

      if (token == null || token.isEmpty) {
        debugPrint('FCM: Token kosong, skip register');
        return;
      }

      final apiToken =
          await EventPref.getToken() ?? prefs.getString('auth_token');
      if (apiToken == null || apiToken.isEmpty) {
        debugPrint('FCM: API token tidak ditemukan, skip register');
        return;
      }

      final deviceId = token.length > 20
          ? token.substring(token.length - 20)
          : token;

      final response = await http
          .post(
            Uri.parse('${Api.baseUrl}/device/register_token.php'),
            headers: {
              'Authorization': 'Bearer $apiToken',
              'Content-Type': 'application/json',
            },
            body: jsonEncode({
              'fcm_token': token,
              'device_type': Platform.isIOS ? 'ios' : 'android',
              'device_id': deviceId,
            }),
          )
          .timeout(const Duration(seconds: 10));

      if (response.statusCode == 200) {
        await prefs.remove('pending_fcm_token');
        debugPrint('FCM: Token berhasil didaftarkan ke backend');
      } else {
        debugPrint(
          'FCM: Gagal daftarkan token, status: ${response.statusCode}',
        );
      }
    } catch (e) {
      debugPrint('FCM: Error register token: $e');
    }
  }

  // Dialog khusus ketika akun ditolak
  void _showRejectedDialog(String reason, Map<String, dynamic>? userData) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        title: Row(
          children: [
            const Icon(Icons.cancel, color: Colors.red),
            SizedBox(width: ResponsiveHelper.wp(context, 2.0)),
            Text(
              'Akun Ditolak',
              style: GoogleFonts.kanit(
                fontWeight: FontWeight.bold,
                color: Colors.red,
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Pengajuan aktivasi akun Anda ditolak oleh admin.',
              style: GoogleFonts.kanit(
                fontSize: ResponsiveHelper.sp(context, 14),
              ),
            ),
            if (reason.isNotEmpty) ...[
              SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
              Container(
                padding: EdgeInsets.all(ResponsiveHelper.wp(context, 2.1)),
                decoration: BoxDecoration(
                  color: Colors.red.shade50,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: Colors.red.shade200),
                ),
                child: Text(
                  'Alasan: $reason',
                  style: GoogleFonts.kanit(
                    fontSize: ResponsiveHelper.sp(context, 13),
                    color: Colors.red.shade800,
                  ),
                ),
              ),
            ],
            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),
            Text(
              'Silakan perbaiki data Anda dan ajukan kembali.',
              style: GoogleFonts.kanit(
                fontSize: ResponsiveHelper.sp(context, 13),
                color: Colors.grey.shade600,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text('Nanti', style: GoogleFonts.kanit(color: Colors.grey)),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.pop(ctx);
              Get.to(
                () => Register1Page(prefillData: userData, isResubmit: true),
              );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryOrange,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
            child: Text(
              'Perbaiki Data',
              style: GoogleFonts.kanit(color: Colors.white),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _handleLogin() async {
    if (!_formKey.currentState!.validate()) return;

    FocusScope.of(context).unfocus();
    setState(() => _isLoading = true);

    final inputHp = _controllerNohp.text.trim();
    final inputPass = _controllerPass.text.trim();

    final loginResult = await EventDB.login(
      inputHp,
      inputPass,
      showSuccessToast: false,
      ctx: context,
    );

    if (!mounted) return;

    setState(() => _isLoading = false);

    if (loginResult != null && loginResult['error'] == true) {
      final rawMessage = loginResult['message']?.toString() ?? 'Login gagal';
      final notifType = loginResult['notif_type']?.toString();
      final status = loginResult['status']?.toString();
      final message = _normalizeSuspendedMessage(rawMessage, status);

      // Kalau akun ditolak, tampilkan dialog khusus dengan tombol perbaiki data
      if (status == 'rejected') {
        final userData = loginResult['user_data'] as Map<String, dynamic>?;
        final reason = loginResult['rejection_reason']?.toString() ?? '';
        _showRejectedDialog(reason, userData);
        return;
      }

      if (notifType == 'warning') {
        NotificationHelper.showWarning(message);
      } else {
        NotificationHelper.showError(message);
      }
      return;
    }

    if (loginResult != null && loginResult['user'] != null) {
      final user = loginResult['user'] as User;
      _cUser.setUser(user);

      await _updateFCMTokenToBackend();

      final needsPin = loginResult['needs_set_pin'] == true;
      final nextPage = (loginResult['next_page'] ?? 'dashboard')
          .toString()
          .toLowerCase()
          .trim();
      final forcePasswordChange = loginResult['force_password_change'] == true;

      if (forcePasswordChange) {
        Get.offAll(
          () => WajibGantiPasswordPage(
            userId: user.id ?? '',
            currentPassword: inputPass,
            nextPage: nextPage,
            needsSetPin: needsPin,
          ),
        );
        return;
      } else if (needsPin) {
        NotificationHelper.showSuccess(
          'Login berhasil. Silakan atur PIN transaksi untuk keamanan akun Anda.',
        );
        Get.offAllNamed('/setpin');
        return;
      } else if (nextPage == 'simpanan_pokok') {
        NotificationHelper.showSuccess(
          'Login berhasil. Silakan selesaikan Simpanan Pokok Anda.',
        );
        Get.offAllNamed('/simpanan_pokok');
        return;
      } else {
        NotificationHelper.showSuccess(
          'Login berhasil. Selamat datang kembali.',
        );
        // Preload banner images
        try {
          final bannerResponse = await http.get(
            Uri.parse('${Api.baseUrl}/get_banners.php'),
          );
          if (bannerResponse.statusCode == 200) {
            final List banners = json.decode(bannerResponse.body)['data'] ?? [];
            for (var banner in banners) {
              final imageUrl = banner['image_url']?.toString() ?? '';
              if (imageUrl.isNotEmpty) {
                CachedNetworkImageProvider(
                  imageUrl,
                ).resolve(const ImageConfiguration());
              }
            }
          }
        } catch (_) {}
        Get.offAll(() => const Dashboard());
        return;
      }
    } else {
      NotificationHelper.showError(
        'Login gagal. Nomor ponsel mungkin belum terdaftar atau password salah.',
      );
    }
  }

  void _showKebijakan() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const PrivacyPolicyPage()),
    );
  }

  void _openWhatsAppAdmin() async {
    final adminPhoneNumber = '6281110569900';
    final message =
        'Halo Admin Koperasi GAS, saya memerlukan bantuan terkait akun atau penggunaan aplikasi. Mohon bantuannya. Terima kasih.';
    final schemeUrl =
        'whatsapp://send?phone=$adminPhoneNumber&text=${Uri.encodeComponent(message)}';
    final webUrl =
        'https://wa.me/$adminPhoneNumber?text=${Uri.encodeComponent(message)}';
    try {
      var uri = Uri.parse(schemeUrl);
      bool launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched) {
        uri = Uri.parse(webUrl);
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      }
    } catch (e) {
      // Silent catch
    }
  }

  // Update event_db.dart agar pass status dan user_data dari response rejected
  // (sudah di-handle di _handleLogin di atas)

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      resizeToAvoidBottomInset: false,
      backgroundColor: whiteColor,
      body: SafeArea(
        top: true,
        bottom: true,
        child: FadeTransition(
          opacity: _fadeAnimation,
          child: Stack(
            children: [
              Column(
                mainAxisSize: MainAxisSize.max,
                children: [
                  Expanded(
                    child: SingleChildScrollView(
                      padding: EdgeInsets.only(
                        bottom:
                            ResponsiveHelper.hp(context, 2.0) +
                            MediaQuery.of(context).viewInsets.bottom,
                      ),
                      child: ConstrainedBox(
                        constraints: BoxConstraints(
                          minHeight:
                              MediaQuery.of(context).size.height -
                              ResponsiveHelper.hp(context, 11),
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Padding(
                              padding: EdgeInsets.only(
                                top: ResponsiveHelper.hp(context, 2.0),
                                bottom: ResponsiveHelper.hp(context, 1.5),
                              ),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Image.asset(
                                    'assets/logo.png',
                                    width: ResponsiveHelper.wp(context, 53.3),
                                  ),
                                  SizedBox(
                                    height: ResponsiveHelper.hp(context, 1.5),
                                  ),

                                  SizedBox(
                                    height: ResponsiveHelper.hp(context, 1.0),
                                  ),

                                  Padding(
                                    padding: EdgeInsets.symmetric(
                                      horizontal: ResponsiveHelper.wp(
                                        context,
                                        5.3,
                                      ),
                                    ),
                                    child: Container(
                                      padding: EdgeInsets.all(
                                        ResponsiveHelper.wp(context, 5.9),
                                      ),
                                      decoration: BoxDecoration(
                                        color: whiteColor,
                                        borderRadius: BorderRadius.circular(
                                          ResponsiveHelper.wp(context, 3.7),
                                        ),
                                        boxShadow: [
                                          BoxShadow(
                                            color: Colors.black.withAlpha(31),
                                            blurRadius: ResponsiveHelper.wp(
                                              context,
                                              2.7,
                                            ),
                                            offset: Offset(
                                              0,
                                              ResponsiveHelper.hp(context, 0.5),
                                            ),
                                          ),
                                        ],
                                      ),
                                      child: Form(
                                        key: _formKey,
                                        child: Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Text(
                                              'Masuk',
                                              style: GoogleFonts.kanit(
                                                fontSize: ResponsiveHelper.sp(
                                                  context,
                                                  22,
                                                ),
                                                fontWeight: FontWeight.bold,
                                                color: primaryOrange,
                                              ),
                                            ),
                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                2.5,
                                              ),
                                            ),

                                            TextFormField(
                                              controller: _controllerNohp,
                                              keyboardType: TextInputType.phone,
                                              inputFormatters: [
                                                FilteringTextInputFormatter
                                                    .digitsOnly,
                                              ],
                                              validator: (value) {
                                                final v = value?.trim() ?? '';
                                                if (v.isEmpty) {
                                                  return 'Nomor Ponsel wajib diisi';
                                                }
                                                if (!RegExp(
                                                  r'^\d+$',
                                                ).hasMatch(v)) {
                                                  return 'Nomor Ponsel hanya boleh angka';
                                                }
                                                return null;
                                              },
                                              decoration: InputDecoration(
                                                labelText: 'Nomor Ponsel',
                                                hintText:
                                                    'Masukkan Nomor Ponsel',
                                                labelStyle: TextStyle(
                                                  color: primaryOrange,
                                                ),
                                                focusedBorder:
                                                    OutlineInputBorder(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              2.7,
                                                            ),
                                                          ),
                                                      borderSide: BorderSide(
                                                        color: primaryOrange,
                                                      ),
                                                    ),
                                                enabledBorder:
                                                    OutlineInputBorder(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              2.7,
                                                            ),
                                                          ),
                                                      borderSide: BorderSide(
                                                        color: primaryOrange,
                                                      ),
                                                    ),
                                                prefixIcon: Icon(
                                                  Icons.phone_android,
                                                  color: primaryOrange,
                                                ),
                                              ),
                                            ),
                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                2.5,
                                              ),
                                            ),

                                            TextFormField(
                                              controller: _controllerPass,
                                              validator: (value) => value == ''
                                                  ? 'Kata Sandi wajib diisi'
                                                  : null,
                                              obscureText: _isHidePassword,
                                              decoration: InputDecoration(
                                                labelText: 'Kata Sandi',
                                                hintText: 'Masukkan Kata Sandi',
                                                labelStyle: TextStyle(
                                                  color: primaryOrange,
                                                ),
                                                focusedBorder:
                                                    OutlineInputBorder(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              2.7,
                                                            ),
                                                          ),
                                                      borderSide: BorderSide(
                                                        color: primaryOrange,
                                                      ),
                                                    ),
                                                enabledBorder:
                                                    OutlineInputBorder(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              2.7,
                                                            ),
                                                          ),
                                                      borderSide: BorderSide(
                                                        color: primaryOrange,
                                                      ),
                                                    ),
                                                suffixIcon: GestureDetector(
                                                  onTap:
                                                      _togglePasswordVisibility,
                                                  child: Icon(
                                                    _isHidePassword
                                                        ? Icons.visibility_off
                                                        : Icons.visibility,
                                                    color: primaryOrange,
                                                  ),
                                                ),
                                                prefixIcon: Icon(
                                                  Icons.lock_outline,
                                                  color: primaryOrange,
                                                ),
                                              ),
                                            ),

                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                1.0,
                                              ),
                                            ),
                                            Align(
                                              alignment: Alignment.centerRight,
                                              child: GestureDetector(
                                                onTap: () {
                                                  Get.lazyPut(
                                                    () =>
                                                        ForgotPasswordController(),
                                                  );
                                                  Get.to(
                                                    () =>
                                                        const ForgotPasswordPage(),
                                                  );
                                                },
                                                child: Text(
                                                  'Lupa Kata Sandi?',
                                                  style: GoogleFonts.kanit(
                                                    color: primaryOrange,
                                                    fontSize:
                                                        ResponsiveHelper.sp(
                                                          context,
                                                          11,
                                                        ),
                                                    fontWeight: FontWeight.w600,
                                                    decoration: TextDecoration
                                                        .underline,
                                                  ),
                                                ),
                                              ),
                                            ),
                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                2.25,
                                              ),
                                            ),

                                            SizedBox(
                                              width: double.infinity,
                                              child: ElevatedButton(
                                                onPressed: _isLoading
                                                    ? null
                                                    : _handleLogin,
                                                style: ElevatedButton.styleFrom(
                                                  backgroundColor:
                                                      primaryOrange,
                                                  padding: EdgeInsets.symmetric(
                                                    vertical:
                                                        ResponsiveHelper.hp(
                                                          context,
                                                          1.75,
                                                        ),
                                                  ),
                                                  shape: RoundedRectangleBorder(
                                                    borderRadius:
                                                        BorderRadius.circular(
                                                          ResponsiveHelper.wp(
                                                            context,
                                                            2.7,
                                                          ),
                                                        ),
                                                  ),
                                                ),
                                                child: Text(
                                                  'MASUK',
                                                  style: GoogleFonts.kanit(
                                                    color: whiteColor,
                                                    fontSize:
                                                        ResponsiveHelper.sp(
                                                          context,
                                                          14,
                                                        ),
                                                    fontWeight: FontWeight.bold,
                                                  ),
                                                ),
                                              ),
                                            ),

                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                2.25,
                                              ),
                                            ),
                                            Divider(
                                              color: primaryOrange.withAlpha(
                                                102,
                                              ),
                                              height: ResponsiveHelper.hp(
                                                context,
                                                0.5,
                                              ),
                                              thickness: ResponsiveHelper.wp(
                                                context,
                                                0.3,
                                              ),
                                            ),
                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                1.25,
                                              ),
                                            ),

                                            GestureDetector(
                                              onTap: _showKebijakan,
                                              child: Text(
                                                'Kebijakan Privasi',
                                                style: GoogleFonts.kanit(
                                                  color: primaryOrange,
                                                  fontSize: ResponsiveHelper.sp(
                                                    context,
                                                    11,
                                                  ),
                                                  decoration:
                                                      TextDecoration.underline,
                                                ),
                                              ),
                                            ),
                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                1.5,
                                              ),
                                            ),

                                            Row(
                                              mainAxisAlignment:
                                                  MainAxisAlignment.center,
                                              children: [
                                                GestureDetector(
                                                  onTap: () => Get.to(
                                                    () => const Register1Page(),
                                                  ),
                                                  child: Row(
                                                    children: [
                                                      Icon(
                                                        Icons.person_add,
                                                        color: primaryOrange,
                                                        size:
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              5.9,
                                                            ),
                                                      ),
                                                      SizedBox(
                                                        width:
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              1.6,
                                                            ),
                                                      ),
                                                      Text(
                                                        'Daftar',
                                                        style: GoogleFonts.kanit(
                                                          color: primaryOrange,
                                                          fontSize:
                                                              ResponsiveHelper.sp(
                                                                context,
                                                                12,
                                                              ),
                                                          fontWeight:
                                                              FontWeight.w600,
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                                Container(
                                                  width: ResponsiveHelper.wp(
                                                    context,
                                                    0.3,
                                                  ),
                                                  height: ResponsiveHelper.wp(
                                                    context,
                                                    5.9,
                                                  ),
                                                  margin: EdgeInsets.symmetric(
                                                    horizontal:
                                                        ResponsiveHelper.wp(
                                                          context,
                                                          4.3,
                                                        ),
                                                  ),
                                                  color: primaryOrange
                                                      .withAlpha(179),
                                                ),
                                                GestureDetector(
                                                  onTap: () => Get.to(
                                                    () =>
                                                        const AktivasiAkunPage(),
                                                  ),
                                                  child: Row(
                                                    children: [
                                                      Icon(
                                                        Icons.verified_user,
                                                        color: primaryOrange,
                                                        size:
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              5.9,
                                                            ),
                                                      ),
                                                      SizedBox(
                                                        width:
                                                            ResponsiveHelper.wp(
                                                              context,
                                                              1.3,
                                                            ),
                                                      ),
                                                      Text(
                                                        'Aktivasi',
                                                        style: GoogleFonts.kanit(
                                                          color: primaryOrange,
                                                          fontSize:
                                                              ResponsiveHelper.sp(
                                                                context,
                                                                12,
                                                              ),
                                                          fontWeight:
                                                              FontWeight.w600,
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                              ],
                                            ),

                                            SizedBox(
                                              height: ResponsiveHelper.hp(
                                                context,
                                                1.25,
                                              ),
                                            ),

                                            FutureBuilder<String>(
                                              future:
                                                  AppVersionHelper.getLabel(),
                                              builder: (context, snapshot) =>
                                                  Text(
                                                    snapshot.data ?? '',
                                                    style: GoogleFonts.kanit(
                                                      fontSize:
                                                          ResponsiveHelper.sp(
                                                            context,
                                                            11,
                                                          ),
                                                      color: primaryOrange,
                                                    ),
                                                  ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  ),
                                ],                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  Container(
                    height: ResponsiveHelper.hp(context, 8.75),
                    width: double.infinity,
                    decoration: BoxDecoration(
                      color: const Color(0xFFFF5F0A),
                      borderRadius: BorderRadius.only(
                        topLeft: Radius.circular(
                          ResponsiveHelper.wp(context, 80.0),
                        ),
                        topRight: Radius.circular(
                          ResponsiveHelper.wp(context, 80.0),
                        ),
                      ),
                    ),
                    alignment: Alignment.center,
                    child: Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 4.0),
                      ),
                      child: Text(
                        '© 2026 Koperasi Gusti Artha Sejahtera. All Rights Reserved.',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontFamily: 'Roboto',
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.5,
                          color: Colors.white,
                          fontSize: ResponsiveHelper.sp(context, 12),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
              Positioned(
                top: ResponsiveHelper.hp(context, 1.5),
                right: ResponsiveHelper.wp(context, 2.7),
                child: GestureDetector(
                  onTap: _openWhatsAppAdmin,
                  child: Image.asset(
                    'assets/cslogin.png',
                    width: ResponsiveHelper.wp(context, 22.7),
                    height: ResponsiveHelper.wp(context, 22.7),
                    fit: BoxFit.contain,
                  ),
                ),
              ),
              if (_isLoading)
                Container(
                  color: Colors.black54,
                  child: const Center(
                    child: CircularProgressIndicator(color: Colors.white),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
