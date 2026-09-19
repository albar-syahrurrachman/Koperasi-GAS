import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/controller/forgot_pin_controller.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/helper/responsive_helper.dart';

// ─── Palet Warna (konsisten dengan profil.dart) ───────────────────────────────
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

TextStyle _ts(BuildContext context, double size, FontWeight w, Color c, {double? height}) =>
    GoogleFonts.dmSans(
      fontSize: ResponsiveHelper.sp(context, size),
      fontWeight: w,
      color: c,
      height: height,
    );

class ForgotPinInputNomorHp extends StatefulWidget {
  const ForgotPinInputNomorHp({Key? key}) : super(key: key);

  @override
  State<ForgotPinInputNomorHp> createState() => _ForgotPinInputNomorHpState();
}

class _ForgotPinInputNomorHpState extends State<ForgotPinInputNomorHp> {
  late ForgotPinController controller;

  @override
  void initState() {
    super.initState();

    if (!Get.isRegistered<ForgotPinController>()) {
      if (kDebugMode) print('🔧 [Page] Initializing ForgotPinController...');
      Get.put(ForgotPinController());
    }

    controller = Get.find<ForgotPinController>();

    if (kDebugMode) {
      print('✅ [Page] Controller found/registered');
      print('   Controller ID: ${controller.hashCode}');
    }

    ever(controller.showErrorDialog, (showError) {
      if (showError && mounted) {
        _showErrorDialog(context, controller.errorMessage.value);
      }
    });
  }

  @override
  void dispose() {
    super.dispose();
  }

  void _showErrorDialog(BuildContext context, String message) {
    if (kDebugMode) print('📱 [Page] SHOWING ERROR DIALOG: $message');

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (BuildContext dialogContext) {
        return Dialog(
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
                  child: Icon(
                    Icons.error_outline_rounded,
                    color: _red,
                    size: ResponsiveHelper.sp(context, 26),
                  ),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 1.75)),
                Text('Verifikasi Gagal', style: _ts(context, 16, FontWeight.w700, _textPri)),
                SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
                Text(
                  message,
                  textAlign: TextAlign.center,
                  style: _ts(context, 13, FontWeight.w400, _textSec, height: 1.5),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 2.5)),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: () {
                      Navigator.of(dialogContext).pop();
                      controller.showErrorDialog.value = false;
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: _red,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      padding: EdgeInsets.symmetric(
                        vertical: ResponsiveHelper.hp(context, 1.5),
                      ),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10)),
                    ),
                    child: Text('Coba Lagi',
                        style: _ts(context, 14, FontWeight.w600, Colors.white)),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _pageBg,
      appBar: OrangeHeader(
        title: 'Lupa PIN',
        onBackPressed: () => Navigator.of(context).maybePop(),
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 3.0),
          ResponsiveHelper.wp(context, 4.3),
          ResponsiveHelper.hp(context, 4.5) +
              ResponsiveHelper.navigationBarHeight(context),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // ─── Judul & Deskripsi ──────────────────────────────────────
            Text('Verifikasi Nomor HP',
                style: _ts(context, 20, FontWeight.w700, _textPri)),
              SizedBox(height: ResponsiveHelper.hp(context, 0.75)),
            Text(
              'Kode OTP akan dikirimkan ke nomor HP yang terdaftar di akun kamu.',
              style: _ts(context, 13, FontWeight.w400, _textSec, height: 1.6),
            ),

            SizedBox(height: ResponsiveHelper.hp(context, 3.0)),

            // ─── Form Card ───────────────────────────────────────────────
            _surface(
              context: context,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Label
                  Text('Nomor HP', style: _ts(context, 12, FontWeight.w600, _textSec)),
                  SizedBox(height: ResponsiveHelper.hp(context, 1.0)),

                  // Field Nomor HP
                  TextField(
                    onChanged: (v) => controller.noHp.value = v,
                    keyboardType: TextInputType.phone,
                    style: _ts(context, 14, FontWeight.w500, _textPri),
                    decoration: _inputDecoration(
                      context: context,
                      hint: '08xxxxxxxxxx',
                      icon: Icons.phone_outlined,
                    ),
                  ),

                  SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                  // Tombol Kirim OTP
                  Obx(() {
                    final loading = controller.isLoadingRequestOtp.value;
                    final countdown = controller.resendSeconds.value;
                    final disabled = loading || countdown > 0;

                    return SizedBox(
                      width: double.infinity,
                      height: ResponsiveHelper.hp(context, 6.0),
                      child: ElevatedButton(
                        onPressed: disabled ? null : () => controller.requestOTP(),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _orange,
                          disabledBackgroundColor: const Color(0xFFE0E0E0),
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                        ),
                        child: loading
                            ? const SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation(Colors.white),
                                ),
                              )
                            : Text(
                                countdown > 0
                                    ? 'Kirim Ulang (${countdown}s)'
                                    : 'Kirim Kode OTP',
                                style: _ts(
                                  context,
                                  14,
                                  FontWeight.w600,
                                  disabled ? _textMuted : Colors.white,
                                ),
                              ),
                      ),
                    );
                  }),
                ],
              ),
            ),

            // ─── Section OTP (muncul setelah kode dikirim) ──────────────
            Obx(() => controller.currentStep.value >= 1
                ? Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

                      _surface(
                        context: context,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            // Label + timer
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text('Kode OTP',
                                    style: _ts(context, 12, FontWeight.w600, _textSec)),
                                Obx(() => Container(
                                      padding: EdgeInsets.symmetric(
                                        horizontal: ResponsiveHelper.wp(context, 2.1),
                                        vertical: ResponsiveHelper.hp(context, 0.375),
                                      ),
                                      decoration: BoxDecoration(
                                        color: controller.otpValiditySeconds.value > 10
                                            ? _orangeBg
                                            : _redBg,
                                        borderRadius: BorderRadius.circular(20),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Icon(
                                            Icons.timer_outlined,
                                            size: ResponsiveHelper.sp(context, 12),
                                            color: controller.otpValiditySeconds.value > 10
                                                ? _orange
                                                : _red,
                                          ),
                                          SizedBox(width: ResponsiveHelper.wp(context, 1.1)),
                                          Text(
                                            'Berlaku ${controller.otpValiditySeconds.value}s',
                                            style: _ts(
                                              context,
                                              11,
                                              FontWeight.w600,
                                              controller.otpValiditySeconds.value > 10
                                                  ? _orange
                                                  : _red,
                                            ),
                                          ),
                                        ],
                                      ),
                                    )),
                              ],
                            ),

                            SizedBox(height: ResponsiveHelper.hp(context, 1.0)),

                            // Field OTP
                            TextField(
                              onChanged: (v) => controller.otp.value = v,
                              keyboardType: TextInputType.number,
                              maxLength: 6,
                              style: _ts(context, 14, FontWeight.w500, _textPri),
                              decoration: _inputDecoration(
                                context: context,
                                hint: 'Masukkan 6 digit kode OTP',
                                icon: Icons.lock_outline_rounded,
                              ).copyWith(counterText: ''),
                            ),

                            SizedBox(height: ResponsiveHelper.hp(context, 2.0)),

                            // Tombol Lanjut
                            Obx(() => SizedBox(
                                  width: double.infinity,
                                  height: ResponsiveHelper.hp(context, 6.0),
                                  child: ElevatedButton(
                                    onPressed: controller.isLoadingVerifyOtp.value
                                        ? null
                                        : () => controller.verifyOTP(),
                                    style: ElevatedButton.styleFrom(
                                      backgroundColor: _orange,
                                      elevation: 0,
                                      shape: RoundedRectangleBorder(
                                          borderRadius: BorderRadius.circular(12)),
                                    ),
                                    child: controller.isLoadingVerifyOtp.value
                                        ? const SizedBox(
                                            width: 20,
                                            height: 20,
                                            child: CircularProgressIndicator(
                                              strokeWidth: 2,
                                              valueColor: AlwaysStoppedAnimation(
                                                  Colors.white),
                                            ),
                                          )
                                        : Text('Verifikasi',
                                            style: _ts(context, 14, FontWeight.w600,
                                                Colors.white)),
                                  ),
                                )),
                          ],
                        ),
                      ),
                    ],
                  )
                : const SizedBox.shrink()),
          ],
        ),
      ),
    );
  }

  // ─── Helper Widgets ───────────────────────────────────────────────────────────

  Widget _surface({required BuildContext context, required Widget child}) {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.all(ResponsiveHelper.wp(context, 4.3)),
      decoration: BoxDecoration(
        color: _cardBg,
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [
          BoxShadow(
            color: Color(0x09000000),
            blurRadius: 8,
            offset: Offset(0, 2),
          ),
        ],
      ),
      child: child,
    );
  }

  InputDecoration _inputDecoration({
    required BuildContext context,
    required String hint,
    required IconData icon,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: _ts(context, 13, FontWeight.w400, _textMuted),
      prefixIcon: Icon(icon, size: ResponsiveHelper.sp(context, 20), color: _textMuted),
      filled: true,
      fillColor: _pageBg,
      contentPadding:
          EdgeInsets.symmetric(
            horizontal: ResponsiveHelper.wp(context, 4.3),
            vertical: ResponsiveHelper.hp(context, 1.75),
          ),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _border),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _border),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _orange, width: 1.5),
      ),
    );
  }
}