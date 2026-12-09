// ignore_for_file: library_private_types_in_public_api
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'dart:async';
import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/login.dart';
import 'package:tabungan/page/dashboard.dart';
import 'package:tabungan/helper/responsive_helper.dart';
import 'introduction.dart';

// Warna utama oranye
const Color orange = Color(0xFFFF5F0A);

class LauncherPage extends StatefulWidget {
  const LauncherPage({super.key});

  @override
  _LauncherPageState createState() => _LauncherPageState();
}

class _LauncherPageState extends State<LauncherPage>
    with TickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _fadeAnim;
  late final Animation<double> _scaleAnim;

  late final AnimationController _circleController;
  late final Animation<double> _circlePulse;

  @override
  void initState() {
    super.initState();

    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 900),
    );
    _fadeAnim = CurvedAnimation(parent: _controller, curve: Curves.easeOut);
    _scaleAnim = Tween<double>(
      begin: 0.9,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _controller, curve: Curves.easeOutBack));
    _controller.forward();

    _circleController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2400),
    )..repeat(reverse: true);
    _circlePulse = Tween<double>(begin: 0.96, end: 1.04).animate(
      CurvedAnimation(parent: _circleController, curve: Curves.easeInOut),
    );

    openSplashScreen();
  }

  Future<void> openSplashScreen() async {
    await Future.delayed(const Duration(seconds: 4));
    if (!mounted) return;

    final user = await EventPref.getAuthenticatedUser();
    if (!mounted) return;

    final prefs = await SharedPreferences.getInstance();
    if (!mounted) return;

    final Widget destination;
    if (user != null) {
      Get.find<CUser>().setUser(user);
      destination = const Dashboard();
    } else if (prefs.getBool('ON_BOARDING') ?? false) {
      destination = const LoginPage();
    } else {
      destination = const IntroductionPage();
    }

    Navigator.of(context).pushReplacement(_animatedRoute(destination));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: AnnotatedRegion<SystemUiOverlayStyle>(
        value: const SystemUiOverlayStyle(
          statusBarColor: Colors.transparent,
          statusBarIconBrightness: Brightness.dark,
        ),
        child: SafeArea(
          top: false,
          bottom: true,
          child: Stack(
            children: [
              // Lingkaran kecil kiri atas
              Positioned(
                left: ResponsiveHelper.wp(context, 4.8),
                top: ResponsiveHelper.hp(context, 8.5),
                child: ScaleTransition(
                  scale: _circlePulse,
                  child: _orangeCircle(
                    ResponsiveHelper.wp(context, 16.5),
                    orange,
                  ),
                ),
              ),
              // Lingkaran besar kanan atas
              Positioned(
                right: ResponsiveHelper.wp(context, -4.8),
                top: ResponsiveHelper.hp(context, -4.0),
                child: ScaleTransition(
                  scale: _circlePulse,
                  child: _orangeCircle(
                    ResponsiveHelper.wp(context, 42.7),
                    orange,
                  ),
                ),
              ),

              // Logo + loading (tengah layar)
              Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    FadeTransition(
                      opacity: _fadeAnim,
                      child: ScaleTransition(
                        scale: _scaleAnim,
                        child: Image.asset(
                          'assets/logo.png',
                          width: ResponsiveHelper.wp(context, 85.3),
                          fit: BoxFit.contain,
                        ),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 4.0)),
                    Container(
                      padding: EdgeInsets.all(
                        ResponsiveHelper.wp(context, 2.1),
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withAlpha((255 * 0.1).round()),
                            blurRadius: ResponsiveHelper.wp(context, 2.1),
                            spreadRadius: ResponsiveHelper.wp(context, 0.5),
                          ),
                        ],
                      ),
                      child: SizedBox(
                        width: ResponsiveHelper.wp(context, 13.3),
                        height: ResponsiveHelper.wp(context, 13.3),
                        child: const CircularProgressIndicator(
                          strokeWidth: 5,
                          valueColor: AlwaysStoppedAnimation<Color>(orange),
                          backgroundColor: Color(0xFFFFE0CC),
                        ),
                      ),
                    ),
                  ],
                ),
              ),

              // 🧡 Footer sama seperti login.dart
              Positioned(
                left: 0,
                right: 0,
                bottom: 0,
                child: Container(
                  height: ResponsiveHelper.hp(context, 8.75),
                  width: double.infinity,
                  decoration: BoxDecoration(
                    color: orange,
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
                        fontSize: ResponsiveHelper.sp(context, 12),
                        fontWeight: FontWeight.w600,
                        color: Colors.white,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _orangeCircle(double size, Color color) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: color,
        shape: BoxShape.circle,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha((255 * 0.2).round()),
            offset: const Offset(0, 4),
            blurRadius: 12,
            spreadRadius: 0,
          ),
          BoxShadow(
            color: color.withAlpha((255 * 0.35).round()),
            offset: const Offset(0, 8),
            blurRadius: 24,
            spreadRadius: -4,
          ),
          BoxShadow(
            color: color.withAlpha((255 * 0.2).round()),
            offset: const Offset(0, 0),
            blurRadius: 16,
            spreadRadius: 2,
          ),
        ],
      ),
    );
  }

  PageRouteBuilder _animatedRoute(Widget page) {
    return PageRouteBuilder(
      transitionDuration: const Duration(milliseconds: 450),
      pageBuilder: (context, animation, secondaryAnimation) => page,
      transitionsBuilder: (context, animation, secondaryAnimation, child) {
        final fade = CurvedAnimation(parent: animation, curve: Curves.easeOut);
        final scale = Tween<double>(
          begin: 0.98,
          end: 1.0,
        ).animate(CurvedAnimation(parent: animation, curve: Curves.easeOut));
        return FadeTransition(
          opacity: fade,
          child: ScaleTransition(scale: scale, child: child),
        );
      },
    );
  }

  @override
  void dispose() {
    _controller.dispose();
    _circleController.dispose();
    super.dispose();
  }
}
