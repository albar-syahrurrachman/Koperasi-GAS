// ignore_for_file: library_private_types_in_public_api

import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter/services.dart';
import 'package:iconsax_flutter/iconsax_flutter.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:tabungan/controller/c_user.dart';
import 'package:tabungan/event/event_pref.dart';
import 'package:tabungan/event/event_db.dart';
import 'package:tabungan/model/user.dart';
import 'package:tabungan/page/transfer_page.dart';
import 'dart:async';
import 'package:tabungan/utils/currency_format.dart';
import 'package:tabungan/helper/responsive_helper.dart';

import 'package:tabungan/widget/bottom_navbar_widget.dart' as navbar;
import 'package:tabungan/controller/notifikasi_helper.dart';
import 'package:tabungan/services/notification_service.dart';
import 'package:tabungan/widget/banner_slider.dart';
import 'package:tabungan/widget/promo_deals.dart';

class Dashboard extends StatefulWidget {
  final String? bannerMessage;

  const Dashboard({super.key, this.bannerMessage});

  @override
  _DashboardState createState() => _DashboardState();
}

class _DashboardState extends State<Dashboard> {
  final CUser _cUser = Get.find<CUser>();
  final GlobalKey<BannerSliderState> _bannerSliderKey = GlobalKey<BannerSliderState>();
  final GlobalKey<PromoDealState> _promoDealKey = GlobalKey<PromoDealState>();
  bool _isSaldoVisible = false;
  bool _hasUnreadMessages = false;
  bool _bannerShown = false;
  int _currentIndex = 2;

  // =======================================================
  // REVISI: getUser sekarang juga fetch saldo Simpanan Sukarela
  // dan cek apakah user sudah bayar Simpanan Pokok
  // =======================================================
  bool _shouldHoldOnSimpananPokok(Map<String, dynamic> resp) {
    final sudahBayar = resp['sudah_bayar'] == true;
    final rawStatus = (resp['status'] ?? '').toString().toLowerCase().trim();

    // Status approved/lunas harus selalu bisa masuk Dashboard,
    // meskipun flag sudah_bayar dari backend belum sinkron sesaat.
    if (sudahBayar || rawStatus == 'approved' || rawStatus == 'lunas') {
      return false;
    }

    return rawStatus == 'pending' ||
        rawStatus == 'rejected' ||
        rawStatus == 'belum_bayar' ||
        rawStatus.isEmpty;
  }

  void getUser() async {
    User? user = await EventPref.getUser();
    if (user != null) {
      _cUser.setUser(user);
      try {
        final fresh = await EventDB.getProfilLengkap(user.id ?? '');
        if (fresh != null) {
          _cUser.setUser(fresh);
          await EventPref.saveUser(fresh);
        } else {
          EventDB.refreshSaldoForCurrentUser(idPengguna: user.id);
        }

        // -------------------------------------------------------
        // Fetch saldo Simpanan Sukarela -> tampil di dashboard
        // -------------------------------------------------------
        final idTab = (fresh ?? user).id ?? (fresh ?? user).no_hp ?? '';
        if (idTab.isNotEmpty) {
      try {
          final saldoResp = await EventDB.getSaldoTabungan(idTab);
          if (saldoResp != null && saldoResp['success'] == true) {
            final saldoSukarela = ((saldoResp['saldo'] as num?) ?? 0).toDouble();
            _cUser.setSaldoSukarela(saldoSukarela);
          }
        } catch (e) {
          if (kDebugMode) debugPrint('[Dashboard] saldo sukarela error: $e');
        }

        // Fetch saldo Dividen & SHU dari rincian tabungan
        try {
          final rinc = await EventDB.getRincianTabungan(idTab);
          for (var r in rinc) {
            final jenis = (r['jenis'] ?? '').toString();
            final total = ((r['total'] as num?) ?? 0).toDouble();
            if (jenis == 'Dividen') _cUser.setSaldoDividen(total);
            if (jenis == 'SHU') _cUser.setSaldoSHU(total);
          }
        } catch (e) {
          if (kDebugMode) debugPrint('[Dashboard] saldo dividen/shu error: $e');
        }
        }

        // -------------------------------------------------------
        // Cek Simpanan Pokok - kalau belum bayar, arahkan ke halaman bayar
        // -------------------------------------------------------
        final idPengguna = int.tryParse((fresh ?? user).id ?? '') ?? 0;
        if (idPengguna > 0) {
          try {
            final spResp = await EventDB.checkSimpananPokok(idPengguna);
            if (spResp != null && spResp['success'] == true && _shouldHoldOnSimpananPokok(spResp)) {
              if (mounted) {
                // Tunda sedikit agar dashboard sempat build
                await Future.delayed(const Duration(milliseconds: 300));
                if (mounted) Get.toNamed('/simpanan_pokok');
              }
            }
          } catch (e) {
            if (kDebugMode) debugPrint('[Dashboard] check simpanan pokok error: $e');
          }
        }

        // Cek PIN
        try {
          final check = await EventDB.checkPin(id: user.id?.toString());
          if (check != null && check['needs_set_pin'] == true) {
            if (mounted) {
              Get.offAllNamed('/setpin');
              return;
            }
          }
        } catch (_) {}
      } catch (_) {}
    }
  }

  void toggleSaldoVisibility() {
    setState(() {
      _isSaldoVisible = !_isSaldoVisible;
    });
  }

  Timer? _notifTimer;
  late final VoidCallback _notifListener;

  @override
  void initState() {
    super.initState();
    getUser();
    _updateUnreadNotifications();
    _initializeNotifications();

    _notifListener = () {
      if (mounted) {
        debugPrint('[Dashboard] 🔔 _notifListener TRIGGERED - updating badge...');
        _updateUnreadNotifications();
      }
    };
    NotifikasiHelper.onNotificationsChanged.addListener(_notifListener);

    if (kDebugMode) {
      debugPrint('[Dashboard] ✅ Listener initialized for badge updates');
    }

    if (widget.bannerMessage != null && widget.bannerMessage!.isNotEmpty) {
      final msg = widget.bannerMessage!;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!_bannerShown && mounted) {
          NotificationHelper.showSuccess(msg);
          setState(() { _bannerShown = true; });
        }
      });
    }
  }

  @override
  void dispose() {
    _notifTimer?.cancel();
    NotifikasiHelper.onNotificationsChanged.removeListener(_notifListener);
    super.dispose();
  }

  Future<void> _initializeNotifications() async {
    await NotifikasiHelper.initializeNotifications();
  }

  Future<void> _updateUnreadNotifications() async {
    try {
      final unreadCount = await NotifikasiHelper.getUnreadCount();
      debugPrint('[Dashboard] 📊 Unread count: $unreadCount');
      if (mounted) {
        setState(() {
          _hasUnreadMessages = unreadCount > 0;
        });
      }
    } catch (e) {
      debugPrint('[Dashboard] ❌ Error in _updateUnreadNotifications: $e');
    }
  }

  Future<void> refreshData() async {
    getUser();
    _bannerSliderKey.currentState?.refreshBanners();
    _promoDealKey.currentState?.refreshPromos();
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      body: Column(
        children: [
          Expanded(
            child: RefreshIndicator(
              onRefresh: refreshData,
              child: ListView(
                padding: EdgeInsets.zero,
                physics: const ClampingScrollPhysics(),
                children: <Widget>[
                  buildOrangeHeader(context),
                  buildWhiteMenuSection(context),
                  BannerSlider(key: _bannerSliderKey),
                  buildMenabungSection(context),
                  PromoDeals(key: _promoDealKey),
                  buildDaftarAkunSection(context),
                  buildMenabungMudahSection(context),
                  buildKeamananSection(context),
                  buildTransferSaldoSection(context),
                  buildFooterSection(context),
                ],
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: navbar.BottomNavBarWidget(
        currentIndex: _currentIndex,
        onItemTapped: (index) {
          setState(() { _currentIndex = index; });
          switch (index) {
            case 0:
              Get.toNamed('/lainnya')?.then((_) {
                setState(() { _currentIndex = 2; });
                _bannerSliderKey.currentState?.refreshBanners();
              });
              break;
            case 1:
              Get.toNamed('/riwayat_transaksi')?.then((_) {
                setState(() { _currentIndex = 2; });
                _bannerSliderKey.currentState?.refreshBanners();
              });
              break;
            case 2:
              setState(() { _currentIndex = 2; });
              break;
            case 3:
              Get.toNamed('/tabungan')?.then((_) {
                setState(() { _currentIndex = 2; });
                _bannerSliderKey.currentState?.refreshBanners();
              });
              break;
            case 4:
              Get.toNamed('/profil')?.then((_) {
                setState(() { _currentIndex = 2; });
                _bannerSliderKey.currentState?.refreshBanners();
              });
              break;
            default:
              break;
          }
        },
      ),
    );
  }

  Widget buildOrangeHeader(BuildContext context) {
    final double topPad = MediaQuery.of(context).padding.top;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
      ),
      child: Container(
        padding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 4.8), topPad + ResponsiveHelper.hp(context, 2.0), ResponsiveHelper.wp(context, 4.8), ResponsiveHelper.hp(context, 4.5)),
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFFFF4C00), Color(0xFFFF6B2C)],
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                _SimplePulseLogo(
                  child: Image.asset(
                    'assets/logo gas warna putih.png',
                    height: ResponsiveHelper.hp(context, 8.0), fit: BoxFit.contain,
                    filterQuality: FilterQuality.high, isAntiAlias: true,
                    errorBuilder: (c, e, s) => Image.asset('assets/logo.png', height: ResponsiveHelper.hp(context, 7.25), fit: BoxFit.contain),
                  ),
                ),
                SizedBox(width: ResponsiveHelper.wp(context, 14 / 375 * 100)),
                _buildSaldoDisplay(),
                const Spacer(),
                _buildMailIconWithBadge(),
              ],
              
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 4.5)),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceEvenly,
              children: [
                buildTopIcon(Iconsax.money_add, 'Mulai Nabung', 0, isIconsax: true),
                buildTopIcon(PhosphorIconsDuotone.handCoins, 'Minta', 1),
                buildTopIcon(PhosphorIconsDuotone.paperPlaneTilt, 'Kirim', 2),
                buildTopIcon(PhosphorIconsDuotone.scan, 'Pindai', 3),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget buildWhiteMenuSection(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    return Transform.translate(
      offset: Offset(0, -ResponsiveHelper.hp(context, 3.0)),
      child: Container(
        margin: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 20 / 375 * 100)),
        padding: EdgeInsets.symmetric(vertical: ResponsiveHelper.hp(context, 3.0), horizontal: ResponsiveHelper.wp(context, 12 / 375 * 100)),
        decoration: BoxDecoration(
          color: theme.cardColor,
          borderRadius: BorderRadius.circular(20),
          boxShadow: [
            BoxShadow(color: Colors.black.withOpacity(isDark ? 0.45 : 0.08), blurRadius: 20, offset: const Offset(0, 4)),
          ],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _buildWhiteMenuItem(icon: Icons.phone_android, label: 'Isi Pulsa', color: const Color(0xFFFF4C00)),
            _buildWhiteMenuItem(icon: Icons.signal_cellular_alt, label: 'Isi Kuota', color: const Color(0xFFFF4C00)),
            _buildWhiteMenuItem(icon: Icons.lightbulb_outline, label: 'Listrik', color: const Color(0xFFFF4C00)),
            _buildWhiteMenuItemWithImage(imagePath: 'assets/pinjaman1.png', label: 'Pinjaman', color: const Color(0xFFFF4C00)),
          ],
        ),
      ),
    );
  }

  Widget _buildWhiteMenuItem({required IconData icon, required String label, required Color color}) {
    return Expanded(
      child: GestureDetector(
        onTap: () {
          if (label == 'Kirim') {
            Navigator.push(context, MaterialPageRoute(builder: (context) => const TransferPage()));
          } else {
            NotificationHelper.showInfo('Fitur $label belum tersedia');
          }
        },
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 52 / 375 * 100), height: ResponsiveHelper.hp(context, 52 / 800 * 100),
              decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(14)),
              child: Icon(icon, color: color, size: ResponsiveHelper.sp(context, 26)),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 10 / 800 * 100)),
            Text(label,
              style: GoogleFonts.roboto(
                fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w500,
                color: Theme.of(context).textTheme.bodySmall?.color ?? const Color(0xFF333333),
              ),
              textAlign: TextAlign.center, maxLines: 1,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildWhiteMenuItemWithImage({required String imagePath, required String label, required Color color}) {
    return Expanded(
      child: GestureDetector(
        // ✅ PERUBAHAN: Pinjaman diblokir, tampilkan notif "Fitur Ini Dalam Perbaikan"
        onTap: () => NotificationHelper.showInfo('Fitur Ini Dalam Perbaikan'),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: ResponsiveHelper.wp(context, 52 / 375 * 100), height: ResponsiveHelper.hp(context, 52 / 800 * 100),
              decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(14)),
              child: Stack(
                alignment: Alignment.center,
                children: [
                  Icon(Icons.handshake_outlined, color: color, size: ResponsiveHelper.sp(context, 28)),
                  Positioned(
                    top: ResponsiveHelper.hp(context, 8 / 800 * 100), right: ResponsiveHelper.wp(context, 8 / 375 * 100),
                    child: Container(
                      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 3 / 375 * 100), vertical: ResponsiveHelper.hp(context, 1 / 800 * 100)),
                      decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(6)),
                      child: Text('Rp', style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 7), fontWeight: FontWeight.bold, color: Colors.white, height: 1.2)),
                    ),
                  ),
                ],
              ),
            ),
            SizedBox(height: ResponsiveHelper.hp(context, 10 / 800 * 100)),
            Text(label,
              style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w500, color: const Color(0xFF333333)),
              textAlign: TextAlign.center, maxLines: 1,
            ),
          ],
        ),
      ),
    );
  }

  // =======================================================
  // REVISI: Saldo yang tampil = Simpanan Sukarela
  // (bukan total seluruh tabungan)
  // =======================================================
  Widget _buildSaldoDisplay() {
    return Obx(() {
      // Ambil saldo Simpanan Sukarela dari CUser controller
      final saldo = _cUser.saldoDashboard;
      final saldoFormatted = CurrencyFormat.toIdr(saldo.toInt());
      final saldoNominal = saldoFormatted.replaceFirst(RegExp(r'^Rp\s*'), '');

      return Row(
        children: [
          Text('Rp ', style: GoogleFonts.roboto(color: Colors.white, fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(context, 18))),
          Text(
            _isSaldoVisible ? saldoNominal : '••••••••',
            style: GoogleFonts.roboto(
              color: Colors.white, fontWeight: FontWeight.w700, fontSize: ResponsiveHelper.sp(context, 18),
              letterSpacing: _isSaldoVisible ? 0.5 : 2.0,
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 10 / 375 * 100)),
          GestureDetector(
            onTap: toggleSaldoVisibility,
            child: Icon(
              _isSaldoVisible ? Icons.visibility_outlined : Icons.visibility_off_outlined,
              color: Colors.white, size: ResponsiveHelper.sp(context, 22),
            ),
          ),
        ],
      );
    });
  }

  Widget _buildMailIconWithBadge() {
    return GestureDetector(
      onTap: () {
        Get.toNamed('/notifikasi')?.then((_) => _updateUnreadNotifications());
      },
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Container(padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 6 / 375 * 100), vertical: ResponsiveHelper.hp(context, 6 / 800 * 100)), child: Icon(Icons.notifications, color: Colors.white, size: ResponsiveHelper.sp(context, 26))),
          Visibility(
            visible: _hasUnreadMessages,
            child: Positioned(
              right: ResponsiveHelper.wp(context, 4 / 375 * 100), top: ResponsiveHelper.hp(context, 4 / 800 * 100),
              child: Container(
                width: ResponsiveHelper.wp(context, 10 / 375 * 100), height: ResponsiveHelper.hp(context, 10 / 800 * 100),
                decoration: BoxDecoration(color: Colors.red, shape: BoxShape.circle, border: Border.all(color: Colors.white, width: 1.5)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget buildTopIcon(dynamic iconData, String label, int index, {bool isIconsax = false}) {
    const iconColor = Color(0xFFFF6B2B);
    return TweenAnimationBuilder(
      duration: Duration(milliseconds: 400 + (index * 100)),
      tween: Tween<double>(begin: 0, end: 1),
      curve: Curves.easeOutBack,
      builder: (context, double value, child) {
        return Transform.translate(
          offset: Offset(0, ResponsiveHelper.hp(context, 20 / 800 * 100) * (1 - value)),
          child: Opacity(
            opacity: value.clamp(0.0, 1.0),
            child: _AnimatedIconButton(
              onTap: () {
                if (label.contains('Mulai')) {
                  Get.toNamed('/mulai_menabung');
                } else if (label == 'Kirim') {
                  Navigator.push(context, MaterialPageRoute(builder: (context) => const TransferPage()));
                } else if (label == 'Pinjaman') {
                  // ✅ Kalau ada icon Pinjaman di top row, juga diblokir
                  NotificationHelper.showInfo('Fitur Ini Dalam Perbaikan');
                } else {
                  NotificationHelper.showInfo('Fitur Ini Dalam Perbaikan');
                }
              },
              child: Column(
                mainAxisSize: MainAxisSize.min,
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Container(
                    width: ResponsiveHelper.wp(context, 72 / 375 * 100), height: ResponsiveHelper.hp(context, 72 / 800 * 100),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.12), blurRadius: 16, offset: const Offset(0, 6))],
                    ),
                    child: Center(
                      child: isIconsax
                          ? Icon(iconData, size: ResponsiveHelper.sp(context, 42), color: iconColor)
                          : PhosphorIcon(iconData, size: ResponsiveHelper.sp(context, 34), color: iconColor, duotoneSecondaryColor: iconColor, duotoneSecondaryOpacity: 0.28),
                    ),
                  ),
                  SizedBox(height: ResponsiveHelper.hp(context, 8 / 800 * 100)),
                  SizedBox(
                    height: ResponsiveHelper.hp(context, 30 / 800 * 100),
                    child: Center(
                      child: FittedBox(
                        fit: BoxFit.scaleDown,
                        child: Text(label, textAlign: TextAlign.center, maxLines: 1, softWrap: false,
                          style: GoogleFonts.roboto(color: Colors.white, fontSize: ResponsiveHelper.sp(context, 13), fontWeight: FontWeight.w700, height: 1.3, letterSpacing: 0.13)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Widget buildMenabungSection(BuildContext context) {
    return Container(
      margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 16 / 375 * 100), 0, ResponsiveHelper.wp(context, 16 / 375 * 100), ResponsiveHelper.hp(context, 24 / 800 * 100)),
      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 24 / 375 * 100), vertical: ResponsiveHelper.hp(context, 24 / 800 * 100)),
      decoration: BoxDecoration(
        gradient: const LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: [Color(0xFFFF4C00), Color(0xFFFF6B2C)]),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [BoxShadow(color: const Color(0xFFFF4C00).withValues(alpha: 0.3), blurRadius: 20, offset: const Offset(0, 10))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Tabungan Aman', style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 24), fontWeight: FontWeight.bold, color: Colors.white, height: 1.2)),
                    Text('Terpercaya', style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 24), fontWeight: FontWeight.bold, color: Colors.white, height: 1.2)),
                  ],
                ),
              ),
            ],
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 16 / 800 * 100)),
          Text(
            'Kelola tabungan Anda dengan aman, cepat, dan transparan melalui aplikasi Koperasi Tabungan Gusti Artha Sejahtera yang terpercaya.',
            style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13), color: Colors.white.withValues(alpha: 0.95), height: 1.6),
          ),
          SizedBox(height: ResponsiveHelper.hp(context, 28 / 800 * 100)),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Flexible(flex: 1, child: buildMenabungCard(Icons.account_balance_wallet_outlined, 'Simpan Uang\nMudah')),
              SizedBox(width: ResponsiveHelper.wp(context, 12 / 375 * 100)),
              Flexible(flex: 1, child: buildMenabungCard(Icons.trending_up_rounded, 'Keuntungan\nLebih')),
              SizedBox(width: ResponsiveHelper.wp(context, 12 / 375 * 100)),
              Flexible(flex: 1, child: buildMenabungCard(Icons.send_to_mobile_outlined, 'Transfer\nCepat')),
            ],
          ),
        ],
      ),
    );
  }

  Widget buildMenabungCard(IconData icon, String label) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    return Container(
      decoration: BoxDecoration(
        color: theme.cardColor,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [BoxShadow(color: Colors.black.withOpacity(isDark ? 0.45 : 0.12), blurRadius: 15, offset: const Offset(0, 6))],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 12 / 375 * 100), ResponsiveHelper.hp(context, 12 / 800 * 100), ResponsiveHelper.wp(context, 12 / 375 * 100), ResponsiveHelper.hp(context, 4 / 800 * 100)),
            decoration: BoxDecoration(color: theme.cardColor, border: Border.all(color: theme.cardColor, width: 8), borderRadius: BorderRadius.circular(16)),
            child: AspectRatio(
              aspectRatio: 1,
              child: ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: Container(color: const Color(0xFFF7F7F8), alignment: Alignment.center, child: Icon(icon, color: const Color(0xFFFF4C00), size: ResponsiveHelper.sp(context, 52))),
              ),
            ),
          ),
          Padding(
            padding: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 8 / 375 * 100), ResponsiveHelper.hp(context, 4 / 800 * 100), ResponsiveHelper.wp(context, 8 / 375 * 100), ResponsiveHelper.hp(context, 16 / 800 * 100)),
            child: Text(label, textAlign: TextAlign.center,
              style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 12), fontWeight: FontWeight.w600, color: theme.textTheme.bodyLarge?.color ?? const Color(0xFF333333), height: 1.2),
              maxLines: 2, overflow: TextOverflow.ellipsis),
          ),
        ],
      ),
    );
  }

  Widget buildDaftarAkunSection(BuildContext context) {
    final theme = Theme.of(context);
    return Container(
      margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 20 / 375 * 100), 0, ResponsiveHelper.wp(context, 20 / 375 * 100), ResponsiveHelper.hp(context, 32 / 800 * 100)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Daftar Akun Koperasi GAS', style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 18), fontWeight: FontWeight.bold, color: const Color(0xFF333333))),
                SizedBox(height: ResponsiveHelper.hp(context, 8 / 800 * 100)),
                Text('Pendaftaran akun Koperasi GAS dapat dilakukan melalui kantor Koperasi atau secara langsung melalui aplikasi ini.',
                  style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13), color: const Color(0xFF666666), height: 1.6)),
              ],
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 20 / 375 * 100)),
          Container(
            width: ResponsiveHelper.wp(context, 120 / 375 * 100), height: ResponsiveHelper.hp(context, 120 / 800 * 100), padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8 / 375 * 100), vertical: ResponsiveHelper.hp(context, 8 / 800 * 100)),
            decoration: BoxDecoration(
              color: theme.cardColor, borderRadius: BorderRadius.circular(20),
              boxShadow: [BoxShadow(color: Colors.black.withOpacity(theme.brightness == Brightness.dark ? 0.45 : 0.08), blurRadius: 12, offset: const Offset(0, 4))],
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.asset('assets/slide1.png', fit: BoxFit.cover,
                errorBuilder: (c, e, s) => Container(color: const Color(0xFFF0F0F0), child: Icon(Icons.home, color: const Color(0xFFFF4C00), size: ResponsiveHelper.sp(context, 50)))),
            ),
          ),
        ],
      ),
    );
  }

  Widget buildMenabungMudahSection(BuildContext context) {
    return Container(
      margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 20 / 375 * 100), 0, ResponsiveHelper.wp(context, 20 / 375 * 100), ResponsiveHelper.hp(context, 32 / 800 * 100)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 120 / 375 * 100), height: ResponsiveHelper.hp(context, 120 / 800 * 100), padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8 / 375 * 100), vertical: ResponsiveHelper.hp(context, 8 / 800 * 100)),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(20),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 12, offset: const Offset(0, 4))]),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.asset('assets/slide2.png', fit: BoxFit.cover,
                errorBuilder: (c, e, s) => Container(color: const Color(0xFFF0F0F0), child: Icon(Icons.credit_card, color: const Color(0xFFFF4C00), size: ResponsiveHelper.sp(context, 50)))),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 20 / 375 * 100)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Menabung Menjadi Mudah', style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 18), fontWeight: FontWeight.bold, color: const Color(0xFF333333))),
                SizedBox(height: ResponsiveHelper.hp(context, 8 / 800 * 100)),
                Text('Menabung menjadi lebih mudah dengan layanan setoran yang dapat diakses melalui aplikasi setiap saat.',
                  style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13), color: const Color(0xFF666666), height: 1.6)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget buildKeamananSection(BuildContext context) {
    return Container(
      margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 20 / 375 * 100), 0, ResponsiveHelper.wp(context, 20 / 375 * 100), ResponsiveHelper.hp(context, 32 / 800 * 100)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Keamanan Tabungan', style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 18), fontWeight: FontWeight.bold, color: const Color(0xFF333333))),
                SizedBox(height: ResponsiveHelper.hp(context, 8 / 800 * 100)),
                Text('Setiap dana tabungan Anda dijaga dengan aman dalam sistem Koperasi GAS yang terpercaya dan terverifikasi.',
                  style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13), color: const Color(0xFF666666), height: 1.6)),
              ],
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 20 / 375 * 100)),
          Container(
            width: ResponsiveHelper.wp(context, 120 / 375 * 100), height: ResponsiveHelper.hp(context, 120 / 800 * 100), padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8 / 375 * 100), vertical: ResponsiveHelper.hp(context, 8 / 800 * 100)),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(20),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 12, offset: const Offset(0, 4))]),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.asset('assets/slide4.png', fit: BoxFit.cover,
                errorBuilder: (c, e, s) => Container(color: const Color(0xFFF0F0F0), child: Icon(Icons.security, color: const Color(0xFFFF4C00), size: ResponsiveHelper.sp(context, 50)))),
            ),
          ),
        ],
      ),
    );
  }

  Widget buildTransferSaldoSection(BuildContext context) {
    return Container(
      margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 20 / 375 * 100), 0, ResponsiveHelper.wp(context, 20 / 375 * 100), ResponsiveHelper.hp(context, 32 / 800 * 100)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Container(
            width: ResponsiveHelper.wp(context, 120 / 375 * 100), height: ResponsiveHelper.hp(context, 120 / 800 * 100), padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 8 / 375 * 100), vertical: ResponsiveHelper.hp(context, 8 / 800 * 100)),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(20),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 12, offset: const Offset(0, 4))]),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Image.asset('assets/slide3.png', fit: BoxFit.cover,
                errorBuilder: (c, e, s) => Container(color: const Color(0xFFF0F0F0), child: Icon(Icons.swap_horiz, color: const Color(0xFFFF4C00), size: ResponsiveHelper.sp(context, 50)))),
            ),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 20 / 375 * 100)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Bisa Transfer Saldo', style: GoogleFonts.poppins(fontSize: ResponsiveHelper.sp(context, 18), fontWeight: FontWeight.bold, color: const Color(0xFF333333))),
                SizedBox(height: ResponsiveHelper.hp(context, 8 / 800 * 100)),
                Text('Transfer saldo tabungan ke sesama anggota Koperasi GAS dapat dilakukan secara cepat dan aman melalui aplikasi.',
                  style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 13), color: const Color(0xFF666666), height: 1.6)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget buildFooterSection(BuildContext context) {
    return Container(
      margin: EdgeInsets.fromLTRB(ResponsiveHelper.wp(context, 20 / 375 * 100), 0, ResponsiveHelper.wp(context, 20 / 375 * 100), ResponsiveHelper.hp(context, 32 / 800 * 100)),
      padding: EdgeInsets.symmetric(horizontal: ResponsiveHelper.wp(context, 24 / 375 * 100), vertical: ResponsiveHelper.hp(context, 24 / 800 * 100)),
      decoration: BoxDecoration(color: const Color(0xFFE8E9EC), borderRadius: BorderRadius.circular(20)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Padding(
            padding: EdgeInsets.only(top: ResponsiveHelper.hp(context, 12 / 800 * 100)),
            child: Image.asset('assets/logo gas hitam.png', height: ResponsiveHelper.hp(context, 100 / 800 * 100), fit: BoxFit.contain,
              errorBuilder: (c, e, s) => SizedBox(height: ResponsiveHelper.hp(context, 100 / 800 * 100), width: ResponsiveHelper.wp(context, 100 / 375 * 100))),
          ),
          SizedBox(width: ResponsiveHelper.wp(context, 24 / 375 * 100)),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.format_quote, size: ResponsiveHelper.sp(context, 32), color: const Color(0xFF333333)),
                SizedBox(height: ResponsiveHelper.hp(context, 8 / 800 * 100)),
                Text(
                  'Dengan berdirinya Koperasi Tabungan Gusti Artha Sejahtera, kami berharap memberikan kemudahan dalam mengelola keuangan bagi seluruh anggota Koperasi Gusti Artha Sejahtera.',
                  style: GoogleFonts.inter(fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.bold, color: const Color(0xFF333333), height: 1.7, fontStyle: FontStyle.italic),
                ),
                SizedBox(height: ResponsiveHelper.hp(context, 16 / 800 * 100)),
                Text('© 2026 Koperasi Gusti Artha Sejahtera. All Rights Reserved.', style: GoogleFonts.roboto(fontSize: ResponsiveHelper.sp(context, 11), fontWeight: FontWeight.w600, color: const Color(0xFF999999))),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// =========================================================
// Helper widgets (tidak ada perubahan)
// =========================================================
class _AnimatedIconButton extends StatefulWidget {
  final VoidCallback onTap;
  final Widget child;
  const _AnimatedIconButton({required this.onTap, required this.child});
  @override
  State<_AnimatedIconButton> createState() => _AnimatedIconButtonState();
}

class _AnimatedIconButtonState extends State<_AnimatedIconButton> {
  bool _isPressed = false;
  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTapDown: (_) => setState(() => _isPressed = true),
      onTapUp: (_) { setState(() => _isPressed = false); widget.onTap(); },
      onTapCancel: () => setState(() => _isPressed = false),
      child: AnimatedScale(
        scale: _isPressed ? 0.85 : 1.0,
        duration: const Duration(milliseconds: 100),
        curve: Curves.easeInOut,
        child: widget.child,
      ),
    );
  }
}

class _SimplePulseLogo extends StatefulWidget {
  final Widget child;
  const _SimplePulseLogo({required this.child});
  @override
  State<_SimplePulseLogo> createState() => _SimplePulseLogoState();
}

class _SimplePulseLogoState extends State<_SimplePulseLogo> with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  @override
  void initState() {
    super.initState();
    _controller = AnimationController(duration: const Duration(milliseconds: 1500), vsync: this)..repeat(reverse: true);
  }
  @override
  void dispose() { _controller.dispose(); super.dispose(); }
  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: Tween<double>(begin: 1.0, end: 1.1).animate(CurvedAnimation(parent: _controller, curve: Curves.easeInOut)),
      child: widget.child,
    );
  }
}