// ignore_for_file: library_private_types_in_public_api

import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:tabungan/config/api.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'package:tabungan/config/http_client.dart' as http_client;
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/login.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/page/aktivasi/setpin.dart';
import 'package:tabungan/page/dashboard.dart';
import 'package:tabungan/page/orange_header.dart';
import 'package:tabungan/services/notification_service.dart';

class AktivasiAkunPage extends StatefulWidget {
  const AktivasiAkunPage({Key? key, this.initialPhone}) : super(key: key);

  final String? initialPhone;

  @override
  State<AktivasiAkunPage> createState() => _AktivasiAkunPageState();
}

class _AktivasiAkunPageState extends State<AktivasiAkunPage>
    with SingleTickerProviderStateMixin {
  final Color primaryOrange = const Color(0xFFFF4D00);
  final TextEditingController _phoneController = TextEditingController();
  final TextEditingController _otpController = TextEditingController();
  final FocusNode _phoneFocusNode = FocusNode();

  bool _otpSent = false;
  bool _isSendingOtp = false;
  bool _isVerifying = false;
  int _resendCountdown = 0;
  int _otpValidityCountdown = 0;
  Timer? _timer;
  Timer? _otpValidityTimer;

  late AnimationController _fadeController;

  @override
  void initState() {
    super.initState();

    final initialPhone = widget.initialPhone?.trim() ?? '';
    if (initialPhone.isNotEmpty) {
      _phoneController.text = initialPhone;
    }

    _fadeController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 350),
    );
    _phoneFocusNode.addListener(() {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _fadeController.dispose();
    _timer?.cancel();
    _otpValidityTimer?.cancel();
    _phoneFocusNode.dispose();
    super.dispose();
  }

  void _startCountdown({int resendSeconds = 60, int validitySeconds = 180}) {
    _resendCountdown = resendSeconds;
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (_resendCountdown == 0) {
        timer.cancel();
      } else {
        setState(() => _resendCountdown--);
      }
    });

    if (validitySeconds > 0) {
      _otpValidityCountdown = validitySeconds;
      _otpValidityTimer?.cancel();
      _otpValidityTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
        if (_otpValidityCountdown == 0) {
          timer.cancel();
          if (mounted) {
            setState(() => _otpSent = false);
            _showCustomBanner('Kode OTP telah kadaluarsa. Silakan minta kode baru.', color: Colors.redAccent);
          }
        } else {
          setState(() => _otpValidityCountdown--);
        }
      });
    }
  }

  String _getOtpValidityText() {
    if (_otpValidityCountdown <= 0) {
      return 'Kode OTP telah kadaluarsa';
    }
    int minutes = _otpValidityCountdown ~/ 60;
    int seconds = _otpValidityCountdown % 60;
    return 'Kode OTP berlaku: ${minutes.toString().padLeft(2, '0')}:${seconds.toString().padLeft(2, '0')}';
  }

  Color _getOtpValidityColor() {
    if (_otpValidityCountdown <= 30) {
      return Colors.red;
    }
    return Colors.orange;
  }

  void _showCustomBanner(String message, {Color color = Colors.orange}) async {
    if (color == Colors.redAccent || color == Colors.red) {
      NotificationHelper.showError(message);
    } else if (color == Colors.orange) {
      NotificationHelper.showWarning(message);
    } else {
      NotificationHelper.showSuccess(message);
    }
  }

  Future<void> _sendOtp() async {
    final phone = _phoneController.text.trim();
    if (phone.isEmpty) {
      _showCustomBanner('Nomor HP wajib diisi!', color: Colors.redAccent);
      return;
    }

    setState(() {
      _isSendingOtp = true;
    });

    try {
      final response = await http_client.HttpHelper.post(
        Uri.parse(Api.aktivasiAkun),
        body: {
          'action': 'send_otp',
          'no_hp': phone,
        },
      );

      final payload = jsonDecode(response.body) as Map<String, dynamic>;
      final isSuccess = payload['success'] == true;
      final message = payload['message']?.toString() ?? 'Tidak ada pesan';

      if (isSuccess) {
        setState(() {
          _otpSent = true;
          _otpController.clear();
        });
        _startCountdown();
        _showCustomBanner(message, color: primaryOrange);

        if (kDebugMode && payload['otp'] != null) {
          debugPrint('OTP DEV PREVIEW: ${payload['otp']}');
        }
      } else {
        final retryAfter = int.tryParse(payload['retry_after']?.toString() ?? '');
        if (retryAfter != null && retryAfter > 0) {
          _startCountdown(resendSeconds: retryAfter, validitySeconds: 0);
        }
        _showCustomBanner(message, color: Colors.redAccent);
      }
    } on TimeoutException {
      _showCustomBanner('Request timeout - Server tidak merespons', color: Colors.redAccent);
    } catch (e) {
      _showCustomBanner('Gagal mengirim OTP: $e', color: Colors.redAccent);
    } finally {
      if (mounted) {
        setState(() {
          _isSendingOtp = false;
        });
      }
    }
  }

  Future<void> _verifyOtp() async {
    final phone = _phoneController.text.trim();
    final otp = _otpController.text.trim();

    if (phone.isEmpty) {
      _showCustomBanner('Nomor HP wajib diisi!', color: Colors.redAccent);
      return;
    }

    if (otp.length != 6) {
      _showCustomBanner('Kode OTP harus 6 digit!', color: Colors.redAccent);
      return;
    }

    // Client-side check: OTP sudah expired
    if (_otpValidityCountdown <= 0) {
      _showCustomBanner('Kode OTP yang anda masukkan tidak valid', color: Colors.redAccent);
      return;
    }

    setState(() => _isVerifying = true);

    try {
      final response = await http_client.HttpHelper.post(
        Uri.parse(Api.aktivasiAkun),
        body: {
          'action': 'verify_otp',
          'no_hp': phone,
          'otp': otp,
        },
      );

      final payload = jsonDecode(response.body) as Map<String, dynamic>;
      final isSuccess = payload['success'] == true;
      final message = payload['message']?.toString() ?? 'Tidak ada pesan';

      if (isSuccess) {
        Map<String, dynamic>? userMap;
        if (payload['user'] != null) {
          userMap = Map<String, dynamic>.from(payload['user']);
          await EventPref.saveUser(User.fromJson(userMap));
        }

        _showCustomBanner(message, color: primaryOrange);

        if (!mounted) return;

        // Only navigate to SetPin if the account is approved.
        final status = (userMap != null && userMap['status_akun'] != null)
            ? userMap['status_akun'].toString().toLowerCase()
            : '';
        if (status == 'approved') {
          final result = await Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => const SetPinPage()),
          );

          if (result == true && mounted) {
            Navigator.pushAndRemoveUntil(
              context,
              MaterialPageRoute(builder: (context) => Dashboard()),
              (route) => false,
            );
          }
        } else {
          // For PENDING or other states, always go to login screen.
          await Future.delayed(const Duration(milliseconds: 300));
          if (mounted) {
            Navigator.pushAndRemoveUntil(
              context,
              MaterialPageRoute(builder: (context) => const LoginPage()),
              (route) => false,
            );
          }
        }
      } else {
        final retryAfter = int.tryParse(payload['retry_after']?.toString() ?? '');
        if (retryAfter != null && retryAfter > 0) {
          _startCountdown(resendSeconds: retryAfter, validitySeconds: 0);
        }
        _showCustomBanner(message, color: Colors.redAccent);
      }
    } on TimeoutException {
      _showCustomBanner('Request timeout - Server tidak merespons', color: Colors.redAccent);
    } catch (e) {
      _showCustomBanner('Gagal verifikasi OTP: $e', color: Colors.redAccent);
    } finally {
      if (mounted) {
        setState(() => _isVerifying = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: OrangeHeader(title: "Aktivasi Akun"),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            ResponsiveHelper.wp(context, 6.4),
            ResponsiveHelper.hp(context, 3.0),
            ResponsiveHelper.wp(context, 6.4),
            ResponsiveHelper.hp(context, 3.0) + MediaQuery.of(context).viewInsets.bottom,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Text(
                'Masukkan nomor HP anda untuk menerima kode aktivasi melalui WhatsApp.',
                style: GoogleFonts.kanit(color: Colors.black87, fontSize: ResponsiveHelper.sp(context, 14)),
                textAlign: TextAlign.center,
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 3.75)),

              TextField(
                controller: _phoneController,
                focusNode: _phoneFocusNode,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  hintText: _phoneFocusNode.hasFocus ? '08xxxxxxxxxx' : 'Nomor HP',
                  labelStyle: GoogleFonts.kanit(),
                  prefixIcon: const Icon(Icons.phone),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
              SizedBox(height: ResponsiveHelper.hp(context, 2.5)),

              !_otpSent
                  ? ElevatedButton(
                      onPressed: _isSendingOtp ? null : _sendOtp,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: primaryOrange,
                        minimumSize: Size(double.infinity, ResponsiveHelper.hp(context, 6.25)),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      child: _isSendingOtp
                          ? const SizedBox(
                              width: 22,
                              height: 22,
                              child: CircularProgressIndicator(
                                color: Colors.white,
                                strokeWidth: 2,
                              ),
                            )
                          : Text(
                              'Kirim Kode OTP via WhatsApp',
                              style: GoogleFonts.kanit(
                                color: Colors.white,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                    )
                  : Column(
                      children: [
                        Container(
                          padding: EdgeInsets.symmetric(
                            horizontal: ResponsiveHelper.wp(context, 3.2),
                            vertical: ResponsiveHelper.hp(context, 1.25),
                          ),
                          decoration: BoxDecoration(
                            color: _getOtpValidityColor().withOpacity(0.15),
                            border: Border.all(color: _getOtpValidityColor(), width: 1.5),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                _otpValidityCountdown <= 30 ? Icons.warning_rounded : Icons.schedule_rounded,
                                color: _getOtpValidityColor(),
                                size: 20,
                              ),
                              const SizedBox(width: 8),
                              Text(
                                _getOtpValidityText(),
                                style: GoogleFonts.kanit(
                                  color: _getOtpValidityColor(),
                                  fontSize: ResponsiveHelper.sp(context, 13),
                                  fontWeight: FontWeight.w600,
                                ),
                                textAlign: TextAlign.center,
                              ),
                            ],
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.875)),
                        TextField(
                          controller: _otpController,
                          keyboardType: TextInputType.number,
                          maxLength: 6,
                          decoration: InputDecoration(
                            labelText: 'Masukkan Kode OTP',
                            labelStyle: GoogleFonts.kanit(),
                            prefixIcon: const Icon(Icons.lock_outline_rounded),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                            counterText: '',
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.25)),

                        ElevatedButton(
                          onPressed: _isVerifying ? null : _verifyOtp,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: primaryOrange,
                            minimumSize: Size(double.infinity, ResponsiveHelper.hp(context, 6.25)),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          child: _isVerifying
                              ? const CircularProgressIndicator(
                                  color: Colors.white,
                                )
                              : Text(
                                  'Verifikasi',
                                  style: GoogleFonts.kanit(
                                    color: Colors.white,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.25)),

                        TextButton(
                          onPressed: _resendCountdown == 0 ? _sendOtp : null,
                          child: Text(
                            _resendCountdown == 0
                                ? 'Kirim Ulang Kode OTP'
                                : 'Kirim ulang dalam $_resendCountdown detik',
                            style: GoogleFonts.kanit(
                              color: _resendCountdown == 0
                                  ? primaryOrange
                                  : Colors.grey,
                              fontWeight: FontWeight.w600,
                            ),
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
